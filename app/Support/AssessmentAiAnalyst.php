<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Asks an LLM (Groq, then DeepSeek: the same keys the essay grader uses) to read the engine's numbers like an experienced
 * HR analyst. The model only gets anonymous figures (no name, email, company or free text) and the Blueprint's interpretation
 * rules; it must cite the numbers it was given. Answers are cached for a day so a click does not cost twice.
 */
class AssessmentAiAnalyst
{
    private const PROVIDERS = ['groq', 'deepseek'];

    public static function configured(): bool
    {
        foreach (self::PROVIDERS as $p) {
            if (config("services.{$p}.key") && config("services.{$p}.model")) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array  $facts  from orgFacts() or personFacts()
     * @return array{result: array, provider: string, cached: bool}|null null when no provider answered
     */
    public static function analyse(string $scope, array $facts): ?array
    {
        $key = 'assessment-ai:'.$scope.':'.sha1(json_encode($facts));
        if ($hit = Cache::get($key)) {
            return $hit + ['cached' => true];
        }

        foreach (self::PROVIDERS as $provider) {
            $config = config("services.{$provider}");
            if (empty($config['key']) || empty($config['model'])) {
                continue;
            }
            try {
                $response = Http::withToken($config['key'])->timeout(28)->post(rtrim($config['base_url'], '/').'/chat/completions', [
                    'model' => $config['model'],
                    'temperature' => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => self::instructions($scope)],
                        ['role' => 'user', 'content' => json_encode($facts, JSON_UNESCAPED_UNICODE)],
                    ],
                ]);
                if (! $response->successful()) {
                    Log::warning("Assessment AI {$provider} HTTP ".$response->status());

                    continue;
                }
                $result = self::clean(json_decode(self::json((string) $response->json('choices.0.message.content')), true));
                if ($result) {
                    $out = ['result' => $result, 'provider' => $provider];
                    Cache::put($key, $out, now()->addDay());

                    return $out + ['cached' => false];
                }
            } catch (\Throwable $e) {
                Log::warning("Assessment AI {$provider} failed: {$e->getMessage()}");
            }
        }

        return null;
    }

    private static function instructions(string $scope): string
    {
        $who = $scope === 'org'
            ? 'profil SELURUH perusahaan (agregat peserta).'
            : 'profil SATU peserta (anonim) dibandingkan rata-rata peserta lain.';

        return <<<TXT
Kamu analis SDM senior yang menafsirkan hasil "Annual Human Assessment RayCorp" (Master Blueprint V1.7.2: 4 pilar, 12 dimensi D01-D12, 48 indikator). Tugasmu: menganalisis {$who} Pakai Bahasa Indonesia yang lugas untuk pemilik dan manajer, bukan psikolog.

Kamu menerima JSON angka dari mesin analisis. Aturan keras:
1. Hanya pakai angka dan fakta di JSON. Jangan mengarang angka, nama, atau kejadian. Setiap temuan menyebut angkanya di "bukti".
2. Dimensi yang tercantum di "bukti_belum_cukup" (IE) bukan nilai rendah; jangan ditafsirkan sama sekali.
3. Jangan menyimpulkan karakter, motif, atau diagnosis klinis dari tes. Gunakan kata "cenderung", "perlu diverifikasi", "indikasi awal".
4. Hasil bukan dasar tunggal keputusan promosi, sanksi, atau pemutusan kerja; selalu ada peninjauan manusia dan verifikasi di lapangan.
5. Pisahkan pengetahuan, kemampuan, penilaian situasional, dan perilaku nyata. Tes hanya melihat sebagian.
6. Diagnosis sebelum tindakan: tiap rekomendasi harus menyebut jenis masalahnya (pengetahuan/kemampuan, ketepatan/penilaian, perilaku/komunikasi, sistem/sumber daya, atau arahan pimpinan) dan cara memverifikasinya.
7. Skor sangat tinggi pada banyak dimensi atau soal yang mudah ("efek langit-langit") perlu dicurigai, bukan dirayakan. Bila "kualitas_data" menunjukkan itu, katakan.
8. Hasil ini pra-pilot: bobot dan ambang belum final. Sebut batasnya di "batas".

Balas HANYA JSON: {"ringkasan": "3-5 kalimat inti", "temuan": [{"judul": "...", "isi": "...", "bukti": "angka dari data"}], "risiko": [{"risiko": "...", "dampak": "...", "verifikasi": "..."}], "rekomendasi": [{"tindakan": "...", "jenis_masalah": "...", "alasan": "...", "verifikasi": "..."}], "pertanyaan_tinjau": ["pertanyaan untuk wawancara/tinjauan manusia"], "batas": "1-2 kalimat"}
Maksimal 5 temuan, 4 risiko, 5 rekomendasi, 5 pertanyaan. Urutkan dari yang paling penting.
TXT;
    }

    /** Keeps only the expected shape and trims every string, so the page can print it without checks. */
    private static function clean(mixed $d): ?array
    {
        if (! is_array($d) || ! is_string($d['ringkasan'] ?? null) || ! is_array($d['temuan'] ?? null)) {
            return null;
        }
        $s = fn ($v, $n = 600) => mb_substr(trim((string) $v), 0, $n);
        $rows = fn ($list, array $keys, int $max) => array_slice(array_values(array_filter(array_map(
            fn ($r) => is_array($r) ? array_combine($keys, array_map(fn ($k) => $s($r[$k] ?? ''), $keys)) : null,
            is_array($list) ? $list : [],
        ))), 0, $max);

        return [
            'ringkasan' => $s($d['ringkasan'], 1200),
            'temuan' => $rows($d['temuan'], ['judul', 'isi', 'bukti'], 5),
            'risiko' => $rows($d['risiko'] ?? [], ['risiko', 'dampak', 'verifikasi'], 4),
            'rekomendasi' => $rows($d['rekomendasi'] ?? [], ['tindakan', 'jenis_masalah', 'alasan', 'verifikasi'], 5),
            'pertanyaan_tinjau' => array_slice(array_values(array_filter(array_map($s, is_array($d['pertanyaan_tinjau'] ?? null) ? $d['pertanyaan_tinjau'] : []))), 0, 5),
            'batas' => $s($d['batas'] ?? '', 400),
        ];
    }

    private static function json(string $content): string
    {
        $a = strpos($content, '{');
        $b = strrpos($content, '}');

        return ($a !== false && $b !== false) ? substr($content, $a, $b - $a + 1) : $content;
    }

    /** Anonymous company figures. */
    public static function orgFacts(array $data): array
    {
        $people = array_values(array_filter($data['participants'], fn ($p) => $p['parts'] >= 3));
        $dict = AssessmentInterpretation::dictionary()['dimensions'];
        $enough = collect($data['coverage']['rows'])->mapWithKeys(fn ($r) => [$r['code'] => $r['status'] === 'kandidat']);
        $dims = [];
        foreach ($dict as $code => $d) {
            $vals = array_values(array_filter(array_map(fn ($p) => $p['dims'][$code] ?? null, $people), fn ($v) => $v !== null));
            if ($enough[$code] ?? false) {
                $dims[$code] = ['nama' => $d['kata'], 'rata_rata' => $vals ? round(array_sum($vals) / count($vals), 1) : null,
                    'persen_di_bawah_50' => $vals ? round(count(array_filter($vals, fn ($v) => $v < 50)) / count($vals) * 100) : null,
                    'persen_di_atas_85' => $vals ? round(count(array_filter($vals, fn ($v) => $v >= 85)) / count($vals) * 100) : null];
            }
        }
        $pillars = [];
        foreach (AssessmentInterpretation::PILLARS as $name) {
            $vals = array_values(array_filter(array_map(fn ($p) => $p['pillars'][$name] ?? null, $people), fn ($v) => $v !== null));
            $pillars[$name] = $vals ? round(array_sum($vals) / count($vals), 1) : null;
        }
        $finals = array_values(array_filter(array_map(fn ($p) => $p['final'], $people), fn ($v) => $v !== null));
        $org = $data['org'];

        return [
            'cakupan' => 'perusahaan', 'peserta_dianalisis' => count($people), 'peserta_total' => count($data['participants']),
            'rata_rata_nilai_akhir' => $finals ? round(array_sum($finals) / count($finals), 1) : null,
            'pilar_rata_rata' => $pillars, 'dimensi' => $dims,
            'bukti_belum_cukup' => array_keys(array_filter($enough->all(), fn ($v) => ! $v)),
            'kualitas_data' => $org['quality'],
            'peta_talenta' => array_map(fn ($c) => ['segmen' => $c['label'], 'orang' => $c['n']], array_filter($org['matrix'], fn ($c) => $c['n'] > 0)),
            'pola_lintas_dimensi' => array_map(fn ($p) => ['pola' => AssessmentEngine::PATTERNS[$p['key']][0], 'orang' => $p['n'], 'persen' => $p['pct']], array_filter($org['patterns'], fn ($p) => $p['n'] > 0)),
            'korelasi_dimensi_teratas' => array_slice($org['corr'], 0, 3),
            'temuan_mesin' => array_map(fn ($f) => $f['title'].': '.$f['text'], array_slice($org['findings'], 0, 5)),
        ];
    }

    /** One participant, anonymous, next to the company means. */
    public static function personFacts(array $data, array $p): array
    {
        $org = self::orgFacts($data);
        $dict = AssessmentInterpretation::dictionary();
        $dims = [];
        foreach ($org['dimensi'] as $code => $d) {
            if (($p['dims'][$code] ?? null) !== null) {
                $dims[$code] = ['nama' => $d['nama'], 'nilai' => $p['dims'][$code], 'rata_rata_perusahaan' => $d['rata_rata'], 'selisih_relatif_kelompok_z' => $p['dz'][$code] ?? null, 'tingkat' => $dict['bands'][$p['bands'][$code] ?? ''] ?? null];
            }
        }

        return [
            'cakupan' => 'individu_anonim', 'bagian_selesai' => $p['parts'], 'dari_bagian' => 6, 'nilai_akhir' => $p['final'],
            'keyakinan_data' => $dict['conf'][$p['conf']] ?? $p['conf'], 'pilar' => $p['pillars'], 'pilar_rata_rata_perusahaan' => $org['pilar_rata_rata'],
            'dimensi' => $dims, 'bukti_belum_cukup' => $org['bukti_belum_cukup'],
            'gaya_profil' => $dict['types'][$p['type']]['nama'] ?? $p['type'],
            'segmen_talenta' => $p['segment']['label'] ?? null,
            'lensa_peran' => array_map(fn ($k, $v) => ['lensa' => AssessmentInterpretation::LENSES[$k]['nama'], 'nilai' => $v, 'peringkat' => $p['rk']['lensa:'.$k] ?? null], array_keys($p['lens']), $p['lens']),
            'peringkat' => ['nilai_akhir' => $p['rk']['nilai'] ?? null, 'gabungan' => $p['rk']['gabungan'] ?? null, 'dari' => $org['peserta_dianalisis']],
            'pola_terdeteksi' => array_map(fn ($k) => AssessmentEngine::PATTERNS[$k][0].': '.AssessmentEngine::PATTERNS[$k][1], $p['patterns']),
            'tanda' => $p['flags'], 'kualitas_data' => $org['kualitas_data'],
        ];
    }
}
