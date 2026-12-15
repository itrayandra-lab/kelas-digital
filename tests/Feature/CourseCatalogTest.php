<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Enrollment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function course(CourseCategory $category, string $title, string $type, string $level = 'Beginner'): Course
    {
        return Course::create([
            'title' => $title, 'instructor' => 'Tim', 'description' => "Tentang {$title}.",
            'course_type' => $type, 'price' => $type === 'free' ? 0 : 49000, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '',
            'course_category_id' => $category->id, 'level' => $level,
        ]);
    }

    public function test_catalog_filters_by_category_search_type_and_level(): void
    {
        $dobetter = CourseCategory::create(['name' => 'Sekolah Pemasaran', 'description' => '-']);
        $levelup = CourseCategory::create(['name' => 'Sekolah Teknologi', 'description' => '-']);
        $marketing = CourseCategory::create(['name' => 'Digital Marketing', 'description' => '-', 'parent_id' => $dobetter->id]);
        $branding = CourseCategory::create(['name' => 'Personal Branding', 'description' => '-', 'parent_id' => $dobetter->id]);
        $tech = CourseCategory::create(['name' => 'Technology', 'description' => '-', 'parent_id' => $levelup->id]);
        $this->course($marketing, 'Iklan Instagram', 'paid');
        $this->course($marketing, 'SEO Dasar', 'free', 'Intermediate');
        $this->course($branding, 'Personal Brand 101', 'paid');
        $this->course($tech, 'Belajar Laravel', 'paid');
        $programLink = fn (string $slug) => 'href="'.route('course.index', ['category' => $slug]).'"';

        // The catalog opens on its schools, each counting the classes of all its programs. Like on the homepage, a school
        // opens its page with the programs first.
        $this->get(route('course.index'))->assertOk()->assertSee('Pilih sekolah')
            ->assertSee('href="'.route('school.show', 'sekolah-pemasaran').'"', false)->assertSeeText('3 kelas · 1 bisa dicoba gratis')
            ->assertSeeText('2 program: Digital Marketing, Personal Branding')
            ->assertDontSee($programLink('digital-marketing'), false)->assertDontSee('Iklan Instagram');
        // A school shows its own programs to pick from, not those of other schools.
        $this->get(route('course.index', ['category' => 'sekolah-pemasaran']))->assertOk()
            ->assertSee('Iklan Instagram')->assertSee('Personal Brand 101')->assertDontSee('Belajar Laravel')
            ->assertSee($programLink('digital-marketing'), false)->assertSee($programLink('personal-branding'), false)
            ->assertDontSee($programLink('technology'), false);
        $this->get(route('course.index', ['category' => 'digital-marketing']))
            ->assertOk()->assertSeeText('Belajar Digital Marketing')->assertSee('Iklan Instagram')->assertDontSee('Personal Brand 101')
            ->assertSeeInOrder(['Kelas', 'Sekolah Pemasaran', 'Digital Marketing']);
        $this->get(route('course.index', ['all' => 1]))->assertSee('Iklan Instagram')->assertSee('Belajar Laravel');
        $this->get(route('course.index', ['category' => 'digital-marketing']))
            ->assertOk()->assertSeeText('Belajar Digital Marketing')->assertSee('Iklan Instagram')->assertDontSee('Belajar Laravel');
        $this->get(route('course.index', ['q' => 'laravel']))->assertSee('Belajar Laravel')->assertDontSee('SEO Dasar');
        $this->get(route('course.index', ['type' => 'free']))->assertSee('SEO Dasar')->assertDontSee('Iklan Instagram');
        $this->get(route('course.index', ['level' => 'Intermediate']))->assertSee('SEO Dasar')->assertDontSee('Belajar Laravel');
        $this->get(route('course.index', ['q' => 'tidak-ada']))->assertSee('Kelas yang kamu cari belum ada');
        // Array values are ignored instead of crashing the page (the header search box reads q on every page).
        $this->get('/courses?category[]=x&type[]=free&q[]=y')->assertOk()->assertSee('Pilih sekolah');
        $this->get('/?q[]=y')->assertOk();
    }

    public function test_dashboard_lists_courses_waiting_for_payment(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $category = CourseCategory::create(['name' => 'Bisnis', 'description' => '-']);
        $course = $this->course($category, 'Manajemen Waktu', 'paid');
        $user = User::factory()->create(['username' => 'peserta'])->assignRole('student');
        Enrollment::create([
            'user_id' => $user->id, 'course_id' => $course->id, 'status' => 'pending',
            'enrolled_at' => now(), 'payment_status' => 'pending', 'payment_method' => 'midtrans',
        ]);

        $this->actingAs($user)->get(route('dashboard.courses'))
            ->assertOk()
            ->assertSee('Menunggu pembayaran<b>1</b>', false)
            ->assertSee('Selesaikan Pembayaran');
    }
}
