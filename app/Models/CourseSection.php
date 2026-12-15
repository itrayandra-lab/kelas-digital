<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseSection extends Model
{
    protected $fillable = ['course_id', 'title', 'order', 'is_free', 'pretest_after', 'opens_at', 'closes_at', 'is_profiling'];

    protected $casts = ['is_free' => 'boolean', 'pretest_after' => 'integer', 'opens_at' => 'datetime', 'closes_at' => 'datetime', 'is_profiling' => 'boolean'];

    /** An assessment part with set hours: 'soon' before it opens, 'open' while it runs, 'closed' after. Parts without hours are always open. */
    public function schedule(): string
    {
        return match (true) {
            $this->opens_at && now()->lt($this->opens_at) => 'soon',
            $this->closes_at && now()->gte($this->closes_at) => 'closed',
            default => 'open',
        };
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
