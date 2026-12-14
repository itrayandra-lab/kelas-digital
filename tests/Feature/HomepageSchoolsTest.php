<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageSchoolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_four_schools_on_the_homepage_and_the_rest_on_the_schools_page(): void
    {
        foreach (['Sekolah Kuliner', 'Sekolah Fotografi'] as $name) {
            CourseCategory::create(['name' => $name, 'on_homepage' => true]);
        }
        $shown = CourseCategory::families()->where('on_homepage', true)->values();
        $this->assertGreaterThan(4, $shown->count());

        // School names also appear elsewhere on the page (menus, footer), so look at the schools section only.
        $section = str($this->get(route('home'))->assertOk()->getContent())->after('id="learning-families"')->before('</section>');
        $this->assertStringContainsString(e($shown[3]['name']), $section);
        $this->assertStringNotContainsString(e($shown[4]['name']), $section);
        $this->assertStringContainsString(route('school.index'), $section);
        $this->get(route('school.index'))->assertOk()->assertSee('Sekolah Kuliner')->assertSee('Sekolah Fotografi')
            ->assertSee(route('school.show', $shown[4]['slug']), false);

        // From the catalog too, a school opens its programs first.
        $kuliner = CourseCategory::where('name', 'Sekolah Kuliner')->firstOrFail();
        Course::create(['title' => 'Kelas Masak', 'instructor' => 'Tim', 'description' => 'd', 'course_type' => 'free', 'price' => 0,
            'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'course_category_id' => $kuliner->id, 'level' => 'Beginner']);
        $this->get(route('course.index'))->assertOk()->assertSee(route('school.show', $kuliner->slug), false);
    }

    public function test_an_admin_features_a_class_for_the_homepage(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $make = fn (string $title) => Course::create(['title' => $title, 'instructor' => 'Tim', 'description' => 'd', 'course_type' => 'free', 'price' => 0,
            'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'course_category_id' => CourseCategory::firstOrFail()->id, 'level' => 'Beginner']);
        $old = $make('Kelas Lama Pilihan');
        $old->forceFill(['created_at' => now()->subMonth()])->save();
        foreach (range(1, 4) as $i) {
            $make("Kelas Baru $i");
        }
        $this->get(route('home'))->assertDontSee('Kelas Lama Pilihan');

        $this->actingAs(User::factory()->create(['username' => 'adminberanda'])->assignRole('admin'));
        $this->get(route('admin.courses.index'))->assertSee('Jadikan unggulan');
        $this->put(route('admin.courses.feature', $old))->assertSessionHas('success');
        $this->assertTrue($old->fresh()->is_featured);
        $this->get(route('home'))->assertSee('Kelas Lama Pilihan');

        $this->put(route('admin.courses.feature', $old));
        $this->assertFalse($old->fresh()->is_featured);

        // Not for pakar or mentors: the homepage is shared by every school.
        $pakar = User::factory()->create(['username' => 'pakarberanda'])->assignRole('pakar');
        $this->actingAs($pakar)->put(route('admin.courses.feature', $old))->assertForbidden();
    }
}
