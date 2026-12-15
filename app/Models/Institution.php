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

    /** The form a name starts with, picked before typing the rest; "Lainnya" in the form means no fixed start. */
    public const FORMS = [
        'kampus' => ['Universitas', 'Institut', 'Sekolah Tinggi', 'Politeknik', 'Akademi'],
        'sekolah' => ['SMA', 'SMK', 'MA', 'MAN', 'SMP', 'MTs', 'Pondok Pesantren', 'SLB'],
        'perusahaan' => ['PT', 'CV', 'UD', 'Koperasi', 'Yayasan'],
    ];

    /** Short forms that stay in capitals when a name is tidied. */
    private const ABBREVIATIONS = ['pt', 'cv', 'ud', 'tbk', 'sd', 'smp', 'sma', 'smk', 'ma', 'man', 'mi', 'slb', 'uin', 'iain', 'stie', 'stikes', 'stmik', 'bumn', 'bumd'];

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

    /** "universitas padjadjaran" or "PT SINAR JAYA ABADI" become "Universitas Padjadjaran" / "PT Sinar Jaya Abadi". */
    public static function tidy(string $name): string
    {
        $name = Str::squish($name);
        // Split off a known start ("universitas", "PT") so it gets its proper spelling and can't be typed twice.
        $form = collect(self::FORMS)->flatten()->sortByDesc(fn ($f) => mb_strlen($f))
            ->first(fn ($f) => mb_stripos($name.' ', $f.' ') === 0);
        if ($form) {
            $rest = trim(mb_substr($name, mb_strlen($form)));
            while (mb_stripos($rest.' ', $form.' ') === 0) {
                $rest = trim(mb_substr($rest, mb_strlen($form)));
            }

            return trim($form.' '.static::tidyWords($rest));
        }

        return static::tidyWords($name);
    }

    /** All-lowercase or all-caps words get normal capitals; mixed case like "RayCorp" is kept. */
    private static function tidyWords(string $name): string
    {
        if ($name !== mb_strtolower($name) && $name !== mb_strtoupper($name)) {
            return $name;
        }

        $shouting = $name === mb_strtoupper($name);

        return collect(explode(' ', $name))->map(function ($word) use ($shouting) {
            $lower = mb_strtolower($word);
            if ($lower === 'mts') {
                return 'MTs';
            }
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
