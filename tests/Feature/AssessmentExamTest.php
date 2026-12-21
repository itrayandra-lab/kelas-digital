<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\QuizAttempt;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_parts_follow_their_hours_and_leaving_the_screen_restarts_after_three_warnings(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(now()->setTime(14, 30));

        $course = Course::create([
            'title' => 'Final Assessment', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0,
            'is_assessment' => true, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'level' => 'Beginner',
        ]);
        $choice = CourseSection::create(['course_id' => $course->id, 'title' => 'Single Choice', 'order' => 1,
            'opens_at' => now()->setTime(14, 45), 'closes_at' => now()->setTime(15, 25)]);
        $essay = CourseSection::create(['course_id' => $course->id, 'title' => 'Essay', 'order' => 2,
            'opens_at' => now()->setTime(16, 30), 'closes_at' => now()->setTime(17, 10)]);
        foreach ([1, 2, 3] as $n) {
            $q = $choice->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'single', 'question' => "Soal $n", 'order' => $n]);
            $q->options()->createMany([['text' => 'Benar', 'is_correct' => true], ['text' => 'Salah', 'is_correct' => false]]);
        }
        $essay->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'essay', 'question' => 'Ceritakan.', 'order' => 1]);

        $rina = User::factory()->create(['username' => 'rina'])->assignRole('student');
        Enrollment::create(['user_id' => $rina->id, 'course_id' => $course->id, 'status' => 'active', 'payment_status' => 'completed']);
        $this->actingAs($rina);
        $part = fn (string $action, ?CourseSection $s = null) => route('assessment.'.$action, [$course->slug, $s ?? $choice]);

        // The class flow sends participants to the room, which lists the hours.
        $this->get(route('course.learn', $course->slug))->assertRedirect(route('assessment.room', $course->slug));
        $this->get(route('assessment.room', $course->slug))->assertOk()
            ->assertSeeInOrder(['14.45', 'Single Choice', 'Belum dibuka', 'Istirahat 65 menit', '16.30', 'Essay'])
            ->assertSee('±4 menit'); // one assessment essay gets 4 minutes

        // Before its hour a part can't be started.
        $this->postJson($part('start'))->assertJson(['status' => 'soon']);
        $this->assertSame(0, QuizAttempt::count());

        // Joining ten minutes late leaves 30 minutes, and the question never shows which option is right.
        $this->travelTo(now()->setTime(14, 55));
        $start = $this->postJson($part('start'))->assertJson(['status' => 'question', 'index' => 0, 'total' => 3, 'closesIn' => 30 * 60]);
        $this->assertArrayNotHasKey('is_correct', $start->json('question.options.0'));
        $first = $start->json('question.options.0.id');
        $this->postJson($part('answer'), ['index' => 0, 'answer' => $first])->assertJson(['index' => 1]);
        // The next part waits for its hour while this one is still going.
        $this->postJson($part('start', $essay))->assertJson(['status' => 'soon']);

        // Three warnings are counted; the fourth time the part starts over from question 1.
        foreach ([1, 2, 3] as $n) {
            $this->postJson($part('violation'), ['reason' => 'Pindah tab'])->assertJson(['violations' => $n, 'restarted' => false, 'index' => 1]);
            // A blur and a tab switch from one action arrive together and count once.
            $this->postJson($part('violation'), ['reason' => 'Pindah jendela'])->assertJson(['violations' => $n]);
            $this->travel(4)->seconds();
        }
        $this->postJson($part('violation'), ['reason' => 'Pindah tab'])->assertJson(['restarted' => true, 'index' => 0, 'violations' => 0, 'restarts' => 1]);
        $this->assertSame([], QuizAttempt::first()->answers);

        // At closing time the part is handed in with what was answered, and nothing more can be sent.
        $this->postJson($part('answer'), ['index' => 0, 'answer' => $first]);
        $this->travelTo(now()->setTime(15, 25));
        $this->getJson($part('state'))->assertJson(['status' => 'done']);
        $attempt = QuizAttempt::first();
        $this->assertNotSame('in_progress', $attempt->status);
        $this->assertSame(33, $attempt->score);
        $this->postJson($part('start'))->assertJson(['status' => 'done']);
        $this->assertSame(1, QuizAttempt::count());

        // Once every earlier part is handed in, the next one opens right away instead of after the break.
        $this->get(route('assessment.room', $course->slug))->assertDontSee('Waktunya istirahat')->assertSee('Essay');
        $this->postJson($part('start', $essay))->assertJson(['status' => 'question', 'index' => 0]);
    }

    public function test_parts_sharing_one_window_are_still_taken_in_order(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(now()->setTime(14, 30));
        $course = Course::create([
            'title' => 'Satu Jendela', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0,
            'is_assessment' => true, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'level' => 'Beginner',
        ]);
        $parts = [];
        foreach ([1, 2, 3] as $n) {
            $parts[$n] = CourseSection::create(['course_id' => $course->id, 'title' => "Part $n", 'order' => $n,
                'opens_at' => now()->setTime(14, 0), 'closes_at' => now()->setTime(18, 0)]);
            $q = $parts[$n]->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'single', 'question' => "Soal $n", 'order' => 1]);
            $q->options()->createMany([['text' => 'Benar', 'is_correct' => true], ['text' => 'Salah', 'is_correct' => false]]);
        }
        $rina = User::factory()->create(['username' => 'rina2'])->assignRole('student');
        Enrollment::create(['user_id' => $rina->id, 'course_id' => $course->id, 'status' => 'active', 'payment_status' => 'completed']);
        $this->actingAs($rina);
        $route = fn (string $action, int $n) => route('assessment.'.$action, [$course->slug, $parts[$n]]);

        // All three are inside their hours, but Part 3 and Part 2 wait for the part before them.
        $this->postJson($route('start', 3))->assertJson(['status' => 'waiting']);
        $this->postJson($route('start', 2))->assertJson(['status' => 'waiting']);
        $this->assertSame(0, QuizAttempt::count());
        $this->get(route('assessment.room', $course->slug))->assertOk()->assertSee('Selesaikan bagian sebelumnya');

        // Part 1 is handed in: Part 2 opens, Part 3 still waits.
        $first = $this->postJson($route('start', 1))->assertJson(['status' => 'question'])->json('question.options.0.id');
        $this->postJson($route('start', 2))->assertJson(['status' => 'waiting']); // still in progress is not handed in
        $this->postJson($route('answer', 1), ['index' => 0, 'answer' => $first]);
        $this->postJson($route('start', 2))->assertJson(['status' => 'question']);
        $this->postJson($route('start', 3))->assertJson(['status' => 'waiting']);

        // A part nobody started but whose hours are over does not lock the rest.
        $this->travelTo(now()->setTime(18, 0));
        $this->getJson($route('state', 3))->assertJson(['status' => 'closed']);
    }

    public function test_an_assessment_without_date_or_hours_stays_hidden_from_participants(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $course = Course::create([
            'title' => 'Belum Dijadwalkan', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0,
            'is_assessment' => true, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'level' => 'Beginner', 'access_code' => 'RAYA-BELUM',
        ]);
        $section = CourseSection::create(['course_id' => $course->id, 'title' => 'Bagian 1', 'order' => 1]);
        $section->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'essay', 'question' => 'A?', 'order' => 1]);
        $rina = User::factory()->create(['username' => 'rina3'])->assignRole('student');
        Enrollment::create(['user_id' => $rina->id, 'course_id' => $course->id, 'status' => 'active', 'payment_status' => 'completed']);
        $this->actingAs($rina);

        $this->get(route('dashboard.assessments'))->assertOk()->assertDontSee('Belum Dijadwalkan');
        $this->get(route('assessment.room', $course->slug))->assertRedirect(route('dashboard.assessments'));
        $this->postJson(route('assessment.start', [$course->slug, $section]))->assertNotFound();
        $this->post(route('assessment.join.submit'), ['kode' => 'RAYA-BELUM'])->assertSessionHasErrors('kode');

        // Once a date is set it shows up.
        $course->update(['assessment_start_datetime' => now()->subHour()]);
        $this->get(route('dashboard.assessments'))->assertSee('Belum Dijadwalkan');
        $this->get(route('assessment.room', $course->slug))->assertOk();
    }

    public function test_admin_can_walk_through_the_exam_as_a_participant_without_saving(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $course = Course::create([
            'title' => 'Simulasi', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0,
            'is_assessment' => true, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'level' => 'Beginner',
        ]); // no schedule on purpose: the simulation ignores it
        $section = CourseSection::create(['course_id' => $course->id, 'title' => 'Part 1', 'order' => 1]);
        foreach ([1, 2] as $n) {
            $q = $section->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'single', 'question' => "Soal $n", 'order' => $n]);
            $q->options()->createMany([['text' => 'Benar', 'is_correct' => true], ['text' => 'Salah', 'is_correct' => false]]);
        }
        $second = CourseSection::create(['course_id' => $course->id, 'title' => 'Part 2', 'order' => 2]);
        $second->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'essay', 'question' => 'Esai', 'order' => 1]);
        $admin = User::factory()->create(['username' => 'adm'])->assignRole('admin');
        $this->actingAs($admin);
        $url = fn (string $n) => route("admin.assessments.simulation.$n", [$course, $section]);

        // Every part is open in the simulation, none locked behind the one before it.
        $this->get(route('admin.assessments.simulation', $course))->assertOk()->assertSee('Mode simulasi admin')->assertSee('Part 1')
            ->assertSee('Part 2')->assertDontSee('Terlewat')->assertDontSee('Selesaikan bagian sebelumnya');
        $this->get($url('exam'))->assertOk();
        $this->postJson($url('start'))->assertJson(['status' => 'question', 'index' => 0, 'total' => 2]);
        $this->postJson($url('answer'), ['index' => 0, 'answer' => 1])->assertJson(['index' => 1]);
        $this->postJson($url('answer'), ['index' => 1, 'answer' => 1])->assertJson(['status' => 'done']);
        $this->get(route('admin.assessments.simulation', $course))->assertSee('Selesai');
        $this->post(route('admin.assessments.simulation.reset', $course));
        $this->getJson($url('state'))->assertJson(['status' => 'ready']);
        $this->assertSame(0, QuizAttempt::count());

        // A part of another assessment is not found under this one.
        $otherCourse = Course::create(['title' => 'Assessment lain'] + $course->only(['instructor', 'description', 'course_type', 'price', 'is_assessment', 'thumbnail', 'trailer_video_id', 'level']));
        $other = CourseSection::create(['course_id' => $otherCourse->id, 'title' => 'Lain', 'order' => 1]);
        $this->getJson(route('admin.assessments.simulation.state', [$course, $other]))->assertNotFound();
    }

    public function test_a_participant_never_sees_a_score_or_pass_mark_for_an_assessment(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $course = Course::create([
            'title' => 'Asesmen Rahasia', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0, 'assessment_start_datetime' => now()->subHour(),
            'is_assessment' => true, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'level' => 'Beginner', 'access_code' => 'RAYA-RHS',
        ]);
        $section = CourseSection::create(['course_id' => $course->id, 'title' => 'Bagian 1', 'order' => 1]);
        $user = User::factory()->create(['username' => 'rahasia1'])->assignRole('student');
        Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id, 'status' => 'active', 'payment_status' => 'completed']);
        QuizAttempt::create(['user_id' => $user->id, 'course_id' => $course->id, 'section_id' => $section->id, 'kind' => 'post', 'status' => 'graded', 'score' => 87, 'passed' => true, 'answers' => []]);
        $this->actingAs($user);

        $this->get(route('dashboard.assessments'))->assertOk()->assertDontSee('nilai 87');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Lulus')->assertDontSee('Belum lulus')->assertDontSee('>87<', false);
    }

    public function test_only_enrolled_participants_reach_the_exam(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $course = Course::create([
            'title' => 'Tes', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0,
            'is_assessment' => true, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'level' => 'Beginner',
        ]);
        $section = CourseSection::create(['course_id' => $course->id, 'title' => 'Bagian 1', 'order' => 1]);
        $section->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'essay', 'question' => 'A?', 'order' => 1]);

        $this->actingAs(User::factory()->create(['username' => 'luar'])->assignRole('student'))
            ->postJson(route('assessment.start', [$course->slug, $section]))->assertForbidden();
    }

    public function test_admin_schedules_parts_on_one_day_and_watches_them_live(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'adm'])->assignRole('admin');
        $this->actingAs($admin);

        $parts = [
            ['title' => 'Single Choice', 'start' => '14:45', 'end' => '15:25'],
            ['title' => 'Essay', 'start' => '16:00', 'end' => '15:20'],
        ];
        // A part must end after it starts; parts may overlap each other (see the next save).
        $this->post(route('admin.assessments.store'), ['title' => 'Final', 'description' => '-', 'date' => '2026-12-17', 'parts' => $parts])
            ->assertSessionHasErrors('parts.1.end');

        $parts[1] = ['title' => 'Essay', 'start' => '16:30', 'end' => '17:10'];
        $this->post(route('admin.assessments.store'), ['title' => 'Final', 'description' => '-', 'date' => '2026-12-17', 'parts' => $parts])
            ->assertSessionHasNoErrors();
        $course = Course::where('title', 'Final')->sole();
        $this->assertSame('2026-12-17 14:45', $course->assessment_start_datetime->format('Y-m-d H:i'));
        $this->assertSame('2026-12-17 17:10', $course->assessment_end_datetime->format('Y-m-d H:i'));
        [$choice, $essay] = $course->sections()->orderBy('order')->get()->all();
        $this->assertSame('16:30', $essay->opens_at->format('H:i'));

        // An edit renames a part and drops the empty one; a part with questions is never dropped.
        $choice->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'essay', 'question' => 'A?', 'order' => 1]);
        $this->put(route('admin.assessments.update', $course), ['title' => 'Final', 'description' => '-', 'date' => '2026-12-17',
            'parts' => [['id' => $essay->id, 'title' => 'Esai', 'start' => '16:30', 'end' => '17:10']]])->assertSessionHas('success');
        $this->assertEqualsCanonicalizing(['Single Choice', 'Esai'], $course->sections()->pluck('title')->all());

        $this->get(route('admin.assessments.live', $course))->assertOk();
        $this->getJson(route('admin.assessments.live.data', $course))->assertOk()->assertJsonStructure(['counts', 'sections', 'people', 'board']);
    }

    public function test_parts_can_be_saved_without_times_even_when_dated(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'adm'])->assignRole('admin');
        $this->actingAs($admin);

        $this->post(route('admin.assessments.store'), [
            'title' => 'Tanpa Jam', 'description' => '-', 'date' => '2026-12-17',
            'parts' => [
                ['title' => 'Bagian 1', 'start' => '', 'end' => ''],
                ['title' => 'Bagian 2', 'start' => '00:00', 'end' => '00:00'],
            ],
        ])->assertSessionHasNoErrors();

        $course = Course::where('title', 'Tanpa Jam')->sole();
        $this->assertNull($course->assessment_start_datetime);
        $this->assertNull($course->assessment_end_datetime);
        $this->assertTrue($course->sections()->get()->every(fn ($s) => $s->opens_at === null && $s->closes_at === null));

        // A last part with only a start time must not be shut by the earlier part's closing time.
        $this->post(route('admin.assessments.store'), [
            'title' => 'Akhir Terbuka', 'description' => '-', 'date' => '2026-12-17',
            'parts' => [
                ['title' => 'Bagian 1', 'start' => '14:45', 'end' => '15:10'],
                ['title' => 'Bagian 2', 'start' => '16:30', 'end' => ''],
            ],
        ])->assertSessionHasNoErrors();
        $open = Course::where('title', 'Akhir Terbuka')->sole();
        $this->assertSame('2026-12-17 14:45', $open->assessment_start_datetime->format('Y-m-d H:i'));
        $this->assertNull($open->assessment_end_datetime);
    }
}
