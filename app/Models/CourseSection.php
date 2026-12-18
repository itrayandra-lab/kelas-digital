<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseSection extends Model
{
    protected $fillable = ['course_id', 'title', 'order', 'is_free', 'pretest_after', 'opens_at', 'closes_at', 'is_profiling', 'is_scored'];

    protected $casts = ['is_free' => 'boolean', 'pretest_after' => 'integer', 'opens_at' => 'datetime', 'closes_at' => 'datetime', 'is_profiling' => 'boolean', 'is_scored' => 'boolean'];

    /**
     * An assessment part with set hours: 'soon' before it opens, 'open' while it runs, 'closed' after. Parts without hours are always open.
     * Given a participant who handed in every earlier part, it opens right away instead of waiting out the break.
     */
    public function schedule(?int $userId = null): string
    {
        return match (true) {
            $this->opens_at && now()->lt($this->opens_at) => $userId && $this->earlierPartsDone($userId) ? 'open' : 'soon',
            $this->closes_at && now()->gte($this->closes_at) => 'closed',
            default => 'open',
        };
    }

    public function earlierPartsDone(int $userId): bool
    {
        $earlier = static::where('course_id', $this->course_id)
            ->where(fn ($q) => $q->where('order', '<', $this->order)->orWhere(fn ($q) => $q->where('order', $this->order)->where('id', '<', $this->id)))
            ->get(['id', 'is_profiling']);
        $forms = $earlier->where('is_profiling', true)->pluck('id');
        // Parts without questions are skipped by the room too, so they never hold anyone back.
        $exams = CourseQuestion::whereIn('section_id', $earlier->where('is_profiling', false)->pluck('id'))->where('kind', 'post')->distinct()->pluck('section_id');

        return $forms->count() + $exams->count() > 0
            && ProfilingResponse::where('user_id', $userId)->whereIn('section_id', $forms)->whereNotNull('submitted_at')->count() === $forms->count()
            && QuizAttempt::where('user_id', $userId)->whereIn('section_id', $exams)->where('kind', 'post')->where('status', '!=', 'in_progress')
                ->distinct()->count('section_id') === $exams->count();
    }

    /** Seconds until the part closes, or null when it has no closing time. */
    public function secondsToClose(): ?int
    {
        return $this->closes_at ? max(0, (int) now()->diffInSeconds($this->closes_at, false)) : null;
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class, 'section_id')->orderBy('order')->orderBy('id');
    }

    public function questions()
    {
        return $this->hasMany(CourseQuestion::class, 'section_id')->orderBy('order')->orderBy('id');
    }

    public function profilingResponses()
    {
        return $this->hasMany(ProfilingResponse::class, 'section_id');
    }

    public function testQuestions(string $kind)
    {
        return $this->questions()->where('kind', $kind);
    }
}
