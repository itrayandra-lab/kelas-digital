<?php

namespace App\Support;

/**
 * The rule-based "smart engine" of the Analisis page. It works on participants already enriched by AssessmentInterpretation
 * and adds what one score cannot show: the same person ranked from several perspectives, a combined rank, a talent matrix,
 * cross-dimension patterns, how dimensions move together, and auto-written findings for the company.
 *
 * Every rule is a proposal for the Master Blueprint V1.7.2 reviewers to confirm (weights and thresholds are not final there);
 * nothing here diagnoses or judges a person, and a dimension without enough evidence (IE) never takes part.
 */
class AssessmentEngine
{
    /** Pillar ranks (equal weight) plus consistency make the combined rank; role lenses overlap them, so they are shown but not counted twice. */
    public const COMBINED = ['pilar:Good Human', 'pilar:Smart Human', 'pilar:Responsible Human', 'pilar:Growing Human', 'konsistensi'];

    /** Talent matrix: rows = thinking and learning (Smart + Growing), columns = work attitude (Good + Responsible); low, mid, high. */
    private const MATRIX = [
        'tinggi' => ['rendah' => 'Cerdas, sikap kerja perlu dicek', 'sedang' => 'Calon andalan', 'tinggi' => 'Bintang'],
        'sedang' => ['rendah' => 'Perlu pendampingan sikap', 'sedang' => 'Pemain inti', 'tinggi' => 'Andalan terpercaya'],
        'rendah' => ['rendah' => 'Perlu pendampingan menyeluruh', 'sedang' => 'Pelaksana stabil', 'tinggi' => 'Terpercaya, perlu penguatan analitis'],
    ];

    /** Cross-dimension patterns: key => [label, meaning, what to verify]. The test for each lives in patterns(). */
    public const PATTERNS = [
        'tahu-tapi-ragu' => ['Paham logika, ragu memutuskan', 'Nalarnya kuat (D06) tetapi keputusan saat situasi terbuka lemah (D08): bisa menganalisis, belum tentu berani atau tepat memilih.', 'Beri kasus keputusan nyata dengan batas waktu dan lihat bagaimana ia memilih.'],
        'peduli-tapi-ragu' => ['Peduli, sulit tegas', 'Empati tinggi (D10) dengan keputusan lemah (D08): cenderung menjaga perasaan sehingga keputusan sulit tertunda.', 'Amati apakah keputusan yang tidak populer tertunda; latih menyampaikan keputusan dengan alasan.'],
        'tangguh-rawan-lelah' => ['Tangguh, rawan kelelahan', 'Daya juang tinggi (D04) dengan profil psikologis kerja rendah (D09): bertahan tetapi mungkin dengan biaya tenaga dan emosi.', 'Cek beban kerja dan tanda kelelahan lewat percakapan; ini bukan diagnosis.'],
        'mampu-kurang-teliti' => ['Mampu, kurang teliti', 'Kapabilitas profesional baik (D12) dengan ketelitian rendah (D07): hasil bergantung pada pemeriksaan ulang.', 'Inspeksi sampel hasil kerjanya; pasang daftar periksa sebelum menyerahkan pekerjaan.'],
        'niat-baik-analitis-lemah' => ['Niat baik, analitis perlu penguat', 'Sikap dan tanggung jawab kuat tetapi pilar Smart relatif rendah: risiko utamanya mutu dan ketepatan, bukan kemauan.', 'Latihan kasus berbasis data dan inspeksi sampel; jangan menyimpulkan soal motivasi.'],
        'cerdas-sikap-dicek' => ['Cerdas, sikap perlu dicek', 'Pilar Smart jauh di atas pilar Good dan Responsible: cepat berpikir, tetapi komitmen dan kepedulian di lapangan belum terlihat dari tes.', 'Kumpulkan kejadian nyata terverifikasi sebelum menarik kesimpulan.'],
        'etika-perlu-diverifikasi' => ['Pertimbangan etika perlu diverifikasi', 'Kejujuran (D01) rendah pada kasus tes. Ini bukan vonis: bisa karena belum paham batas atau tekanan situasi dalam soal.', 'Verifikasi lewat kejadian nyata dan wawancara terstruktur sebelum tindakan apa pun.'],
        'terlalu-sempurna' => ['Terlalu seragam tinggi', 'Hampir semua dimensi di atas 90%: mungkin kuat, mungkin juga menjawab yang diinginkan atau soalnya terlalu mudah.', 'Bandingkan dengan perilaku nyata; jangan jadikan alasan promosi tanpa bukti lapangan.'],
    ];

    /**
     * @param  list<array>  $people  enriched participants (see AssessmentInterpretation::enrich)
     * @param  array<string,bool>  $enough  dimension code => at least two scored questions
     */
    public static function run(array $people, array $enough): array
    {
        $codes = array_keys(array_filter($enough));
        foreach ($people as &$p) {
            $p['lens'] = self::lenses($p, $enough);
            $p['calibrated'] = self::calibrated($p);
            $p['consistency'] = self::consistency($p, $codes);
            $p['patterns'] = $p['parts'] >= 3 ? self::patterns($p, $enough) : [];
            $p['segment'] = self::segment($p);
        }
        unset($p);

        $ranked = array_keys(array_filter($people, fn ($p) => $p['parts'] >= 3 && $p['final'] !== null));
        $perspectives = ['nilai' => fn ($p) => $p['final'], 'terkalibrasi' => fn ($p) => $p['calibrated'], 'konsistensi' => fn ($p) => $p['consistency']];
        foreach (AssessmentInterpretation::PILLARS as $name) {
            $perspectives['pilar:'.$name] = fn ($p) => $p['pillars'][$name] ?? null;
        }
        foreach (array_keys(AssessmentInterpretation::LENSES) as $key) {
            $perspectives['lensa:'.$key] = fn ($p) => $p['lens'][$key] ?? null;
        }

        $rk = [];
        foreach ($perspectives as $key => $get) {
            $values = [];
            foreach ($ranked as $i) {
                $v = $get($people[$i]);
                if ($v !== null) {
                    $values[$i] = $v;
                }
            }
            foreach ($values as $i => $v) {
                $rk[$i][$key] = 1 + count(array_filter($values, fn ($o) => $o > $v));
            }
        }

        // Combined: the mean of the four pillar ranks and, when it can be worked out, the consistency rank; ranked again.
        $mean = [];
        foreach ($ranked as $i) {
            $parts = array_map(fn ($k) => $rk[$i][$k] ?? null, self::COMBINED);
            if (count(array_filter(array_slice($parts, 0, 4), fn ($v) => $v !== null)) === 4) {
                $parts = array_filter($parts, fn ($v) => $v !== null);
                $mean[$i] = array_sum($parts) / count($parts);
            }
        }
        foreach ($mean as $i => $m) {
            $rk[$i]['gabungan'] = 1 + count(array_filter($mean, fn ($o) => $o < $m));
        }
        foreach ($people as $i => &$p) {
            $p['rk'] = $rk[$i] ?? [];
            $p['shift'] = isset($p['rk']['nilai'], $p['rk']['gabungan']) ? $p['rk']['nilai'] - $p['rk']['gabungan'] : null;
        }
        unset($p);

        $org = self::organisation($people, $enough, count($ranked));

        return ['participants' => $people, 'org' => $org];
    }

    /** Mean of the lens dimensions the person has evidence for; at least half of them are needed. */
    private static function lenses(array $p, array $enough): array
    {
        $out = [];
        foreach (AssessmentInterpretation::LENSES as $key => $lens) {
            $vals = [];
            foreach ($lens['dims'] as $c) {
                if (($enough[$c] ?? false) && ($p['dims'][$c] ?? null) !== null) {
                    $vals[] = $p['dims'][$c];
                }
            }
            $out[$key] = count($vals) * 2 >= count($lens['dims']) && $vals ? round(array_sum($vals) / count($vals), 1) : null;
        }

        return $out;
    }

    /** Mean z over the dimensions with evidence, as 0 to 100 around 50, so it reads like the other scores. */
    private static function calibrated(array $p): ?float
    {
        $dz = $p['dz'] ?? [];

        return count($dz) >= 6 ? round(max(0, min(100, 50 + 15 * array_sum($dz) / count($dz))), 1) : null;
    }

    /** Mean minus half the spread: a flat profile beats a spiky one with the same mean. */
    private static function consistency(array $p, array $codes): ?float
    {
        $vals = array_values(array_filter(array_map(fn ($c) => $p['dims'][$c] ?? null, $codes), fn ($v) => $v !== null));
        if (count($vals) < 6) {
            return null;
        }
        $m = array_sum($vals) / count($vals);
        $sd = sqrt(array_sum(array_map(fn ($v) => ($v - $m) ** 2, $vals)) / count($vals));

        return round(max(0, $m - $sd / 2), 1);
    }

    private static function patterns(array $p, array $enough): array
    {
        $d = fn ($c) => ($enough[$c] ?? false) ? ($p['dims'][$c] ?? null) : null;
        $z = $p['z'] ?? [];
        $out = [];
        $gt = fn ($v, $t) => $v !== null && $v >= $t;
        $lt = fn ($v, $t) => $v !== null && $v < $t;

        if ($gt($d('D06'), 70) && $lt($d('D08'), 50)) {
            $out[] = 'tahu-tapi-ragu';
        }
        if ($gt($d('D10'), 85) && $lt($d('D08'), 40)) {
            $out[] = 'peduli-tapi-ragu';
        }
        if ($gt($d('D04'), 80) && $lt($d('D09'), 50)) {
            $out[] = 'tangguh-rawan-lelah';
        }
        if ($gt($d('D12'), 70) && $lt($d('D07'), 60)) {
            $out[] = 'mampu-kurang-teliti';
        }
        // Both the gap against the group (z) and the raw gap must be large, so a spread that only exists relative to peers is not flagged.
        $pl = $p['pillars'];
        if (isset($z['Smart Human'], $z['Good Human'], $z['Responsible Human'], $pl['Smart Human'], $pl['Good Human'], $pl['Responsible Human'])) {
            if ($z['Smart Human'] - max($z['Good Human'], $z['Responsible Human']) <= -1.2 && max($pl['Good Human'], $pl['Responsible Human']) - $pl['Smart Human'] >= 15) {
                $out[] = 'niat-baik-analitis-lemah';
            }
            if ($z['Smart Human'] - min($z['Good Human'], $z['Responsible Human']) >= 1.2 && $z['Smart Human'] > 0.5 && $pl['Smart Human'] - min($pl['Good Human'], $pl['Responsible Human']) >= 15) {
                $out[] = 'cerdas-sikap-dicek';
            }
        }
        if ($lt($d('D01'), 50)) {
            $out[] = 'etika-perlu-diverifikasi';
        }
        $known = array_values(array_filter(array_map(fn ($c) => $d($c), array_keys($enough)), fn ($v) => $v !== null));
        if (count($known) >= 6 && min($known) >= 85) {
            $out[] = 'terlalu-sempurna';
        }

        return $out;
    }

    /** Talent segment from the relative (z) strength of the two axes; unfinished people stay unplaced. */
    private static function segment(array $p): ?array
    {
        $z = $p['z'] ?? [];
        if ($p['parts'] < 3 || count(array_filter($z, fn ($v) => $v !== null)) < 4) {
            return null;
        }
        $x = ($z['Good Human'] + $z['Responsible Human']) / 2;
        $y = ($z['Smart Human'] + $z['Growing Human']) / 2;
        $level = fn ($v) => $v >= 0.4 ? 'tinggi' : ($v <= -0.4 ? 'rendah' : 'sedang');

        return ['x' => $level($x), 'y' => $level($y), 'label' => self::MATRIX[$level($y)][$level($x)], 'xv' => round($x, 2), 'yv' => round($y, 2)];
    }

    /** Company-wide: matrix counts, pattern frequency, dimension correlations, score quality and written findings. */
    private static function organisation(array $people, array $enough, int $rankedCount): array
    {
        $done = array_values(array_filter($people, fn ($p) => $p['parts'] >= 3));
        $n = count($done);
        $dict = AssessmentInterpretation::dictionary()['dimensions'];
        $name = fn ($c) => $c.' '.($dict[$c]['kata'] ?? '');

        $matrix = [];
        foreach (['tinggi', 'sedang', 'rendah'] as $y) {
            foreach (['rendah', 'sedang', 'tinggi'] as $x) {
                $matrix[] = ['x' => $x, 'y' => $y, 'label' => self::MATRIX[$y][$x], 'n' => count(array_filter($done, fn ($p) => ($p['segment']['x'] ?? null) === $x && ($p['segment']['y'] ?? null) === $y))];
            }
        }

        $patterns = [];
        foreach (self::PATTERNS as $key => [$label]) {
            $c = count(array_filter($done, fn ($p) => in_array($key, $p['patterns'], true)));
            $patterns[] = ['key' => $key, 'n' => $c, 'pct' => $n ? round($c / $n * 100) : 0];
        }

        $codes = array_keys(array_filter($enough));
        $corr = [];
        foreach ($codes as $i => $a) {
            foreach (array_slice($codes, $i + 1) as $b) {
                $r = self::pearson(array_map(fn ($p) => $p['dims'][$a] ?? null, $done), array_map(fn ($p) => $p['dims'][$b] ?? null, $done));
                if ($r !== null) {
                    $corr[] = ['a' => $a, 'b' => $b, 'r' => round($r, 2)];
                }
            }
        }

        $quality = [];
        foreach ($codes as $c) {
            $vals = array_values(array_filter(array_map(fn ($p) => $p['dims'][$c] ?? null, $done), fn ($v) => $v !== null));
            if (count($vals) >= 10) {
                $quality[$c] = ['top' => round(count(array_filter($vals, fn ($v) => $v >= 99.9)) / count($vals) * 100), 'floor' => round(count(array_filter($vals, fn ($v) => $v <= 0.1)) / count($vals) * 100)];
            }
        }

        $shifts = array_values(array_filter($done, fn ($p) => $p['shift'] !== null));
        usort($shifts, fn ($a, $b) => abs($b['shift']) <=> abs($a['shift']));
        $big = count(array_filter($shifts, fn ($p) => abs($p['shift']) >= 10));

        $find = [];
        $ceil = array_keys(array_filter($quality, fn ($q) => $q['top'] >= 25));
        if ($ceil) {
            $find[] = ['tone' => 'warn', 'title' => 'Efek langit-langit', 'text' => 'Di '.implode(', ', array_map($name, $ceil)).' lebih dari seperempat peserta meraih 100%. Dimensi ini sulit membedakan peserta; jangan jadikan dasar peringkat sebelum soalnya diperberat.'];
        }
        if ($shifts) {
            $find[] = ['tone' => $big > $n * 0.15 ? 'warn' : 'info', 'title' => 'Peringkat berubah bila dilihat dari banyak sisi', 'text' => $big.' dari '.$n.' peserta bergeser 10 peringkat atau lebih antara nilai akhir dan peringkat gabungan. Nilai akhir menimbang setiap soal sama, sehingga pilar dengan soal terbanyak mendominasi; peringkat gabungan memberi tiap pilar bobot sama dan menghargai profil yang konsisten.'];
        }
        $top = array_values(array_filter($patterns, fn ($p) => $p['n'] > 0));
        usort($top, fn ($a, $b) => $b['n'] <=> $a['n']);
        if ($top) {
            $find[] = ['tone' => 'info', 'title' => 'Pola lintas dimensi paling sering', 'text' => implode('; ', array_map(fn ($p) => self::PATTERNS[$p['key']][0].' ('.$p['n'].' orang, '.$p['pct'].'%)', array_slice($top, 0, 3))).'. Pola adalah petunjuk untuk diverifikasi, bukan sifat tetap.'];
        }
        usort($corr, fn ($a, $b) => $b['r'] <=> $a['r']);
        if (count($corr) >= 3) {
            $hi = $corr[0];
            $lo = end($corr);
            $find[] = ['tone' => 'info', 'title' => 'Dimensi yang bergerak bersama', 'text' => $name($hi['a']).' dan '.$name($hi['b']).' paling searah (r='.str_replace('.', ',', (string) $hi['r']).'): peserta yang kuat di satu cenderung kuat di yang lain, jadi pelatihan bisa digabung. Paling berlawanan atau lepas: '.$name($lo['a']).' dengan '.$name($lo['b']).' (r='.str_replace('.', ',', (string) $lo['r']).'). Korelasi bukan sebab-akibat.'];
        }
        $cells = $matrix;
        usort($cells, fn ($a, $b) => $b['n'] <=> $a['n']);
        if ($n && $cells[0]['n'] > 0) {
            $star = collect($matrix)->firstWhere('label', 'Bintang')['n'] ?? 0;
            $care = collect($matrix)->whereIn('label', ['Perlu pendampingan menyeluruh', 'Perlu pendampingan sikap'])->sum('n');
            $find[] = ['tone' => 'info', 'title' => 'Peta talenta', 'text' => 'Kelompok terbesar: '.$cells[0]['label'].' ('.$cells[0]['n'].' orang). '.$star.' peserta masuk "Bintang" dan '.$care.' perlu pendampingan. Posisi dihitung relatif terhadap rekan, bukan penilaian mutlak.'];
        }
        $find[] = ['tone' => 'info', 'title' => 'Batas pembacaan', 'text' => 'Mesin ini mengurutkan ulang hasil tes yang ada. Bobot, ambang, dan pola adalah usulan yang belum ditetapkan Blueprint; hasil bukan dasar tunggal keputusan kepegawaian dan wajib ditinjau manusia.'];

        return ['ranked' => $rankedCount, 'matrix' => $matrix, 'patterns' => $patterns, 'corr' => $corr, 'quality' => $quality, 'findings' => $find, 'bigShifts' => $big];
    }

    /** @param  list<?float>  $a @param  list<?float>  $b */
    public static function pearson(array $a, array $b): ?float
    {
        $x = $y = [];
        foreach ($a as $i => $v) {
            if ($v !== null && ($b[$i] ?? null) !== null) {
                $x[] = $v;
                $y[] = $b[$i];
            }
        }
        $n = count($x);
        if ($n < 10) {
            return null;
        }
        $mx = array_sum($x) / $n;
        $my = array_sum($y) / $n;
        $sxy = $sxx = $syy = 0;
        foreach ($x as $i => $v) {
            $sxy += ($v - $mx) * ($y[$i] - $my);
            $sxx += ($v - $mx) ** 2;
            $syy += ($y[$i] - $my) ** 2;
        }

        return $sxx > 0 && $syy > 0 ? $sxy / sqrt($sxx * $syy) : null;
    }
}
