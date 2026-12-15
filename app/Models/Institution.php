<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A campus, school or company that learners come from; new names are added as people sign up. */
class Institution extends Model
{
    public const TYPES = [
        'kampus' => 'Kampus / Universitas',
        'sekolah' => 'Sekolah',
        'perusahaan' => 'Perusahaan / Tempat kerja',
    ];

    /** Which kind of place each learner origin names. */
    public const FOR_ORIGIN = [
        'mahasiswa' => 'kampus',
        'pelajar' => 'sekolah',
        'karyawan' => 'perusahaan',
    ];

    /** Short forms that stay in capitals when a name is tidied. */
    private const ABBREVIATIONS = ['pt', 'cv', 'ud', 'tbk', 'sd', 'smp', 'sma', 'smk', 'ma', 'man', 'mts', 'mi', 'slb', 'uin', 'iain', 'stie', 'stikes', 'stmik', 'bumn', 'bumd'];

    protected $fillable = ['name', 'type', 'is_listed'];

    protected $casts = ['is_listed' => 'boolean'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * The id for what a learner typed, adding the place if it's new. Case and extra spaces don't make a new place.
     * A learner's origin decides the type of a new place.
     */
    public static function idFor(?string $originType, ?string $name): ?int
    {
        $name = static::tidy((string) $name);
        $type = self::FOR_ORIGIN[$originType] ?? null;
        if ($name === '' || ! $type) {
            return null;
        }

        $existing = static::whereRaw('lower(name) = ?', [mb_strtolower($name)])->value('id');

        // createOrFirst: two people typing the same new name at once still end up with one row.
        return $existing ?? static::createOrFirst(['name' => $name], ['type' => $type, 'is_listed' => true])->id;
    }

    /** "universitas padjadjaran" or "PT SINAR JAYA ABADI" become "Universitas Padjadjaran" / "PT Sinar Jaya Abadi"; mixed case like "RayCorp" is kept. */
    public static function tidy(string $name): string
    {
        $name = Str::squish($name);
        if ($name !== mb_strtolower($name) && $name !== mb_strtoupper($name)) {
            return $name;
        }

        $shouting = $name === mb_strtoupper($name);

        return collect(explode(' ', $name))->map(function ($word) use ($shouting) {
            $lower = mb_strtolower($word);
            if (in_array(trim($lower, '.,'), self::ABBREVIATIONS, true) || ($shouting && mb_strlen($word) <= 3)) {
                return mb_strtoupper($word); // "BRI" in "PT BRI" is a short form, not shouting
            }

            return Str::ucfirst($lower);
        })->implode(' ');
    }

    /** Names for the origin dropdown, grouped by type. Admin hides a wrong or odd name by unticking "Tampilkan di form daftar". */
    public static function suggestions(): array
    {
        return static::where('is_listed', true)->orderBy('name')->limit(1000)->get(['name', 'type'])
            ->groupBy('type')->map(fn ($group) => $group->pluck('name')->all())->all();
    }
}
