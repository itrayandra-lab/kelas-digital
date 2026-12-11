<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Enrollment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_are_managed_inside_the_menu_group_they_work_in(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'adminmenu'])->assignRole('admin');
        $staff = User::factory()->create(['name' => 'Petugas Satu', 'username' => 'petugas1'])->assignRole('event-staff');
        User::factory()->create(['name' => 'Peserta Satu', 'username' => 'peserta1'])->assignRole('student');
        $this->actingAs($admin);

        // Sekolah, program and kelas come in that order, with pakar & mentor in the same group.
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Sekolah', 'Program', 'Kelas', 'Pakar', 'Mentor', 'Assessment', 'Kelola Assessment',
                'Event', 'Petugas Event', 'Konten', 'Penulis &amp; Pengelola', 'Peserta', 'Pembayaran', 'Sistem', 'Semua Pengguna'], false);

        // Opened from Event, the list holds only event staff and no other role tabs.
        $this->get(route('admin.users.index', ['role' => 'event-staff']))->assertOk()
            ->assertSee('<title>Petugas Event', false)->assertSee('Petugas Satu')->assertDontSee('Peserta Satu')->assertDontSee('aria-label="Filter peran"', false);
        // Back from a staff member's page leads to the same list.
        $this->get(route('admin.users.show', $staff->id))->assertOk()
            ->assertSee(route('admin.users.index', ['role' => 'event-staff']), false);
    }

    public function test_the_learner_list_shows_classes_and_assessments_apart(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'adminpeserta'])->assignRole('admin'));
        $make = fn (string $title, bool $assessment) => Course::create(['title' => $title, 'instructor' => 'Tim', 'description' => 'd', 'course_type' => 'free', 'price' => 0,
            'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'course_category_id' => CourseCategory::firstOrFail()->id, 'level' => 'Beginner', 'is_assessment' => $assessment]);
        $enroll = fn (User $user, Course $course) => Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now(), 'payment_status' => 'completed']);
        $school = CourseCategory::create(['name' => 'Sekolah Kecantikan']);
        $program = CourseCategory::create(['name' => 'Perawatan Kulit', 'parent_id' => $school->id]);
        $class = $make('Kelas Skincare', false);
        $class->update(['course_category_id' => $program->id]);
        $exam = $make('Tes Magang', true);
        $learner = User::factory()->create(['name' => 'Ani Kelas', 'username' => 'anikelas'])->assignRole('student');
        $candidate = User::factory()->create(['name' => 'Budi Tes', 'username' => 'budites'])->assignRole('student');
        $enroll($learner, $class);
        $enroll($candidate, $exam);

        $this->get(route('admin.users.index', ['role' => 'student']))->assertOk()
            ->assertSeeInOrder(['Kelas', 'Assessment'])->assertSee('Ani Kelas')->assertSee('Budi Tes');
        $this->get(route('admin.users.index', ['role' => 'student', 'ikut' => 'assessment']))->assertOk()
            ->assertSee('Budi Tes')->assertSee('Tes Magang')->assertDontSee('Ani Kelas');
        $this->get(route('admin.users.index', ['role' => 'student', 'ikut' => 'kelas']))->assertOk()
            ->assertSee('Ani Kelas')->assertSee('Sekolah Kecantikan › Perawatan Kulit')->assertDontSee('Budi Tes');
        $this->get(route('admin.users.index', ['role' => 'student', 'sekolah' => $school->id]))->assertOk()
            ->assertSee('Ani Kelas')->assertDontSee('Budi Tes');
        $this->get(route('admin.users.show', $learner->id))->assertOk()
            ->assertSeeInOrder(['Kelas yang diikuti (1)', 'Sekolah Kecantikan › Perawatan Kulit', 'Kelas Skincare']);
        $this->get(route('admin.users.show', $candidate->id))->assertOk()
            ->assertSee('Kelas yang diikuti (0)')->assertSee('Assessment yang diikuti (1)')->assertSee(route('admin.assessments.results', $exam), false);
    }
}
