<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentDimension;
use App\Models\Course;
use App\Models\CourseQuestion;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\AssessmentResults;
use App\Support\Csv;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Kelola Assessment: exams that are not classes (the MagangHub test). Parts and questions are built on the curriculum
 * page; here an admin adds the assessment, sets its competencies and reads the ranking.
 */
class AssessmentController extends Controller
{
    public function index()
    {
        $assessments = Course::assessments()->withCount(['enrollments', 'sections', 'questions'])->latest()->get();

        return view('admin.assessments.index', compact('assessments'));
    }

    public function create()
    {
        return view('admin.assessments.form', ['assessment' => null]);
    }

    public function store(Request $request)
    {
        [$data, $parts] = $this->validated($request);
        $assessment = Course::create($data + [
            'is_assessment' => true,
            'course_type' => 'free',
            'price' => 0,
            'level' => 'Beginner',
            'instructor' => 'Tim RayAcademy',
            'thumbnail' => 'default-course.jpg',
            'trailer_video_id' => null,
            // Every hand-in counts as done; there is no pass mark.
            'post_test_pass_score' => 0,
            'created_by' => $request->user()->id,
        ]);
        $this->syncParts($assessment, $parts);

        return redirect()->route('admin.curriculum.show', $assessment)->with('success', 'Assessment dan jadwalnya dibuat. Sekarang isi soal di tiap bagian.');
    }

    public function edit(Course $assessment)
    {
        return view('admin.assessments.form', ['assessment' => $this->assessment($assessment)->load('sections')]);
    }

    public function update(Request $request, Course $assessment)
    {
        [$data, $parts] = $this->validated($request);
        $this->assessment($assessment)->update($data);
        $kept = $this->syncParts($assessment, $parts);

        return redirect()->route('admin.assessments.index')->with('success', "{$assessment->title} disimpan.".($kept ? " Bagian {$kept} tidak dihapus karena sudah berisi soal." : ''));
    }

    public function destroy(Course $assessment)
    {
        // Deleting would take every participant's answers with it.
        $taken = QuizAttempt::where('course_id', $this->assessment($assessment)->id)->distinct()->count('user_id');
        if ($taken) {
            return back()->with('error', "{$assessment->title} sudah dikerjakan {$taken} peserta, jadi tidak bisa dihapus supaya hasil mereka tetap ada.");
        }
        $assessment->delete();

        return redirect()->route('admin.assessments.index')->with('success', "{$assessment->title} dihapus.");
    }

    public function results(Course $assessment)
    {
        $assessment = $this->assessment($assessment)->load('dimensions');

        return view('admin.assessments.results', ['assessment' => $assessment, 'rows' => AssessmentResults::for($assessment)]);
    }

    /** Live view during the exam: who is on which question, who left the screen, and the ranking so far. */
    public function live(Course $assessment)
    {
        return view('admin.assessments.live', ['assessment' => $this->assessment($assessment)->load('sections')]);
    }

    public function liveData(Course $assessment)
    {
        $assessment = $this->assessment($assessment)->load('sections');
        $sections = $assessment->sections;
        $totals = CourseQuestion::where('course_id', $assessment->id)->where('kind', 'post')
            ->selectRaw('section_id, count(*) as n')->groupBy('section_id')->pluck('n', 'section_id');
        $attempts = QuizAttempt::where('course_id', $assessment->id)->where('kind', 'post')
            ->get(['id', 'user_id', 'section_id', 'status', 'current_index', 'violations', 'restarts', 'violation_log', 'updated_at'])
            ->groupBy('user_id');
        $userIds = $assessment->enrollments()->pluck('user_id')->merge($attempts->keys())->unique();
        $users = User::whereIn('id', $userIds)->get(['id', 'name', 'username', 'company_code'])->keyBy('id');

        $people = $userIds->map(function ($id) use ($users, $attempts, $sections, $totals) {
            $mine = $attempts->get($id, collect());
            $now = $mine->firstWhere('status', 'in_progress');
            $log = $mine->flatMap(fn ($a) => (array) $a->violation_log);

            return [
                'id' => $id,
                'name' => $users->get($id)?->name ?? '—',
                'company' => $users->get($id)?->company_code,
                'state' => $now ? 'working' : ($mine->isEmpty() ? 'idle' : 'between'),
                'part' => $now ? $sections->firstWhere('id', $now->section_id)?->title : null,
                'question' => $now ? min($now->current_index + 1, (int) $totals->get($now->section_id, 0)) : null,
                'total' => $now ? (int) $totals->get($now->section_id, 0) : null,
                'done' => $mine->where('status', '!=', 'in_progress')->pluck('section_id')->unique()->count(),
                // Warnings left in the running part, plus every leave counted across parts (restarts reset the first).
                'warnings' => (int) $now?->violations,
                'leaves' => $log->count(),
                'restarts' => (int) $mine->sum('restarts'),
                'last' => $log->last(),
                'active' => $mine->max('updated_at')?->diffForHumans(short: true),
            ];
        })->sortBy(fn ($p) => [['working' => 0, 'between' => 1, 'idle' => 2][$p['state']], $p['name']])->values();

        // shortcut: the ranking is recomputed at most every 15 seconds however many admins watch.
        $board = \Illuminate\Support\Facades\Cache::remember("assessment-board:{$assessment->id}", 15, fn () => AssessmentResults::for($assessment->load('dimensions'))
            ->take(10)->map(fn ($r) => ['rank' => $r['rank'], 'name' => $r['user']->name, 'company' => $r['user']->company_code,
                'final' => $r['final'], 'parts' => $r['parts'], 'unmarked' => $r['unmarked']])->values());

        $current = $sections->first(fn ($s) => $s->opens_at && $s->schedule() === 'open');
        $next = $sections->first(fn ($s) => $s->schedule() === 'soon');

        return response()->json([
            'now' => $current ? ['title' => $current->title, 'closesIn' => $current->secondsToClose()] : null,
            'next' => $next?->opens_at ? ['title' => $next->title, 'opensIn' => (int) now()->diffInSeconds($next->opens_at)] : null,
            'sections' => $sections->map(fn ($s) => [
                'title' => $s->title, 'time' => $s->opens_at ? $s->opens_at->format('H.i').'–'.$s->closes_at->format('H.i') : null,
                'state' => $s->schedule(), 'questions' => (int) $totals->get($s->id, 0),
                'working' => $attempts->flatten()->where('section_id', $s->id)->where('status', 'in_progress')->count(),
                'done' => $attempts->flatten()->where('section_id', $s->id)->where('status', '!=', 'in_progress')->count(),
            ]),
            'counts' => [
                'enrolled' => $people->count(),
                'working' => $people->where('state', 'working')->count(),
                // Only parts with questions can be taken, so only those count toward "all done".
                'finished' => $people->filter(fn ($p) => $totals->count() && $p['done'] >= $totals->count())->count(),
                'leaves' => $people->sum('leaves'),
            ],
            'people' => $people,
            'board' => $board,
        ]);
    }

    public function exportResults(Course $assessment): StreamedResponse
    {
        $assessment = $this->assessment($assessment)->load('dimensions');
        $rows = AssessmentResults::for($assessment);

        return response()->streamDownload(function () use ($assessment, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads the names as UTF-8
            Csv::put($out, ['Peringkat', 'Nama', 'Username', 'Email', 'Telepon', 'Perusahaan', 'Posisi', 'Bagian selesai',
                ...$assessment->dimensions->map(fn ($d) => $d->name.' (%)'), 'Nilai akhir', 'Catatan']);
            foreach ($rows as $row) {
                $u = $row['user'];
                Csv::put($out, [
                    $row['rank'], $u->name, $u->username, $u->email, $u->phone, $u->company_code, $u->internship_position, $row['parts'],
                    ...$assessment->dimensions->map(fn ($d) => $row['scores'][$d->id]),
                    $row['final'],
                    collect([$row['unmarked'] ? "{$row['unmarked']} essay belum dinilai" : null, $row['duplicate'] ? 'Kemungkinan akun ganda' : null])->filter()->implode(', '),
                ]);
            }
            fclose($out);
        }, 'hasil-'.$assessment->slug.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function storeDimension(Request $request, Course $assessment)
    {
        $this->assessment($assessment)->dimensions()->create($this->dimensionData($request) + [
            'order' => (int) $assessment->dimensions()->max('order') + 1,
        ]);

        return redirect()->route('admin.assessments.results', $assessment)->with('success', 'Kompetensi ditambahkan. Pilih kompetensi ini di soal-soal yang mengukurnya.');
    }

    public function updateDimension(Request $request, AssessmentDimension $dimension)
    {
        $dimension->update($this->dimensionData($request));

        return redirect()->route('admin.assessments.results', $dimension->course)->with('success', "Kompetensi {$dimension->name} disimpan.");
    }

    public function destroyDimension(AssessmentDimension $dimension)
    {
        // Its questions stay; they just no longer count toward a competency.
        $dimension->delete();

        return redirect()->route('admin.assessments.results', $dimension->course)->with('success', "Kompetensi {$dimension->name} dihapus.");
    }

    /** Class ids and slugs share the route; only an assessment may be opened here. */
    private function assessment(Course $course): Course
    {
        abort_unless($course->is_assessment, 404);

        return $course;
    }

    /**
     * The assessment's fields plus its parts. With a date, each part gets its own opening and closing time on that day,
     * and the assessment itself opens with the first part and closes with the last.
     *
     * @return array{0: array, 1: array<int, array{id:?int, title:string, opens_at:?\Illuminate\Support\Carbon, closes_at:?\Illuminate\Support\Carbon}>}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'access_code' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9-]+$/'],
            'date' => 'nullable|date',
            'parts' => 'required|array|min:1|max:20',
            'parts.*.id' => 'nullable|integer',
            'parts.*.title' => 'required|string|max:255',
            'parts.*.start' => 'nullable|required_with:date|date_format:H:i',
            'parts.*.end' => 'nullable|required_with:date|date_format:H:i',
        ], [
            'access_code.regex' => 'Kode akses hanya boleh huruf, angka, dan tanda minus, tanpa spasi.',
            'parts.required' => 'Tambahkan minimal satu bagian.',
            'parts.*.title.required' => 'Setiap bagian perlu nama.',
            'parts.*.start.required_with' => 'Isi jam mulai setiap bagian, atau kosongkan tanggal kalau tanpa jadwal.',
            'parts.*.end.required_with' => 'Isi jam selesai setiap bagian, atau kosongkan tanggal kalau tanpa jadwal.',
        ]);

        $day = $data['date'] ?? null;
        $at = fn (?string $time) => $day && $time ? \Illuminate\Support\Carbon::parse($day.' '.$time) : null;
        $parts = collect($data['parts'])->values()->map(fn ($p) => [
            'id' => $p['id'] ?? null, 'title' => $p['title'], 'opens_at' => $at($p['start'] ?? null), 'closes_at' => $at($p['end'] ?? null),
        ]);

        $errors = [];
        foreach ($parts as $i => $p) {
            if ($p['opens_at'] && $p['closes_at']->lte($p['opens_at'])) {
                $errors["parts.$i.end"] = "Jam selesai {$p['title']} harus setelah jam mulainya.";
            } elseif ($i > 0 && $p['opens_at'] && $p['opens_at']->lt($parts[$i - 1]['closes_at'])) {
                $errors["parts.$i.start"] = "{$p['title']} dimulai sebelum bagian sebelumnya selesai.";
            }
        }
        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        return [[
            'title' => $data['title'],
            'description' => $data['description'],
            'access_code' => $data['access_code'] ?? null,
            'assessment_start_datetime' => $parts->first()['opens_at'],
            'assessment_end_datetime' => $parts->last()['closes_at'],
        ], $parts->all()];
    }

    /** Saves the parts in order. A part dropped from the form is deleted unless it already has questions; returns those kept. */
    private function syncParts(Course $assessment, array $parts): string
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($assessment, $parts) {
            $existing = $assessment->sections()->withCount('questions')->get()->keyBy('id');
            $seen = [];
            foreach ($parts as $i => $p) {
                $fields = ['title' => $p['title'], 'order' => $i + 1, 'opens_at' => $p['opens_at'], 'closes_at' => $p['closes_at']];
                if ($p['id'] && $section = $existing->get($p['id'])) {
                    $section->update($fields);
                    $seen[] = $section->id;
                } else {
                    $assessment->sections()->create($fields + ['is_free' => true]);
                }
            }

            $dropped = $existing->except($seen);
            $dropped->where('questions_count', 0)->each->delete();

            return $dropped->where('questions_count', '>', 0)->pluck('title')->implode(', ');
        });
    }

    private function dimensionData(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'weight' => 'required|integer|min:0|max:100',
            'low_label' => 'nullable|string|max:60',
            'high_label' => 'nullable|string|max:60',
        ], [
            'weight.max' => 'Bobot paling besar 100%.',
        ]);
    }
}
