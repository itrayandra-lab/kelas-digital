<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Employee;
use App\Models\Enrollment;
use App\Models\QuizAttempt;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MergeUsersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_moves_the_participant_account_into_the_main_one_and_deletes_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $category = CourseCategory::create(['name' => 'Karyawan', 'description' => '-']);
        $course = Course::create([
            'title' => 'Assessment', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0,
            'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'course_category_id' => $category->id, 'level' => 'Beginner',
        ]);
        $main = User::factory()->create(['username' => '21050', 'email' => 'elan@contoh.test'])->assignRole('content-manager');
        $extra = User::factory()->create(['username' => 'k21050', 'email' => 'elan.sso@contoh.test'])->assignRole('student');
        Employee::create(['code' => '21050', 'name' => 'Elan', 'email' => 'elan.sso@contoh.test', 'company' => 'PT Contoh', 'division' => 'Creative', 'user_id' => $extra->id]);
        Enrollment::create(['user_id' => $extra->id, 'course_id' => $course->id, 'status' => 'active']);

        $this->artisan('pengguna:gabung', ['dari' => 'k21050', 'ke' => '21050'])->expectsOutputToContain('Belum ada yang diubah')->assertSuccessful();
        $this->assertNotNull($extra->fresh());

        $this->artisan('pengguna:gabung', ['dari' => 'k21050', 'ke' => '21050', '--email' => true, '--simpan' => true])->assertSuccessful();
        $main->refresh();
        $this->assertNull($extra->fresh());
        $this->assertSame('elan.sso@contoh.test', $main->email);
        $this->assertSame($main->id, Employee::where('code', '21050')->value('user_id'));
        $this->assertSame(1, Enrollment::where('user_id', $main->id)->count());
        $this->assertEqualsCanonicalizing(['content-manager', 'student'], $main->getRoleNames()->all());
    }

    public function test_it_refuses_when_both_accounts_hold_the_same_one_per_person_data(): void
    {
        $category = CourseCategory::create(['name' => 'Karyawan', 'description' => '-']);
        $course = Course::create([
            'title' => 'Assessment', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0,
            'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'course_category_id' => $category->id, 'level' => 'Beginner',
        ]);
        [$a, $b] = [User::factory()->create(['username' => 'a1']), User::factory()->create(['username' => 'b1'])];
        foreach ([$a, $b] as $u) {
            Enrollment::create(['user_id' => $u->id, 'course_id' => $course->id, 'status' => 'active']);
        }

        $this->artisan('pengguna:gabung', ['dari' => 'a1', 'ke' => 'b1', '--simpan' => true])->expectsOutputToContain('enrollments')->assertFailed();
        // Only a double sign-up to a (free) assessment may be dropped; a class sign-up may hold a payment.
        $this->artisan('pengguna:gabung', ['dari' => 'a1', 'ke' => 'b1', '--daftar-ganda' => true, '--simpan' => true])->assertFailed();
        $a->update(['email' => null]);
        $this->artisan('pengguna:gabung', ['dari' => 'a1', 'ke' => 'b1', '--email' => true])->expectsOutputToContain('tidak punya email')->assertFailed();
        $this->assertNotNull($a->fresh());

        // A trial sign-up (no order) to the same class holds no payment, so it may go.
        Enrollment::where('user_id', $a->id)->update(['payment_method' => 'trial']);
        $this->artisan('pengguna:gabung', ['dari' => 'a1', 'ke' => 'b1', '--daftar-ganda' => true, '--simpan' => true])->assertSuccessful();
        $this->assertNull($a->fresh());
        $this->assertSame(1, Enrollment::where('user_id', $b->id)->count());
    }

    public function test_a_retaken_assessment_keeps_only_the_first_try(): void
    {
        $category = CourseCategory::create(['name' => 'Karyawan', 'description' => '-']);
        $course = Course::create([
            'title' => 'Assessment Tahunan', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0, 'is_assessment' => true,
            'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'course_category_id' => $category->id, 'level' => 'Beginner',
        ]);
        [$a, $b] = [User::factory()->create(['username' => 'a1']), User::factory()->create(['username' => 'b1'])];
        foreach ([$a, $b] as $u) {
            Enrollment::create(['user_id' => $u->id, 'course_id' => $course->id, 'status' => 'active']);
            QuizAttempt::create(['user_id' => $u->id, 'course_id' => $course->id, 'kind' => 'post', 'score' => 80, 'passed' => true, 'answers' => []]);
        }

        // Both took it: the merge stops unless told to keep the first try.
        $this->artisan('pengguna:gabung', ['dari' => 'a1', 'ke' => 'b1', '--daftar-ganda' => true, '--simpan' => true])
            ->expectsOutputToContain('--nilai-pertama')->assertFailed();
        // a1 started first, so a1's answers stay and b1's later retake goes.
        QuizAttempt::where('user_id', $a->id)->update(['score' => 40, 'created_at' => now()->subHour()]);
        $this->artisan('pengguna:gabung', ['dari' => 'a1', 'ke' => 'b1', '--nilai-pertama' => true, '--simpan' => true])->assertSuccessful();
        $this->assertNull($a->fresh());
        $this->assertSame(1, Enrollment::where('user_id', $b->id)->count());
        $this->assertSame([40], QuizAttempt::where('user_id', $b->id)->pluck('score')->all());
    }
}
