<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CourseCategory extends Model
{
    use HasFactory;

    /** Top categories are the schools (Sekolah Kosmetik Indonesia, amAIzing, ...); their children are the programs. */
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'image',
        'theme',
        'on_homepage',
        'featured',
        'sort_order',
    ];

    protected $casts = ['on_homepage' => 'boolean', 'featured' => 'boolean', 'sort_order' => 'integer'];

    /** Colours a school card can have on the homepage (home/_family-card.blade.php). */
    public const THEMES = ['navy' => 'Biru tua', 'blue' => 'Biru', 'teal' => 'Hijau toska', 'peach' => 'Peach'];

    /** Every school in its homepage order. Cached: the homepage, school pages and RAYA read it on every visit. */
    public static function families(): Collection
    {
        return Cache::rememberForever('school-families', fn () => static::roots()->inSchoolOrder()->get());
    }

    /** The school's own page; read as $family['href'] by the homepage cards. */
    public function getHrefAttribute(): string
    {
        return '/schools/'.$this->slug;
    }

    /** Uploaded pictures live on the public disk; the first four schools use pictures shipped in public/img/home. */
    public function getImageUrlAttribute(): ?string
    {
        return match (true) {
            ! $this->image => null,
            str_starts_with($this->image, 'img/') => asset($this->image),
            default => asset('storage/'.$this->image),
        };
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    /** The sekolah utama is the homepage's big card, so it is always number 1; the rest follow their place. */
    public function scopeInSchoolOrder($query)
    {
        return $query->orderByDesc('featured')->orderBy('sort_order')->orderBy('name');
    }

    /** This category's id plus its sub categories', for "every class in this school". */
    public static function withChildrenIds(iterable $ids): array
    {
        $ids = collect($ids)->all();

        return $ids ? array_values(array_unique(array_merge($ids, static::whereIn('parent_id', $ids)->pluck('id')->all()))) : [];
    }

    protected static function booted()
    {
        // The slug is set once: renaming a category must not break its links or the school pages that list it by slug.
        static::creating(function ($category) {
            // "Pastry & Bakery" and "Pastry Bakery" are different names with the same slug, so the second gets "-2".
            $base = $category->slug = Str::slug($category->name);
            for ($n = 2; static::where('slug', $category->slug)->exists(); $n++) {
                $category->slug = "{$base}-{$n}";
            }
        });
        static::saved(fn () => Cache::forget('school-families'));
        static::deleted(fn () => Cache::forget('school-families'));
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'course_category_id');
    }

    /** Font Awesome icon picked from the category name; admins never set one. */
    public function getIconAttribute(): string
    {
        $icons = [
            'marketing' => 'fa-bullhorn', 'brand' => 'fa-id-badge', 'content' => 'fa-photo-video',
            'social' => 'fa-hashtag', 'business' => 'fa-briefcase', 'bisnis' => 'fa-briefcase',
            'leader' => 'fa-users', 'tech' => 'fa-microchip', 'program' => 'fa-code',
            'komunikasi' => 'fa-comments', 'soft' => 'fa-comments', 'design' => 'fa-pen-nib',
            'kosmetik' => 'fa-spa', 'kesehatan' => 'fa-heartbeat', 'keuangan' => 'fa-coins',
        ];
        $name = Str::lower($this->name);

        foreach ($icons as $word => $icon) {
            if (str_contains($name, $word)) {
                return $icon;
            }
        }

        return 'fa-layer-group';
    }
}
