<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Enrollment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_class_stays_a_draft_until_an_admin_publishes_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $program = CourseCategory::create(['name' => 'SEO', 'parent_id' => CourseCategory::where('slug', 'amaizing-class')->value('id')]);
        $pakar = User::factory()->create(['username' => 'pakarseo'])->assignRole('pakar');
        $pakar->schools()->attach($program->parent_id);

        $this->actingAs($pakar)->post(route('admin.courses.store'), [
            'title' => 'Kelas Draf', 'description' => 'Belajar.', 'course_type' => 'free', 'level' => 'Beginner', 'course_category_id' => $program->id,
        ])->assertSessionHasNoErrors();
        $course = Course::where('title', 'Kelas Draf')->firstOrFail();
        $this->assertFalse($course->is_published);

        // The pakar can open it but not publish it.
        $this->get(route('course.show', $course->slug))->assertOk()->assertSee('Draf');
        // The school page tells them why the program still says "coming soon" to visitors.
        $this->get(route('school.show', 'amaizing-class'))->assertSee('1 kelas masih draf');
        $this->get(route('admin.courses.index'))->assertSee('Admin yang menerbitkan');
        $this->put(route('admin.courses.publish', $course), ['is_published' => 1])->assertForbidden();

        // Visitors and other learners get a 404 and don't find it in the catalog; an enrolled learner keeps access.
        auth()->logout();
        $this->get(route('course.show', $course->slug))->assertNotFound();
        $this->get(route('school.show', 'amaizing-class'))->assertDontSee('masih draf');
        $this->assertFalse(Course::listed()->whereKey($course->id)->exists());
        $learner = User::factory()->create(['username' => 'pesertadraf']);
        $this->actingAs($learner)->get(route('course.show', $course->slug))->assertNotFound();
        $this->post(route('course.enroll', $course->slug))->assertNotFound();
        $enrolled = User::factory()->create(['username' => 'pesertalama']);
        Enrollment::create(['user_id' => $enrolled->id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now(), 'payment_status' => 'completed']);
        $this->actingAs($enrolled)->get(route('course.show', $course->slug))->assertOk();

        $admin = User::factory()->create(['username' => 'adminterbit'])->assignRole('admin');
        $this->actingAs($admin)->put(route('admin.courses.publish', $course), ['is_published' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($course->fresh()->is_published);
        auth()->logout();
        $this->get(route('course.show', $course->slug))->assertOk();
        $this->assertTrue(Course::listed()->whereKey($course->id)->exists());
    }
}
