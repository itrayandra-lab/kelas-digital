<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseSection;
use App\Models\Expert;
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
        $expert = Expert::create(['name' => 'Pakar AI', 'user_id' => $pakar->id]);
        $mentor = User::factory()->create(['username' => 'mentorseo'])->assignRole('mentor');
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

        // A new class needs a pakar who teaches in its school, and is theirs.
        $form = ['title' => 'Kelas GEO', 'description' => 'Belajar GEO.', 'course_type' => 'free', 'level' => 'Beginner'];
        $this->post(route('admin.courses.store'), $form + ['course_category_id' => $ai->id])->assertSessionHasErrors('expert_id');
        $this->post(route('admin.courses.store'), $form + ['course_category_id' => $cosmetics->id, 'expert_id' => $expert->id])->assertSessionHasErrors('expert_id');
        $this->post(route('admin.courses.store'), $form + ['course_category_id' => $ai->id, 'expert_id' => $expert->id])->assertSessionHasNoErrors();
        $this->assertSame($mentor->id, Course::where('title', 'Kelas GEO')->value('created_by'));

        // Everything else stays closed (vouchers are open, but only for their own classes: StaffRequestsTest).
        foreach (['admin.users.index', 'admin.payments.index', 'admin.site-settings.index', 'admin.course-categories.index', 'admin.articles.index', 'admin.events.index'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
        $this->delete(route('admin.courses.destroy', $mine->id))->assertForbidden();

        // A mentor who has made nothing sees an empty list.
        $this->actingAs(User::factory()->create(['username' => 'mentorbaru'])->assignRole('mentor'));
        $this->get(route('admin.courses.index'))->assertOk()->assertDontSee('Kelas SEO Mentor')->assertDontSee('Kelas AEO Tim');

        // Pakar: every class in their school, mentors' included, but not other schools.
        $this->actingAs($pakar);
        $this->get(route('admin.courses.index'))->assertOk()->assertSee('Kelas SEO Mentor')->assertSee('Kelas AEO Tim')->assertSee('Kelas GEO')->assertDontSee('Kelas Formulasi');
        $this->get(route('admin.curriculum.show', $team))->assertOk();
        $this->get(route('admin.curriculum.show', $foreign))->assertForbidden();
    }

    public function test_pakar_and_mentor_of_a_class_follow_the_school_and_who_saves_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $aiSchool = CourseCategory::where('slug', 'amaizing-class')->value('id');
        $ai = CourseCategory::create(['name' => 'SEO & AEO', 'parent_id' => $aiSchool]);
        $cosmetics = CourseCategory::create(['name' => 'Formulasi', 'parent_id' => CourseCategory::where('slug', 'sekolah-kosmetik-indonesia')->value('id')]);

        $pakarAi = User::factory()->create(['name' => 'Pakar AI', 'username' => 'pakarai'])->assignRole('pakar');
        $pakarAi->schools()->attach($aiSchool);
        $expertAi = Expert::create(['name' => 'Pakar AI', 'user_id' => $pakarAi->id]);
        $pakarKos = User::factory()->create(['name' => 'Pakar Kosmetik', 'username' => 'pakarkos'])->assignRole('pakar');
        $pakarKos->schools()->attach($cosmetics->parent_id);
        $expertKos = Expert::create(['name' => 'Pakar Kosmetik', 'user_id' => $pakarKos->id]);
        $mentorAi = User::factory()->create(['name' => 'Mentor AI', 'username' => 'mentorai'])->assignRole('mentor');
        $mentorKos = User::factory()->create(['name' => 'Mentor Kosmetik', 'username' => 'mentorkos'])->assignRole('mentor');
        $form = ['description' => 'Isi.', 'course_type' => 'free', 'level' => 'Beginner', 'course_category_id' => $ai->id];

        // Admin: the pakar must teach in the class's school; the mentor can be any mentor.
        $this->actingAs(User::factory()->create(['username' => 'admin9'])->assignRole('admin'));
        $this->get(route('admin.courses.create'))->assertOk()->assertSee('Pakar')->assertSee('Mentor');
        $this->post(route('admin.courses.store'), $form + ['title' => 'Salah Sekolah', 'expert_id' => $expertKos->id])->assertSessionHasErrors('expert_id');
        $this->post(route('admin.courses.store'), $form + ['title' => 'Bukan Mentor', 'expert_id' => $expertAi->id, 'mentor_id' => $pakarKos->id])->assertSessionHasErrors('mentor_id');
        $this->post(route('admin.courses.store'), $form + ['title' => 'Kelas Admin', 'expert_id' => $expertAi->id, 'mentor_id' => $mentorAi->id])->assertSessionHasNoErrors();
        $byAdmin = Course::where('title', 'Kelas Admin')->firstOrFail();
        $this->assertSame([$expertAi->id, $mentorAi->id, 'Pakar AI'], [$byAdmin->expert_id, $byAdmin->mentor_id, $byAdmin->instructor]);

        // The mentor set by the admin can open the class, though they didn't make it.
        $this->actingAs($mentorAi)->get(route('admin.courses.edit', $byAdmin->id))->assertOk()->assertSee('Pakar AI');

        // Pakar: they are the pakar; they pick any mentor.
        $this->actingAs($pakarAi);
        $this->post(route('admin.courses.store'), $form + ['title' => 'Kelas Pakar', 'mentor_id' => $pakarKos->id])->assertSessionHasErrors('mentor_id');
        $this->post(route('admin.courses.store'), $form + ['title' => 'Kelas Pakar', 'expert_id' => $expertKos->id, 'mentor_id' => $mentorKos->id])->assertSessionHasNoErrors();
        $byPakar = Course::where('title', 'Kelas Pakar')->firstOrFail();
        $this->assertSame([$expertAi->id, $mentorKos->id], [$byPakar->expert_id, $byPakar->mentor_id]);

        // Mentor: they are the mentor and pick any pakar who teaches in the class's school.
        $this->actingAs($mentorAi);
        $this->get(route('admin.courses.create'))->assertOk()->assertSee('Pakar AI')->assertSee('Pakar Kosmetik');
        $this->post(route('admin.courses.store'), $form + ['title' => 'Kelas Mentor', 'expert_id' => $expertKos->id])->assertSessionHasErrors('expert_id');
        $this->post(route('admin.courses.store'), $form + ['title' => 'Kelas Mentor', 'expert_id' => $expertAi->id])->assertSessionHasNoErrors();
        $this->post(route('admin.courses.store'), ['course_category_id' => $cosmetics->id] + $form + ['title' => 'Kelas Mentor Kosmetik', 'expert_id' => $expertKos->id])->assertSessionHasNoErrors();
        $byMentor = Course::where('title', 'Kelas Mentor')->firstOrFail();
        $this->assertSame([$expertAi->id, $mentorAi->id, 'Pakar AI'], [$byMentor->expert_id, $byMentor->mentor_id, $byMentor->instructor]);
        $this->assertSame($expertKos->id, Course::where('title', 'Kelas Mentor Kosmetik')->value('expert_id'));

        // Saving a class as a mentor keeps its pakar and mentor.
        $this->put(route('admin.courses.update', $byAdmin->id), $form + ['title' => 'Kelas Admin', 'expert_id' => $expertKos->id, 'mentor_id' => ''])->assertSessionHasNoErrors();
        $this->assertSame([$expertAi->id, $mentorAi->id], [$byAdmin->fresh()->expert_id, $byAdmin->fresh()->mentor_id]);

        // Another pakar of the same school can save the class without losing its mentor, who isn't theirs.
        $pakarKos->schools()->attach($aiSchool);
        $this->actingAs($pakarKos)->put(route('admin.courses.update', $byAdmin->id), $form + ['title' => 'Kelas Admin', 'mentor_id' => $mentorAi->id])->assertSessionHasNoErrors();
        $this->assertSame($mentorAi->id, $byAdmin->fresh()->mentor_id);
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

        foreach (['admin.dashboard', 'admin.articles.index', 'admin.article-categories.index', 'admin.tags.index', 'admin.hero-slider.index'] as $name) {
            $this->get(route($name))->assertOk();
        }
        foreach (['admin.site-settings.index', 'admin.courses.index', 'admin.users.index', 'admin.payments.index', 'admin.vouchers.index'] as $name) {
            $this->get(route($name))->assertForbidden();
        }

        $this->assertFalse(User::factory()->create(['username' => 'murid'])->assignRole('student')->can('manage site settings'));
    }
}
