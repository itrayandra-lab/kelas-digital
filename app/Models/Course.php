<?php

namespace App\Models;

use App\Services\IndexNow;
use App\Support\YouTube;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use RalphJSmit\Laravel\SEO\Support\HasSEO;
use RalphJSmit\Laravel\SEO\Support\SEOData;

class Course extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    use HasFactory;
    use HasSEO;
    use Sluggable;
    use SoftDeletes;

    /** Stored value => what learners and staff read. */
    public const LEVELS = ['Beginner' => 'Pemula', 'Intermediate' => 'Menengah', 'Advanced' => 'Mahir'];

    protected static function booted(): void
    {
        // The instructor text is the chosen expert's name, so it can't be typed two ways.
        static::saving(function (Course $course) {
            if ($course->expert_id && $course->isDirty('expert_id')) {
                $course->instructor = Expert::find($course->expert_id)?->name ?? $course->instructor;
            }
        });
        // An assessment is only for the people it is sent to, so search engines are not told about it.
        static::saved(function (Course $course) {
            if (! $course->is_assessment) {
                IndexNow::ping([route('course.show', $course->slug), route('course.index')]);
            }
        });
    }

    /** Learner counts below this look empty on a new platform, so pages hide them until a course reaches it. */
    public const MIN_STUDENTS_SHOWN = 50;

    protected $fillable = [
        'title',
        'slug',
        'instructor',
        'expert_id',
        'mentor_id',
        'created_by',
        'description',
        'price',
        'pending_price',
        'thumbnail',
        'trailer_video_id',
        'course_category_id',
        'level',
        'is_featured',
        'featured_at',
        'course_type',
        'benefits',
        'topics_preview',
        'schedule_start',
        'schedule_end',
        'meeting_platform',
        'meeting_link',
        'post_test_pass_score',
        'essay_weight',
        'assessment_start_datetime',
        'assessment_end_datetime',
        'is_assessment',
        'is_published',
        'access_code',
        'for_employees',
    ];

    /**
     * Uploaded thumbnail first, then the trailer's YouTube cover, so a course always has a preview image.
     * "default-course.jpg" is a placeholder value with no real file behind it.
     */
    public function getThumbnailUrlAttribute(): ?string
    {
        if ($this->thumbnail && $this->thumbnail !== 'default-course.jpg') {
            return asset('storage/'.$this->thumbnail);
        }

        return $this->trailer_video_id ? "https://img.youtube.com/vi/{$this->trailer_video_id}/hqdefault.jpg" : null;
    }

    public function setTrailerVideoIdAttribute($value): void
    {
        $this->attributes['trailer_video_id'] = YouTube::id($value);
    }

    protected $casts = [
        'featured_at' => 'datetime',
        'schedule_start' => 'datetime',
        'schedule_end' => 'datetime',
        'assessment_start_datetime' => 'datetime',
        'assessment_end_datetime' => 'datetime',
        'is_assessment' => 'boolean',
        'for_employees' => 'boolean',
        'is_published' => 'boolean',
        'essay_weight' => 'integer',
        'is_featured' => 'boolean',
        'pending_price' => 'integer',
    ];

    /** "Rp150.000", or "Gratis" for 0. */
    public static function priceLabel(int $price): string
    {
        return $price ? 'Rp'.number_format($price, 0, ',', '.') : 'Gratis';
    }

    /**
     * Check if this is a free class
     */
    public function isFreeClass(): bool
    {
        return $this->course_type === 'free';
    }

    /**
     * Check if this is a paid course
     */
    public function isPaidCourse(): bool
    {
        return $this->course_type === 'paid';
    }

    /**
     * "Sebagian gratis": a paid course with free chapters that anyone can study before buying the rest.
     */
    public function isPartlyFree(): bool
    {
        // shortcut: one count query per card when not preloaded with withCount('freeSections'); fine for 4-12 cards per page.
        return $this->isPaidCourse() && ($this->free_sections_count ?? $this->freeSections()->count()) > 0;
    }

    public function freeSections()
    {
        return $this->sections()->where('is_free', true);
    }

    /**
     * Return the sluggable configuration array for this model.
     */
    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'title',
                'onUpdate' => false, // Slug tidak berubah saat update
                'unique' => true,
                'includeTrashed' => true, // a hidden (deleted) assessment keeps its slug
                'separator' => '-',
                'maxLength' => 100,
                'maxLengthKeepWords' => true,
            ],
        ];
    }

    /** Real classes only: assessments (exams such as the MagangHub test) stay out of the catalog, schools and search. */
    public function scopeClasses($query)
    {
        return $query->where('is_assessment', false);
    }

    /** Classes visitors may find: not assessments, not drafts. */
    public function scopeListed($query)
    {
        return $query->classes()->where('is_published', true);
    }

    public function scopeAssessments($query)
    {
        return $query->where('is_assessment', true);
    }

    /** Ids of every assessment, looked up once per request (Setting clears it with Once::flush()). */
    public static function assessmentIds(): array
    {
        return once(fn () => self::where('is_assessment', true)->pluck('id')->all());
    }

    /**
     * A draft class is only open to its staff and to learners already enrolled (it may have been taken back to draft
     * to fix something). Assessments are reached by link only, so drafts don't apply to them.
     */
    public function isVisibleTo(?User $user): bool
    {
        return $this->is_published || $this->is_assessment
            || ($user && ($this->isManageableBy($user) || $this->enrollments()->where('user_id', $user->id)->exists()));
    }

    /** A new assessment: free, open by code, with no pass mark because every hand-in counts as done. */
    public static function createAssessment(array $data, ?int $createdBy): self
    {
        return self::create($data + [
            'is_assessment' => true,
            'course_type' => 'free',
            'price' => 0,
            'level' => 'Beginner',
            'instructor' => 'Tim RayAcademy',
            'thumbnail' => 'default-course.jpg',
            'trailer_video_id' => null,
            'post_test_pass_score' => 0,
            'created_by' => $createdBy,
        ]);
    }

    /** A short code nobody else has, without the look-alike 0/O and 1/I, for an assessment the admin left without one. */
    public static function newAccessCode(): string
    {
        do {
            $code = 'RAYA-'.collect(range(1, 5))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while (self::withTrashed()->where('access_code', $code)->exists());

        return $code;
    }

    /** What an assessment measures, each with its share of the final score. */
    public function dimensions()
    {
        return $this->hasMany(AssessmentDimension::class)->orderBy('order')->orderBy('id');
    }

    /** Participant-facing names of the question types, for the assessment's how-it-works text. */
    public const TEST_TYPE_LABELS = [
        'single' => 'Pilihan ganda, pilih 1 jawaban',
        'multiple' => 'Pilihan ganda, bisa lebih dari 1 jawaban',
        'true_false' => 'Benar atau salah',
        'scale' => 'Pilihan sikap, tidak ada jawaban yang salah',
        'essay' => 'Essay, dijawab dengan kata-kata sendiri',
    ];

    /**
     * What the test holds, per question type: how many and how long each may take. Read from the questions, so the
     * text shown to participants always matches the test that was built.
     *
     * @return Collection<int, array{label: string, count: int, time: string}>
     */
    public function testSummary(): Collection
    {
        $seconds = fn (int $s) => $s % 60 ? "{$s} detik" : ($s / 60).' menit';

        return CourseQuestion::where('course_id', $this->id)->where('kind', 'post')->get(['type', 'duration_seconds'])
            ->groupBy('type')
            ->sortBy(fn ($questions, $type) => array_search($type, array_keys(self::TEST_TYPE_LABELS)))
            ->map(function ($questions, $type) use ($seconds) {
                $times = $questions->map(fn ($q) => QuizAttempt::secondsFor($q));

                return [
                    'label' => self::TEST_TYPE_LABELS[$type] ?? $type,
                    'count' => $questions->count(),
                    'time' => $times->min() === $times->max() ? $seconds($times->min()) : $seconds($times->min()).' sampai '.$seconds($times->max()),
                ];
            })->values();
    }

    /**
     * Hands in every part left running past its closing time, with what was answered, so it is scored instead of
     * counting as 0. Runs when the participant opens the room and when an admin opens the results or the live view.
     */
    public function closeOutExpiredAttempts(?int $userId = null): void
    {
        $closed = $this->sections()->get()->filter(fn (CourseSection $s) => $s->schedule() === 'closed')->pluck('id');

        QuizAttempt::where('course_id', $this->id)->where('kind', 'post')->where('status', 'in_progress')->whereIn('section_id', $closed)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))->get()
            ->each(function (QuizAttempt $attempt) {
                $attempt->closeOut($attempt->questions());
                $attempt->saveAndGrade($this);
            });
    }

    /** An assessment with no date and no part hours is still being planned: participants do not see it yet. */
    public function isScheduled(): bool
    {
        return $this->assessment_start_datetime || $this->assessment_end_datetime
            || $this->sections()->where(fn ($q) => $q->whereNotNull('opens_at')->orWhereNotNull('closes_at'))->exists();
    }

    /** An assessment can only be started once scheduled, between its opening and closing time (either may be empty). */
    public function assessmentIsOpen(): bool
    {
        return $this->isScheduled() && (! $this->assessment_start_datetime || now()->gte($this->assessment_start_datetime))
            && (! $this->assessment_end_datetime || now()->lte($this->assessment_end_datetime));
    }

    /**
     * Scope a query to only include featured courses
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true)
            ->orderBy('featured_at', 'desc');
    }

    /**
     * Get the users enrolled in this course
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'enrollments')
            ->withPivot('payment_status', 'status', 'enrolled_at', 'payment_method', 'payment_proof')
            ->withTimestamps();
    }

    /**
     * Get the enrollments for this course
     */
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Get the lessons for this course
     */
    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('order');
    }

    public function sections()
    {
        return $this->hasMany(CourseSection::class)->orderBy('order')->orderBy('id');
    }

    /**
     * Every lesson in study order: section order first, then lesson order inside the section.
     */
    public function orderedLessons()
    {
        return $this->sections()->with('lessons')->get()->flatMap->lessons->values();
    }

    public function questions()
    {
        return $this->hasMany(CourseQuestion::class)->orderBy('order')->orderBy('id');
    }

    public function category()
    {
        return $this->belongsTo(CourseCategory::class, 'course_category_id');
    }

    public function expert()
    {
        return $this->belongsTo(Expert::class);
    }

    /** The mentor helping the class's pakar; they may edit the class and see its learners. */
    public function mentor()
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    /** The pakar or mentor who made this class in the admin. */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Classes this user may open and change in the admin: all of them for admins; for a pakar every class in their
     * schools, the classes they are the pakar of, and whatever their mentors made or help with; for a mentor the
     * classes they made or are the mentor of.
     */
    public function scopeManageableBy($query, User $user)
    {
        if ($user->managesAllCourses()) {
            return $query;
        }

        // Assessments are run by admins only.
        $query->where('is_assessment', false);

        if ($user->isPakar()) {
            $categories = CourseCategory::withChildrenIds($user->schools()->pluck('course_categories.id'));
            $team = $user->mentors()->pluck('id')->push($user->id);

            return $query->where(fn ($q) => $q->whereIn('course_category_id', $categories)->orWhereIn('created_by', $team)
                ->orWhereIn('mentor_id', $team)->orWhereIn('expert_id', Expert::where('user_id', $user->id)->select('id')));
        }

        return $user->isMentor()
            ? $query->where(fn ($q) => $q->where('created_by', $user->id)->orWhere('mentor_id', $user->id))
            : $query->whereRaw('1 = 0');
    }

    public function isManageableBy(User $user): bool
    {
        return $user->managesAllCourses() || static::manageableBy($user)->whereKey($this->id)->exists();
    }

    /**
     * Get dynamic SEO data for this course
     */
    public function getDynamicSEOData(): SEOData
    {
        return new SEOData(
            title: $this->title,
            description: $this->description ?: 'Kursus online berkualitas tinggi di Kelas Digital. Pelajari dengan instruktur berpengalaman dan dapatkan sertifikat setelah menyelesaikan kursus.',
            author: $this->instructor ?: 'Ray Academy',
            image: $this->thumbnail_url ?: '/logo.webp',
            url: route('course.show', $this->slug),
            published_time: $this->created_at,
            modified_time: $this->updated_at,
            section: $this->category?->name,
        );
    }
}
