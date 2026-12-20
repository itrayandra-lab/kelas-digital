<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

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
            // Hours may overlap, so the order is kept here: a part opens only once the earlier ones are handed in (or have closed).
            $userId && ! $this->earlierPartsSettled($userId) => 'waiting',
            default => 'open',
        };
    }

    /** Every earlier part is handed in, so this one may open before its hour. False when there is no earlier part. */
    public function earlierPartsDone(int $userId): bool
    {
        $parts = $this->earlierParts($userId);

        return $parts->isNotEmpty() && $parts->every(fn (array $p) => $p['handed_in']);
    }

    /**
     * True when every earlier part is handed in or already closed, so a participant who missed a part is not locked out
     * of the rest. Vacuously true for the first part.
     */
    public function earlierPartsSettled(int $userId): bool
    {
        return $this->earlierParts($userId)->every(fn (array $p) => $p['handed_in'] || $p['section']->schedule() === 'closed');
    }

    /**
     * The earlier parts that count, each with whether this participant handed it in (the profiling form submitted, an exam
     * no longer in progress). Parts without questions are skipped by the room too, so they never hold anyone back.
     */
    private function earlierParts(int $userId): Collection
    {
        $earlier = static::where('course_id', $this->course_id)
            ->where(fn ($q) => $q->where('order', '<', $this->order)->orWhere(fn ($q) => $q->where('order', $this->order)->where('id', '<', $this->id)))
            ->get();
        $ids = $earlier->pluck('id');
        $withTest = CourseQuestion::whereIn('section_id', $ids)->where('kind', 'post')->distinct()->pluck('section_id');
        $handedIn = ProfilingResponse::where('user_id', $userId)->whereIn('section_id', $ids)->whereNotNull('submitted_at')->pluck('section_id')
            ->merge(QuizAttempt::where('user_id', $userId)->whereIn('section_id', $ids)->where('kind', 'post')->where('status', '!=', 'in_progress')->pluck('section_id'));

        return $earlier->filter(fn (self $s) => $s->is_profiling || $withTest->contains($s->id))
            ->map(fn (self $s) => ['section' => $s, 'handed_in' => $handedIn->contains($s->id)])->values();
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
