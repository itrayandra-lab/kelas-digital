<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseQuestion;
use App\Models\Employee;
use App\Models\Enrollment;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\AssessmentResults;
use App\Support\CourseProgress;
use App\Support\Csv;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create(['username' => 'adminray'])->assignRole('admin');
    }

    /** Enrolls the user and takes one part the way the exam page does: start, then one answer per question. */
    private function take(User $user, Course $course, $section, array $answers)
    {
        $this->actingAs($user);
        $this->post(route('assessment.join.submit'), ['kode' => $course->fresh()->access_code]);
        $this->postJson(route('assessment.start', [$course->slug, $section]));
        $response = null;
        foreach ($answers as $i => $answer) {
            $response = $this->postJson(route('assessment.answer', [$course->slug, $section]), ['index' => $i, 'answer' => $answer]);
        }

        return $response;
    }

    public function test_admin_builds_an_assessment_and_participants_are_ranked_by_competency(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.assessments.store'), ['title' => 'Assessment Magang Batch 2', 'description' => 'Tes seleksi magang.', 'parts' => [['title' => 'Bagian 1']]])
            ->assertSessionHasNoErrors();
        $course = Course::where('title', 'Assessment Magang Batch 2')->firstOrFail();
        $course->update(['assessment_start_datetime' => now()->subDay()]); // no date yet means participants don't see it
        $this->assertTrue($course->is_assessment);

        $this->post(route('admin.assessments.dimensions.store', $course), ['name' => 'Sosial', 'low_label' => 'Introvert', 'high_label' => 'Ekstrovert']);
        $this->post(route('admin.assessments.dimensions.store', $course), ['name' => 'Logika']);
        [$social, $logic] = $course->dimensions()->get()->all();
        // New competencies start at 0%; the weight table sets them all at once.
        $this->put(route('admin.assessments.weights', $course), ['weights' => [$social->id => 40, $logic->id => 60]])->assertSessionHasNoErrors();
        [$social, $logic] = $course->dimensions()->get()->all();

        $section = $course->sections()->sole();
        $this->post(route('admin.questions.store', [$section, 'post']), ['type' => 'scale', 'question' => 'Di acara kantor, kamu lebih suka...',
            'dimension_id' => $social->id, 'options' => [['text' => 'Menyendiri', 'score' => 1], ['text' => 'Ngobrol sebentar', 'score' => 2], ['text' => 'Memulai obrolan', 'score' => 3]]])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.questions.store', [$section, 'post']), ['type' => 'single', 'question' => '2, 4, 8, ?',
            'dimension_id' => $logic->id, 'options' => [['text' => '16'], ['text' => '12']], 'correct' => ['0']])->assertSessionHasNoErrors();
        [$scale, $choice] = $section->testQuestions('post')->with('options')->get()->all();
        $this->get(route('admin.curriculum.show', $course))->assertOk()->assertSee('aria-label="Langkah assessment"', false)->assertDontSee('Nilai lulus post-test');

        // A class can't have "skala sikap" questions.
        $class = Course::create(['title' => 'Kelas Biasa', 'description' => 'd', 'instructor' => 'x', 'price' => 0, 'course_type' => 'free',
            'course_category_id' => CourseCategory::firstOrFail()->id, 'trailer_video_id' => '', 'level' => 'Beginner']);
        $classSection = $class->sections()->create(['title' => 'Modul 1', 'order' => 1]);
        $this->post(route('admin.questions.store', [$classSection, 'post']), ['type' => 'scale', 'question' => 'x',
            'options' => [['text' => 'a', 'score' => 1], ['text' => 'b', 'score' => 2]]])->assertSessionHasErrors('type');

        $outgoing = User::factory()->create(['name' => 'Rina Ekstrovert', 'username' => 'u2']);
        $quiet = User::factory()->create(['name' => 'Budi Pendiam', 'phone' => '0812-1111-2222', 'internship_position' => 'marketing', 'company_code' => 'LCA', 'username' => 'u3']);
        $twin = User::factory()->create(['name' => 'Budi P', 'phone' => '+62 812 1111 2222', 'username' => 'u4']);
        $this->take($outgoing, $course, $section, [$scale->options[2]->id, $choice->options[0]->id]);
        $this->take($quiet, $course, $section, [$scale->options[0]->id, $choice->options[1]->id]);
        // The same person again under a second account, to retake the test.
        $this->take($twin, $course, $section, [$scale->options[1]->id, $choice->options[0]->id]);

        // A part is handed in once: starting it again adds no attempt.
        $this->actingAs($outgoing)->postJson(route('assessment.start', [$course->slug, $section]))->assertJson(['status' => 'done']);
        $this->assertSame(1, QuizAttempt::where('user_id', $outgoing->id)->count());

        // Outside its hours nobody can start it.
        $course->update(['assessment_end_datetime' => now()->subHour()]);
        $late = User::factory()->create(['username' => 'late1']);
        $this->take($late, $course, $section, [$scale->options[1]->id, $choice->options[0]->id]);
        $this->assertSame(0, QuizAttempt::where('user_id', $late->id)->count());

        $this->actingAs($admin)->get(route('admin.assessments.results', $course))->assertOk()
            ->assertSeeInOrder(['Rina Ekstrovert', '100%', 'Ekstrovert', '100%', '100',
                'Budi P', 'Kemungkinan akun ganda', '50%', '100%', '80',
                'Budi Pendiam', 'Kemungkinan akun ganda', '0%', 'Introvert', '0%', '0'], false);
        $csv = $this->get(route('admin.assessments.results.export', $course))->assertOk()->streamedContent();
        $this->assertStringContainsString('Sosial (%)', $csv);
        $this->assertStringContainsString('Kemungkinan akun ganda', $csv);

        // Scores changed after the test still count for answers already given: options keep their ids.
        $this->put(route('admin.questions.update', $scale), ['type' => 'scale', 'question' => $scale->question, 'dimension_id' => $social->id,
            'options' => [['text' => 'Menyendiri', 'score' => 3], ['text' => 'Ngobrol sebentar', 'score' => 2], ['text' => 'Memulai obrolan', 'score' => 1]]]);
        $this->assertSame($scale->options->pluck('id')->all(), $scale->fresh()->options->pluck('id')->all());
        $rows = AssessmentResults::for($course->fresh());
        // Rina now scores 0 on Sosial (final 60) and drops below the twin account (80); Budi Pendiam scores 100 (final 40).
        $this->assertSame([['Budi P', 50.0, 80.0], ['Rina Ekstrovert', 0.0, 60.0], ['Budi Pendiam', 100.0, 40.0]],
            $rows->map(fn ($row) => [$row['user']->name, $row['scores'][$social->id], $row['final']])->all());

        // Assessments stay out of the catalog and Kelola Kelas; pakar and mentor can't open them.
        $this->get(route('course.index'))->assertDontSee('Assessment Magang Batch 2');
        $this->get(route('admin.courses.index'))->assertDontSee('Assessment Magang Batch 2');
        $this->get(route('course.show', $course->slug))->assertOk()->assertSee('noindex', false)
            ->assertSee('Pilihan sikap, tidak ada jawaban yang salah')->assertDontSee('Candidate Portal');
        $this->actingAs($outgoing)->get(route('course.intro', $course->slug))->assertOk()
            ->assertSee('Jawab 2 soal')->assertDontSee('45 soal')->assertDontSee('Candidate Portal');
        $this->actingAs($admin);
        $pakar = User::factory()->create(['username' => 'u5'])->assignRole('pakar');
        $this->actingAs($pakar)->get(route('admin.assessments.index'))->assertForbidden();
        $this->get(route('admin.curriculum.show', $course))->assertForbidden();

        // An assessment that was taken can be deleted, but only softly: the participants' answers stay.
        $answers = QuizAttempt::where('course_id', $course->id)->count();
        $this->actingAs($admin)->delete(route('admin.assessments.destroy', $course))->assertSessionHas('success');
        $this->assertSoftDeleted($course);
        $this->assertSame($answers, QuizAttempt::where('course_id', $course->id)->count());
        $this->assertFalse(Course::assessments()->whereKey($course->id)->exists());
    }

    public function test_an_assessment_with_an_access_code_only_takes_people_who_have_it(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.assessments.store'), ['title' => 'Tes Internal', 'description' => 'd', 'access_code' => 'tes internal', 'parts' => [['title' => 'Bagian 1']]])
            ->assertSessionHasErrors('access_code');
        // A short code is easy to guess.
        $this->post(route('admin.assessments.store'), ['title' => 'Tes Internal', 'description' => 'd', 'access_code' => 'TES1', 'parts' => [['title' => 'Bagian 1']]])
            ->assertSessionHasErrors(['access_code' => 'Kode akses minimal 6 karakter supaya tidak mudah ditebak. Kosongkan untuk dibuatkan otomatis.']);
        $this->post(route('admin.assessments.store'), ['title' => 'Tes Internal', 'description' => 'd', 'access_code' => 'raya-2026', 'parts' => [['title' => 'Bagian 1']]])->assertSessionHasNoErrors();
        $exam = Course::where('title', 'Tes Internal')->firstOrFail();
        $exam->update(['assessment_start_datetime' => now()->subDay()]);
        $this->assertSame('RAYA-2026', $exam->access_code);
        $this->get(route('admin.assessments.index'))->assertSee(route('assessment.join', ['kode' => 'RAYA-2026']), false);
        // No two assessments share a code, and one left empty gets its own.
        $this->post(route('admin.assessments.store'), ['title' => 'Tes Lain', 'description' => 'd', 'access_code' => 'RAYA-2026', 'parts' => [['title' => 'Bagian 1']]])->assertSessionHasErrors('access_code');
        $this->post(route('admin.assessments.store'), ['title' => 'Tes Lain', 'description' => 'd', 'parts' => [['title' => 'Bagian 1']]])->assertSessionHasNoErrors();
        $this->assertMatchesRegularExpression('/^RAYA-[A-Z2-9]{5}$/', Course::where('title', 'Tes Lain')->value('access_code'));
        $joined = fn (User $user) => $user->enrollments()->where('course_id', $exam->id)->exists();

        // The class-style page and the room both send an outsider to the code page; a wrong code lets nobody in.
        $outsider = User::factory()->create(['username' => 'luar1']);
        $this->actingAs($outsider)->get(route('course.show', $exam->slug))->assertRedirect(route('assessment.join'));
        $this->get(route('assessment.room', $exam->slug))->assertRedirect(route('assessment.join'));
        $this->get(route('assessment.join'))->assertOk()->assertSee('Masukkan kode akses');
        $this->post(route('assessment.join.submit'), ['kode' => 'SALAH'])->assertSessionHasErrors('kode');
        $this->assertFalse($joined($outsider));

        // Typed by hand (case and spaces don't matter), it opens the room.
        $this->post(route('assessment.join.submit'), ['kode' => ' raya-2026 '])->assertRedirect(route('assessment.room', $exam->slug));
        $this->assertTrue($joined($outsider));
        $this->get(route('course.show', $exam->slug))->assertRedirect(route('assessment.room', $exam->slug));

        // The invite link keeps the code through sign-in: one press after logging in and they're in.
        $invited = User::factory()->create(['username' => 'undangan1']);
        auth()->logout();
        $this->get(route('assessment.join', ['kode' => 'RAYA-2026']))->assertOk()->assertSee('Tes Internal');
        $this->post(route('assessment.join.submit'), ['kode' => 'RAYA-2026'])->assertRedirect(route('login'));
        $this->actingAs($invited)->get(route('assessment.join'))->assertOk()->assertSee('Masuk ke ruang assessment');
        $this->post(route('assessment.join.submit'), ['kode' => 'RAYA-2026'])->assertRedirect(route('assessment.room', $exam->slug));
        $this->assertTrue($joined($invited));
        // An employee assessment turns away people who aren't on the HR list, and a closed one takes nobody new.
        $exam->update(['for_employees' => true]);
        $this->actingAs(User::factory()->create(['username' => 'luar2']))->post(route('assessment.join.submit'), ['kode' => 'RAYA-2026'])
            ->assertSessionHasErrors(['kode' => 'Assessment ini khusus karyawan RayCorp. Masuk lewat halaman karyawan dengan akun Raycorp Anda.']);
        // The old class enroll button can't be used to slip past that check.
        $outsider = User::factory()->create(['username' => 'luar3']);
        $this->actingAs($outsider)->post(route('course.enroll', $exam->slug), ['kode' => 'RAYA-2026'])
            ->assertRedirect(route('assessment.join', ['kode' => 'RAYA-2026']));
        $this->assertFalse($joined($outsider));
        $exam->update(['for_employees' => false, 'assessment_end_datetime' => now()->subDay()]);
        $this->post(route('assessment.join.submit'), ['kode' => 'RAYA-2026'])->assertSessionHasErrors(['kode' => 'Assessment ini sudah ditutup.']);
    }

    public function test_csv_downloads_show_formula_like_text_as_text(): void
    {
        $this->assertSame("'=HYPERLINK(\"http://x\";\"Klik\")", Csv::cell('=HYPERLINK("http://x";"Klik")'));
        $this->assertSame("'@SUM(A1)", Csv::cell('@SUM(A1)'));
        $this->assertSame('+62 812-1111-2222', Csv::cell('+62 812-1111-2222'));
        $this->assertSame('Budi', Csv::cell('Budi'));
        $this->assertSame(-12.5, Csv::cell(-12.5));
    }

    public function test_skipping_a_part_does_not_lift_the_final_score(): void
    {
        $course = Course::create(['title' => 'Dua Bagian', 'description' => 'd', 'instructor' => 'x', 'price' => 0, 'course_type' => 'free',
            'trailer_video_id' => '', 'level' => 'Beginner', 'is_assessment' => true]);
        $picks = [];
        foreach (['Logika', 'Masalah'] as $i => $name) {
            $dimension = $course->dimensions()->create(['name' => $name, 'weight' => 50, 'order' => $i]);
            $section = $course->sections()->create(['title' => "Bagian $i", 'order' => $i]);
            $question = $section->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'single', 'question' => 'q', 'dimension_id' => $dimension->id]);
            $picks[] = [$section, $question, $question->options()->create(['text' => 'benar', 'is_correct' => true])];
        }
        $hand = fn (User $u, $part) => QuizAttempt::create(['user_id' => $u->id, 'course_id' => $course->id, 'section_id' => $part[0]->id, 'kind' => 'post',
            'status' => 'graded', 'score' => 100, 'passed' => true, 'current_index' => 1, 'question_started_at' => now(), 'answers' => [$part[1]->id => $part[2]->id]]);

        $skipper = User::factory()->create(['username' => 'lewat']);
        $hand($skipper, $picks[0]);
        $both = User::factory()->create(['username' => 'lengkap']);
        $hand($both, $picks[0]);
        $hand($both, $picks[1]);

        $rows = AssessmentResults::for($course->fresh())->keyBy(fn ($row) => $row['user']->username);
        $this->assertEquals(100, $rows['lengkap']['final']);
        $this->assertEquals(50, $rows['lewat']['final']);
        $this->assertSame(1, $rows['lengkap']['rank']);
    }

    /** A part still running at closing time (the participant never came back) is handed in when the admin opens the results. */
    public function test_a_part_left_running_past_closing_is_scored_when_results_open(): void
    {
        $admin = $this->admin();
        $course = Course::create(['title' => 'Macet', 'description' => 'd', 'instructor' => 'x', 'price' => 0, 'course_type' => 'free',
            'trailer_video_id' => '', 'level' => 'Beginner', 'is_assessment' => true]);
        $section = $course->sections()->create(['title' => 'Part 1', 'order' => 1, 'opens_at' => now()->subHours(3), 'closes_at' => now()->subHour()]);
        $questions = collect([1, 2])->map(function ($n) use ($course, $section) {
            $q = $section->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'single', 'question' => "q$n", 'order' => $n]);
            $q->options()->create(['text' => 'benar', 'is_correct' => true]);

            return $q->load('options');
        });
        $user = User::factory()->create(['username' => 'macet']);
        $attempt = QuizAttempt::create(['user_id' => $user->id, 'course_id' => $course->id, 'section_id' => $section->id, 'kind' => 'post',
            'status' => 'in_progress', 'passed' => false, 'current_index' => 1, 'question_started_at' => now()->subHours(2),
            'answers' => [$questions[0]->id => $questions[0]->options->first()->id],
            'restarts' => 2, 'violation_log' => [['at' => '15:01', 'reason' => 'Pindah tab'], ['at' => '15:02', 'reason' => 'Pindah tab'], ['at' => '15:03', 'reason' => 'Pindah tab']]]);

        Employee::create(['code' => '40001', 'name' => 'MACET', 'company' => 'PT Contoh', 'division' => 'Produksi', 'user_id' => $user->id, 'claimed_at' => now()]);

        // Restarts and screen leaves show next to the name, so the admin knows whose score to look at; employees show their HR company.
        $this->actingAs($admin)->get(route('admin.assessments.results', $course))->assertOk()->assertSee('macet')
            ->assertSee('Diulang 2×')->assertSee('Keluar layar 3×')->assertSee('PT Contoh · Produksi');
        $csv = $this->get(route('admin.assessments.results.export', $course))->streamedContent();
        $this->assertStringContainsString('Diulang 2 kali, Keluar layar 3 kali', $csv);
        $this->assertStringContainsString('"PT Contoh";Produksi;', $csv);

        $this->assertSame('graded', $attempt->fresh()->status);
        $this->assertEquals(50, AssessmentResults::for($course->fresh())->first()['final']);
    }

    public function test_an_intern_in_a_normal_class_must_pass_its_post_test(): void
    {
        $course = Course::create(['title' => 'Marketing', 'description' => 'd', 'instructor' => 'x', 'price' => 0, 'course_type' => 'free',
            'course_category_id' => CourseCategory::firstOrFail()->id, 'trailer_video_id' => '', 'level' => 'Beginner']);
        $section = $course->sections()->create(['title' => 'Modul 1', 'order' => 1]);
        $section->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'essay', 'question' => 'q', 'answer_key' => 'k']);
        $intern = User::factory()->create(['internship_position' => 'marketing', 'username' => 'u6']);
        QuizAttempt::create(['user_id' => $intern->id, 'course_id' => $course->id, 'section_id' => $section->id, 'kind' => 'post',
            'status' => 'graded', 'score' => 20, 'passed' => false, 'current_index' => 1, 'question_started_at' => now(), 'answers' => []]);

        $this->assertFalse((new CourseProgress($course, $intern))->postTestPassed($section));
        $course->update(['is_assessment' => true]);
        $this->assertTrue((new CourseProgress($course->fresh(), $intern))->postTestPassed($section));
    }

    public function test_the_maganghub_test_moves_into_assessments_with_its_results(): void
    {
        $tool = CourseCategory::create(['name' => 'Recruitment Tool', 'description' => 'Program Penilaian dan Asesmen']);
        // As on the live site: a class in "Recruitment Tool", with participants who already took it.
        $course = Course::create(['title' => 'Assessment Program Maganghub Kemnaker', 'slug' => 'assessment-maganghub-kemnaker', 'description' => 'd',
            'instructor' => 'x', 'price' => 0, 'course_type' => 'free', 'course_category_id' => $tool->id, 'trailer_video_id' => '', 'level' => 'Beginner']);
        $section = $course->sections()->create(['title' => 'Modul 1', 'order' => 1]);
        $participant = User::factory()->create(['internship_position' => 'prodev', 'username' => 'u7']);
        Enrollment::create(['user_id' => $participant->id, 'course_id' => $course->id, 'status' => 'active', 'payment_status' => 'completed', 'enrolled_at' => now()]);
        $attempt = QuizAttempt::create(['user_id' => $participant->id, 'course_id' => $course->id, 'section_id' => $section->id, 'kind' => 'post',
            'status' => 'graded', 'score' => 80, 'passed' => true, 'current_index' => 1, 'question_started_at' => now(), 'answers' => []]);

        (require database_path('migrations/2026_12_10_000008_add_assessments.php'))->moveMagangHub();

        $course->refresh();
        $this->assertTrue($course->is_assessment);
        $this->assertNull($course->course_category_id);
        $this->assertModelMissing($tool);
        $this->assertModelExists($attempt);
        $this->assertSame(1, $course->enrollments()->count());
        $this->get(route('course.index'))->assertDontSee('Assessment Program Maganghub Kemnaker');
    }

    public function test_pillar_scores_pool_the_questions_of_each_pillars_competencies(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.assessments.store'), ['title' => 'Assessment Pilar', 'description' => 'd', 'parts' => [['title' => 'Bagian 1']]]);
        $course = Course::where('title', 'Assessment Pilar')->firstOrFail();
        $section = $course->sections()->sole();
        $empathy = $course->dimensions()->create(['name' => 'D01 Empati', 'pillar' => 'Good Human', 'weight' => 0, 'order' => 1]);
        $honesty = $course->dimensions()->create(['name' => 'D02 Jujur', 'pillar' => 'Good Human', 'weight' => 0, 'order' => 2]);
        $logic = $course->dimensions()->create(['name' => 'D04 Logika', 'pillar' => 'Smart Human', 'weight' => 0, 'order' => 3]);

        $answers = [];
        foreach ([[$empathy, true], [$honesty, false], [$honesty, true], [$logic, true]] as $i => [$dimension, $right]) {
            $question = CourseQuestion::create(['course_id' => $course->id, 'section_id' => $section->id, 'kind' => 'post', 'type' => 'single',
                'question' => 'Soal '.$i, 'order' => $i, 'dimension_id' => $dimension->id]);
            $good = $question->options()->create(['text' => 'benar', 'is_correct' => true, 'order' => 0]);
            $bad = $question->options()->create(['text' => 'salah', 'is_correct' => false, 'order' => 1]);
            $answers[$question->id] = $right ? $good->id : $bad->id;
        }
        $user = User::factory()->create(['name' => 'Sari Pilar', 'username' => 'sari']);
        QuizAttempt::create(['user_id' => $user->id, 'course_id' => $course->id, 'section_id' => $section->id, 'kind' => 'post',
            'status' => 'graded', 'answers' => $answers, 'question_started_at' => now(), 'passed' => false, 'score' => 0]);

        // Good Human: 2 of its 3 questions right, pooled over both competencies.
        $this->actingAs($admin)->get(route('admin.assessments.results', $course))->assertOk()
            ->assertSeeInOrder(['Rata-rata per pilar', 'Good Human', '66.7%', 'Smart Human', '100%'])
            ->assertSeeInOrder(['Pilar Good Human', 'Pilar Smart Human', 'D01 Empati', 'Sari Pilar', '66.7%', '100%', '100%', '50%', '100%']);
        $csv = $this->get(route('admin.assessments.results.export', $course))->streamedContent();
        $this->assertStringContainsString('"Pilar Good Human (%)";"Pilar Smart Human (%)";"D01 Empati (%)"', $csv);
        $this->assertStringContainsString(';66.7;100;100;50;100;', $csv);
    }

    public function test_an_unscored_part_never_counts_toward_the_score(): void
    {
        $course = Course::create(['title' => 'Tanpa Nilai', 'description' => 'd', 'instructor' => 'x', 'price' => 0, 'course_type' => 'free',
            'trailer_video_id' => '', 'level' => 'Beginner', 'is_assessment' => true]);
        $parts = [];
        foreach ([true, false] as $i => $scored) {
            $section = $course->sections()->create(['title' => "Bagian $i", 'order' => $i, 'is_scored' => $scored]);
            $question = $section->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'single', 'question' => 'q']);
            $parts[] = [$section, $question, $question->options()->create(['text' => 'benar', 'is_correct' => true]), $question->options()->create(['text' => 'salah', 'is_correct' => false])];
        }
        $user = User::factory()->create(['username' => 'peserta']);
        // Right in the scored part, wrong in the unscored one.
        foreach ([[$parts[0], 2], [$parts[1], 3]] as [$part, $pick]) {
            QuizAttempt::create(['user_id' => $user->id, 'course_id' => $course->id, 'section_id' => $part[0]->id, 'kind' => 'post', 'status' => 'graded', 'score' => 0,
                'passed' => false, 'current_index' => 1, 'question_started_at' => now(), 'answers' => [$part[1]->id => $part[$pick - 1]->id]]);
        }

        $this->assertEquals(100.0, AssessmentResults::for($course->fresh())->first()['final']);
    }

    public function test_admin_can_try_out_an_assessment_without_saving_anything(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'coba'])->assignRole('admin');
        $course = Course::create(['title' => 'Coba', 'description' => 'd', 'instructor' => 'x', 'price' => 0, 'course_type' => 'free',
            'trailer_video_id' => '', 'level' => 'Beginner', 'is_assessment' => true]);
        $section = $course->sections()->create(['title' => 'Bagian 1', 'order' => 1]);
        $q = $section->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'multiple', 'question' => 'Pilih tiga']);
        $right = collect(['a', 'b', 'c'])->map(fn ($t) => $q->options()->create(['text' => $t, 'is_correct' => true])->id);
        $wrong = $q->options()->create(['text' => 'd', 'is_correct' => false])->id;

        $this->actingAs($admin)->get(route('admin.assessments.preview', $course))->assertOk()->assertSee('Pilih tiga')->assertSee('Mode uji coba');
        $res = $this->postJson(route('admin.assessments.preview.score', $course), ['answers' => [$q->id => [$right[0], $right[1], $wrong]]])->assertOk();
        $this->assertEquals(0.5, $res->json((string) $q->id)['credit']); // 2 right = 0.5
        $this->assertSame(0, QuizAttempt::count());
    }

    /** Essays marked before 21 Dec counted an IE criterion as 0; the command recomputes them from the AI's stored criterion scores. */
    public function test_old_ie_essays_are_rescored_only_when_asked(): void
    {
        $course = Course::create([
            'title' => 'Assessment IE', 'slug' => 'assessment-ie', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0,
            'is_assessment' => true, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'level' => 'Beginner',
        ]);
        $section = $course->sections()->create(['title' => 'Part 5', 'order' => 1]);
        $essay = CourseQuestion::create(['course_id' => $course->id, 'section_id' => $section->id, 'kind' => 'post', 'type' => 'essay',
            'question' => 'Kasus', 'answer_key' => 'Model', 'order' => 1,
            'rubric' => [['name' => 'Analisis', 'weight' => 60, 'description' => ''], ['name' => 'Solusi', 'weight' => 40, 'description' => '']]]);
        $old = fn (array $scores, array $extra = []) => QuizAttempt::create([
            'user_id' => User::factory()->create(['username' => 'ie'.uniqid()])->id, 'course_id' => $course->id, 'section_id' => $section->id, 'kind' => 'post',
            'status' => 'graded', 'passed' => false, 'score' => (int) round(($scores[0] * 60 + $scores[1] * 40) / 100),
            'answers' => [$essay->id => 'Jawaban'], 'essay_marks' => [$essay->id => ($scores[0] * 60 + $scores[1] * 40) / 10000],
            'ai_feedback' => [$essay->id => 'Skor 48/100. Cukup.'],
            'essay_rubric' => [$essay->id => [
                ['name' => 'Analisis', 'weight' => 60, 'score' => $scores[0], 'reason' => ($scores[0] ? '' : '[IE: bukti kurang, perlu review manusia] ').'Alasan.'],
                ['name' => 'Solusi', 'weight' => 40, 'score' => $scores[1], 'reason' => '[IE: bukti kurang, perlu review manusia] Tidak ada.'],
            ]],
        ] + $extra);
        $partly = $old([80, 0]);
        $allIe = $old([0, 0]);
        $byAdmin = $old([80, 0], ['reviewed_at' => now()]);

        $this->artisan('assessment:nilai-ulang-ie', ['slug' => 'assessment-ie'])->assertSuccessful();
        $this->assertSame(48, $partly->fresh()->score); // nothing saved without --simpan

        $this->artisan('assessment:nilai-ulang-ie', ['slug' => 'assessment-ie', '--simpan' => true])
            ->expectsOutputToContain('2 percobaan berubah')->assertSuccessful();
        $this->assertSame([68, 'graded'], [$partly->fresh()->score, $partly->fresh()->status]); // 80 × 60% + 50 (IE) × 40%
        $this->assertStringContainsString('1 kriteria IE diberi nilai 50', $partly->fresh()->ai_feedback[$essay->id]);
        $this->assertSame(50, $allIe->fresh()->score); // every criterion IE: half
        $this->assertSame(48, $byAdmin->fresh()->score); // an admin's own mark is kept

        $this->artisan('assessment:nilai-ulang-ie', ['slug' => 'assessment-ie', '--simpan' => true])->expectsOutputToContain('0 percobaan berubah');
    }
}
