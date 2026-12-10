<?php

namespace App\Jobs;

use App\Models\QuizAttempt;
use App\Support\EssayGrader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Marks the essays of a finished test with AI after the learner has left the page; choice questions are already marked. */
class GradeEssayAnswers implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $attemptId)
    {
    }

    public function handle(EssayGrader $grader): void
    {
        $attempt = QuizAttempt::with('course')->find($this->attemptId);

        // Gone, or already marked (by an admin, or by an earlier run of this job).
        if (! $attempt || ! $attempt->isPending()) {
            return;
        }

        $attempt->finish($attempt->questions(), $attempt->course->post_test_pass_score, $grader);
        $attempt->save();
    }
}
