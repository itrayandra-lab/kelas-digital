<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One page of the Employee Profiling Form, e.g. "Posisi Anda saat ini". */
class ProfilingStep extends Model
{
    protected $fillable = ['title', 'intro', 'order'];

    protected static function booted(): void
    {
        static::saved(fn () => ProfilingResponse::forgetForm());
        static::deleted(fn () => ProfilingResponse::forgetForm());
    }

    public function questions()
    {
        return $this->hasMany(ProfilingQuestion::class)->orderBy('order');
    }
}
