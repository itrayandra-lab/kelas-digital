<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LearnerAreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_assessments_and_courses_get_their_own_pages(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $school = CourseCategory::create(['name' => 'Sekolah Kosmetik', 'description' => '-']);
        $program = CourseCategory::create(['name' => 'Formulasi', 'description' => '-', 'parent_id' => $school->id]);
        $make = function (string $title, bool $assessment) use ($program) {
            $course = Course::create([
                'title' => $title, 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0, 'is_assessment' => $assessment,
                'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'course_category_id' => $program->id, 'level' => 'Beginner',
                'assessment_start_datetime' => $assessment ? now()->subDay() : null,
            ]);
            $section = CourseSection::create(['course_id' => $course->id, 'title' => 'Bagian 1', 'order' => 1, 'is_free' => true]);
            $section->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'single', 'question' => 'A?', 'order' => 1]);

            return $course;
        };
        $test = $make('Tes Kesiapan Kerja', true);
        $class = $make('Dasar Formulasi', false);

        $ani = User::factory()->create(['username' => 'ani'])->assignRole('student');
        foreach ([$test, $class] as $course) {
            Enrollment::create(['user_id' => $ani->id, 'course_id' => $course->id, 'status' => 'active', 'payment_status' => 'completed']);
        }

        $this->actingAs($ani);
        // Home: the unfinished assessment is a to-do, the class is the one to continue.
        $this->get(route('dashboard'))->assertOk()->assertSee('Perlu dikerjakan')->assertSee('Tes Kesiapan Kerja')->assertSee('Dasar Formulasi');
        $this->get(route('dashboard.assessments'))->assertOk()->assertSee('Tes Kesiapan Kerja')->assertDontSee('Dasar Formulasi');
        $this->get(route('dashboard.courses'))->assertOk()->assertSee('Sekolah Kosmetik › Formulasi')->assertSee('Dasar Formulasi')->assertDontSee('Tes Kesiapan Kerja');
        // No site header or footer, only the learner menu.
        $this->get(route('profile.index'))->assertOk()->assertSee('Menu peserta')->assertDontSee('site-footer');
        // Staff get the same plain page, with a way back to their panel instead of the learner menu.
        $this->actingAs(User::factory()->create(['username' => 'staf'])->assignRole('admin'));
        foreach (['profile.index', 'profile.edit', 'profile.change-password'] as $page) {
            $this->get(route($page))->assertOk()->assertDontSee('site-footer')->assertSee('Panel admin')->assertDontSee('Kelas Saya');
        }
    }

    public function test_a_learner_adds_optional_biodata_and_a_photo(): void
    {
        Storage::fake('public');
        $this->seed(RolePermissionSeeder::class);
        $ani = User::factory()->create(['username' => 'ani', 'email' => 'ani@gmail.com'])->assignRole('student');
        $form = ['name' => 'Ani', 'username' => 'ani', 'email' => 'ani@gmail.com'];

        $this->actingAs($ani)->put(route('profile.update'), $form + [
            'phone' => '0812 3456 7890', 'job_title' => 'Staf Marketing', 'avatar' => UploadedFile::fake()->image('me.jpg'),
        ])->assertSessionHasNoErrors();
        $ani->refresh();
        $this->assertSame(['0812 3456 7890', 'Staf Marketing'], [$ani->phone, $ani->job_title]);
        Storage::disk('public')->assertExists($ani->avatar);
        $this->get(route('course.index'))->assertSee(asset('storage/'.$ani->avatar), false);

        $this->put(route('profile.update'), $form + ['phone' => 'bukan nomor'])->assertSessionHasErrors('phone');
        $this->put(route('profile.update'), $form + ['avatar' => UploadedFile::fake()->create('virus.svg', 10, 'image/svg+xml')])->assertSessionHasErrors('avatar');

        $old = $ani->avatar;
        $this->put(route('profile.update'), $form + ['remove_avatar' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($ani->fresh()->avatar);
        Storage::disk('public')->assertMissing($old);
    }
}
