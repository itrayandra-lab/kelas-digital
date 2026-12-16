<?php

namespace Tests\Feature;

use App\Models\CourseQuestion;
use App\Models\QuizAttempt;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_changes_exam_timing_and_questions_follow_unless_they_have_their_own_time(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'adminujian'])->assignRole('admin');
        $choice = new CourseQuestion(['type' => 'single']);
        $timed = new CourseQuestion(['type' => 'single', 'duration_seconds' => 90]);

        $this->assertSame(60, QuizAttempt::secondsFor($choice));

        $this->actingAs($admin)->put(route('admin.exam-settings.update'), [
            'choice_seconds' => 45, 'essay_minutes' => 2, 'assessment_essay_minutes' => 5, 'retake_minutes' => 0, 'max_warnings' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame(45, QuizAttempt::secondsFor($choice));
        $this->assertSame(90, QuizAttempt::secondsFor($timed));
        $this->assertSame(120, QuizAttempt::secondsFor(new CourseQuestion(['type' => 'essay'])));
        $this->assertSame(0, QuizAttempt::rule('retake_minutes'));
        $this->assertSame(1, QuizAttempt::rule('max_warnings'));
        $this->actingAs($admin)->get(route('admin.exam-settings.index'))->assertOk()->assertSee('value="45"', false)->assertSee('value="5"', false);

        $this->actingAs($admin)->put(route('admin.exam-settings.update'), [
            'choice_seconds' => 3, 'essay_minutes' => 2, 'assessment_essay_minutes' => 5, 'retake_minutes' => 0, 'max_warnings' => 1,
        ])->assertSessionHasErrors('choice_seconds');
        $this->assertSame(45, QuizAttempt::rule('choice_seconds'));
    }
}
