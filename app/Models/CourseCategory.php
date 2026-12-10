<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
    ];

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
            $category->slug = Str::slug($category->name);
        });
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
