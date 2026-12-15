<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A campus or a company that learners come from; new names are added as people sign up. */
class Institution extends Model
{
    public const TYPES = [
        'kampus' => 'Kampus / Universitas',
        'perusahaan' => 'Perusahaan / Kantor',
    ];

    protected $fillable = ['name', 'type', 'is_listed'];

    protected $casts = ['is_listed' => 'boolean'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * The id for what a learner typed, adding the place if it's new. Case and extra spaces don't make a new place.
     * A learner's origin decides the type of a new place: students name a campus, employees a company.
     */
    public static function idFor(?string $originType, ?string $name): ?int
    {
        $name = Str::squish((string) $name);
        if ($name === '' || ! in_array($originType, ['mahasiswa', 'karyawan'], true)) {
            return null;
        }

        $existing = static::whereRaw('lower(name) = ?', [mb_strtolower($name)])->value('id');

        // createOrFirst: two people typing the same new name at once still end up with one row.
        return $existing ?? static::createOrFirst(['name' => $name], ['type' => $originType === 'mahasiswa' ? 'kampus' : 'perusahaan'])->id;
    }

    /** Suggestions for the sign-up form: places an admin listed, or that several people share, so a one-off entry is never shown to others. */
    public static function suggestions(): array
    {
        return static::where('is_listed', true)->orWhereHas('users', null, '>=', 3)
            ->orderBy('name')->limit(300)->pluck('name')->all();
    }
}
