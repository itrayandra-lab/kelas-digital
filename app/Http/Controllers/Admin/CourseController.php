<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Expert;
use App\Models\User;
use App\Support\CourseRoster;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseController extends Controller
{
    public static function middleware(): array
    {
        return [
            'auth',
            'can:edit courses',
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $allowed = $user->courseCategoryIds();
        $schools = CourseCategory::roots()->orderBy('name')->get(['id', 'name'])
            ->when($allowed !== null, fn ($s) => $s->whereIn('id', $allowed)->values());
        $school = $schools->firstWhere('id', (int) $request->query('sekolah'));
        $search = trim((string) $request->query('q'));

        // A mentor sees the classes they made or help with, a pakar those of their schools (Course::manageableBy).
        $courses = Course::classes()->manageableBy($user)->with(['category.parent', 'mentor:id,name'])->withCount('enrollments')
            ->when($school, fn ($q) => $q->whereIn('course_category_id', CourseCategory::withChildrenIds([$school->id])))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->when($request->boolean('harga'), fn ($q) => $q->whereNotNull('pending_price'))
            ->latest()->paginate(10)->withQueryString();

        return view('admin.courses.index', compact('courses', 'schools', 'school', 'search'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create courses');

        return view('admin.courses.create', $this->formOptions());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create courses');
        $data = $this->validated($request);

        $thumbnail = 'default-course.jpg';
        if ($request->hasFile('thumbnail')) {
            $thumbnail = $request->file('thumbnail')->store('courses', 'public');
        }

        $user = $request->user();
        $course = Course::create($this->people($request, $data) + [
            'title' => $data['title'],
            // Shown when the pakar has no website profile; a chosen profile's name replaces it (see Course::booted).
            'instructor' => ($user->isMentor() ? $user->supervisor : null)?->name ?? $user->name,
            'created_by' => $user->id,
            // Admins and pakar choose to show it now or keep it a draft while it is filled; a mentor's starts as a draft.
            'is_published' => $user->can('publish classes') && $request->boolean('is_published'),
            'description' => $data['description'],
            'course_type' => $data['course_type'],
            'price' => $data['course_type'] === 'free' ? 0 : ($data['price'] ?? 0),
            'thumbnail' => $thumbnail,
            'trailer_video_id' => $data['trailer_video_id'] ?? '',
            'course_category_id' => $data['course_category_id'],
            'level' => $data['level'],
            'benefits' => $data['benefits'] ?? null,
            'topics_preview' => $data['topics_preview'] ?? null,
            'schedule_start' => $data['schedule_start'] ?? null,
            'schedule_end' => $data['schedule_end'] ?? null,
            'meeting_platform' => $data['meeting_platform'] ?? null,
            'meeting_link' => $data['meeting_link'] ?? null,
            'assessment_start_datetime' => $data['assessment_start_datetime'] ?? null,
            'assessment_end_datetime' => $data['assessment_end_datetime'] ?? null,
        ]);

        $this->syncFreeModules($course, $data['access']);

        // Next step after creating a course is building its curriculum, so go straight there.
        return redirect()->route('admin.curriculum.show', $course)
            ->with('success', ($course->is_published ? 'Kelas dibuat dan sudah tampil di katalog. ' : 'Kelas dibuat sebagai draf. ').($data['access'] === 'partial' ? '"Modul 1" sudah dibuat dan ditandai gratis; ganti namanya lewat tombol pensil. ' : '')
                .'Susun modul, materi, serta soal pre-test dan post-test-nya'.($course->is_published ? '.' : ', lalu terbitkan supaya tampil di katalog.'));
    }

    /** "Discover your next class" on the homepage shows the four classes featured last, topped up with the newest. */
    public function feature(Course $course)
    {
        abort_if($course->is_assessment, 404);
        $course->update(['is_featured' => ! $course->is_featured, 'featured_at' => $course->is_featured ? null : now()]);
        $featured = Course::listed()->where('is_featured', true)->count();

        return back()->with('success', $course->is_featured
            ? "{$course->title} tampil di beranda.".($featured > 4 ? " Beranda hanya memuat 4 kelas unggulan terbaru; sekarang ada {$featured}." : '')
            : "{$course->title} tidak lagi jadi kelas unggulan di beranda.");
    }

    /** Approves or turns down the price a pakar or mentor asked for on a published class. */
    public function decidePrice(Request $request, Course $course)
    {
        abort_if($course->pending_price === null, 404);
        $price = $course->pending_price;
        if ($request->boolean('approve')) {
            $course->update(['price' => $price, 'course_type' => $price ? 'paid' : 'free', 'pending_price' => null]);

            return back()->with('success', "Harga {$course->title} sekarang ".Course::priceLabel($price).'.');
        }
        $course->update(['pending_price' => null]);

        return back()->with('success', "Harga baru untuk {$course->title} ditolak; harga ".Course::priceLabel($course->price).' tetap berlaku.');
    }

    /** Publish a draft class or take it back to draft. Learners already enrolled keep their access either way. */
    public function publish(Request $request, Course $course)
    {
        abort_if($course->is_assessment, 404);
        $course->update(['is_published' => $request->boolean('is_published')]);

        return back()->with('success', $course->is_published
            ? "{$course->title} diterbitkan dan sekarang tampil di katalog."
            : "{$course->title} dijadikan draf. Kelas ini tidak tampil di katalog, tetapi peserta yang sudah terdaftar tetap bisa belajar.");
    }

    /**
     * Display the specified resource.
     */
    /** The course's class overview: who enrolled, how far each learner got, and how each module went. */
    public function show(Request $request, string $id)
    {
        $course = Course::with('category')->findOrFail($id);
        $rows = CourseRoster::rows($course);

        $stats = [
            'total' => $rows->count(),
            'statuses' => $rows->countBy('status'),
            'finished' => $rows->where('finished', true)->count(),
            'avg_percent' => (int) round($rows->avg('percent') ?? 0),
            'new_week' => $rows->filter(fn ($r) => $r['enrollment']->created_at->gt(now()->subWeek()))->count(),
            'revenue' => $rows->where('status', 'paid')->sum(fn ($r) => (int) $r['enrollment']->paid_amount),
            // Biggest group first, ties A-Z, "Belum diisi" always last.
            'origins' => $rows->countBy('origin')->sortKeys(SORT_NATURAL | SORT_FLAG_CASE)->sortByDesc(fn ($n, $origin) => $origin === CourseRoster::NO_ORIGIN ? -1 : $n),
        ];
        $modules = CourseRoster::modules($rows);

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $status = array_key_exists($request->query('status'), CourseRoster::STATUSES) ? $request->query('status') : null;
        $sort = in_array($request->query('sort'), ['progress', 'progress_low', 'active', 'origin'], true) ? $request->query('sort') : null;
        $origin = $stats['origins']->has($request->query('origin')) ? $request->query('origin') : null;

        $filtered = $rows
            ->when($search !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['user']->name.' '.$r['user']->email.' '.$r['user']->username.' '.$r['origin']), mb_strtolower($search))))
            ->when($status, fn ($c) => $c->where('status', $status))
            ->when($origin, fn ($c) => $c->where('origin', $origin))
            ->when($sort === 'origin', fn ($c) => $c->sortBy([['origin', 'asc'], [fn ($a, $b) => strcasecmp($a['user']->name, $b['user']->name)]]))
            ->when($sort === 'progress', fn ($c) => $c->sortByDesc('percent'))
            ->when($sort === 'progress_low', fn ($c) => $c->sortBy('percent'))
            ->when($sort === 'active', fn ($c) => $c->sortByDesc('last_active'))
            ->values();

        $perPage = 25;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $learners = new LengthAwarePaginator($filtered->forPage($page, $perPage)->values(), $filtered->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('admin.courses.show', compact('course', 'stats', 'modules', 'learners', 'search', 'status', 'sort', 'origin'));
    }

    /** Learner list as CSV (opens in Excel / Google Sheets), with the best pre- and post-test score per module. */
    public function exportLearners(Course $course): StreamedResponse
    {
        $rows = CourseRoster::rows($course);
        $sections = CourseRoster::modules($rows)->pluck('section');

        return response()->streamDownload(function () use ($rows, $sections) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads the names as UTF-8
            $header = ['Nama', 'Email', 'Username', 'Asal', 'Universitas / kantor', 'Status', 'Tanggal daftar', 'Progres (%)', 'Langkah berikutnya', 'Rata-rata post-test', 'Aktivitas terakhir'];
            foreach ($sections as $section) {
                $header[] = 'Pre-test '.$section->title;
                $header[] = 'Post-test '.$section->title;
            }
            Csv::put($out, $header);

            foreach ($rows as $r) {
                $line = [
                    $r['user']->name, $r['user']->email, $r['user']->username,
                    User::ORIGINS[$r['user']->origin_type] ?? CourseRoster::NO_ORIGIN, $r['user']->institution?->name, CourseRoster::STATUSES[$r['status']],
                    $r['enrollment']->created_at->format('Y-m-d H:i'), $r['percent'], $r['next'], $r['post_avg'],
                    $r['last_active']?->format('Y-m-d H:i'),
                ];
                foreach ($sections as $section) {
                    $line[] = $r['progress']->firstScore($section, 'pre');
                    $line[] = $r['progress']->postScore($section);
                }
                Csv::put($out, $line);
            }
            fclose($out);
        }, 'peserta-'.$course->slug.'-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $this->authorize('edit courses');
        $course = Course::with('category')->findOrFail($id);

        return view('admin.courses.edit', ['course' => $course] + $this->formOptions());
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $this->authorize('edit courses');
        $course = Course::findOrFail($id);

        $data = $this->validated($request);

        $payload = $this->people($request, $data, $course) + [
            'title' => $data['title'],
            'description' => $data['description'],
            'course_type' => $data['course_type'],
            'price' => $data['course_type'] === 'free' ? 0 : $data['price'],
            'trailer_video_id' => $data['trailer_video_id'] ?? '',
            'course_category_id' => $data['course_category_id'],
            'level' => $data['level'],
            'benefits' => $data['benefits'] ?? null,
            'topics_preview' => $data['topics_preview'] ?? null,
            'schedule_start' => $data['schedule_start'] ?? null,
            'schedule_end' => $data['schedule_end'] ?? null,
            'meeting_platform' => $data['meeting_platform'] ?? null,
            'meeting_link' => $data['meeting_link'] ?? null,
            'assessment_start_datetime' => $data['assessment_start_datetime'] ?? null,
            'assessment_end_datetime' => $data['assessment_end_datetime'] ?? null,
        ];

        // On a published class only an admin changes the price straight away; anyone else's new price waits for one.
        // An admin who leaves the price alone leaves a waiting request alone too.
        $admin = $request->user()->can('publish courses');
        $priceChanged = $payload['price'] !== (int) $course->price || $payload['course_type'] !== $course->course_type;
        $priceWaits = $priceChanged && $course->is_published && ! $admin;
        if ($priceWaits) {
            $payload['pending_price'] = $payload['price'];
            unset($payload['price'], $payload['course_type']);
        } elseif ($priceChanged || ! $admin) {
            $payload['pending_price'] = null;
        }

        if ($request->hasFile('thumbnail')) {
            $payload['thumbnail'] = $request->file('thumbnail')->store('courses', 'public');
        } elseif ($request->boolean('remove_thumbnail')) {
            $payload['thumbnail'] = 'default-course.jpg'; // falls back to the trailer's cover
        }

        if ($request->has('is_published') && $request->user()->can('publish classes')) {
            $payload['is_published'] = $request->boolean('is_published');
        }

        $oldThumbnail = $course->thumbnail;
        $course->update($payload);
        if ($oldThumbnail !== $course->thumbnail) {
            $this->deleteThumbnail($oldThumbnail);
        }
        $this->syncFreeModules($course, $data['access']);

        // By id: the admin class routes look a class up by id, not by its slug.
        return redirect()->route('admin.courses.edit', $course->id)->with('success', $priceWaits
            ? 'Perubahan kelas disimpan. Harga baru '.Course::priceLabel($course->pending_price).' menunggu persetujuan admin; sampai disetujui, harga '.Course::priceLabel($course->price).' yang berlaku.'
            : 'Perubahan kelas disimpan.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $this->authorize('delete courses');
        $course = Course::withCount('enrollments')->findOrFail($id);
        // Deleting a class also deletes its enrollments and test results (cascade), so a class with learners stays.
        if ($course->enrollments_count) {
            return back()->with('error', "{$course->title} sudah punya {$course->enrollments_count} peserta, jadi tidak bisa dihapus. Pendaftaran dan nilai mereka ikut terhapus kalau kelasnya dihapus.");
        }
        $course->delete();
        $this->deleteThumbnail($course->thumbnail);

        return redirect()->route('admin.courses.index')->with('success', "{$course->title} dihapus.");
    }

    /**
     * Pakar and mentor of the class, by who is saving it. An admin picks both. A pakar is the pakar of a new class and
     * picks one of their own mentors. A mentor is the mentor of a new class and their pakar its pakar. Saving an
     * existing class never takes it from the pakar it already has, unless an admin does it.
     */
    private function people(Request $request, array $data, ?Course $course = null): array
    {
        $user = $request->user();

        return match (true) {
            $user->managesAllCourses() => ['expert_id' => $data['expert_id'], 'mentor_id' => $data['mentor_id'] ?? null],
            $user->isPakar() => ['mentor_id' => $data['mentor_id'] ?? null] + ($course ? [] : ['expert_id' => $user->expertProfile?->id]),
            $course !== null => [],
            default => ['expert_id' => $user->supervisor?->expertProfile?->id, 'mentor_id' => $user->id],
        };
    }

    private function peopleRules(Request $request): array
    {
        $user = $request->user();

        if ($user->managesAllCourses()) {
            $expert = Expert::with(['schools', 'user.schools'])->find($request->input('expert_id'));
            $category = CourseCategory::find($request->input('course_category_id'));
            $school = $category?->parent_id ?? $category?->id;

            return [
                'expert_id' => ['required', 'exists:experts,id', function ($attribute, $value, $fail) use ($expert, $school) {
                    if ($expert && $school && $expert->schoolIds() && ! in_array($school, $expert->schoolIds(), true)) {
                        $fail('Pakar ini tidak mengajar di sekolah yang dipilih. Pilih pakar dari sekolah itu.');
                    }
                }],
                'mentor_id' => ['nullable', Rule::in($expert?->user_id ? User::role('mentor')->where('supervisor_id', $expert->user_id)->pluck('id') : [])],
            ];
        }

        // A pakar picks from their own mentors; the class's current mentor stays allowed.
        $current = Course::whereKey($request->route('course'))->value('mentor_id');

        return $user->isPakar() ? ['mentor_id' => ['nullable', Rule::in($user->mentors()->pluck('id')->push($current)->filter())]] : [];
    }

    /** Uploaded pictures live under courses/; the shared default picture is never deleted. */
    private function deleteThumbnail(?string $path): void
    {
        if ($path && str_starts_with($path, 'courses/')) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Schools with their programs, and the experts the class can be shown under, as far as this user may use them:
     * admins get everything; a pakar or mentor only their schools and their own expert profile.
     */
    private function formOptions(): array
    {
        $user = auth()->user();
        $allowed = $user->courseCategoryIds();

        return [
            'schools' => CourseCategory::roots()->with('children')->orderBy('name')->get()
                ->when($allowed !== null, fn ($schools) => $schools->whereIn('id', $allowed)->values()),
            // Only admins choose; a pakar chooses among their own mentors, a mentor chooses nothing.
            'experts' => $user->managesAllCourses()
                ? Expert::with(['schools:id', 'user.schools:id'])->orderBy('name')->get()
                    ->map(fn (Expert $e) => ['id' => $e->id, 'name' => $e->name, 'user_id' => $e->user_id, 'schools' => $e->schoolIds()])
                : collect(),
            'mentors' => match (true) {
                $user->managesAllCourses() => User::role('mentor')->whereNotNull('supervisor_id')->orderBy('name')->get(['id', 'name', 'supervisor_id']),
                $user->isPakar() => $user->mentors()->orderBy('name')->get(['id', 'name', 'supervisor_id']),
                default => collect(),
            },
        ];
    }

    /** Validates the class form. A price may be typed the Indonesian way, with dots: 150.000. */
    private function validated(Request $request): array
    {
        if (is_string($request->input('price'))) {
            // "150.000,00" or "150000.00": drop the cents first, or the price comes out 100 times higher.
            $request->merge(['price' => preg_replace(['/[.,]\d{1,2}\s*$/', '/[^0-9]/'], '', trim($request->input('price')))]);
        }

        $data = $request->validate($this->rules($request), [
            'price.min' => 'Harga kelas berbayar minimal Rp1.000. Kalau kelasnya gratis, pilih Gratis.',
            'price.max' => 'Harga kelas paling tinggi Rp100.000.000. Cek lagi jumlah nolnya.',
            'expert_id.required' => 'Pilih pakar kelas ini.',
            'mentor_id.in' => 'Mentor ini bukan mentor dari pakar yang dipilih.',
            'course_category_id.required' => 'Pilih sekolah dan program kelas ini.',
        ]);

        // The form's three choices; "sebagian gratis" is stored as a paid class with free modules.
        $data['access'] = $data['course_type'];
        $data['course_type'] = $data['access'] === 'free' ? 'free' : 'paid';

        return $data;
    }

    /**
     * "Sebagian gratis" is a paid class with free modules: the first one is opened when none is (made as "Modul 1"
     * if the class has no module yet); more are marked in Kurikulum & Tes. "Berbayar penuh" closes every free module.
     */
    private function syncFreeModules(Course $course, string $access): void
    {
        if ($access === 'paid') {
            $course->sections()->where('is_free', true)->update(['is_free' => false]);
        } elseif ($access === 'partial' && ! $course->freeSections()->exists()) {
            ($course->sections()->orderBy('order')->first() ?? $course->sections()->create(['title' => 'Modul 1', 'order' => 1]))
                ->update(['is_free' => true]);
        }
    }

    private function rules(Request $request): array
    {
        $user = $request->user();
        $allowed = $user->courseCategoryIds();

        return [
            'title' => 'required|string|max:255',
            ...$this->peopleRules($request),
            'description' => 'required',
            'course_type' => 'required|in:paid,partial,free',
            'is_published' => 'nullable|boolean',
            'price' => 'exclude_if:course_type,free|required|integer|min:1000|max:100000000',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'trailer_video_id' => 'nullable|string',
            'course_category_id' => array_filter(['required', 'exists:course_categories,id', $allowed === null ? null : Rule::in($allowed)]),
            'level' => ['required', Rule::in(array_keys(Course::LEVELS))],
            'benefits' => 'nullable|string',
            'topics_preview' => 'nullable|string',
            'schedule_start' => 'nullable|date',
            'schedule_end' => 'nullable|date|after_or_equal:schedule_start',
            'meeting_platform' => 'nullable|string|max:100',
            'meeting_link' => 'nullable|url|max:500',
            'assessment_start_datetime' => 'nullable|date_format:Y-m-d\TH:i',
            'assessment_end_datetime' => 'nullable|date_format:Y-m-d\TH:i|after_or_equal:assessment_start_datetime',
        ];
    }
}
