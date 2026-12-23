<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Traits\CausesActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use CausesActivity, HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'last_login',
        'origin_type',
        'institution_id',
        'job_title',
        'avatar',
        'phone',
        'company_code',
        'internship_position',
        'supervisor_id',
    ];

    /** How each role is named on admin pages. */
    public const ROLE_LABELS = [
        'student' => 'Peserta',
        'mentor' => 'Mentor',
        'pakar' => 'Pakar',
        'penulis' => 'Penulis',
        'event-staff' => 'Petugas Event',
        'content-manager' => 'Pengelola Artikel',
        'admin' => 'Admin',
        'Super-Admin' => 'Super Admin',
    ];

    /**
     * Accounts are managed inside the admin menu group they work in (pakar and mentor under Kelas, petugas under
     * Event, ...). Key: the ?role= filter of that menu item; value: page title and the tabs shown on it.
     */
    public const ROLE_GROUPS = [
        'pakar' => ['Pakar', []],
        'mentor' => ['Mentor', []],
        'event-staff' => ['Petugas Event', []],
        'penulis,content-manager' => ['Penulis & Pengelola Artikel', ['penulis,content-manager' => 'Semua', 'penulis' => 'Penulis', 'content-manager' => 'Pengelola Artikel']],
        'student' => ['Peserta', []],
        'admin' => ['Akun Admin', []],
    ];

    /** The role admin pages show and edit: the staff role when an employee also keeps "student" to take assessments. */
    public function mainRole(): ?string
    {
        $roles = $this->getRoleNames();

        return $roles->first(fn ($role) => $role !== 'student') ?? $roles->first();
    }

    /** The ROLE_GROUPS key a role filter (one role or a group's list) belongs to. */
    public static function roleGroup(?string $role): ?string
    {
        foreach (array_keys(self::ROLE_GROUPS) as $group) {
            if ($role === $group || in_array($role, explode(',', $group), true)) {
                return $group;
            }
        }

        return null;
    }

    /** Where a learner comes from; the institution name is asked for everyone except the general public. */
    public const ORIGINS = [
        'mahasiswa' => 'Mahasiswa',
        'pelajar' => 'Pelajar (SMA, SMK, MA, pondok)',
        'karyawan' => 'Karyawan / Bekerja',
        'umum' => 'Umum / Pribadi',
    ];

    /** Shared by sign-up (required) and the profile page (optional, for accounts made before it was asked). */
    public static function originRules(bool $required): array
    {
        return [
            'origin_type' => [$required ? 'required' : 'nullable', 'in:'.implode(',', array_keys(self::ORIGINS))],
            'institution' => ['nullable', 'required_if:origin_type,mahasiswa,pelajar,karyawan', 'string', 'max:150'],
        ];
    }

    /** The uploaded profile photo, or null to show initials. */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset('storage/'.$this->avatar) : null;
    }

    /** "Budi Santoso" -> "BS", for the avatar circle when there is no photo. */
    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }

    /** "Universitas Padjadjaran", "RayCorp", "Umum", or null when the learner never said. */
    public function origin(): ?string
    {
        return $this->origin_type === 'umum' ? 'Umum' : $this->institution?->name;
    }

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login' => 'datetime',
        ];
    }

    /**
     * Get user's enrolled courses
     */
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    /** The HR employee row this account was claimed from, if any. */
    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function eventRegistrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function completedLessons()
    {
        // lesson_progress also holds unfinished rows (video watch position), so only finished ones count.
        return $this->belongsToMany(Lesson::class, 'lesson_progress')->withPivot('completed_at')->withTimestamps()
            ->wherePivotNotNull('completed_at');
    }

    /**
     * Courses the user studies: paid or free ones, plus partly free ones started with "Mulai gratis".
     */
    public function enrolledCourses()
    {
        return $this->belongsToMany(Course::class, 'enrollments')
            ->where(fn ($q) => $q->where('enrollments.payment_status', 'completed')->orWhere('enrollments.payment_method', 'trial'));
    }

    /**
     * Check if user is an admin (has admin role)
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user is a super admin (has Super-Admin role)
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super-Admin');
    }

    /** A mentor helps one pakar (supervisor_id): they manage the classes they made or are the mentor of. */
    public function isMentor(): bool
    {
        return $this->hasRole('mentor');
    }

    /** A pakar looks after one or more schools (top categories) and every class in them, their mentors' included. */
    public function isPakar(): bool
    {
        return $this->hasRole('pakar');
    }

    /** Admins and Super-Admins manage every class; everyone else only what manageableBy allows. */
    public function managesAllCourses(): bool
    {
        return $this->hasAnyRole(['admin', 'Super-Admin']);
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function mentors()
    {
        return $this->hasMany(User::class, 'supervisor_id');
    }

    /** The schools a pakar looks after. */
    public function schools()
    {
        return $this->belongsToMany(CourseCategory::class, 'course_category_user');
    }

    public function expertProfile()
    {
        return $this->hasOne(Expert::class);
    }

    /** Articles this user is credited for as the author. */
    public function articles()
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    /** No password yet: the account exists (e.g. a pakar or author shown on the site) but can't log in until one is set. */
    public function canLogIn(): bool
    {
        return filled($this->password) && (filled($this->email) || filled($this->username));
    }

    protected static function booted(): void
    {
        // The name shown on their public profile, classes and articles follows the account name.
        static::updated(function (User $user) {
            if ($user->wasChanged('name')) {
                $user->expertProfile?->update(['name' => $user->name]);
                Article::where('author_id', $user->id)->update(['author' => $user->name]);
            }
        });
    }

    /**
     * Categories this user may file a class under: everything for admins, the pakar's schools and their programs,
     * or for a mentor their pakar's. Null means no limit.
     */
    public function courseCategoryIds(): ?array
    {
        if ($this->managesAllCourses()) {
            return null;
        }

        $pakar = $this->isPakar() ? $this : ($this->isMentor() ? $this->supervisor : null);

        return $pakar ? CourseCategory::withChildrenIds($pakar->schools()->pluck('course_categories.id')) : [];
    }

    /**
     * Check if user is a content manager
     */
    public function isContentManager(): bool
    {
        return $this->hasRole('content-manager');
    }

    /**
     * Check if user is a student
     */
    public function isStudent(): bool
    {
        return $this->hasRole('student');
    }

    /**
     * Check if user can manage courses
     */
    public function canManageCourses(): bool
    {
        return $this->can(['create courses', 'edit courses', 'delete courses']);
    }

    /**
     * Check if user can manage articles
     */
    public function canManageArticles(): bool
    {
        return $this->can(['create articles', 'edit articles', 'delete articles']);
    }

    /**
     * Find user by username or email
     */
    public static function findByUsernameOrEmail($login)
    {
        return static::where('username', $login)
            ->orWhere('email', $login)
            ->first();
    }

    /**
     * Get validation rules for username
     */
    public static function getUsernameRules()
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:20', 'unique:users', 'regex:/^[a-zA-Z0-9_-]+$/'],
        ];
    }
}
