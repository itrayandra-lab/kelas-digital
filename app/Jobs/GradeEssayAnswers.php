<?php

namespace App\Jobs;

use App\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;
use App\Support\EssayGrader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Marks the essays of a finished test with AI after the learner has left the page; choice questions are already marked. */
class GradeEssayAnswers implements ShouldQueue
{
    use Queueable;

    // A few essays at up to 20 s per AI provider; config/queue.php retry_after must stay above the timeout.
    public int $tries = 3;

    public int $timeout = 170;

    // Wait before retrying after an unexpected error (e.g. the database blinked) instead of failing all tries at once.
    public int $backoff = 60;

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

        $attempt->finish($attempt->questions(), $attempt->course, $grader);

        // An admin may have marked it while the AI was answering: the admin's marks win.
        DB::transaction(function () use ($attempt) {
            if (QuizAttempt::whereKey($attempt->id)->lockForUpdate()->value('status') === 'pending') {
                $attempt->save();
            }
        });

        // The AI was unreachable for some essay: try again in 5 minutes. After the last try an admin marks it.
        if ($attempt->isPending() && $this->attempts() < $this->tries) {
            $this->release(300);
        }
    }
}
