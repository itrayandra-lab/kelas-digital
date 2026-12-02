<?php

namespace App\Jobs;

use App\Models\QuizAttempt;
use App\Support\EssayGrader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GradeEssayAnswers implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $attemptId)
    {
        $this->onQueue('default');
        $this->delay(now()); // Start immediately
    }

    /**
     * Execute the job.
     */
    public function handle(EssayGrader $grader): void
    {
        try {
            $attempt = QuizAttempt::find($this->attemptId);
            
            if (!$attempt) {
                Log::warning("Quiz attempt #{$this->attemptId} not found");
                return;
            }

            Log::info("Starting essay grading for attempt #{$this->attemptId}");

            $questions = $attempt->questions();
            $marks = (array) $attempt->essay_marks;
            $feedback = (array) $attempt->ai_feedback;

            // Grade hanya essay questions
            foreach ($questions->where('type', 'essay') as $q) {
                $answer = trim((string) ($attempt->answers[$q->id] ?? ''));

                // Jika essay kosong
                if ($answer === '') {
                    $marks[$q->id] = 0;
                    $feedback[$q->id] = 'Tidak dijawab.';
                    Log::debug("Essay #{$q->id} is empty, score 0");
                    continue;
                }

                // Jika tidak ada answer key
                if (trim((string) $q->answer_key) === '') {
                    Log::debug("Essay #{$q->id} has no answer key, waiting for admin");
                    continue;
                }

                // Kirim ke AI untuk dinilai
                if ($result = $grader->grade($q->question, (string) $q->answer_key, $answer)) {
                    $marks[$q->id] = $result['score'];
                    $feedback[$q->id] = 'Skor '.round($result['score'] * 100).'/100. '.$result['reason'].' (dinilai AI via '.$result['provider'].')';
                    Log::info("Essay #{$q->id} graded: {$result['score']} - {$result['reason']}");
                } else {
                    Log::warning("Essay #{$q->id} grading failed, waiting for admin");
                }
            }

            // Update attempt dengan essay marks
            $attempt->essay_marks = $marks;
            $attempt->ai_feedback = $feedback;

            // Grade (hitung final score)
            $attempt->grade($questions, $attempt->course->post_test_pass_score);
            $attempt->save();

            Log::info("Essay grading completed for attempt #{$this->attemptId}, final status: {$attempt->status}, score: {$attempt->score}");

        } catch (\Throwable $e) {
            Log::error("Error grading essays for attempt #{$this->attemptId}: {$e->getMessage()}", [
                'exception' => $e,
            ]);
            throw $e; // Re-throw untuk retry mechanism
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Job failed for attempt #{$this->attemptId}: {$exception->getMessage()}");
    }
}
