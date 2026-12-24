<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Enrollment;
use App\Models\Expert;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_class_saved_as_a_draft_stays_hidden_until_it_is_published(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $program = CourseCategory::create(['name' => 'SEO', 'parent_id' => CourseCategory::where('slug', 'amaizing-class')->value('id')]);
        $pakar = User::factory()->create(['username' => 'pakarseo'])->assignRole('pakar');
        $pakar->schools()->attach($program->parent_id);

        $this->actingAs($pakar)->post(route('admin.courses.store'), [
            'title' => 'Kelas Draf', 'description' => 'Belajar.', 'course_type' => 'free', 'level' => 'Beginner', 'course_category_id' => $program->id, 'is_published' => 0,
        ])->assertSessionHasNoErrors();
        $course = Course::where('title', 'Kelas Draf')->firstOrFail();
        $this->assertFalse($course->is_published);

        // The pakar can open it.
        $this->get(route('course.show', $course->slug))->assertOk()->assertSee('Draf');
        // The school page tells them why the program still says "coming soon" to visitors.
        $this->get(route('school.show', 'amaizing-class'))->assertSee('1 kelas masih draf');
        // A mentor saves a draft too, and publishes it when it is ready.
        $mentor = User::factory()->create(['username' => 'mentorseo'])->assignRole('mentor');
        $this->actingAs($mentor)->post(route('admin.courses.store'), [
            'expert_id' => Expert::create(['name' => 'Pakar SEO', 'user_id' => $pakar->id])->id, 'title' => 'Kelas Mentor', 'description' => 'Belajar.', 'course_type' => 'free', 'level' => 'Beginner', 'course_category_id' => $program->id, 'is_published' => 0,
        ])->assertSessionHasNoErrors();
        $mine = Course::where('title', 'Kelas Mentor')->firstOrFail();
        $this->assertFalse($mine->is_published);
        $this->get(route('admin.courses.index'))->assertSee('Terbitkan');
        $this->put(route('admin.courses.publish', $mine), ['is_published' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($mine->fresh()->is_published);
        // ... but not someone else's class.
        $this->put(route('admin.courses.publish', $course), ['is_published' => 0])->assertForbidden();
        $mine->update(['is_published' => false]);
        $this->actingAs($pakar);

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

        // The pakar publishes it, and can choose "Tampilkan sekarang" straight away for the next one.
        $this->actingAs($pakar)->put(route('admin.courses.publish', $course), ['is_published' => 1])->assertSessionHasNoErrors();
        $this->post(route('admin.courses.store'), [
            'title' => 'Kelas Langsung', 'description' => 'Belajar.', 'course_type' => 'free', 'level' => 'Beginner', 'course_category_id' => $program->id, 'is_published' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Course::where('title', 'Kelas Langsung')->value('is_published'));
        $this->assertTrue($course->fresh()->is_published);
        auth()->logout();
        $this->get(route('course.show', $course->slug))->assertOk();
        $this->assertTrue(Course::listed()->whereKey($course->id)->exists());
    }
}
