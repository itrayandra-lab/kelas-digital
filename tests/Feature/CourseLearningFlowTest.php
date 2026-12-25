<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseQuestion;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Expert;
use App\Models\Lesson;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\CourseProgress;
use App\Support\EssayGrader;
use App\Support\QuestionImport;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseLearningFlowTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private CourseSection $bab1;

    private CourseSection $bab2;

    private Lesson $video;

    private Lesson $text;

    private Lesson $text2;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.groq.key' => 'test-groq', 'services.deepseek.key' => 'test-deepseek']);

        $category = CourseCategory::create(['name' => 'Bisnis', 'slug' => 'bisnis', 'description' => '-']);
        $this->course = Course::create([
            'title' => 'Personal Branding',
            'instructor' => 'Raya',
            'description' => 'Kelas personal branding.',
            'course_type' => 'paid',
            'price' => 100000,
            'thumbnail' => 'default-course.jpg',
            'trailer_video_id' => 'https://youtu.be/dQw4w9WgXcQ',
            'course_category_id' => $category->id,
            'level' => 'Beginner',
            'post_test_pass_score' => 70,
        ]);

        $this->bab1 = $this->course->sections()->create(['title' => 'Bab 1', 'order' => 1]);
        $this->bab2 = $this->course->sections()->create(['title' => 'Bab 2', 'order' => 2]);
        // Created out of order on purpose: study order must follow section order, not insertion order.
        $this->text2 = $this->bab2->lessons()->create(['title' => 'Bacaan bab 2', 'type' => 'text', 'content' => '<p>Isi dua</p>', 'order' => 1]);
        $this->text = $this->bab1->lessons()->create(['title' => 'Bacaan', 'type' => 'text', 'content' => '<p>Isi</p>', 'order' => 2]);
        $this->video = $this->bab1->lessons()->create(['title' => 'Video', 'type' => 'video', 'youtube_video_id' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'order' => 1]);

        $this->question($this->bab1, 'pre', 'single', '1+1?', ['2' => true, '3' => false]);
        $this->question($this->bab1, 'post', 'single', '2+2?', ['4' => true, '5' => false]);
        $this->question($this->bab1, 'post', 'multiple', 'Bilangan genap?', ['2' => true, '4' => true, '5' => false]);
        $this->question($this->bab2, 'pre', 'true_false', 'Langit biru?', ['Benar' => true, 'Salah' => false]);
        $this->question($this->bab2, 'post', 'essay', 'Jelaskan personal branding.', 'Persepsi orang tentang diri kita yang dibangun secara sadar.');
    }

    private function question(CourseSection $section, string $kind, string $type, string $text, array|string $extra): CourseQuestion
    {
        $q = $section->questions()->create([
            'course_id' => $this->course->id, 'kind' => $kind, 'type' => $type, 'question' => $text,
            'answer_key' => $type === 'essay' ? $extra : null, 'order' => $section->questions()->count() + 1,
        ]);

        foreach ($type === 'essay' ? [] : $extra as $optionText => $correct) {
            $q->options()->create(['text' => (string) $optionText, 'is_correct' => $correct]);
        }

        return $q->load('options');
    }

    private function student(): User
    {
        $user = User::factory()->create(['username' => fake()->unique()->userName()]);
        Enrollment::create([
            'user_id' => $user->id, 'course_id' => $this->course->id, 'status' => 'active',
            'enrolled_at' => now(), 'payment_status' => 'completed', 'payment_method' => 'midtrans',
        ]);

        return $user;
    }

    /** Correct (or deliberately wrong) answers for a section's test, keyed in question order. */
    private function answersFor(CourseSection $section, string $kind, bool $correct, string $essay = 'Jawaban essay saya'): array
    {
        return $section->testQuestions($kind)->with('options')->get()->map(function (CourseQuestion $q) use ($correct, $essay) {
            if ($q->type === 'essay') {
                return $essay;
            }

            $right = $q->options->where('is_correct', true)->pluck('id')->all();
            $wrong = $q->options->where('is_correct', false)->pluck('id')->all();

            return $q->type === 'multiple' ? ($correct ? $right : [$right[0]]) : ($correct ? $right[0] : $wrong[0]);
        })->all();
    }

    /** Takes a whole test the way the browser does: start, then one answer per question. */
    private function takeTest(CourseSection $section, string $kind, array $answers)
    {
        $slug = $this->course->slug;
        $this->get(route('course.test', [$slug, $section, $kind]))->assertOk()->assertSee('menit total');
        $this->post(route('course.test.start', [$slug, $section, $kind]));

        $response = null;
        foreach (array_values($answers) as $i => $answer) {
            $this->get(route('course.test', [$slug, $section, $kind]))->assertOk()->assertSee('Soal');
            $response = $this->post(route('course.test.answer', [$slug, $section, $kind]), ['index' => $i, 'answer' => $answer]);
        }

        return $response;
    }

    private function finishLesson(Lesson $lesson): void
    {
        $slug = $this->course->slug;
        $this->get(route('course.lesson', [$slug, $lesson]))->assertOk();

        if ($lesson->isVideo()) {
            for ($t = 10; $t <= 100; $t += 10) {
                $this->travel(10)->seconds();
                $this->postJson(route('course.lesson.progress', [$slug, $lesson]), ['position' => $t, 'duration' => 100])->assertOk();
            }
        } else {
            $this->travel(15)->seconds();
        }

        $this->postJson(route('course.lesson.complete', [$slug, $lesson]))->assertOk();
    }

    private function fakeAi(bool $correct): void
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => json_encode(['skor' => $correct ? 100 : 0, 'alasan' => 'Maknanya sesuai.'])]]]])]);
    }

    public function test_youtube_links_are_stored_as_ids(): void
    {
        $this->assertSame('dQw4w9WgXcQ', $this->video->fresh()->youtube_video_id);
        $this->assertSame('dQw4w9WgXcQ', $this->course->fresh()->trailer_video_id);
    }

    public function test_guest_and_unpaid_users_cannot_open_locked_lessons(): void
    {
        $this->get(route('course.lesson', [$this->course->slug, $this->video]))
            ->assertRedirect(route('course.show', $this->course->slug));

        $this->actingAs(User::factory()->create(['username' => 'unpaid']))
            ->get(route('course.learn', $this->course->slug))
            ->assertRedirect(route('course.show', $this->course->slug));
    }

    public function test_each_section_runs_pre_test_lessons_post_test_in_order(): void
    {
        $slug = $this->course->slug;
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs($this->student()->assignRole('student'));
        $this->fakeAi(true);

        // A new learner lands on the class introduction first, with the module list on the side.
        $this->get(route('course.learn', $slug))->assertRedirect(route('course.intro', $slug));
        $this->get(route('course.intro', $slug))->assertOk()
            ->assertSee('Pengenalan Kelas')->assertSee('Mekanisme belajar')->assertSee('Materi yang akan dibahas')->assertSee('Daftar Modul');

        // Bab 1 starts with its pre-test; lessons and the post-test are locked until then.
        $this->get(route('course.learn', $slug))->assertRedirect(route('course.test', [$slug, $this->bab1, 'pre']));
        $this->get(route('course.test', [$slug, $this->bab1, 'pre']))->assertOk()->assertSee('Materi yang akan dibahas di modul ini')->assertSee('Bacaan');
        $this->get(route('course.lesson', [$slug, $this->video]))->assertRedirect(route('course.learn', $slug));
        $this->get(route('course.test', [$slug, $this->bab1, 'post']))->assertRedirect(route('course.learn', $slug));

        // A wrong pre-test still counts as done. It can be retaken for practice, but the first score stays the starting point.
        $this->takeTest($this->bab1, 'pre', $this->answersFor($this->bab1, 'pre', false))->assertRedirect(route('course.learn', $slug));
        $this->get(route('course.test', [$slug, $this->bab1, 'pre']))->assertOk()->assertSee('Riwayat percobaan')->assertSee('Ulangi Pre-test');
        // A retake waits 5 minutes after the last attempt.
        $this->post(route('course.test.start', [$slug, $this->bab1, 'pre']))->assertSessionHas('error');
        $this->travel(5)->minutes();
        $this->takeTest($this->bab1, 'pre', $this->answersFor($this->bab1, 'pre', true))->assertRedirect(route('course.test', [$slug, $this->bab1, 'pre']));
        $this->assertSame(0, (new CourseProgress($this->course, auth()->user()))->firstScore($this->bab1, 'pre'));

        // Lessons of bab 1 in order; bab 2 stays locked.
        $this->get(route('course.learn', $slug))->assertRedirect(route('course.lesson', [$slug, $this->video]));
        $this->get(route('course.lesson', [$slug, $this->text]))->assertRedirect(route('course.learn', $slug));
        $this->finishLesson($this->video);
        $this->finishLesson($this->text);
        $this->get(route('course.test', [$slug, $this->bab2, 'pre']))->assertRedirect(route('course.learn', $slug));

        // Bab 1 post-test: failing keeps bab 2 closed, passing opens it.
        $this->get(route('course.learn', $slug))->assertRedirect(route('course.test', [$slug, $this->bab1, 'post']));
        $this->takeTest($this->bab1, 'post', $this->answersFor($this->bab1, 'post', false))
            ->assertRedirect(route('course.test', [$slug, $this->bab1, 'post']));
        $this->get(route('course.learn', $slug))->assertRedirect(route('course.test', [$slug, $this->bab1, 'post']));
        $this->travel(5)->minutes();
        $this->takeTest($this->bab1, 'post', $this->answersFor($this->bab1, 'post', true))->assertRedirect(route('course.learn', $slug));

        // Bab 2: pre-test, lesson, post-test with an AI-graded essay.
        $this->get(route('course.learn', $slug))->assertRedirect(route('course.test', [$slug, $this->bab2, 'pre']));
        $this->takeTest($this->bab2, 'pre', $this->answersFor($this->bab2, 'pre', true));
        $this->finishLesson($this->text2);
        $this->takeTest($this->bab2, 'post', $this->answersFor($this->bab2, 'post', true))->assertRedirect(route('course.learn', $slug));

        $this->get(route('course.learn', $slug))->assertRedirect(route('course.completed', $slug));
        $this->get(route('course.completed', $slug))->assertOk()->assertSee('Selamat')->assertSee('Bab 2')->assertSee('Ulangi');
        $this->get(route('dashboard'))->assertSee('100%');

        // A finished course's post-test can be retaken as practice: the first passing score stays the official one.
        $this->travel(5)->minutes();
        $this->takeTest($this->bab1, 'post', $this->answersFor($this->bab1, 'post', false))
            ->assertRedirect(route('course.test', [$slug, $this->bab1, 'post']));
        $progress = new CourseProgress($this->course, auth()->user());
        $this->assertSame(100, $progress->postScore($this->bab1));
        $this->assertTrue($progress->isCourseFinished());
        $this->get(route('course.test', [$slug, $this->bab1, 'post']))->assertSee('Kamu sudah lulus post-test ini')->assertSee('Belum lulus')->assertSee('Kamu bisa mengulang dalam');
    }

    public function test_pre_tests_cannot_contain_essays_and_post_essays_need_an_answer_key(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'admin1']);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $this->post(route('admin.questions.store', [$this->bab1, 'pre']), ['type' => 'essay', 'question' => 'Jelaskan.', 'answer_key' => 'x'])
            ->assertSessionHasErrors('type');
        $this->post(route('admin.questions.store', [$this->bab1, 'post']), ['type' => 'essay', 'question' => 'Jelaskan.'])
            ->assertSessionHasErrors('answer_key');
        $this->post(route('admin.questions.store', [$this->bab1, 'post']), ['type' => 'essay', 'question' => 'Jelaskan.', 'answer_key' => 'Kunci'])
            ->assertSessionHasNoErrors();

        $this->assertSame('post', CourseQuestion::where('question', 'Jelaskan.')->first()->kind);
        $this->get(route('admin.curriculum.show', $this->course).'?tab=tes')->assertOk()->assertSee('Kunci:');
    }

    public function test_a_class_or_module_with_learner_results_cannot_be_deleted(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'admin1'])->assignRole('admin');
        $student = $this->student();
        $this->actingAs($student);
        $this->takeTest($this->bab1, 'pre', $this->answersFor($this->bab1, 'pre', true));

        $this->actingAs($admin);
        $this->delete(route('admin.sections.destroy', $this->bab1))->assertSessionHasErrors('section');
        $this->delete(route('admin.courses.destroy', $this->course->id))->assertSessionHas('error');
        $this->assertModelExists($this->bab1);

        $this->delete(route('admin.sections.destroy', $this->bab2))->assertSessionHasNoErrors();
        $this->assertModelMissing($this->bab2);
    }

    public function test_admin_can_copy_and_clear_a_test_and_keeps_typed_input_after_an_error(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'admin1'])->assignRole('admin'));

        // No duration typed: an essay gets three minutes, a choice question one minute.
        $this->post(route('admin.questions.store', [$this->bab1, 'post']), ['type' => 'essay', 'question' => 'Uraikan.', 'answer_key' => 'Kunci']);
        $this->assertSame(180, QuizAttempt::secondsFor(CourseQuestion::where('question', 'Uraikan.')->firstOrFail()));

        // The post-test is not empty, so copying the pre-test into it is refused.
        $this->post(route('admin.questions.copy', [$this->bab1, 'pre']))->assertSessionHasErrors('copy');

        $this->delete(route('admin.questions.destroy-all', [$this->bab1, 'post']));
        $this->assertSame(0, $this->bab1->testQuestions('post')->count());
        $this->assertSame(1, $this->bab1->testQuestions('pre')->count());

        $this->post(route('admin.questions.copy', [$this->bab1, 'pre']))->assertSessionHasNoErrors();
        $copy = $this->bab1->testQuestions('post')->with('options')->sole();
        $this->assertSame('1+1?', $copy->question);
        $this->assertSame(['2' => true, '3' => false], $copy->options->pluck('is_correct', 'text')->map(fn ($c) => (bool) $c)->all());

        // Bab 2's essay stays out of its pre-test.
        $this->bab2->testQuestions('pre')->get()->each->delete();
        $this->post(route('admin.questions.copy', [$this->bab2, 'post']))->assertSessionHasNoErrors();
        $this->assertSame(0, $this->bab2->testQuestions('pre')->count());

        // A failed save opens the same form again with what was typed.
        $formId = 'new_question_'.$this->bab1->id.'_post';
        $this->from(route('admin.curriculum.show', $this->course).'?tab=tes')
            ->post(route('admin.questions.store', [$this->bab1, 'post']), ['_form' => $formId, 'type' => 'essay', 'question' => 'Pertanyaan panjang yang diketik'])
            ->assertSessionHasErrors('answer_key');
        $this->get(route('admin.curriculum.show', $this->course).'?tab=tes')
            ->assertSee('Pertanyaan panjang yang diketik')
            ->assertSee('adding: true', false);
    }

    public function test_question_timer_is_enforced_by_the_server(): void
    {
        $slug = $this->course->slug;
        $this->actingAs($this->student());
        $this->post(route('course.test.start', [$slug, $this->bab1, 'pre']));
        $attempt = QuizAttempt::firstOrFail();

        // Refreshing doesn't reset the clock (choice questions get a minute).
        $this->travel(20)->seconds();
        $this->get(route('course.test', [$slug, $this->bab1, 'pre']))->assertOk()->assertSee('id="q-seconds"', false)->assertSee('>0:40</span>', false)->assertSee('data-no-copy', false);

        // An answer that arrives after the time limit (plus grace) counts as empty.
        $this->travel(51)->seconds(); // 71 s: past 60 s plus the 10 s grace
        $right = $this->answersFor($this->bab1, 'pre', true)[0];
        $this->post(route('course.test.answer', [$slug, $this->bab1, 'pre']), ['index' => 0, 'answer' => $right]);

        $attempt->refresh();
        $this->assertSame('graded', $attempt->status);
        $this->assertNull(array_values($attempt->answers)[0]);
        $this->assertSame(0, $attempt->score);
    }

    public function test_an_answer_held_up_by_a_busy_server_still_counts_and_questions_stay_put_mid_test(): void
    {
        $slug = $this->course->slug;
        $student = $this->student();
        $this->question($this->bab1, 'pre', 'single', '3+3?', ['6' => true, '7' => false]);
        $this->actingAs($student);
        $this->post(route('course.test.start', [$slug, $this->bab1, 'pre']));

        // Sent at 0 seconds, handled 6 seconds later.
        $this->travel(66)->seconds();
        $right = $this->answersFor($this->bab1, 'pre', true)[0];
        $this->post(route('course.test.answer', [$slug, $this->bab1, 'pre']), ['index' => 0, 'answer' => $right]);
        $this->assertNotNull(array_values(QuizAttempt::firstOrFail()->answers)[0]);

        // While the learner is on question 2, the admin can fix a question's text but not remove or move one.
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'admin1'])->assignRole('admin'));
        $first = $this->bab1->testQuestions('pre')->first();
        $this->delete(route('admin.questions.destroy', $first))->assertSessionHasErrors('question');
        $this->post(route('admin.questions.move', [$first, 'down']))->assertSessionHasErrors('question');
        $this->assertModelExists($first);
    }

    public function test_leaving_a_question_until_time_runs_out_moves_on_without_an_answer(): void
    {
        $slug = $this->course->slug;
        $this->actingAs($this->student());
        $this->takeTest($this->bab1, 'pre', $this->answersFor($this->bab1, 'pre', true));
        $this->finishLesson($this->video);
        $this->finishLesson($this->text);

        $this->post(route('course.test.start', [$slug, $this->bab1, 'post']));
        $this->travel(90)->seconds();

        // Coming back after the timer expired skips question 1 and shows question 2.
        $this->get(route('course.test', [$slug, $this->bab1, 'post']))->assertOk()->assertSee('Bilangan genap?');
        $this->assertSame(1, QuizAttempt::where('kind', 'post')->first()->current_index);
    }

    public function test_stale_or_double_submitted_answers_are_ignored(): void
    {
        $slug = $this->course->slug;
        $this->actingAs($this->student());
        $this->takeTest($this->bab1, 'pre', $this->answersFor($this->bab1, 'pre', true));
        $this->finishLesson($this->video);
        $this->finishLesson($this->text);

        $this->post(route('course.test.start', [$slug, $this->bab1, 'post']));
        $this->post(route('course.test.start', [$slug, $this->bab1, 'post']));
        $this->assertSame(1, QuizAttempt::where('kind', 'post')->count());

        [$first, $second] = $this->answersFor($this->bab1, 'post', true);
        $url = route('course.test.answer', [$slug, $this->bab1, 'post']);
        $this->post($url, ['index' => 0, 'answer' => $first]);
        // The same form sent twice must not answer question 2 with question 1's answer.
        $this->post($url, ['index' => 0, 'answer' => $first]);

        $attempt = QuizAttempt::where('kind', 'post')->first();
        $this->assertSame(1, $attempt->current_index);
        $this->assertCount(1, $attempt->answers);

        // Option ids from another question are dropped.
        $this->post($url, ['index' => 1, 'answer' => [$first]]);
        $this->assertNull($attempt->fresh()->answers[CourseQuestion::where('question', 'Bilangan genap?')->value('id')]);
    }

    public function test_essays_are_graded_by_groq_then_deepseek_then_wait_for_an_admin(): void
    {
        $slug = $this->course->slug;
        $student = $this->student();
        $this->actingAs($student);
        $finishBab1 = function () {
            $this->takeTest($this->bab1, 'pre', $this->answersFor($this->bab1, 'pre', true));
            $this->finishLesson($this->video);
            $this->finishLesson($this->text);
            $this->takeTest($this->bab1, 'post', $this->answersFor($this->bab1, 'post', true));
            $this->takeTest($this->bab2, 'pre', $this->answersFor($this->bab2, 'pre', true));
            $this->finishLesson($this->text2);
        };
        $finishBab1();

        // Groq fails, DeepSeek answers: graded via the fallback. Later both go down.
        $deepseekUp = true;
        Http::fake(function ($request) use (&$deepseekUp) {
            if ($deepseekUp && str_contains($request->url(), 'api.deepseek.com')) {
                return Http::response(['choices' => [['message' => ['content' => '{"skor": 0, "alasan": "Meleset."}']]]]);
            }

            return Http::response('down', 503);
        });
        $this->takeTest($this->bab2, 'post', $this->answersFor($this->bab2, 'post', true))
            ->assertRedirect(route('course.test', [$slug, $this->bab2, 'post']));
        $attempt = QuizAttempt::where('section_id', $this->bab2->id)->where('kind', 'post')->latest('id')->first();
        $this->assertSame('graded', $attempt->status);
        $this->assertSame(0, $attempt->score);
        $this->assertStringContainsString('deepseek', array_values($attempt->ai_feedback)[0]);
        Http::assertSentCount(2);

        // Both down: the attempt waits for an admin, and the learner sees it's being verified.
        $deepseekUp = false;
        $this->travel(5)->minutes();
        $this->takeTest($this->bab2, 'post', $this->answersFor($this->bab2, 'post', true));
        $pending = QuizAttempt::where('section_id', $this->bab2->id)->where('kind', 'post')->latest('id')->first();
        $this->assertTrue($pending->isPending());
        $this->get(route('course.test', [$slug, $this->bab2, 'post']))->assertSee('Hasilmu sedang diverifikasi')->assertDontSee('Mulai Post-test');

        // The admin marks the essay; the learner finishes.
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'grader']);
        $admin->assignRole('admin');
        $essayId = CourseQuestion::where('type', 'essay')->value('id');
        $this->actingAs($admin)->put(route('admin.attempts.review', $pending), ['marks' => [$essayId => '0.7']])->assertSessionHasErrors('marks.'.$essayId);
        $this->put(route('admin.attempts.review', $pending), ['marks' => [$essayId => '0.5']])->assertSessionHasNoErrors();
        $this->assertSame(50, $pending->fresh()->score);
        $this->get(route('admin.curriculum.show', $this->course).'?tab=jawaban')->assertOk()->assertSee('Sebagian');
        $this->put(route('admin.attempts.review', $pending), ['marks' => [$essayId => '1']])->assertSessionHasNoErrors();
        $this->assertSame(100, $pending->fresh()->score);

        // A finer AI mark is offered as its own choice, so saving the form doesn't round it to a level.
        $pending->forceFill(['essay_marks' => [$essayId => 0.7]])->save();
        $this->get(route('admin.curriculum.show', $this->course).'?tab=jawaban')->assertSee('Pakai nilai AI (70)');
        $this->put(route('admin.attempts.review', $pending), ['marks' => [$essayId => 'keep']])->assertSessionHasNoErrors();
        $this->assertSame(70, $pending->fresh()->score);
        $pending->forceFill(['essay_marks' => null])->save();
        $this->put(route('admin.attempts.review', $pending), ['marks' => [$essayId => 'keep']])->assertSessionHasErrors('marks');

        $this->actingAs($student)->get(route('course.completed', $slug))->assertOk();
    }

    public function test_lessons_cannot_be_completed_without_really_watching_or_reading(): void
    {
        $slug = $this->course->slug;
        $this->actingAs($this->student());
        $this->takeTest($this->bab1, 'pre', $this->answersFor($this->bab1, 'pre', true));

        $this->get(route('course.lesson', [$slug, $this->video]))->assertOk();
        $progress = route('course.lesson.progress', [$slug, $this->video]);
        $complete = route('course.lesson.complete', [$slug, $this->video]);

        $this->postJson($complete)->assertStatus(422);
        $this->travel(3)->seconds();
        $this->postJson($progress, ['position' => 100, 'duration' => 100])->assertOk()->assertJson(['can_complete' => false]);
        $this->postJson($progress, ['position' => 9, 'duration' => 10])->assertOk()->assertJson(['can_complete' => false]);

        $this->travel(5)->minutes();
        $this->get(route('course.lesson', [$slug, $this->video]))->assertOk()->assertSee('const resumeAt = 9', false);
        $this->travel(2)->seconds();
        $this->postJson($progress, ['position' => 95, 'duration' => 100])->assertOk()->assertJson(['can_complete' => false]);

        $this->finishLesson($this->video);
        $this->get(route('course.lesson', [$slug, $this->text]))->assertOk();
        $this->postJson(route('course.lesson.complete', [$slug, $this->text]))->assertStatus(422);
        $this->travel(15)->seconds();
        $this->postJson(route('course.lesson.complete', [$slug, $this->text]))->assertOk();
    }

    public function test_a_short_video_completes_even_if_the_admin_typed_a_longer_duration(): void
    {
        $slug = $this->course->slug;
        // The admin typed "1" minute for what is really a 15-second Short.
        $this->video->update(['duration' => 1]);
        $this->actingAs($this->student());
        $this->takeTest($this->bab1, 'pre', $this->answersFor($this->bab1, 'pre', true));

        $this->get(route('course.lesson', [$slug, $this->video]))->assertOk();
        foreach ([5, 10, 15] as $t) {
            $this->travel(5)->seconds();
            $this->postJson(route('course.lesson.progress', [$slug, $this->video]), ['position' => $t, 'duration' => 15])->assertOk();
        }

        $this->postJson(route('course.lesson.complete', [$slug, $this->video]))->assertOk();
    }

    public function test_question_grading_rules(): void
    {
        $multiple = CourseQuestion::where('type', 'multiple')->with('options')->first();
        $evens = $multiple->options->where('is_correct', true)->pluck('id')->all();

        $odd = $multiple->options->where('is_correct', false)->pluck('id')->first();
        $single = CourseQuestion::where('type', 'single')->where('kind', 'pre')->with('options')->first();
        $singleRight = $single->options->where('is_correct', true)->pluck('id')->first();

        // "Pick all that apply": full, partial, cancelled out by a wrong pick, empty.
        $this->assertSame(1.0, $multiple->scoreFor(array_reverse($evens)));
        $this->assertSame(0.5, $multiple->scoreFor([$evens[0]]));
        $this->assertSame(0.0, $multiple->scoreFor([$evens[0], $odd]));
        $this->assertSame(0.5, $multiple->scoreFor([$evens[0], $evens[1], $odd]));
        $this->assertSame(0.0, $multiple->scoreFor([]));
        // Single choice stays all or nothing; essays are never auto-scored.
        $this->assertSame(1.0, $single->scoreFor($singleRight));
        $this->assertSame(0.0, $single->scoreFor([$singleRight, $single->options->where('is_correct', false)->pluck('id')->first()]));
        $this->assertSame(0.0, (new CourseQuestion(['type' => 'essay']))->scoreFor('apa saja'));
    }

    /**
     * The case reported from the Digital Marketing class: 2 of 3 correct picks plus an essay the AI
     * scored 55 must earn points, not zero.
     */
    public function test_partial_answers_earn_partial_points(): void
    {
        $section = $this->course->sections()->create(['title' => 'Bab DM', 'order' => 3]);
        $multi = $this->question($section, 'post', 'multiple', 'Channel digital marketing?', ['Media sosial' => true, 'SEO' => true, 'Brosur' => false, 'Email marketing' => true]);
        $essay = $this->question($section, 'post', 'essay', 'Tujuan email marketing?', 'Menjaga hubungan dengan pelanggan yang sudah mengenal brand.');
        $picked = $multi->options->whereIn('text', ['Media sosial', 'SEO'])->pluck('id')->all();

        $attempt = new QuizAttempt(['kind' => 'post', 'answers' => [$multi->id => $picked, $essay->id => 'berkomunikasi dengan pelanggan lewat email']]);

        // Through the AI path, exactly as a learner's submission is finished.
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => '{"skor": 55, "alasan": "Mendekati."}']]]])]);
        $attempt->finish(collect([$multi, $essay]), $this->course->fresh()->fill(['post_test_pass_score' => 60]), app(EssayGrader::class));

        $this->assertSame('graded', $attempt->status);
        $this->assertSame(62, $attempt->score); // 2/3 of the 60% for choices + 0.55 of the 40% for essays
        $this->assertTrue($attempt->passed);
        $this->assertStringContainsString('Skor 55/100', $attempt->ai_feedback[$essay->id]);
    }

    /** The mid test: 30 × 1, 15 × 3 and 5 × 5 points. Each correct pick is a point and a wrong pick costs nothing. */
    public function test_a_test_with_points_is_scored_by_points(): void
    {
        $section = $this->course->sections()->create(['title' => 'Mid Test', 'order' => 9]);
        $answers = $marks = [];
        $add = function (string $type, int $points, array|string $options) use ($section) {
            $q = $this->question($section, 'post', $type, 'Soal poin', $options);
            $q->update(['points' => $points]);

            return $q->fresh('options');
        };
        foreach (range(1, 30) as $i) {
            $q = $add('single', 1, ['Benar' => true, 'Salah' => false]);
            $answers[$q->id] = $q->options->firstWhere('is_correct', $i <= 24)->id;
        }
        foreach ([3, 3, 3, 3, 3, 2, 2, 2, 2, 2, 2, 2, 2, 1, 1] as $right) {
            $q = $add('multiple', 3, ['A' => true, 'B' => true, 'C' => true, 'D' => false, 'E' => false]);
            [$correct, $wrong] = $q->options->partition('is_correct');
            $answers[$q->id] = $correct->take($right)->concat($wrong->take(3 - $right))->pluck('id')->all();
        }
        foreach ([1, 0.5, 1, 0, 1] as $mark) {
            $marks[$add('essay', 5, 'Kunci')->id] = $mark;
        }
        $this->assertSame(3, $q->pickLimit());
        $this->assertSame(0.0, $q->scoreFor([]));
        $this->assertEqualsWithDelta(1 / 3, $q->scoreFor($q->options->pluck('id')->all()), 0.0001); // ticking everything doesn't pay off

        $attempt = new QuizAttempt(['kind' => 'post', 'answers' => $answers, 'essay_marks' => $marks]);
        $attempt->grade($section->questions()->with('options')->get(), $this->course);
        $this->assertSame(75, $attempt->score); // 24 + 33 + 17.5 = 74.5 of 100
    }

    public function test_admin_sets_points_and_learners_see_the_pick_limit(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $section = $this->course->sections()->create(['title' => 'Mid Test', 'order' => 0]);
        $data = ['type' => 'multiple', 'question' => 'Pilih tiga', 'correct' => ['0', '1', '2'],
            'options' => array_map(fn ($t) => ['text' => $t], ['A', 'B', 'C', 'D', 'E'])];
        $this->actingAs(User::factory()->create(['username' => 'poinadmin'])->assignRole('admin'));
        $this->post(route('admin.questions.store', [$section, 'post']), $data + ['points' => 0])->assertSessionHasErrors('points');
        $this->post(route('admin.questions.store', [$section, 'post']), $data + ['points' => 3])->assertSessionHasNoErrors();
        $this->assertSame(3, $section->questions()->sole()->points);

        $section->questions()->update(['duration_seconds' => 75]);
        $this->question($section, 'post', 'essay', 'Jelaskan', 'Kunci')->update(['duration_seconds' => 300]);

        $this->actingAs($this->student());
        $url = [$this->course->slug, $section, 'post'];
        $this->get(route('course.test', $url))->assertOk()->assertSee('Nilai dihitung dari jumlah poin: 1 soal pilih beberapa jawaban (3 poin)')
            ->assertSee('Setiap soal pilihan punya waktu 75 detik, setiap soal essay punya waktu 5 menit');
        $this->post(route('course.test.start', $url));
        $this->get(route('course.test', $url))->assertOk()->assertSee('Pilih 3 jawaban')->assertDontSee('Pilih semua yang benar');
    }

    /** The AI scores each rubric criterion; the weighting is done by the app, and an admin can correct one criterion. */
    public function test_an_essay_with_a_rubric_is_scored_per_criterion(): void
    {
        $section = $this->course->sections()->create(['title' => 'Bab rubrik', 'order' => 5]);
        $essay = $this->question($section, 'post', 'essay', 'Analisis kasus ini.', 'Model jawaban.');
        $essay->update(['rubric' => [['name' => 'Pemahaman', 'weight' => 70, 'description' => 'Konsep'], ['name' => 'Solusi', 'weight' => 30, 'description' => '']]]);
        $attempt = QuizAttempt::create([
            'user_id' => $this->student()->id, 'course_id' => $this->course->id, 'section_id' => $section->id,
            'kind' => 'post', 'status' => 'in_progress', 'passed' => false, 'answers' => [$essay->id => 'Analisis saya.'],
        ]);
        $criteria = [['skor' => 80, 'alasan' => 'Tepat.']];
        Http::fake(function () use (&$criteria) {
            return Http::response(['choices' => [['message' => ['content' => json_encode(['kriteria' => $criteria, 'alasan' => 'Cukup.'])]]]]);
        });

        // A reply that skips a criterion is refused by both providers: an admin marks it.
        $attempt->finish($attempt->questions(), $this->course, app(EssayGrader::class));
        $this->assertSame('pending', $attempt->status);

        // An IE criterion (insufficient evidence) is worth half: neither a 0 nor full marks.
        $criteria[] = ['skor' => 0, 'ie' => true, 'alasan' => 'Tidak ada solusi.'];
        $attempt->finish($attempt->questions(), $this->course, app(EssayGrader::class));
        $this->assertSame('graded', $attempt->status);
        $this->assertEqualsWithDelta(0.71, $attempt->essay_marks[$essay->id], 0.0001); // 80 × 70% + 50 (IE) × 30%
        $this->assertStringContainsString('1 kriteria IE diberi nilai 50', $attempt->ai_feedback[$essay->id]);
        $this->assertSame([false, true], array_column($attempt->essay_rubric[$essay->id], 'ie'));

        // Every criterion IE: half marks, with no admin needed.
        $criteria[0] = ['skor' => 0, 'ie' => true, 'alasan' => 'Tidak menjawab.'];
        $attempt->finish($attempt->questions(), $this->course, app(EssayGrader::class));
        $this->assertEqualsWithDelta(0.5, $attempt->essay_marks[$essay->id], 0.0001);
        $criteria[0] = ['skor' => 80, 'alasan' => 'Tepat.'];

        $criteria[1] = ['skor' => 50, 'alasan' => 'Kurang konkret.'];
        $attempt->finish($attempt->questions(), $this->course, app(EssayGrader::class));
        $attempt->save();
        Http::assertSent(fn ($request) => str_contains($request->body(), 'Pemahaman'));
        $this->assertSame(71, $attempt->score); // 80 × 70% + 50 × 30%
        $this->assertSame([80, 50], array_column($attempt->essay_rubric[$essay->id], 'score'));

        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'rubrikadmin'])->assignRole('admin');
        $this->actingAs($admin)->get(route('admin.curriculum.show', $this->course).'?tab=jawaban')->assertOk()->assertSee('bobot 70%')->assertSee('Kurang konkret.');
        $this->put(route('admin.attempts.review', $attempt), ['marks' => [$essay->id => 'rubric'], 'criteria' => [$essay->id => [100]]])->assertSessionHasErrors('marks');
        $this->put(route('admin.attempts.review', $attempt), ['marks' => [$essay->id => 'rubric'], 'criteria' => [$essay->id => [100, 0]]])->assertSessionHasNoErrors();
        $attempt->refresh();
        $this->assertSame(70, $attempt->score);
        $this->assertSame('Tepat.', $attempt->essay_rubric[$essay->id][0]['reason']);

        // The admin form refuses weights that don't add up to 100%.
        $this->post(route('admin.questions.store', [$section, 'post']), [
            'type' => 'essay', 'question' => 'Soal baru', 'answer_key' => 'Kunci',
            'rubric' => [['name' => 'Isi', 'weight' => 60], ['name' => 'Bahasa', 'weight' => 30]],
        ])->assertSessionHasErrors('rubric');
    }

    public function test_rubric_tables_are_read_from_the_test_document(): void
    {
        // Four columns: criterion, weight, a "good" and a "needs work" descriptor.
        $rubric = QuestionImport::rubric([
            'RUBRIK PENILAIAN', 'DIMENSI', 'BOBOT', 'BAIK', 'KURANG',
            '1. Akurasi', '60%', 'Tepat.', 'Meleset.',
            '2. Bahasa', '40%', 'Rapi.', 'Berantakan.',
        ]);
        $this->assertSame([['name' => 'Akurasi', 'weight' => 60, 'description' => 'Tepat. Meleset.'], ['name' => 'Bahasa', 'weight' => 40, 'description' => 'Rapi. Berantakan.']], $rubric);
        $this->assertNull(QuestionImport::rubric(['Rubrik', 'Akurasi', '60%', 'Tepat.']));
    }

    /** As in a school exam: choices and essays are scored apart and combined by the class's essay weight. */
    public function test_essays_carry_the_class_essay_weight(): void
    {
        $section = $this->course->sections()->create(['title' => 'Bab bobot', 'order' => 4]);
        $choices = collect(range(1, 4))->map(fn ($i) => $this->question($section, 'post', 'true_false', "Pernyataan {$i}", ['Benar' => true, 'Salah' => false]));
        $essay = $this->question($section, 'post', 'essay', 'Jelaskan.', 'Kunci.');
        $right = $choices->mapWithKeys(fn ($q) => [$q->id => $q->options->firstWhere('is_correct', true)->id])->all();
        $score = function (float $essayMark, ?Course $course = null) use ($choices, $essay, $right) {
            $attempt = new QuizAttempt(['kind' => 'post', 'answers' => $right + [$essay->id => 'jawaban'], 'essay_marks' => [$essay->id => $essayMark]]);
            $attempt->grade($choices->concat([$essay]), $course ?? $this->course->fresh());

            return $attempt->score;
        };

        // Every choice right: the essay alone decides the other 40% by default, however few essays there are.
        $this->assertSame(60, $score(0));
        $this->assertSame(80, $score(0.5));
        $this->assertSame(80, $score(0, $this->course->fresh()->fill(['essay_weight' => 20])));
        // An assessment keeps one point per question (4 right of 5).
        $this->assertSame(80, $score(0, $this->course->fresh()->fill(['is_assessment' => true])));
    }

    public function test_payment_cannot_be_marked_complete_without_a_midtrans_order(): void
    {
        $user = User::factory()->create(['username' => 'buyer']);
        $enrollment = Enrollment::create([
            'user_id' => $user->id, 'course_id' => $this->course->id, 'status' => 'pending',
            'enrolled_at' => now(), 'payment_status' => 'pending', 'payment_method' => 'midtrans',
        ]);

        $this->actingAs($user)->postJson(route('payment.complete', $enrollment), ['order_id' => 'ENR-999-1'])->assertStatus(422);
        $this->assertSame('pending', $enrollment->fresh()->payment_status);
    }

    public function test_monitoring_shows_who_is_mid_test_and_on_which_question(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $slug = $this->course->slug;
        [$ani, $budi, $citra] = [$this->student(), $this->student(), $this->student()];
        foreach ([$ani, $budi] as $user) {
            $this->actingAs($user)->post(route('course.test.start', [$slug, $this->bab1, 'pre']));
        }
        $this->actingAs($budi)->post(route('course.test.answer', [$slug, $this->bab1, 'pre']), ['index' => 0, 'answer' => $this->answersFor($this->bab1, 'pre', true)[0]]);

        $admin = User::factory()->create(['username' => 'pemantau'])->assignRole('admin');
        $data = $this->actingAs($admin)->getJson(route('admin.curriculum.monitoring.data', $this->course))->assertOk()->json();

        $this->assertSame(['total' => 3, 'registered' => 3, 'started' => 1, 'in_progress' => 0, 'finished' => 1], $data['counts']);
        $rows = collect($data['users'])->keyBy('id');
        $this->assertSame(['started', 'Bab 1', '1+1?'], [$rows[$ani->id]['status'], $rows[$ani->id]['current_section'], $rows[$ani->id]['current_question']]);
        $this->assertSame('registered', $rows[$citra->id]['status']);
    }

    /**
     * The whole job an admin does by hand, through the same requests the admin forms send,
     * followed by a student taking the new course from enrolment to the completion page.
     */
    public function test_admin_creates_a_course_from_scratch_and_a_student_finishes_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'creator']);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        // 1. Course details. A paid course without a price is rejected.
        $details = [
            'title' => 'Kelas Uji Coba', 'expert_id' => Expert::create(['name' => 'Pengajar Uji'])->id, 'description' => 'Deskripsi kelas.',
            'course_type' => 'paid', 'trailer_video_id' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'course_category_id' => $this->course->course_category_id, 'level' => 'Beginner',
            'benefits' => "Poin satu\nPoin dua",
        ];
        $this->post(route('admin.courses.store'), $details)->assertSessionHasErrors(['price' => 'Harga wajib diisi.']);
        $this->post(route('admin.courses.store'), $details + ['price' => '500'])->assertSessionHasErrors(['price' => 'Harga kelas berbayar minimal Rp1.000. Kalau kelasnya gratis, pilih Gratis.']);
        // A price typed the Indonesian way, with dots, is read as a number.
        $response = $this->post(route('admin.courses.store'), $details + ['price' => '25.000'])->assertSessionHasNoErrors();
        $course = Course::where('title', 'Kelas Uji Coba')->firstOrFail();
        $response->assertRedirect(route('admin.curriculum.show', $course));
        $this->assertSame('dQw4w9WgXcQ', $course->trailer_video_id);
        $this->assertSame(25000, (int) $course->price);

        // Saving the edit form with the video field emptied removes the video.
        // Cents typed as ",00" are dropped, not read as two more zeros.
        $this->put(route('admin.courses.update', $course->id), ['trailer_video_id' => ''] + $details + ['price' => 'Rp 25.000,00'])
            ->assertRedirect(route('admin.courses.edit', $course->id));
        $this->assertSame('', (string) $course->fresh()->trailer_video_id);
        $this->assertSame(25000, (int) $course->fresh()->price);

        // A replaced or removed picture is deleted from storage, so old uploads don't pile up.
        Storage::fake('public');
        foreach (['first', 'second'] as $name) {
            $this->put(route('admin.courses.update', $course->id), $details + ['price' => '25.000', 'thumbnail' => UploadedFile::fake()->image("$name.jpg")]);
            $uploads[] = $course->fresh()->thumbnail;
        }
        Storage::disk('public')->assertMissing($uploads[0]);
        $this->put(route('admin.courses.update', $course->id), $details + ['price' => '25.000', 'remove_thumbnail' => '1']);
        Storage::disk('public')->assertMissing($uploads[1]);
        $this->assertSame('default-course.jpg', $course->fresh()->thumbnail);
        $this->get(route('admin.courses.edit', $course->id))->assertOk()->assertSee('Perubahan kelas disimpan.')->assertSee('25.000');

        // 2. Sections and lessons.
        $this->post(route('admin.sections.store', $course), ['title' => 'Bab A']);
        $this->post(route('admin.sections.store', $course), ['title' => 'Bab B']);
        [$babA, $babB] = $course->sections()->get()->all();
        $this->post(route('admin.curriculum.lessons.store', $babA), ['title' => 'Video A', 'type' => 'video', 'youtube_video_id' => 'https://youtu.be/dQw4w9WgXcQ', 'duration' => 2, 'is_preview' => '1'])->assertSessionHasNoErrors();
        $this->post(route('admin.curriculum.lessons.store', $babA), ['title' => 'Bacaan A', 'type' => 'text', 'content' => '<p>Materi A</p>'])->assertSessionHasNoErrors();
        $this->post(route('admin.curriculum.lessons.store', $babB), ['title' => 'Bacaan B', 'type' => 'text', 'content' => '<p>Materi B</p>'])->assertSessionHasNoErrors();

        // Edit a lesson, reorder lessons, then delete and re-add one.
        $bacaanA = Lesson::where('title', 'Bacaan A')->firstOrFail();
        $this->put(route('admin.curriculum.lessons.update', $bacaanA), ['title' => 'Bacaan A (revisi)', 'type' => 'text', 'content' => '<p>Materi A revisi</p>'])->assertSessionHasNoErrors();
        $this->post(route('admin.curriculum.lessons.move', [$bacaanA, 'up']));
        $this->assertSame(['Bacaan A (revisi)', 'Video A'], $babA->lessons()->pluck('title')->all());
        $this->post(route('admin.curriculum.lessons.move', [$bacaanA->fresh(), 'down']));
        $tmp = $babB->lessons()->create(['title' => 'Hapus saya', 'type' => 'text', 'content' => 'x', 'order' => 9]);
        $this->delete(route('admin.curriculum.lessons.destroy', $tmp))->assertSessionHasNoErrors();

        // 3. Tests per section, every question type, then edit, reorder and delete.
        $q = fn ($section, $kind, $data) => $this->post(route('admin.questions.store', [$section, $kind]), $data)->assertSessionHasNoErrors();
        $q($babA, 'pre', ['type' => 'single', 'question' => 'A-pre-1', 'options' => [['text' => 'benar'], ['text' => 'salah']], 'correct' => ['0']]);
        $q($babA, 'pre', ['type' => 'true_false', 'question' => 'A-pre-2', 'correct' => ['true']]);
        $q($babA, 'post', ['type' => 'multiple', 'question' => 'A-post-1', 'options' => [['text' => 'x'], ['text' => 'y'], ['text' => 'z']], 'correct' => ['0', '2']]);
        $q($babA, 'post', ['type' => 'essay', 'question' => 'A-post-2', 'answer_key' => 'Kunci A']);
        $q($babB, 'pre', ['type' => 'multiple', 'question' => 'B-pre-1', 'options' => [['text' => 'p'], ['text' => 'q']], 'correct' => ['0', '1']]);
        $q($babB, 'post', ['type' => 'single', 'question' => 'B-post-1', 'options' => [['text' => 'm'], ['text' => 'n']], 'correct' => ['1']]);

        $essay = CourseQuestion::where('question', 'A-post-2')->firstOrFail();
        $this->put(route('admin.questions.update', $essay), ['type' => 'essay', 'question' => 'A-post-2 (revisi)', 'answer_key' => 'Kunci A revisi'])->assertSessionHasNoErrors();
        $this->assertSame('Kunci A revisi', $essay->fresh()->answer_key);
        $this->post(route('admin.questions.move', [$essay, 'up']));
        $this->assertSame(['A-post-2 (revisi)', 'A-post-1'], $babA->testQuestions('post')->pluck('question')->all());
        $this->post(route('admin.questions.move', [$essay->fresh(), 'down']));
        $tmpQ = $babB->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'true_false', 'question' => 'hapus', 'order' => 9]);
        $this->delete(route('admin.questions.destroy', $tmpQ))->assertSessionHasNoErrors();

        // Every admin page renders with the new content.
        foreach (['kurikulum', 'tes', 'jawaban'] as $tab) {
            $this->get(route('admin.curriculum.show', $course).'?tab='.$tab)->assertOk()->assertSee('Bab A')->assertSee('A-post-2 (revisi)');
        }
        $this->get(route('admin.courses.index'))->assertOk()->assertSee('Kelas Uji Coba');
        $this->get(route('admin.courses.edit', $course->id))->assertOk();

        // 4. A student buys nothing (enrolled directly), follows the flow and finishes.
        $student = User::factory()->create(['username' => 'learner']);
        $student->assignRole('student');
        Enrollment::create([
            'user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active',
            'enrolled_at' => now(), 'payment_status' => 'completed', 'payment_method' => 'free',
        ]);
        $this->actingAs($student);
        $this->fakeAi(true);
        $this->course = $course;

        $this->get(route('course.show', $course->slug))->assertOk()->assertSee('Bab A')->assertSee('Pre-test')->assertSee('Mulai Belajar');
        $this->takeTest($babA, 'pre', $this->answersFor($babA, 'pre', true));
        foreach ($babA->lessons()->get() as $lesson) {
            $this->finishLesson($lesson);
        }
        $this->takeTest($babA, 'post', $this->answersFor($babA, 'post', true))->assertRedirect(route('course.learn', $course->slug));
        $this->takeTest($babB, 'pre', $this->answersFor($babB, 'pre', true));
        $this->finishLesson($babB->lessons()->first());
        $this->takeTest($babB, 'post', $this->answersFor($babB, 'post', true));

        $this->get(route('course.learn', $course->slug))->assertRedirect(route('course.completed', $course->slug));
        $this->get(route('course.completed', $course->slug))->assertOk()->assertSee('Selamat');

        // The admin sees the student's attempts, with the AI's reasoning on the essay.
        $this->actingAs($admin)->get(route('admin.curriculum.show', $course).'?tab=jawaban')
            ->assertOk()->assertSee($student->email)->assertSee('Maknanya sesuai.');
    }

    public function test_admin_builds_curriculum(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'builder']);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $this->get(route('admin.curriculum.show', $this->course))->assertOk()->assertSee('Bab 1');

        $this->post(route('admin.sections.store', $this->course), ['title' => 'Bab 3'])->assertSessionHasNoErrors();
        $bab3 = $this->course->sections()->where('title', 'Bab 3')->firstOrFail();

        $this->post(route('admin.curriculum.lessons.store', $bab3), ['title' => 'Video baru', 'type' => 'video', 'youtube_video_id' => 'https://youtu.be/dQw4w9WgXcQ?si=x'])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.curriculum.lessons.store', $bab3), ['title' => 'Kosong', 'type' => 'text'])->assertSessionHasErrors('content');

        $this->post(route('admin.sections.move', [$bab3, 'up']));
        $this->assertSame(['Bab 1', 'Bab 3', 'Bab 2'], $this->course->sections()->pluck('title')->all());

        $this->post(route('admin.questions.store', [$bab3, 'pre']), ['type' => 'true_false', 'question' => 'Langit hijau?', 'correct' => ['false']])
            ->assertSessionHasNoErrors();
        $this->assertSame('Salah', CourseQuestion::where('question', 'Langit hijau?')->first()->options()->where('is_correct', true)->value('text'));

        $this->post(route('admin.questions.store', [$bab3, 'post']), ['type' => 'single', 'question' => 'Dua benar?', 'options' => [['text' => 'a'], ['text' => 'b']], 'correct' => ['0', '1']])
            ->assertSessionHasErrors('correct');
    }
}
