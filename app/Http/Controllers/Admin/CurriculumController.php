<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentDimension;
use App\Models\Course;
use App\Models\CourseQuestion;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\EssayGrader;
use App\Support\QuestionImport;
use App\Support\Spreadsheet;
use Smalot\PdfParser\Parser as PdfParser;
use App\Support\WordDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

/**
 * One page per course where admins build the whole curriculum: sections, lessons and test questions.
 */
class CurriculumController extends Controller
{
    public function show(Course $course)
    {
        $course->load(['sections.lessons', 'sections.questions.options', 'sections.questions.dimension', 'questions.options', 'dimensions']);

        // shortcut: newest 200 attempts only, add pagination once a course has more learners than that
        $attempts = QuizAttempt::with(['user', 'section'])
            ->where('status', '!=', 'in_progress')
            ->where('course_id', $course->id)
            ->orderByRaw("status = 'pending' desc")
            ->latest()
            ->limit(200)
            ->get();

        return view('admin.curriculum.show', compact('course', 'attempts'));
    }

    /**
     * Admin marks each essay right, partly right or wrong (1, 0.5, 0), or keeps the AI's finer mark ("keep").
     * An essay with a rubric is marked per criterion (0-100 each) and weighted like the AI's marks.
     * The attempt is then scored like any other.
     */
    public function reviewAttempt(Request $request, QuizAttempt $attempt)
    {
        $course = $attempt->course;
        $questions = $attempt->questions();
        $essayIds = $questions->where('type', 'essay')->pluck('id')->map(fn ($id) => (string) $id);

        $data = $request->validate([
            'marks' => 'required|array',
            'marks.*' => 'required|in:0,0.5,1,keep,rubric',
            'criteria' => 'nullable|array',
            'criteria.*' => 'array',
            'criteria.*.*' => 'required|integer|min:0|max:100',
        ], ['marks.required' => 'Nilai semua jawaban essay dulu.', 'criteria.*.*' => 'Nilai setiap kriteria rubrik dengan angka 0 sampai 100.']);
        $unmarked = fn () => $this->back($course, null, 'jawaban')->withErrors(['marks' => 'Nilai semua jawaban essay dulu.']);

        if ($essayIds->diff(array_keys($data['marks']))->isNotEmpty()) {
            return $unmarked();
        }

        $old = $attempt->essay_marks ?? [];
        $rubrics = (array) $attempt->essay_rubric;
        $marks = [];
        foreach ($essayIds as $id) {
            $mark = $data['marks'][$id];
            $rubric = (array) $questions->firstWhere('id', (int) $id)->rubric;
            $scores = array_values($data['criteria'][$id] ?? []);

            if ($mark === 'rubric') {
                if (! $rubric || count($scores) !== count($rubric)) {
                    return $unmarked();
                }
                // The AI's reason stays with its criterion; it explains the AI's score, which the admin can see was changed.
                $reasons = collect($rubrics[$id] ?? [])->pluck('reason', 'name');
                $rubrics[$id] = array_map(fn ($c, $score) => ['name' => $c['name'], 'weight' => (int) $c['weight'], 'score' => (int) $score, 'reason' => (string) ($reasons[$c['name']] ?? '')], $rubric, $scores);
                $marks[$id] = EssayGrader::total($rubrics[$id]);
            } elseif ($mark === 'keep') {
                if (! isset($old[$id])) {
                    return $unmarked();
                }
                $marks[$id] = (float) $old[$id];
            } else {
                $marks[$id] = (float) $mark;
                unset($rubrics[$id]);
            }
        }

        $attempt->essay_marks = $marks;
        $attempt->essay_rubric = $rubrics ?: null;
        $attempt->reviewed_at = now();
        $attempt->grade($questions, $course);
        $attempt->save();

        return $this->back($course, "Penilaian {$attempt->user->name} disimpan. Nilai: {$attempt->score}.", 'jawaban');
    }

    // ---------- Sections ----------

    public function storeSection(Request $request, Course $course)
    {
        $data = $request->validate(['title' => 'required|string|max:255']);

        $course->sections()->create([
            'title' => $data['title'],
            'order' => (int) $course->sections()->max('order') + 1,
        ]);

        return $this->back($course, 'Modul ditambahkan.');
    }

    public function updateSection(Request $request, CourseSection $section)
    {
        $section->update($request->validate([
            'title' => 'sometimes|required|string|max:255',
            'pretest_after' => 'sometimes|integer|min:0|max:1000',
        ]));

        return $this->back($section->course, $request->has('pretest_after') ? 'Urutan pre-test disimpan.' : 'Nama modul disimpan.');
    }

    /** Free chapters turn a paid course into "sebagian gratis": learners study them before paying for the rest. */
    public function toggleSectionFree(CourseSection $section)
    {
        $section->update(['is_free' => ! $section->is_free]);

        return $this->back($section->course, $section->is_free ? 'Modul ini sekarang gratis.' : 'Modul ini sekarang berbayar.');
    }

    public function destroySection(CourseSection $section)
    {
        // Deleting a module also deletes the pre-test and post-test results taken in it (cascade).
        $taken = QuizAttempt::where('section_id', $section->id)->distinct()->count('user_id');
        if ($taken) {
            throw ValidationException::withMessages(['section' => "Modul {$section->title} tidak bisa dihapus karena tesnya sudah dikerjakan {$taken} peserta. Nilai mereka ikut terhapus kalau modulnya dihapus."]);
        }
        $course = $section->course;
        $section->delete();

        return $this->back($course, 'Modul dan semua materinya dihapus.');
    }

    public function moveSection(CourseSection $section, string $direction)
    {
        $this->swap($section->course->sections()->get(), $section, $direction);

        return $this->back($section->course);
    }

    // ---------- Lessons ----------

    public function storeLesson(Request $request, CourseSection $section)
    {
        $section->lessons()->create($this->lessonData($request) + [
            'course_id' => $section->course_id,
            'order' => (int) $section->lessons()->max('order') + 1,
        ]);

        return $this->back($section->course, 'Materi ditambahkan.');
    }

    public function updateLesson(Request $request, Lesson $lesson)
    {
        $lesson->update($this->lessonData($request, $lesson));

        return $this->back($lesson->course, 'Materi disimpan.');
    }

    public function destroyLesson(Lesson $lesson)
    {
        $course = $lesson->course;
        $lesson->delete();

        return $this->back($course, 'Materi dihapus.');
    }

    public function moveLesson(Lesson $lesson, string $direction)
    {
        $this->swap($lesson->section->lessons()->get(), $lesson, $direction);

        return $this->back($lesson->course);
    }

    // ---------- Test questions (shared by pre- and post-test) ----------

    public function updateSettings(Request $request, Course $course)
    {
        $course->update($request->validate([
            'post_test_pass_score' => 'required|integer|min:1|max:100',
            'essay_weight' => 'required|integer|min:0|max:100',
        ], [
            'essay_weight.*' => 'Bobot essay diisi angka 0 sampai 100.',
        ]));

        return $this->back($course, 'Pengaturan nilai post-test disimpan.', 'tes');
    }

    public function storeQuestion(Request $request, CourseSection $section, string $kind)
    {
        $this->ensureNobodyIsTaking($section, $kind);
        DB::transaction(function () use ($request, $section, $kind) {
            $question = $section->questions()->create($this->questionData($request, $kind, $section->course) + [
                'course_id' => $section->course_id,
                'kind' => $kind,
                'order' => (int) $section->testQuestions($kind)->max('order') + 1,
            ]);
            $this->syncOptions($question, $request);
        });

        return $this->back($section->course, 'Soal ditambahkan.', 'tes');
    }

    public function updateQuestion(Request $request, CourseQuestion $question)
    {
        $move = $request->filled('section_id') && (int) $request->input('section_id') !== $question->section_id
            ? $question->course->sections()->where('is_profiling', false)->findOrFail((int) $request->input('section_id'))
            : null;
        // Answers already given are tied to the part they were asked in.
        if ($move && QuizAttempt::where('course_id', $question->course_id)->whereIn('section_id', [$question->section_id, $move->id])->exists()) {
            throw ValidationException::withMessages(['section_id' => 'Sudah ada peserta yang mengerjakan bagian ini, jadi soalnya tidak bisa dipindah lagi.']);
        }

        DB::transaction(function () use ($request, $question, $move) {
            $question->update($this->questionData($request, $question->kind, $question->course) + ($move ? [
                'section_id' => $move->id,
                'order' => (int) $move->questions()->where('kind', $question->kind)->max('order') + 1,
            ] : []));
            $this->syncOptions($question, $request);
        });

        return $this->back($question->course, $move ? "Soal disimpan dan dipindah ke {$move->title}." : 'Soal disimpan.', 'tes');
    }

    /**
     * Fills an empty pre-test or post-test from a Word file in the RayAcademy test template (see QuestionImport).
     * Only into an empty test, so a second click can't duplicate questions.
     */
    public function importQuestions(Request $request, CourseSection $section, string $kind)
    {
        $request->validate(['file' => ['required', 'file', 'extensions:docx,xlsx,csv,pdf', 'max:10240']], [
            'file.required' => 'Pilih file soal dulu (Excel, Word, atau PDF).',
            'file.extensions' => 'File soal harus Excel (.xlsx/.csv), Word (.docx), atau PDF.',
            'file.max' => 'File soal paling besar 10 MB.',
        ]);

        if ($section->testQuestions($kind)->exists()) {
            throw ValidationException::withMessages(['file' => 'Bagian ini sudah punya soal. Hapus soal lama dulu kalau mau menggantinya dengan file ini.']);
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        try {
            $questions = match ($extension) {
                'xlsx', 'csv' => QuestionImport::fromSheet(Spreadsheet::grid($file->getRealPath(), $extension), $kind),
                'pdf' => QuestionImport::parse(QuestionImport::pdfParagraphs((new PdfParser)->parseFile($file->getRealPath())->getText()), $kind),
                default => QuestionImport::parse((new WordDocument($file->getRealPath()))->paragraphs(), $kind),
            };
        } catch (InvalidArgumentException|RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        } catch (\Throwable $e) {
            // A broken or scanned PDF throws library errors; the admin only needs to know what to do next.
            report($e);
            throw ValidationException::withMessages(['file' => 'File ini tidak bisa dibaca. Kalau PDF hasil scan atau foto, ketik ulang di template Excel atau Word.']);
        }

        if (! $section->course->is_assessment && collect($questions)->contains('type', 'scale')) {
            throw ValidationException::withMessages(['file' => 'Soal skala (kolom Skor) hanya untuk assessment. Di kelas, pakai kolom Kunci.']);
        }

        if ($section->course->is_assessment) {
            foreach ($questions as $i => $q) {
                if (($q['type'] ?? null) === 'multiple' && count($q['options']) > QuizAttempt::ASSESSMENT_MULTIPLE_PICKS
                    && collect($q['options'])->where('is_correct', true)->count() !== QuizAttempt::ASSESSMENT_MULTIPLE_PICKS) {
                    throw ValidationException::withMessages(['file' => 'Soal no. '.($i + 1).': Multiple Choice assessment harus punya tepat '.QuizAttempt::ASSESSMENT_MULTIPLE_PICKS.' kunci, karena peserta wajib memilih '.QuizAttempt::ASSESSMENT_MULTIPLE_PICKS.' jawaban.']);
                }
            }
        }

        // One transaction: a file refused below (an unknown competency) leaves no framework or questions behind.
        $installed = DB::transaction(function () use ($questions, $section, $kind) {
            // A file using the blueprint codes D01 to D12 brings the Human Framework with it, so the admin needn't set it up first.
            $installed = 0;
            $codes = collect($questions)->pluck('dimension')->filter()->map(fn ($d) => strtoupper(trim($d)));
            if ($section->course->is_assessment && $codes->contains(fn ($c) => preg_match('/^D(0[1-9]|1[0-2])\b/', $c))) {
                $installed = AssessmentDimension::installFramework($section->course);
            }

            // "D08" or "Problem Solving" finds the competency whose name starts with or equals it.
            $dimensions = $section->course->dimensions()->get(['id', 'name']);
            $unknown = [];
            foreach ($questions as $i => $q) {
                $wanted = strtolower(trim((string) ($q['dimension'] ?? '')));
                $questions[$i]['dimension_id'] = $wanted === '' ? null : $dimensions->first(fn ($d) => strtolower($d->name) === $wanted || str_starts_with(strtolower($d->name), $wanted.' '))?->id;
                if ($wanted !== '' && ! $questions[$i]['dimension_id']) {
                    $unknown[] = $q['dimension'];
                }
            }
            if ($unknown) {
                throw ValidationException::withMessages(['file' => 'Dimensi '.implode(', ', array_unique($unknown)).' tidak dikenal. Pakai kode D01 sampai D12, atau kosongkan kolom Dimensi.']);
            }

            foreach ($questions as $i => $q) {
                $question = $section->questions()->create([
                    'course_id' => $section->course_id, 'kind' => $kind, 'type' => $q['type'], 'question' => $q['question'],
                    'answer_key' => $q['answer_key'] ?? null, 'rubric' => $q['rubric'] ?? null, 'order' => $i + 1,
                    'dimension_id' => $q['dimension_id'], 'duration_seconds' => $q['duration_seconds'] ?? null,
                ]);
                $question->options()->createMany($q['options'] ?? []);
            }

            return $installed;
        });

        $count = collect($questions)->countBy('type');
        $parts = collect(['single' => 'pilihan tunggal', 'multiple' => 'pilih beberapa', 'scale' => 'skala skor', 'essay' => 'essay'])
            ->filter(fn ($label, $type) => $count->has($type))->map(fn ($label, $type) => $count[$type].' '.$label)->implode(', ');

        return $this->back($section->course, count($questions)." soal diimpor ({$parts}).".($installed ? " {$installed} kompetensi Human Framework (D01 sampai D12) ikut dipasang otomatis." : '').' Cek lagi kunci jawabannya sebelum peserta mengerjakan.', 'tes');
    }

    /**
     * Copies a module's pre-test into its empty post-test (or back), so the post-test can start from the same
     * questions and be edited. Essays stay out of a pre-test.
     */
    public function copyQuestions(CourseSection $section, string $from)
    {
        $to = $from === 'pre' ? 'post' : 'pre';
        $label = fn ($kind) => $kind === 'pre' ? 'pre-test' : 'post-test';
        if ($section->testQuestions($to)->exists()) {
            throw ValidationException::withMessages(['copy' => ucfirst($label($to)).' modul ini sudah punya soal. Hapus semua soalnya dulu kalau mau menyalin ulang.']);
        }

        $questions = $section->testQuestions($from)->with('options')->get()
            ->when($to === 'pre', fn ($qs) => $qs->whereIn('type', CourseQuestion::PRE_TYPES));
        DB::transaction(function () use ($questions, $section, $to) {
            foreach ($questions->values() as $i => $q) {
                $copy = $section->questions()->create($q->only(['course_id', 'type', 'question', 'answer_key', 'rubric', 'duration_seconds']) + ['kind' => $to, 'order' => $i + 1]);
                $copy->options()->createMany($q->options->map->only(['text', 'is_correct'])->all());
            }
        });

        return $this->back($section->course, $questions->count().' soal disalin dari '.$label($from).' ke '.$label($to).'. Ubah soal yang perlu dibedakan.', 'tes');
    }

    /** Empties a module's pre-test or post-test, e.g. before importing a new Word file. */
    public function destroyAllQuestions(CourseSection $section, string $kind)
    {
        $this->ensureNobodyIsTaking($section, $kind);
        $count = $section->testQuestions($kind)->count();
        $section->testQuestions($kind)->get()->each->delete();

        return $this->back($section->course, "{$count} soal dihapus.", 'tes');
    }

    public function destroyQuestion(CourseQuestion $question)
    {
        $this->ensureNobodyIsTaking($question->section, $question->kind);
        $course = $question->course;
        $question->delete();

        return $this->back($course, 'Soal dihapus.', 'tes');
    }

    public function moveQuestion(CourseQuestion $question, string $direction)
    {
        $this->ensureNobodyIsTaking($question->section, $question->kind);
        $this->swap($question->section->testQuestions($question->kind)->get(), $question, $direction);

        return $this->back($question->course, null, 'tes');
    }

    // ---------- Realtime monitoring ----------

    /** Monitor page: who registered / started / is working / finished the test. */
    public function monitoring(Course $course)
    {
        return view('admin.curriculum.monitoring', compact('course'));
    }

    /** JSON list for realtime polling (server-safe, lightweight). */
    public function monitoringData(Course $course)
    {
        $rows = $this->monitoringRows($course);

        return response()->json([
            'course' => ['id' => $course->id, 'title' => $course->title, 'slug' => $course->slug],
            'generated_at' => now()->toIso8601String(),
            'counts' => [
                'total' => $rows->count(),
                'registered' => $rows->where('registered', true)->count(),
                'started' => $rows->where('status', 'started')->count(),
                'in_progress' => $rows->where('status', 'in_progress')->count(),
                'finished' => $rows->where('status', 'finished')->count(),
            ],
            'users' => $rows,
        ]);
    }

    /** One user's detail: which part, finished / not finished / just started. */
    public function monitoringDetail(Course $course, User $user)
    {
        return view('admin.curriculum.monitoring-detail', compact('course', 'user'));
    }

    /** JSON detail for realtime polling. */
    public function monitoringDetailData(Course $course, User $user)
    {
        return response()->json($this->monitoringUserDetail($course, $user));
    }

    /** @return \Illuminate\Support\Collection<int, array<string,mixed>> */
    private function monitoringRows(Course $course): \Illuminate\Support\Collection
    {
        $attempts = QuizAttempt::where('course_id', $course->id)->with(['user', 'section'])->get();
        $enrolled = $course->enrollments()->pluck('user_id');

        $userIds = $attempts->pluck('user_id')->merge($enrolled)->unique()->values();
        $users = User::whereIn('id', $userIds)->get()->keyBy('id');

        $byUser = $attempts->groupBy('user_id');
        // Learners on the same test share one question list, loaded once per poll.
        $questionSets = [];

        return $userIds->map(function ($uid) use ($byUser, $users, $enrolled, $course, &$questionSets) {
            $user = $users->get($uid);
            $userAttempts = $byUser->get($uid, collect())->values();
            $inProgress = $userAttempts->where('status', 'in_progress')->sortByDesc('updated_at')->values();
            $finished = $userAttempts->where('status', '!=', 'in_progress')->values();
            $current = $inProgress->first();

            $currentSection = null;
            $currentQuestionIndex = null;
            $currentQuestionTotal = null;
            $currentQuestion = null;
            if ($current) {
                $currentSection = $current->section?->title;
                $questions = $questionSets[$current->section_id.'-'.$current->kind] ??= $current->questions();
                $currentQuestionTotal = $questions->count();
                $currentQuestionIndex = min($current->current_index + 1, max(1, $currentQuestionTotal));
                $q = $questions->get($current->current_index);
                $currentQuestion = $q ? \Illuminate\Support\Str::limit($q->question, 120) : null;
            }

            if ($inProgress->isNotEmpty()) {
                $fresh = $current && $current->current_index === 0 && empty((array) $current->answers);
                $status = $fresh ? 'started' : 'in_progress';
            } elseif ($finished->isNotEmpty()) {
                $status = 'finished';
            } elseif ($enrolled->contains($uid)) {
                $status = 'registered';
            } else {
                $status = 'registered';
            }

            $lastActive = $userAttempts->max('updated_at');

            return [
                'id' => (int) $uid,
                'name' => $user?->name ?? 'Pengguna dihapus',
                'email' => $user?->email,
                'username' => $user?->username,
                'initials' => strtoupper(substr($user?->name ?? '?', 0, 1)),
                'intern' => $user ? $user->internship_position !== null : false,
                'registered' => $enrolled->contains($uid),
                'status' => $status,
                'attempts' => $userAttempts->count(),
                'in_progress_attempts' => $inProgress->count(),
                'finished_attempts' => $finished->count(),
                'current_section' => $currentSection,
                'current_kind' => $current?->kind,
                'current_question_index' => $currentQuestionIndex,
                'current_question_total' => $currentQuestionTotal,
                'current_question' => $currentQuestion,
                'last_active' => $lastActive?->toIso8601String(),
                'detail_url' => route('admin.curriculum.monitoring.detail', [$course, $uid]),
            ];
        })->sortByDesc(fn ($r) => [$r['status'] === 'in_progress' ? 2 : ($r['status'] === 'started' ? 1 : 0), $r['last_active'] ?? ''])->values();
    }

    /** @return array<string,mixed> */
    private function monitoringUserDetail(Course $course, User $user): array
    {
        $attempts = QuizAttempt::where('course_id', $course->id)->where('user_id', $user->id)
            ->with('section')->orderByDesc('id')->get();
        $sections = $course->sections()->with('questions')->orderBy('order')->orderBy('id')->get();

        $inProgress = $attempts->where('status', 'in_progress')->sortByDesc('updated_at')->values();
        $current = $inProgress->first();

        $currentDetail = null;
        if ($current) {
            $section = $current->section ?? $sections->firstWhere('id', $current->section_id);
            $questions = $current->questions();
            $total = $questions->count();
            $idx = $current->current_index;
            $q = $questions->get($idx);
            $currentDetail = [
                'section' => $section?->title,
                'kind' => $current->kind,
                'question_index' => min($idx + 1, max(1, $total)),
                'question_total' => $total,
                'question' => $q?->question,
                'question_type' => $q?->type,
                'duration_seconds' => $q ? QuizAttempt::secondsFor($q) : null,
                'answered' => count((array) $current->answers),
                'question_started_at' => $current->question_started_at?->toIso8601String(),
                'status' => 'in_progress',
            ];
        }

        $attemptList = $attempts->map(function ($a) use ($sections) {
            $section = $a->section ?? $sections->firstWhere('id', $a->section_id);
            $total = $a->questions()->count();
            return [
                'id' => $a->id,
                'section' => $section?->title,
                'kind' => $a->kind,
                'status' => $a->status,
                'score' => $a->score,
                'passed' => (bool) $a->passed,
                'current_index' => $a->current_index,
                'question_total' => $total,
                'answered' => count((array) $a->answers),
                'started_at' => $a->created_at?->toIso8601String(),
                'updated_at' => $a->updated_at?->toIso8601String(),
                'finished' => $a->status !== 'in_progress',
            ];
        })->values();

        // status ringkas
        if ($inProgress->isNotEmpty()) {
            $status = ($current && $current->current_index === 0 && empty((array) $current->answers)) ? 'started' : 'in_progress';
        } elseif ($attempts->where('status', '!=', 'in_progress')->isNotEmpty()) {
            $status = 'finished';
        } else {
            $status = 'registered';
        }

        return [
            'generated_at' => now()->toIso8601String(),
            'course' => ['id' => $course->id, 'title' => $course->title, 'slug' => $course->slug],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'initials' => strtoupper(substr($user->name ?? '?', 0, 1)),
                'intern' => $user->internship_position !== null,
                'registered' => $course->enrollments()->where('user_id', $user->id)->exists(),
            ],
            'status' => $status,
            'current' => $currentDetail,
            'attempts' => $attemptList,
            'sections' => $sections->map(fn ($s) => ['id' => $s->id, 'title' => $s->title, 'order' => $s->order])->values(),
        ];
    }

    // ---------- Helpers ----------

    private function lessonData(Request $request, ?Lesson $lesson = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'type' => ['required', Rule::in(['video', 'text', 'pdf'])],
            'youtube_video_id' => 'required_if:type,video|nullable|string|max:255',
            // Text comes from the editor or from an uploaded Word file; an edit with neither keeps the current text.
            'content' => [Rule::requiredIf($request->input('type') === 'text' && ! $request->hasFile('docx') && ! $lesson?->content), 'nullable', 'string'],
            'docx' => ['nullable', 'file', 'extensions:docx', 'max:10240'],
            // A PDF lesson that already has a file may be saved without uploading it again.
            'pdf' => [Rule::requiredIf($request->input('type') === 'pdf' && ! $lesson?->pdf_path), 'nullable', 'file', 'mimes:pdf', 'max:51200'],
            'duration' => 'nullable|integer|min:0|max:1000',
        ], [
            'youtube_video_id.required_if' => 'Link video YouTube wajib diisi untuk materi video.',
            'content.required' => 'Isi materi wajib diisi, atau upload file Word, untuk materi tulisan.',
            'docx.extensions' => 'File materi harus berformat Word (.docx).',
            'docx.max' => 'Ukuran file Word maksimal 10 MB.',
            'pdf.required' => 'Pilih file PDF untuk materi PDF.',
            'pdf.mimes' => 'File harus berformat PDF.',
            'pdf.max' => 'Ukuran PDF maksimal 50 MB.',
        ]);
        unset($data['pdf'], $data['docx']);

        $data['youtube_video_id'] = $data['type'] === 'video' ? $data['youtube_video_id'] : null;
        $data['content'] = $data['type'] === 'text'
            ? ($request->hasFile('docx') ? $this->wordHtml($request) : (($data['content'] ?? null) ?: $lesson?->content))
            : null;

        // Private disk: the file is only streamed through the lesson page to learners allowed to open it.
        $oldPdf = $lesson?->pdf_path;
        $data['pdf_path'] = $data['type'] === 'pdf'
            ? ($request->hasFile('pdf') ? $request->file('pdf')->store('lesson-pdfs', 'local') : $oldPdf)
            : null;

        if ($oldPdf && $oldPdf !== $data['pdf_path']) {
            Storage::disk('local')->delete($oldPdf);
        }

        return $data;
    }

    private function wordHtml(Request $request): string
    {
        try {
            return (new WordDocument($request->file('docx')->getRealPath()))->toHtml();
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['docx' => $e->getMessage()]);
        }
    }

    private function questionData(Request $request, string $kind, Course $course): array
    {
        // Pre-tests only measure the starting point, so essays belong to post-tests only. Skala sikap is for assessments.
        $types = $kind === 'pre' ? CourseQuestion::PRE_TYPES : array_keys(CourseQuestion::TYPES);
        if (! $course->is_assessment) {
            $types = array_diff($types, ['scale']);
        }

        $data = $request->validate([
            'type' => ['required', Rule::in($types)],
            'question' => 'required|string|max:5000',
            'answer_key' => 'exclude_unless:type,essay|required|string|max:5000',
            'duration_seconds' => 'nullable|integer|min:5|max:600',
            'rubric' => 'exclude_unless:type,essay|nullable|array|max:10',
            'rubric.*.name' => 'exclude_unless:type,essay|required|string|max:100',
            'rubric.*.weight' => 'exclude_unless:type,essay|required|integer|min:1|max:100',
            'rubric.*.description' => 'exclude_unless:type,essay|nullable|string|max:500',
            'options' => 'exclude_if:type,essay|exclude_if:type,true_false|required|array|min:2',
            'options.*.text' => 'exclude_if:type,essay|exclude_if:type,true_false|required|string|max:500',
            'options.*.score' => 'exclude_unless:type,scale|required|integer|min:-100|max:100',
            'correct' => 'exclude_if:type,essay|exclude_if:type,scale|required|array|min:1',
            'dimension_id' => ['nullable', Rule::exists('assessment_dimensions', 'id')->where('course_id', $course->id)],
        ], [
            'options.*.score.required' => 'Isi skor untuk setiap pilihan jawaban.',
            'options.*.score.integer' => 'Skor pilihan harus berupa angka bulat.',
            'options.min' => 'Minimal 2 opsi jawaban.',
            'options.*.text.required' => 'Teks opsi jawaban tidak boleh kosong.',
            'correct.required' => 'Tandai minimal satu jawaban yang benar.',
            'type.in' => 'Pre-test hanya boleh berisi pilihan ganda dan benar/salah.',
            'answer_key.required' => 'Kunci jawaban essay wajib diisi. AI memakainya untuk menilai jawaban peserta.',
            'duration_seconds.integer' => 'Durasi harus berupa angka detik.',
            'duration_seconds.min' => 'Durasi minimal 5 detik.',
            'duration_seconds.max' => 'Durasi maksimal 600 detik (10 menit).',
            'rubric.*.name.required' => 'Isi nama setiap kriteria rubrik, atau hapus barisnya.',
            'rubric.*.weight.required' => 'Isi bobot setiap kriteria rubrik.',
            'rubric.*.weight.min' => 'Bobot kriteria rubrik minimal 1%.',
        ]);

        $rubric = array_values(array_map(fn ($c) => ['name' => $c['name'], 'weight' => (int) $c['weight'], 'description' => (string) ($c['description'] ?? '')], $data['rubric'] ?? []));
        if ($rubric && array_sum(array_column($rubric, 'weight')) !== 100) {
            throw \Illuminate\Validation\ValidationException::withMessages(['rubric' => 'Total bobot rubrik harus 100%.']);
        }

        $picks = QuizAttempt::ASSESSMENT_MULTIPLE_PICKS;
        if ($course->is_assessment && $data['type'] === 'multiple' && count($data['options']) > $picks && count($data['correct']) !== $picks) {
            throw \Illuminate\Validation\ValidationException::withMessages(['correct' => "Peserta wajib memilih {$picks} jawaban, jadi tandai tepat {$picks} jawaban benar."]);
        }

        if (in_array($data['type'], ['single', 'true_false']) && count($data['correct']) !== 1) {
            throw \Illuminate\Validation\ValidationException::withMessages(['correct' => 'Soal ini hanya boleh punya satu jawaban benar.']);
        }

        return [
            'type' => $data['type'],
            'question' => $data['question'],
            'answer_key' => $data['answer_key'] ?? null,
            'rubric' => $rubric ?: null,
            'dimension_id' => $data['dimension_id'] ?? null,
            'duration_seconds' => $data['duration_seconds'] ?? null,
        ];
    }

    /**
     * The test's questions can't be added, removed or reordered while someone is taking it: an attempt remembers its
     * place by position, so the learner would skip or repeat a question. Fixing a question's text stays possible.
     * An attempt untouched for 3 hours counts as abandoned.
     */
    private function ensureNobodyIsTaking(CourseSection $section, string $kind): void
    {
        $taking = QuizAttempt::where('section_id', $section->id)->where('kind', $kind)->where('status', 'in_progress')
            ->where('updated_at', '>', now()->subHours(3))->count();

        if ($taking) {
            throw ValidationException::withMessages(['question' => "Ada {$taking} peserta yang sedang mengerjakan tes ini. Tambah, hapus, atau pindahkan soal setelah mereka selesai. Memperbaiki isi soal tetap bisa."]);
        }
    }

    /**
     * Options are updated in place by position, so answers already given (stored as option ids) still point at the same
     * option and can be scored again, e.g. after an admin adds scores or competencies to an assessment that was taken.
     */
    private function syncOptions(CourseQuestion $question, Request $request): void
    {
        $correct = array_map('strval', (array) $request->input('correct', []));
        $options = match ($question->type) {
            'essay' => [],
            'true_false' => [['key' => 'true', 'text' => 'Benar'], ['key' => 'false', 'text' => 'Salah']],
            default => collect($request->input('options', []))->values()->map(fn ($o, $i) => ['key' => (string) $i, 'text' => $o['text'], 'score' => $o['score'] ?? null])->all(),
        };

        $existing = $question->options()->get()->values();
        foreach ($options as $i => $option) {
            $row = [
                'text' => $option['text'],
                'is_correct' => $question->type !== 'scale' && in_array($option['key'], $correct, true),
                'score' => $question->type === 'scale' ? (int) $option['score'] : null,
            ];
            $existing->has($i) ? $existing[$i]->update($row) : $question->options()->create($row);
        }
        $question->options()->whereKey($existing->slice(count($options))->modelKeys())->delete();
    }

    private function swap($items, $item, string $direction): void
    {
        $items = $items->values();
        $index = $items->search(fn ($i) => $i->id === $item->id);
        $other = $items->get($direction === 'up' ? $index - 1 : $index + 1);

        if (! $other) {
            return;
        }

        // Renumber everything first so equal/legacy order values can't make a swap a no-op.
        $items->each(fn ($i, $n) => $i->update(['order' => $n + 1]));
        [$a, $b] = [$item->fresh()->order, $other->fresh()->order];
        $item->update(['order' => $b]);
        $other->update(['order' => $a]);
    }

    private function back(Course $course, ?string $message = null, ?string $tab = null)
    {
        $redirect = redirect()->to(route('admin.curriculum.show', $course).($tab ? '?tab='.$tab : ''));

        return $message ? $redirect->with('success', $message) : $redirect;
    }
}
