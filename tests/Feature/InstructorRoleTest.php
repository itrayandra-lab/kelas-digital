<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstructorRoleTest extends TestCase
{
    use RefreshDatabase;

    private function course(string $title, CourseCategory $category, ?User $maker = null): Course
    {
        return Course::create([
            'title' => $title, 'instructor' => 'Tim', 'description' => 'Kelas.', 'course_type' => 'paid', 'price' => 50000,
            'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'course_category_id' => $category->id, 'level' => 'Beginner',
            'created_by' => $maker?->id,
        ]);
    }

    public function test_a_mentor_only_manages_the_classes_they_made_and_a_pakar_those_of_their_schools(): void
    {
        $this->seed(RolePermissionSeeder::class);
        // The migration makes the four schools; a program sits under each.
        $ai = CourseCategory::create(['name' => 'SEO & AEO', 'parent_id' => CourseCategory::where('slug', 'amaizing-class')->value('id')]);
        $cosmetics = CourseCategory::create(['name' => 'Formulasi', 'parent_id' => CourseCategory::where('slug', 'sekolah-kosmetik-indonesia')->value('id')]);

        $pakar = User::factory()->create(['username' => 'pakarai'])->assignRole('pakar');
        $pakar->schools()->attach($ai->parent_id);
        $mentor = User::factory()->create(['username' => 'mentorseo', 'supervisor_id' => $pakar->id])->assignRole('mentor');
        $other = User::factory()->create(['username' => 'mentorlain'])->assignRole('mentor');

        $mine = $this->course('Kelas SEO Mentor', $ai, $mentor);
        $team = $this->course('Kelas AEO Tim', $ai, $other);
        $foreign = $this->course('Kelas Formulasi', $cosmetics);
        $later = Lesson::create(['course_id' => $mine->id, 'section_id' => CourseSection::create(['course_id' => $mine->id, 'title' => 'Modul 01', 'order' => 1])->id,
            'title' => 'Materi', 'type' => 'text', 'content' => '<p>a</p>', 'order' => 1]);

        // Mentor: only their own class, in the list and behind every admin page of a class.
        $this->actingAs($mentor);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.courses.index'))->assertOk()->assertSee('Kelas SEO Mentor')->assertDontSee('Kelas AEO Tim')->assertDontSee('Kelas Formulasi');
        $this->get(route('admin.curriculum.show', $mine))->assertOk();
        $this->post(route('admin.sections.store', $mine), ['title' => 'Modul 02'])->assertSessionHasNoErrors();
        $this->get(route('admin.curriculum.show', $team))->assertForbidden();
        $this->get(route('admin.courses.edit', $foreign->id))->assertForbidden();
        $this->get(route('course.lesson', [$mine->slug, $later]))->assertOk()->assertSee('Mode admin');

        // A new class lands in their pakar's school only, and is theirs.
        $form = ['title' => 'Kelas GEO', 'description' => 'Belajar GEO.', 'course_type' => 'free', 'level' => 'Beginner'];
        $this->post(route('admin.courses.store'), $form + ['course_category_id' => $cosmetics->id])->assertSessionHasErrors('course_category_id');
        $this->post(route('admin.courses.store'), $form + ['course_category_id' => $ai->id])->assertSessionHasNoErrors();
        $this->assertSame($mentor->id, Course::where('title', 'Kelas GEO')->value('created_by'));

        // Everything else stays closed.
        foreach (['admin.users.index', 'admin.payments.index', 'admin.vouchers.index', 'admin.site-settings.index', 'admin.course-categories.index', 'admin.articles.index', 'admin.events.index'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
        $this->delete(route('admin.courses.destroy', $mine->id))->assertForbidden();

        // A mentor who has made nothing sees an empty list.
        $this->actingAs(User::factory()->create(['username' => 'mentorbaru'])->assignRole('mentor'));
        $this->get(route('admin.courses.index'))->assertOk()->assertDontSee('Kelas SEO Mentor')->assertDontSee('Kelas AEO Tim');

        // Pakar: every class in their school, their mentors' included, but not other schools.
        $this->actingAs($pakar);
        $this->get(route('admin.courses.index'))->assertOk()->assertSee('Kelas SEO Mentor')->assertSee('Kelas AEO Tim')->assertSee('Kelas GEO')->assertDontSee('Kelas Formulasi');
        $this->get(route('admin.curriculum.show', $team))->assertOk();
        $this->get(route('admin.curriculum.show', $foreign))->assertForbidden();
    }

    public function test_event_staff_only_run_events(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'panitia2'])->assignRole('event-staff'));

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.events.index'));
        $this->get(route('admin.events.index'))->assertOk();
        $this->get(route('admin.events.scan-picker'))->assertOk();
        foreach (['admin.courses.index', 'admin.articles.index', 'admin.users.index', 'admin.payments.index', 'admin.site-settings.index'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
    }

    public function test_content_managers_manage_articles_only(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'penulis'])->assignRole('content-manager'));

        foreach (['admin.dashboard', 'admin.articles.index', 'admin.authors.index', 'admin.article-categories.index', 'admin.tags.index', 'admin.hero-slider.index'] as $name) {
            $this->get(route($name))->assertOk();
        }
        foreach (['admin.site-settings.index', 'admin.courses.index', 'admin.users.index', 'admin.payments.index', 'admin.vouchers.index'] as $name) {
            $this->get(route($name))->assertForbidden();
        }

        $this->assertFalse(User::factory()->create(['username' => 'murid'])->assignRole('student')->can('manage site settings'));
    }
}
