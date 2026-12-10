<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** An article author, picked from a dropdown in the article form. Separate from the experts who teach classes. */
class Author extends Model
{
    protected $fillable = ['name'];

    protected static function booted(): void
    {
        static::creating(function (Author $author) {
            $base = Str::slug($author->name) ?: 'penulis';
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $author->slug = $slug;
        });

        // A renamed author is renamed on every article they wrote.
        static::updated(function (Author $author) {
            if ($author->wasChanged('name')) {
                Article::where('author_id', $author->id)->update(['author' => $author->name]);
            }
        });
    }

    public function articles()
    {
        return $this->hasMany(Article::class);
    }
}
