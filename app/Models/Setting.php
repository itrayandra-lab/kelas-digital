<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Once;
use Illuminate\Support\Str;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type'];

    /**
     * Boot the model and register event listeners.
     */
    protected static function booted(): void
    {
        // Once::flush drops the per-request copy read by get(), for queue workers and tests that read again after a save.
        static::saved(function () {
            Cache::forget('site_settings');
            Once::flush();
        });

        static::deleted(function () {
            Cache::forget('site_settings');
            Once::flush();
        });
    }

    /**
     * Get a setting value by key.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        // Every page reads several settings (footer, schema); one query per request covers all of them.
        $setting = once(fn () => static::all()->keyBy('key'))->get($key);

        if (! $setting) {
            return $default;
        }

        return $setting->value;
    }

    /** Saves one setting; the type goes first so the value is stored in the right form. */
    public static function put(string $key, mixed $value, string $type = 'string'): void
    {
        static::updateOrCreate(['key' => $key], ['type' => $type, 'value' => $value]);
    }

    /** Homepage hero slides: what the admin saved, or the starting set in config/homepage.php. */
    public static function heroSlides(): array
    {
        return static::get('homepage_hero') ?? config('homepage.hero');
    }

    /**
     * Path (without .webp) of a slide picture, or null when the file is gone. A number is a built-in picture in
     * public/img/hero; text is an upload in storage/app/public/hero, served through the public/storage link.
     */
    public static function heroImage(array $slide): ?string
    {
        $image = $slide['image'] ?? null;
        if (is_int($image)) {
            return is_file(public_path("img/hero/hero-{$image}.webp")) ? "img/hero/hero-{$image}" : null;
        }

        return is_string($image) && is_file(storage_path('app/public/'.Str::after($image, 'storage/').'.webp')) ? $image : null;
    }

    /** Homepage FAQ: what the admin saved, or the starting list in config/faq.php. */
    public static function faq(): array
    {
        return static::get('faq') ?? config('faq');
    }

    /**
     * Get the value attribute with type casting.
     */
    public function getValueAttribute($value): mixed
    {
        return match ($this->type) {
            'integer' => (int) $value,
            'boolean' => (bool) $value,
            'array' => json_decode($value, true),
            default => $value,
        };
    }

    /**
     * Set the value attribute with type serialization.
     */
    public function setValueAttribute($value): void
    {
        $this->attributes['value'] = match ($this->type) {
            'array' => json_encode($value),
            default => $value,
        };
    }
}
