<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The public profile of a pakar or mentor account: shown as a class's instructor, on the school pages and on
 * /experts. It is edited with the account (Admin > Users) and its name follows the account name. `featured` experts
 * are the names under the homepage group photo.
 */
class Expert extends Model
{
    protected $fillable = ['user_id', 'name', 'featured', 'order'];

    protected $casts = ['featured' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (Expert $expert) {
            $base = Str::slug(implode(' ', self::nameWords($expert->name)) ?: $expert->name) ?: 'pakar';
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $expert->slug = $slug;
        });

        // A renamed expert is renamed on every class they teach.
        static::updated(function (Expert $expert) {
            if ($expert->wasChanged('name')) {
                Course::where('expert_id', $expert->id)->update(['instructor' => $expert->name]);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function courses()
    {
        return $this->hasMany(Course::class);
    }

    /** The schools (top course categories) this expert is shown under. */
    public function schools()
    {
        return $this->belongsToMany(CourseCategory::class, 'course_category_expert');
    }

    /** Schools this pakar teaches in: the ones shown on the website and the ones their account manages. None means every school. */
    public function schoolIds(): array
    {
        return $this->schools->pluck('id')->merge($this->user?->schools->pluck('id') ?? [])->unique()->values()->all();
    }

    public function initials(): string
    {
        $words = self::nameWords($this->name) ?: [$this->name];

        return mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    }

    /** "Prof. Dr. apt. Sriwidodo, M.Si" → ["Sriwidodo"]: the part before the degrees, without titles or initials. */
    public static function nameWords(string $name): array
    {
        $words = preg_split('/\s+/', trim(explode(',', $name)[0]));

        return array_values(array_filter($words, fn ($w) => $w !== '' && ! str_contains($w, '.')));
    }
}
