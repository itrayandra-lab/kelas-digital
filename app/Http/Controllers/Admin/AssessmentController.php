<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentDimension;
use App\Models\Course;
use App\Models\CourseQuestion;
use App\Models\Employee;
use App\Models\ProfilingResponse;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\AssessmentAiAnalyst;
use App\Models\AssessmentReview;
use App\Support\AssessmentAnalysis;
use App\Support\AssessmentEvidence;
use App\Support\AssessmentResults;
use App\Support\Csv;
use App\Support\EssayGrader;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Kelola Assessment: exams that are not classes (the MagangHub test). Parts and questions are built on the curriculum
 * page; here an admin adds the assessment, sets its competencies and reads the ranking.
 */
class AssessmentController extends Controller
{
    public function index()
    {
        $assessments = Course::assessments()->withCount(['enrollments', 'sections', 'questions', 'sections as profiling_count' => fn ($q) => $q->where('is_profiling', true)])->latest()->get();

        return view('admin.assessments.index', compact('assessments'));
    }

    public function create()
    {
        return view('admin.assessments.form', ['assessment' => null]);
    }

    public function store(Request $request)
    {
        [$data, $parts] = $this->validated($request);
        $assessment = Course::createAssessment($data, $request->user()->id);
        $this->syncParts($assessment, $parts);
        $this->enrollEmployees($assessment);

        return redirect()->route('admin.curriculum.show', $assessment)->with('success', 'Assessment dan jadwalnya dibuat. Sekarang isi soal di tiap bagian.');
    }

    public function edit(Course $assessment)
    {
        return view('admin.assessments.form', ['assessment' => $this->assessment($assessment)->load('sections')]);
    }

    public function update(Request $request, Course $assessment)
    {
        [$data, $parts] = $this->validated($request, $assessment);
        $this->assessment($assessment)->update($data);
        $kept = $this->syncParts($assessment, $parts);
        $this->enrollEmployees($assessment);

        return redirect()->route('admin.assessments.index')->with('success', "{$assessment->title} disimpan.".($kept ? " Bagian {$kept} tidak dihapus karena sudah berisi soal atau jawaban." : ''));
    }

    public function destroy(Course $assessment)
    {
        // Soft delete: the assessment disappears from every list, but the participants' answers stay in the database.
        $taken = QuizAttempt::where('course_id', $this->assessment($assessment)->id)->distinct()->count('user_id');
        $assessment->delete();

        return redirect()->route('admin.assessments.index')->with('success', "{$assessment->title} dihapus.".($taken ? " Jawaban {$taken} peserta tetap tersimpan di database." : ''));
    }

    public function results(Course $assessment)
    {
        $assessment = $this->assessment($assessment)->load('dimensions');
        $assessment->closeOutExpiredAttempts();

        // Hasil is the numbers and the ranking (scores per part and pillar, several rank perspectives); what they mean is in Analisis.
        $sections = $assessment->sections()->where('is_profiling', false)->where('is_scored', true)->get()->filter(fn ($s) => $s->testQuestions('post')->exists());

        return view('admin.assessments.results', [
            'assessment' => $assessment, 'rows' => AssessmentResults::for($assessment), 'pillars' => AssessmentResults::pillars($assessment),
            'multi' => collect(AssessmentAnalysis::for($assessment)['participants'])->keyBy('email'), 'sections' => $sections,
        ]);
    }

    /** AI reading of the engine's anonymous figures: the whole company (scope org) or one participant (scope person, id). */
    public function analysisAi(Request $request, Course $assessment)
    {
        $assessment = $this->assessment($assessment)->load('dimensions');
        $request->validate(['scope' => 'required|in:org,person', 'id' => 'required_if:scope,person|nullable|integer|min:0']);

        if (! AssessmentAiAnalyst::configured()) {
            return response()->json(['message' => 'Kunci AI (GROQ_API_KEY atau DEEPSEEK_API_KEY) belum diisi di .env server ini.'], 422);
        }
        $data = AssessmentAnalysis::for($assessment);
        $person = $request->scope === 'person' ? collect($data['participants'])->firstWhere('id', (int) $request->id) : null;
        if ($request->scope === 'person' && ! $person) {
            return response()->json(['message' => 'Peserta tidak ditemukan.'], 404);
        }
        $answer = AssessmentAiAnalyst::analyse($request->scope, $person ? AssessmentAiAnalyst::personFacts($data, $person) : AssessmentAiAnalyst::orgFacts($data));

        return $answer ? response()->json($answer) : response()->json(['message' => 'AI belum bisa menjawab sekarang. Coba lagi sebentar lagi.'], 503);
    }

    public function analysis(Course $assessment)
    {
        $assessment = $this->assessment($assessment)->load('dimensions');

        return view('admin.assessments.analysis', ['assessment' => $assessment, 'data' => AssessmentAnalysis::for($assessment)]);
    }

    /** What the analysis shows for one participant beyond the scores (Part 4 patterns, essay cases, profiling) and the human review so far. */
    public function analysisPerson(Request $request, Course $assessment)
    {
        $assessment = $this->assessment($assessment)->load('dimensions');
        $person = collect(AssessmentAnalysis::for($assessment)['participants'])->firstWhere('email', (string) $request->query('email'));
        abort_unless($person && $person['email'], 404);
        $review = AssessmentReview::with('reviewer:id,name')->where('course_id', $assessment->id)->where('email', $person['email'])->first();

        return response()->json([
            'ev' => AssessmentEvidence::for($assessment)['people'][$person['email']] ?? [],
            'review' => $review ? $review->only(['status', 'context', 'verification', 'follow_up']) + ['by' => $review->reviewer?->name, 'at' => $review->reviewed_at?->format('d M Y H:i')] : null,
        ]);
    }

    /** Saves the human review of one participant; the email must belong to a participant of this analysis. */
    public function analysisReview(Request $request, Course $assessment)
    {
        $assessment = $this->assessment($assessment)->load('dimensions');
        $data = $request->validate([
            'email' => 'required|string|max:190', 'status' => ['required', Rule::in(array_keys(AssessmentReview::STATUSES))],
            'context' => 'nullable|string|max:2000', 'verification' => 'nullable|string|max:2000', 'follow_up' => 'nullable|string|max:2000',
        ]);
        $person = collect(AssessmentAnalysis::for($assessment)['participants'])->firstWhere('email', $data['email']);
        abort_unless($person && $person['email'], 404);

        $review = AssessmentReview::updateOrCreate(
            ['course_id' => $assessment->id, 'email' => $person['email']],
            ['status' => $data['status'], 'context' => $data['context'] ?? null, 'verification' => $data['verification'] ?? null, 'follow_up' => $data['follow_up'] ?? null, 'reviewer_id' => $request->user()->id, 'reviewed_at' => now()],
        );

        return response()->json(['status' => $review->status, 'by' => $request->user()->name, 'at' => $review->reviewed_at->format('d M Y H:i')]);
    }

    /** Admin try-out: every part and question as a participant sees it, with a scorer that stores nothing. */
    public function preview(Course $assessment)
    {
        $assessment = $this->assessment($assessment);
        $sections = $assessment->sections()->with(['questions' => fn ($q) => $q->where('kind', 'post')->with('options')])->get()
            ->filter(fn ($s) => $s->is_profiling || $s->questions->isNotEmpty());

        return view('admin.assessments.preview', ['assessment' => $assessment, 'sections' => $sections, 'form' => ProfilingResponse::sections()]);
    }

    /**
     * Scores posted answers exactly like a real attempt (CourseQuestion::scoreFor; essays through the AI grader), without saving.
     * answers: {questionId: optionId | [optionIds] | essay text}.
     */
    public function previewScore(Request $request, Course $assessment, EssayGrader $grader)
    {
        $assessment = $this->assessment($assessment);
        $answers = (array) $request->input('answers', []);
        $out = [];

        foreach (CourseQuestion::with('options')->where('course_id', $assessment->id)->where('kind', 'post')->whereIn('id', array_map('intval', array_keys($answers)))->get() as $q) {
            $answer = $answers[$q->id];
            if ($q->type !== 'essay') {
                $out[$q->id] = ['credit' => $q->scoreFor($answer)];

                continue;
            }
            $text = trim((string) $answer);
            $result = $text !== '' && trim((string) $q->answer_key) !== '' ? $grader->grade($q->question, (string) $q->answer_key, $text, $q->rubric) : null;
            $out[$q->id] = $result
                ? ['credit' => empty($result['ie']) ? $result['score'] : null, 'note' => (empty($result['ie']) ? '' : 'IE: perlu review manusia. ').$result['reason'], 'criteria' => $result['criteria'] ?? null]
                : ['credit' => null, 'note' => $text === '' ? 'IE: tidak ada jawaban untuk dinilai.' : 'Penilai AI tidak tersedia (cek API key); di ujian nyata essay ini menunggu review admin.'];
        }

        return response()->json($out);
    }

    /** All weights in one go, so the admin sees the total while typing; it must come to 100%, or all 0 for a plain average. */
    public function updateWeights(Request $request, Course $assessment)
    {
        $ids = $this->assessment($assessment)->dimensions()->pluck('id');
        $weights = $request->validate([
            'weights' => 'required|array',
            'weights.*' => 'required|integer|min:0|max:100',
        ], array_fill_keys(['weights.*.required', 'weights.*.integer', 'weights.*.min', 'weights.*.max'], 'Bobot diisi angka 0 sampai 100.'))['weights'];
        $weights = collect($weights)->only($ids->all());
        // A competency added in another tab after this form opened would be missing from the total.
        if ($weights->count() !== $ids->count()) {
            return back()->withErrors(['weights' => 'Daftar kompetensi baru saja berubah. Muat ulang halaman, lalu isi bobotnya lagi.']);
        }
        if (! in_array($weights->sum(), [0, 100], true)) {
            return back()->withErrors(['weights' => "Total bobot {$weights->sum()}%. Buat pas 100%, atau semuanya 0."]);
        }
        $weights->each(fn ($weight, $id) => AssessmentDimension::whereKey($id)->update(['weight' => $weight]));

        return redirect()->route('admin.curriculum.show', [$assessment, 'tab' => 'kompetensi'])->with('success', $weights->sum()
            ? 'Bobot disimpan. Nilai akhir peserta dihitung ulang memakai bobot ini.'
            : 'Semua bobot 0: nilai akhir memakai rata-rata semua soal.');
    }

    /** Everyone taking the assessment, with how far they got in each part; filter by company, division or name. */
    public function answers(Request $request, Course $assessment)
    {
        $assessment = $this->assessment($assessment)->load('sections');
        $filters = $request->only(['q', 'company', 'division']);
        $people = User::whereIn('id', $assessment->enrollments()->select('user_id'))
            ->with('employee:id,user_id,code,company,division')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->when($filters['company'] ?? null, fn ($q, $v) => $q->whereHas('employee', fn ($e) => $e->where('company', $v)))
            ->when($filters['division'] ?? null, fn ($q, $v) => $q->whereHas('employee', fn ($e) => $e->where('division', $v)))
            ->orderBy('name')->paginate(50, ['id', 'name', 'username'])->withQueryString();

        $ids = $people->pluck('id');
        $forms = ProfilingResponse::whereIn('user_id', $ids)->whereIn('section_id', $assessment->sections->pluck('id'))
            ->get(['user_id', 'section_id', 'step', 'submitted_at'])->groupBy('user_id');
        $attempts = QuizAttempt::where('course_id', $assessment->id)->where('kind', 'post')->whereIn('user_id', $ids)
            ->orderBy('id')->get(['id', 'user_id', 'section_id', 'status', 'answers', 'essay_marks'])->groupBy('user_id');
        $questions = CourseQuestion::with('options')->where('course_id', $assessment->id)->where('kind', 'post')->get()->groupBy('section_id');

        // Per person and part: 'form' (sent / filling), or the share of choice points earned in a handed-in part.
        $cells = $people->mapWithKeys(fn (User $u) => [$u->id => $assessment->sections->mapWithKeys(function ($s) use ($u, $forms, $attempts, $questions) {
            if ($s->is_profiling) {
                $form = $forms->get($u->id)?->firstWhere('section_id', $s->id);

                return [$s->id => $form ? ($form->submitted_at ? ['done', 'Terkirim'] : ['going', 'Mengisi '.($form->step + 1).'/8']) : null];
            }
            $attempt = $attempts->get($u->id)?->firstWhere('section_id', $s->id);
            if (! $attempt) {
                return [$s->id => null];
            }
            if ($attempt->isInProgress()) {
                return [$s->id => ['going', 'Mengerjakan']];
            }
            $choice = $questions->get($s->id, collect())->where('type', '!=', 'essay');

            return [$s->id => ['done', $choice->isEmpty() ? 'Terkumpul'
                : round($choice->sum(fn ($q) => $q->scoreFor(($attempt->answers ?? [])[$q->id] ?? null)) / $choice->count() * 100).'%']];
        })]);

        return view('admin.assessments.answers', [
            'assessment' => $assessment, 'people' => $people, 'cells' => $cells, 'filters' => $filters,
            'companies' => Employee::whereNotNull('company')->distinct()->orderBy('company')->pluck('company'),
            'divisions' => Employee::whereNotNull('division')->distinct()->orderBy('division')->pluck('division'),
        ]);
    }

    /** One person's whole assessment on one page: the profiling form answers, then every part's answers. */
    public function person(Course $assessment, User $user)
    {
        $assessment = $this->assessment($assessment)->load('sections');
        abort_unless($assessment->enrollments()->where('user_id', $user->id)->exists(), 404);

        $forms = ProfilingResponse::where('user_id', $user->id)->whereIn('section_id', $assessment->sections->pluck('id'))->get()->keyBy('section_id');
        $attempts = QuizAttempt::where('course_id', $assessment->id)->where('kind', 'post')->where('user_id', $user->id)
            ->orderBy('id')->get()->unique('section_id')->keyBy('section_id');
        $questions = CourseQuestion::with('options')->where('course_id', $assessment->id)->where('kind', 'post')
            ->orderBy('order')->orderBy('id')->get()->groupBy('section_id');

        return view('admin.assessments.person', [
            'assessment' => $assessment, 'user' => $user->load('employee'),
            'forms' => $forms, 'attempts' => $attempts, 'questions' => $questions, 'formSteps' => ProfilingResponse::sections(),
        ]);
    }

    /** Live view during the exam: who is on which question, who left the screen, and the ranking so far. */
    public function live(Course $assessment)
    {
        return view('admin.assessments.live', ['assessment' => $this->assessment($assessment)->load('sections')]);
    }

    public function liveData(Course $assessment)
    {
        $assessment = $this->assessment($assessment)->load('sections');
        $assessment->closeOutExpiredAttempts();
        $sections = $assessment->sections;
        $totals = CourseQuestion::where('course_id', $assessment->id)->where('kind', 'post')
            ->selectRaw('section_id, count(*) as n')->groupBy('section_id')->pluck('n', 'section_id');
        $attempts = QuizAttempt::where('course_id', $assessment->id)->where('kind', 'post')
            ->get(['id', 'user_id', 'section_id', 'status', 'current_index', 'violations', 'restarts', 'violation_log', 'updated_at'])
            ->groupBy('user_id');
        $userIds = $assessment->enrollments()->pluck('user_id')->merge($attempts->keys())->unique();
        $users = User::whereIn('id', $userIds)->with('employee:id,user_id,company')->get(['id', 'name', 'username', 'company_code'])->keyBy('id');

        // The profiling form has no questions in the bank: its progress is the step reached.
        $formParts = $sections->where('is_profiling', true);
        $forms = ProfilingResponse::whereIn('section_id', $formParts->pluck('id'))->get(['user_id', 'section_id', 'step', 'submitted_at'])->groupBy('user_id');
        $steps = ProfilingResponse::sections();
        $formTotal = ProfilingResponse::questionCount($steps);
        $partCount = $totals->count() + $formParts->count();

        $people = $userIds->map(function ($id) use ($users, $attempts, $sections, $totals, $forms, $steps, $formTotal) {
            $mine = $attempts->get($id, collect());
            $now = $mine->firstWhere('status', 'in_progress');
            $myForms = $forms->get($id, collect());
            $filling = $now ? null : $myForms->first(fn ($f) => ! $f->submitted_at && $sections->firstWhere('id', $f->section_id)?->schedule() === 'open');
            $log = $mine->flatMap(fn ($a) => (array) $a->violation_log);

            return [
                'id' => $id,
                'name' => $users->get($id)?->name ?? '—',
                'company' => $users->get($id)?->employee?->company ?? $users->get($id)?->company_code,
                'state' => $now || $filling ? 'working' : ($mine->isEmpty() && $myForms->isEmpty() ? 'idle' : 'between'),
                'part' => $sections->firstWhere('id', ($now ?? $filling)?->section_id)?->title,
                'question' => $now ? min($now->current_index + 1, (int) $totals->get($now->section_id, 0))
                    : ($filling ? ProfilingResponse::questionCount(array_slice($steps, 0, $filling->step)) + 1 : null),
                'total' => $now ? (int) $totals->get($now->section_id, 0) : ($filling ? $formTotal : null),
                'done' => $mine->where('status', '!=', 'in_progress')->pluck('section_id')->unique()->count() + $myForms->whereNotNull('submitted_at')->count(),
                // Warnings left in the running part, plus every leave counted across parts (restarts reset the first).
                'warnings' => (int) $now?->violations,
                'leaves' => $log->count(),
                'restarts' => (int) $mine->sum('restarts'),
                'last' => $log->last(),
                'active' => $mine->max('updated_at')?->diffForHumans(short: true),
            ];
        })->sortBy(fn ($p) => [['working' => 0, 'between' => 1, 'idle' => 2][$p['state']], $p['name']])->values();

        // shortcut: the ranking is recomputed at most every 15 seconds however many admins watch.
        $board = Cache::remember("assessment-board:{$assessment->id}", 15, fn () => AssessmentResults::for($assessment->load('dimensions'))
            ->take(10)->map(fn ($r) => ['rank' => $r['rank'], 'name' => $r['user']->name, 'company' => $r['user']->company_code,
                'final' => $r['final'], 'parts' => $r['parts'], 'unmarked' => $r['unmarked']])->values());

        $current = $sections->first(fn ($s) => $s->opens_at && $s->schedule() === 'open');
        $next = $sections->first(fn ($s) => $s->schedule() === 'soon');
        [$allForms, $allAttempts] = [$forms->flatten(), $attempts->flatten()];

        return response()->json([
            'now' => $current ? ['title' => $current->title, 'closesIn' => $current->secondsToClose()] : null,
            'next' => $next?->opens_at ? ['title' => $next->title, 'opensIn' => (int) now()->diffInSeconds($next->opens_at)] : null,
            'sections' => $sections->map(fn ($s) => [
                'title' => $s->title, 'time' => match (true) {
                    $s->opens_at && $s->closes_at => $s->opens_at->format('H.i').'–'.$s->closes_at->format('H.i'),
                    (bool) $s->opens_at => 'mulai '.$s->opens_at->format('H.i'),
                    (bool) $s->closes_at => 's.d. '.$s->closes_at->format('H.i'),
                    default => null,
                },
                'state' => $s->schedule(), 'questions' => $s->is_profiling ? $formTotal : (int) $totals->get($s->id, 0),
                'working' => $s->is_profiling ? $allForms->where('section_id', $s->id)->whereNull('submitted_at')->count()
                    : $allAttempts->where('section_id', $s->id)->where('status', 'in_progress')->count(),
                'done' => $s->is_profiling ? $allForms->where('section_id', $s->id)->whereNotNull('submitted_at')->count()
                    : $allAttempts->where('section_id', $s->id)->where('status', '!=', 'in_progress')->count(),
            ]),
            'counts' => [
                'enrolled' => $people->count(),
                'working' => $people->where('state', 'working')->count(),
                // Only parts with questions (or the profiling form) can be taken, so only those count toward "all done".
                'finished' => $people->filter(fn ($p) => $partCount && $p['done'] >= $partCount)->count(),
                'leaves' => $people->sum('leaves'),
            ],
            'people' => $people,
            'board' => $board,
        ]);
    }

    public function exportResults(Course $assessment): StreamedResponse
    {
        $assessment = $this->assessment($assessment)->load('dimensions');
        $assessment->closeOutExpiredAttempts();
        $rows = AssessmentResults::for($assessment);
        $pillars = AssessmentResults::pillars($assessment);

        return response()->streamDownload(function () use ($assessment, $rows, $pillars) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads the names as UTF-8
            Csv::put($out, ['Peringkat', 'Nama', 'Username', 'Email', 'Telepon', 'Perusahaan', 'Divisi / Posisi', 'Bagian selesai',
                ...$pillars->map(fn ($p) => 'Pilar '.$p.' (%)'), ...$assessment->dimensions->map(fn ($d) => $d->name.' (%)'), 'Nilai akhir', 'Catatan']);
            foreach ($rows as $row) {
                $u = $row['user'];
                Csv::put($out, [
                    // Employees take company and division from the HR list; interns from their sign-up.
                    $row['rank'], $u->name, $u->username, $u->email, $u->phone, $u->employee?->company ?? $u->company_code, $u->employee?->division ?? $u->internship_position, $row['parts'],
                    ...$pillars->map(fn ($p) => $row['pillars'][$p]),
                    ...$assessment->dimensions->map(fn ($d) => $row['scores'][$d->id]),
                    $row['final'],
                    collect([
                        $row['unmarked'] ? "{$row['unmarked']} essay belum dinilai" : null,
                        $row['duplicate'] ? 'Kemungkinan akun ganda' : null,
                        $row['restarts'] ? "Diulang {$row['restarts']} kali" : null,
                        $row['leaves'] ? "Keluar layar {$row['leaves']} kali" : null,
                    ])->filter()->implode(', '),
                ]);
            }
            fclose($out);
        }, 'hasil-'.$assessment->slug.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function storeDimension(Request $request, Course $assessment)
    {
        // A new one starts at 0% so the total stays as the weight table left it.
        $this->assessment($assessment)->dimensions()->create($this->dimensionData($request) + [
            'weight' => 0,
            'order' => (int) $assessment->dimensions()->max('order') + 1,
        ]);

        return redirect()->route('admin.curriculum.show', [$assessment, 'tab' => 'kompetensi'])->with('success', 'Kompetensi ditambahkan dengan bobot 0%. Atur bobotnya di tabel bobot, lalu pilih kompetensi ini di soal-soal yang mengukurnya.');
    }

    /** Adds the Human Framework V1.5 dimensions this assessment doesn't have yet (matched by their D01-D12 code) with weight 0. */
    public function storeFramework(Course $assessment)
    {
        $added = AssessmentDimension::installFramework($this->assessment($assessment));

        return redirect()->route('admin.curriculum.show', [$assessment, 'tab' => 'kompetensi'])->with('success', $added
            ? "{$added} dimensi Human Framework ditambahkan dengan bobot 0. Isi bobotnya sesuai DOC 03, lalu pilih dimensi di setiap soal."
            : 'Ke-12 dimensi Human Framework sudah terpasang.');
    }

    public function updateDimension(Request $request, AssessmentDimension $dimension)
    {
        $dimension->update($this->dimensionData($request));

        return redirect()->route('admin.curriculum.show', [$dimension->course, 'tab' => 'kompetensi'])->with('success', "Kompetensi {$dimension->name} disimpan.");
    }

    public function destroyDimension(AssessmentDimension $dimension)
    {
        // Its questions stay; they just no longer count toward a competency.
        $dimension->delete();

        return redirect()->route('admin.curriculum.show', [$dimension->course, 'tab' => 'kompetensi'])->with('success', "Kompetensi {$dimension->name} dihapus.");
    }

    /** Class ids and slugs share the route; only an assessment may be opened here. */
    private function assessment(Course $course): Course
    {
        abort_unless($course->is_assessment, 404);

        return $course;
    }

    /**
     * The assessment's fields plus its parts. With a date, each part may get its own opening and closing time on that day
     * (either time may be left empty), and the assessment itself opens with the earliest time and closes with the latest.
     *
     * @return array{0: array, 1: array<int, array{id:?int, title:string, opens_at:?Carbon, closes_at:?Carbon}>}
     */
    private function validated(Request $request, ?Course $assessment = null): array
    {
        if ($request->filled('access_code')) {
            $request->merge(['access_code' => strtoupper(trim((string) $request->input('access_code')))]);
        }
        // Some browsers render an emptied time input as 00:00; treat that pair as no schedule.
        if (is_array($request->input('parts'))) {
            $partsInput = collect($request->input('parts'))->map(function ($part) {
                if (is_array($part) && ($part['start'] ?? null) === '00:00' && ($part['end'] ?? null) === '00:00') {
                    $part['start'] = null;
                    $part['end'] = null;
                }

                return $part;
            })->all();
            $request->merge(['parts' => $partsInput]);
        }
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            // Participants find the assessment by its code alone, so no two may share one.
            'access_code' => ['nullable', 'string', 'min:6', 'max:32', 'regex:/^[A-Za-z0-9-]+$/',
                Rule::unique('courses', 'access_code')->where('is_assessment', true)->ignore($assessment?->id)],
            'date' => 'nullable|date',
            'parts' => 'required|array|min:1|max:20',
            'parts.*.id' => 'nullable|integer',
            'parts.*.title' => 'required|string|max:255',
            'parts.*.start' => 'nullable|date_format:H:i',
            'parts.*.end' => 'nullable|date_format:H:i',
            'parts.*.kind' => 'nullable|in:exam,profiling',
            'for_employees' => 'boolean',
        ], [
            'access_code.regex' => 'Kode akses hanya boleh huruf, angka, dan tanda minus, tanpa spasi.',
            'access_code.unique' => 'Kode akses ini sudah dipakai assessment lain. Pakai kode lain.',
            'access_code.min' => 'Kode akses minimal 6 karakter supaya tidak mudah ditebak. Kosongkan untuk dibuatkan otomatis.',
            'parts.required' => 'Tambahkan minimal satu bagian.',
            'parts.*.title.required' => 'Setiap bagian perlu nama.',
        ]);

        $day = $data['date'] ?? null;
        $at = fn (?string $time) => $day && $time ? Carbon::parse($day.' '.$time) : null;
        $parts = collect($data['parts'])->values()->map(fn ($p) => [
            'id' => $p['id'] ?? null, 'title' => $p['title'], 'opens_at' => $at($p['start'] ?? null), 'closes_at' => $at($p['end'] ?? null),
            'is_profiling' => ($p['kind'] ?? 'exam') === 'profiling',
        ]);

        $errors = [];
        // Parts may share or overlap a window (e.g. all open 14:00-18:00): participants still do them in order, each inside its own hours.
        foreach ($parts as $i => $p) {
            if ($p['opens_at'] && $p['closes_at'] && $p['closes_at']->lte($p['opens_at'])) {
                $errors["parts.$i.end"] = "Jam selesai {$p['title']} harus setelah jam mulainya.";
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [[
            'title' => $data['title'],
            'description' => $data['description'],
            'access_code' => ($data['access_code'] ?? null) ?: ($assessment?->access_code ?? Course::newAccessCode()),
            'for_employees' => (bool) ($data['for_employees'] ?? false),
            // A part open at one end (no start or no end time) leaves the whole assessment open at that end too.
            'assessment_start_datetime' => $parts->contains('opens_at', null) ? null : $parts->pluck('opens_at')->min(),
            'assessment_end_datetime' => $parts->contains('closes_at', null) ? null : $parts->pluck('closes_at')->max(),
        ], $parts->all()];
    }

    /** Saves the parts in order. A part dropped from the form is deleted unless it has questions or answers; returns those kept. */
    private function syncParts(Course $assessment, array $parts): string
    {
        return DB::transaction(function () use ($assessment, $parts) {
            $existing = $assessment->sections()->withCount(['questions', 'profilingResponses'])->get()->keyBy('id');
            $seen = [];
            foreach ($parts as $i => $p) {
                $fields = ['title' => $p['title'], 'order' => $i + 1, 'opens_at' => $p['opens_at'], 'closes_at' => $p['closes_at'], 'is_profiling' => $p['is_profiling']];
                if ($p['id'] && $section = $existing->get($p['id'])) {
                    $section->update($fields);
                    $seen[] = $section->id;
                } else {
                    $assessment->sections()->create($fields + ['is_free' => true]);
                }
            }

            // A part with questions or form answers stays, so nobody's answers are lost.
            [$kept, $empty] = $existing->except($seen)->partition(fn ($s) => $s->questions_count || $s->profiling_responses_count);
            $empty->each->delete();

            return $kept->pluck('title')->implode(', ');
        });
    }

    /** Employees who already signed up on /karyawan join an assessment as soon as it is marked for employees. */
    private function enrollEmployees(Course $assessment): void
    {
        if ($assessment->for_employees) {
            Employee::enroll(Employee::whereNotNull('user_id')->pluck('user_id'), $assessment);
        }
    }

    private function dimensionData(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'weight' => 'sometimes|required|integer|min:0|max:100',
            'low_label' => 'nullable|string|max:60',
            'high_label' => 'nullable|string|max:60',
        ], [
            'weight.max' => 'Bobot paling besar 100%.',
        ]);
    }
}
