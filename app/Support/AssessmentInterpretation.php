<?php

namespace App\Support;

/**
 * Plain-language meaning of the Human Framework and the rules that turn scores into a readable profile.
 * Everything here follows the Master Blueprint V1.7.2: a profile is a diagnostic hint for a human review, never a character verdict;
 * "bukti tidak cukup" (IE) is not a low score; and a test alone never gives more than moderate confidence.
 *
 * The profile style ("gaya profil") compares a person with the group (z-scores), because absolute scores depend on how hard the
 * questions are: a 95% in one dimension can be average and a 50% in another can be strong.
 */
class AssessmentInterpretation
{
    /** Absolute levels, from the highest bound down. */
    public const BANDS = [[85, 'menonjol'], [70, 'baik'], [50, 'berkembang'], [0, 'dibina']];

    /** Pillar key => name, in framework order. */
    public const PILLARS = ['good' => 'Good Human', 'smart' => 'Smart Human', 'resp' => 'Responsible Human', 'grow' => 'Growing Human'];

    /**
     * Ways to rank the same people. A pillar or dimension ranks on its own; a lens pools the dimensions a role or concern leans on.
     * The blueprint calls the pillars reporting structure, not equal weights, so these are proposals for management to confirm.
     */
    public const LENSES = [
        'operasional' => ['nama' => 'Kesiapan operasional dan mutu', 'arti' => 'Teliti, tuntas, mengikuti prosedur, dan merasa memiliki pekerjaannya.', 'dims' => ['D07', 'D02', 'D12', 'D03']],
        'analitis' => ['nama' => 'Analitis dan pemecahan masalah', 'arti' => 'Logika, ketelitian, dan memutuskan dengan menimbang risiko.', 'dims' => ['D06', 'D07', 'D08']],
        'kepemimpinan' => ['nama' => 'Potensi kepemimpinan dan koordinasi', 'arti' => 'Etika, tanggung jawab, keputusan, empati, dan pemahaman lintas bagian.', 'dims' => ['D01', 'D02', 'D08', 'D10', 'D11']],
        'kolaborasi' => ['nama' => 'Kolaborasi lintas bagian', 'arti' => 'Memahami orang dan bagian lain, tenang menghadapi gesekan.', 'dims' => ['D10', 'D11', 'D09']],
        'integritas' => ['nama' => 'Integritas dan kepercayaan', 'arti' => 'Jujur, bertanggung jawab, dan menjaga aset perusahaan.', 'dims' => ['D01', 'D02', 'D03']],
        'ketahanan' => ['nama' => 'Ketahanan dan keandalan', 'arti' => 'Tangguh, tenang, bertanggung jawab, dan merasa memiliki.', 'dims' => ['D04', 'D09', 'D02', 'D03']],
    ];

    public static function band(?float $v): ?string
    {
        if ($v === null) {
            return null;
        }
        foreach (self::BANDS as [$min, $key]) {
            if ($v >= $min) {
                return $key;
            }
        }

        return 'dibina';
    }

    /**
     * Adds to every participant: type (gaya profil key), bands, z, strong/grow/risks (dimension codes), flags, conf, pct.
     *
     * @param  list<array>  $participants  each with parts, pillars{name:%}, dims{code:%}, final
     * @param  array<string,bool>  $enough  dimension code => has at least two scored questions
     */
    public static function enrich(array $participants, array $enough): array
    {
        $reference = array_values(array_filter($participants, fn ($p) => $p['parts'] >= 3));
        if (count($reference) < 10) {
            $reference = $participants;
        }
        $stat = function (callable $get) use ($reference) {
            $vals = array_values(array_filter(array_map($get, $reference), fn ($v) => $v !== null));
            $n = count($vals);
            $mean = $n ? array_sum($vals) / $n : 0;
            $sd = $n > 1 ? sqrt(array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $vals)) / ($n - 1)) : 0;

            return [$mean, max($sd, 5.0)]; // a floor so a near-flat dimension does not blow up small differences
        };
        $pillarStat = [];
        foreach (self::PILLARS as $name) {
            $pillarStat[$name] = $stat(fn ($p) => $p['pillars'][$name] ?? null);
        }
        $dimStat = [];
        foreach (array_keys(self::dimensions()) as $code) {
            $dimStat[$code] = $stat(fn ($p) => $p['dims'][$code] ?? null);
        }
        $finals = array_values(array_filter(array_map(fn ($p) => $p['final'], $reference), fn ($v) => $v !== null));

        return array_map(function ($p) use ($pillarStat, $dimStat, $enough, $finals) {
            $z = [];
            foreach ($pillarStat as $name => [$mean, $sd]) {
                $z[$name] = isset($p['pillars'][$name]) ? round(($p['pillars'][$name] - $mean) / $sd, 2) : null;
            }
            $dz = [];
            foreach ($dimStat as $code => [$mean, $sd]) {
                if (($p['dims'][$code] ?? null) !== null && ($enough[$code] ?? false)) {
                    $dz[$code] = ($p['dims'][$code] - $mean) / $sd;
                }
            }
            $dzAll = $dz;
            arsort($dz);
            $strong = array_slice(array_keys(array_filter($dz, fn ($v, $c) => $p['dims'][$c] >= 60, ARRAY_FILTER_USE_BOTH)), 0, 3);
            $grow = array_slice(array_keys(array_reverse($dz, true)), 0, 3);
            $low = array_keys(array_filter($dz, fn ($v, $c) => $p['dims'][$c] < 50, ARRAY_FILTER_USE_BOTH));

            $flags = [];
            if ($p['parts'] < 3) {
                $flags[] = 'belum-lengkap';
            } elseif (count($low) >= 4) {
                $flags[] = 'perlu-tinjau';
            }
            if (count(array_filter($dz, fn ($v, $c) => $p['dims'][$c] >= 85, ARRAY_FILTER_USE_BOTH)) >= 4) {
                $flags[] = 'menonjol';
            }

            return $p + [
                'type' => self::type($z, $p['parts']), 'z' => $z, 'dz' => array_map(fn ($v) => round($v, 2), $dzAll), 'strong' => $strong, 'grow' => $grow, 'risks' => $p['parts'] >= 3 ? $low : [],
                'bands' => array_map(fn ($v) => self::band($v), $p['dims']), 'flags' => $flags,
                // A test alone never earns "tinggi": the blueprint wants work evidence and a human review for that.
                'conf' => $p['parts'] >= 5 ? 'sedang' : ($p['parts'] >= 4 ? 'rendah' : 'belum'),
                'pct' => $p['final'] === null || ! $finals ? null : (int) round(count(array_filter($finals, fn ($v) => $v <= $p['final'])) / count($finals) * 100),
            ];
        }, $participants);
    }

    /** The two strongest pillars (relative to the group) name the style; an even profile is "seimbang". */
    public static function type(array $z, int $parts): string
    {
        $z = array_filter($z, fn ($v) => $v !== null);
        if ($parts < 3 || count($z) < 4) {
            return 'belum';
        }
        arsort($z);
        if (reset($z) - end($z) < 0.8) {
            return 'seimbang';
        }
        $keys = array_flip(self::PILLARS);
        $top = array_map(fn ($name) => $keys[$name], array_slice(array_keys($z), 0, 2));
        usort($top, fn ($a, $b) => array_search($a, array_keys(self::PILLARS)) <=> array_search($b, array_keys(self::PILLARS)));

        return implode('+', $top);
    }

    /** Everything the page shows as words. */
    public static function dictionary(): array
    {
        return [
            'bands' => ['menonjol' => 'Menonjol', 'baik' => 'Baik', 'berkembang' => 'Berkembang', 'dibina' => 'Perlu dibina'],
            'pillars' => self::pillars(), 'dimensions' => self::dimensions(), 'types' => self::types(), 'flags' => [
                'perlu-tinjau' => 'Perlu ditinjau manusia', 'belum-lengkap' => 'Belum lengkap', 'menonjol' => 'Banyak yang menonjol',
            ],
            'conf' => ['sedang' => 'Sedang', 'rendah' => 'Rendah', 'belum' => 'Belum cukup'],
        ];
    }

    private static function pillars(): array
    {
        return [
            'Good Human' => ['tag' => 'Dapat dipercaya dan menghargai orang', 'arti' => 'Karakter kerja: kejujuran, ketenangan menghadapi tekanan, dan cara memperlakukan orang lain.'],
            'Smart Human' => ['tag' => 'Mampu berpikir dan teliti', 'arti' => 'Cara berpikir: logika, ketelitian, dan memecahkan masalah. Bukan IQ.'],
            'Responsible Human' => ['tag' => 'Bertanggung jawab dan merasa memiliki', 'arti' => 'Cara bertanggung jawab: menuntaskan pekerjaan, peduli pada perusahaan, dan memahami bagian lain.'],
            'Growing Human' => ['tag' => 'Terus bertumbuh dan tangguh', 'arti' => 'Cara bertumbuh: tidak mudah menyerah, mau belajar, dan menjaga mutu serta prosedur.'],
        ];
    }

    private static function dimensions(): array
    {
        return [
            'D01' => ['kata' => 'Jujur dan amanah', 'arti' => 'Kejujuran, menjaga kepercayaan, keadilan, dan berani menyampaikan kebenaran saat pilihan sulit.',
                'tinggi' => 'Cenderung memilih tindakan jujur dan adil walau tidak populer.', 'rendah' => 'Pertimbangan etis dalam kasus belum konsisten. Bisa karena belum paham batas, tekanan situasi, atau memilih aman.',
                'risiko' => 'Laporan yang tidak sesuai fakta, atau diam saat melihat pelanggaran, belum bisa dikesampingkan.',
                'aksi' => ['Bahas 2 sampai 3 kasus dilema etika nyata bersama atasan langsung.', 'Latih cara melapor yang jelas: apa yang terjadi, buktinya, usulan perbaikan.'],
                'verifikasi' => 'Kejadian terverifikasi, konteks, dan dialog. Skor tes tidak cukup sebagai bukti.', 'program' => 'Coaching etika kerja dan budaya melapor'],
            'D09' => ['kata' => 'Tenang dan disiplin diri', 'arti' => 'Mengendalikan emosi dan ego, menghadapi tekanan, disiplin, dan bersikap mandiri. Gaya kerja deskriptif, bukan diagnosis psikologis.',
                'tinggi' => 'Cenderung tenang saat ditegur atau terdesak, dan disiplin.', 'rendah' => 'Respons terhadap teguran atau tekanan dalam kasus belum matang.',
                'risiko' => 'Mudah terpancing saat ditegur atau saat beban kerja tinggi.',
                'aksi' => ['Latih menerima umpan balik: ulangi inti teguran, lalu tanyakan cara memperbaiki.', 'Susun prioritas harian bersama atasan saat beban sedang tinggi.'],
                'verifikasi' => 'Observasi terstruktur dan dialog. Bukan dasar diagnosis klinis.', 'program' => 'Pelatihan manajemen diri dan menerima umpan balik'],
            'D10' => ['kata' => 'Peduli dan pandai bergaul', 'arti' => 'Memahami kondisi orang lain, saling menghargai, mendengarkan, dan menghadapi perbedaan atau konflik.',
                'tinggi' => 'Cenderung mendengar dulu dan menghargai pendapat berbeda.', 'rendah' => 'Pilihan dalam kasus kurang mempertimbangkan perasaan atau posisi orang lain.',
                'risiko' => 'Gesekan antar rekan atau antar bagian bisa lebih sering.',
                'aksi' => ['Latih "bertukar posisi": jelaskan masalah dari sisi rekan lalu cek ke yang bersangkutan.', 'Gunakan pola mendengarkan: ringkas ulang sebelum menjawab.'],
                'verifikasi' => 'Kejadian terverifikasi dan masukan rekan kerja.', 'program' => 'Pelatihan komunikasi dan penyelesaian konflik'],
            'D06' => ['kata' => 'Logis dan analitis', 'arti' => 'Logika, menganalisis, memahami instruksi, dan menarik kesimpulan dari informasi. Bukan IQ.',
                'tinggi' => 'Cenderung cepat memahami informasi dan menyusun kesimpulan yang tepat.', 'rendah' => 'Kesulitan menghubungkan beberapa informasi atau memahami instruksi bersyarat.',
                'risiko' => 'Instruksi yang berlapis atau data yang rumit berpotensi disalahpahami.',
                'aksi' => ['Latihan soal logika dan tabel data dengan umpan balik singkat.', 'Biasakan menuliskan ulang instruksi dengan kata sendiri sebelum mengerjakan.'],
                'verifikasi' => 'Tugas praktik pada pekerjaannya, bukan hanya tes.', 'program' => 'Pelatihan berpikir logis dan membaca data'],
            'D07' => ['kata' => 'Teliti', 'arti' => 'Perhatian pada detail, ketepatan, menemukan kesalahan, dan kebiasaan memeriksa ulang.',
                'tinggi' => 'Cenderung menemukan selisih dan memeriksa kembali sebelum menyerahkan.', 'rendah' => 'Selisih kecil pada angka, kode, atau tanggal masih sering terlewat.',
                'risiko' => 'Kesalahan pengecekan barang atau pekerjaan berulang, salah kirim, atau selisih stok.',
                'aksi' => ['Pasang daftar periksa singkat sebelum serah terima (kode, jumlah, tanggal).', 'Terapkan pemeriksaan dua langkah: periksa sendiri, lalu cocokkan dengan rekap.'],
                'verifikasi' => 'Sampel pemeriksaan dan catatan kesalahan kerja.', 'program' => 'Pelatihan ketelitian dan daftar periksa kerja'],
            'D08' => ['kata' => 'Pemecah masalah', 'arti' => 'Mengenali masalah dan penyebabnya, memilih solusi, menentukan prioritas, dan memahami risiko serta pencegahan.',
                'tinggi' => 'Cenderung mencari penyebab, menimbang pilihan, dan memikirkan dampaknya.', 'rendah' => 'Cenderung langsung ke solusi tanpa menelusuri penyebab, atau kurang menimbang risiko.',
                'risiko' => 'Masalah yang sama bisa berulang karena penyebabnya tidak ditelusuri.',
                'aksi' => ['Latih "5 kali mengapa" pada satu masalah kerja nyata setiap minggu.', 'Susun pilihan solusi beserta risikonya sebelum memutuskan.'],
                'verifikasi' => 'Studi kasus pekerjaan nyata dan dialog dengan atasan.', 'program' => 'Pelatihan analisis akar masalah dan pengambilan keputusan'],
            'D02' => ['kata' => 'Bertanggung jawab', 'arti' => 'Menepati komitmen, menuntaskan pekerjaan, mengakui dan memperbaiki kesalahan, tidak melempar tanggung jawab.',
                'tinggi' => 'Cenderung mengakui kesalahan dan memastikan pekerjaan tuntas.', 'rendah' => 'Dalam kasus cenderung menyerahkan, menunda, atau mencari penyebab di luar diri.',
                'risiko' => 'Pekerjaan setengah jalan saat serah terima, atau saling menyalahkan.',
                'aksi' => ['Gunakan catatan serah terima: apa selesai, apa belum, siapa lanjut.', 'Latih kalimat "ini bagian saya, ini perbaikannya" saat terjadi kesalahan.'],
                'verifikasi' => 'Riwayat ketuntasan tugas dan observasi atasan.', 'program' => 'Pembinaan akuntabilitas dan serah terima kerja'],
            'D03' => ['kata' => 'Merasa memiliki', 'arti' => 'Peduli pada perusahaan, berinisiatif, menjaga aset, dan mau berkontribusi lebih secara wajar.',
                'tinggi' => 'Cenderung bertindak sendiri saat melihat masalah dan menjaga aset.', 'rendah' => 'Cenderung menunggu perintah atau menganggap masalah bukan urusannya. Rasa memiliki juga dipengaruhi kepemimpinan dan kondisi organisasi.',
                'risiko' => 'Masalah kecil dibiarkan hingga membesar, atau aset kurang terjaga.',
                'aksi' => ['Beri ruang inisiatif kecil yang jelas batasnya, lalu apresiasi.', 'Libatkan dalam perbaikan proses yang berdampak ke pekerjaannya.'],
                'verifikasi' => 'Contoh inisiatif nyata dan masukan atasan. Cek juga faktor sistem dan kepemimpinan.', 'program' => 'Program ownership dan budaya inisiatif'],
            'D11' => ['kata' => 'Paham lintas bagian', 'arti' => 'Memahami tekanan antar departemen, mau membantu bagian lain, dan mengutamakan kepentingan bersama di atas ego bagian.',
                'tinggi' => 'Cenderung melihat sisi bagian lain dan mencari solusi bersama.', 'rendah' => 'Cenderung membela bagian sendiri atau kurang memahami tekanan bagian lain.',
                'risiko' => 'Konflik antar bagian, misalnya marketing dan produksi saling menyalahkan.',
                'aksi' => ['Rotasi singkat atau bayangan kerja (job shadowing) ke bagian yang paling sering bersinggungan.', 'Rapat lintas bagian rutin dengan format "tekanan kami, kebutuhan kami".'],
                'verifikasi' => 'Kejadian lintas bagian yang terverifikasi dan masukan bagian lain.', 'program' => 'Kolaborasi lintas fungsi dan role reversal'],
            'D04' => ['kata' => 'Tangguh', 'arti' => 'Ketekunan, ketangguhan menghadapi kesulitan, semangat mencapai hasil, dan bangkit dari kegagalan. Bukan bekerja tanpa batas.',
                'tinggi' => 'Cenderung bertahan dan mencoba lagi setelah gagal.', 'rendah' => 'Cenderung berhenti atau menyerahkan saat tugas sulit atau gagal.',
                'risiko' => 'Mudah berhenti di tengah tugas yang sulit atau berulang.',
                'aksi' => ['Pecah target besar menjadi langkah kecil dan rayakan tiap langkah.', 'Diskusikan satu kegagalan: apa yang dipelajari, apa yang dicoba berikutnya.'],
                'verifikasi' => 'Riwayat menghadapi tugas sulit dan beban kerja yang wajar.', 'program' => 'Pembinaan ketangguhan dan penetapan target'],
            'D05' => ['kata' => 'Mau belajar', 'arti' => 'Kemauan belajar, terbuka pada kritik, belajar dari kesalahan, dan beradaptasi.',
                'tinggi' => 'Cenderung menerima koreksi dan memperbaiki diri.', 'rendah' => 'Cenderung defensif terhadap kritik atau mengulang kesalahan yang sama.',
                'risiko' => 'Kesalahan yang sama berulang karena koreksi tidak masuk ke cara kerja.',
                'aksi' => ['Tetapkan satu keterampilan untuk dipelajari tiap kuartal dengan pendamping.', 'Catat kesalahan dan perbaikannya dalam jurnal kerja singkat.'],
                'verifikasi' => 'Perubahan cara kerja setelah koreksi. Dimensi ini baru punya sedikit soal, jadi wajib dikonfirmasi.', 'program' => 'Pengembangan kemauan belajar dan adaptasi'],
            'D12' => ['kata' => 'Profesional', 'arti' => 'Mengikuti prosedur dan kewenangan, peduli mutu, mengelola pekerjaan secara efisien, dan memperbaiki cara kerja.',
                'tinggi' => 'Cenderung mengikuti SOP, menjaga mutu, dan mencari cara kerja lebih baik.', 'rendah' => 'Cenderung mengandalkan pengalaman pribadi di atas prosedur, atau kurang peduli mutu.',
                'risiko' => 'Prosedur dilewati, hasil tidak konsisten, atau mutu turun.',
                'aksi' => ['Review SOP bersama dan jelaskan alasan di balik tiap langkah penting.', 'Beri kesempatan mengusulkan perbaikan SOP lewat jalur resmi.'],
                'verifikasi' => 'Audit kepatuhan SOP dan hasil mutu kerja.', 'program' => 'Pelatihan SOP, mutu, dan efisiensi kerja'],
        ];
    }

    private static function types(): array
    {
        $caveat = 'Gaya ini membandingkan satu orang dengan kelompoknya dari satu kali tes. Bukan tipe kepribadian tetap.';

        return [
            'good+smart' => ['nama' => 'Pertimbang Bijak', 'kata' => 'Jernih dan beretika', 'arti' => 'Kuat di nilai dan etika serta di ketelitian berpikir. Cenderung menimbang benar-salah dan fakta sebelum bertindak.',
                'kuat' => 'Keputusan yang bisa dipertanggungjawabkan, teliti, tenang menghadapi dilema.', 'waspada' => 'Bisa terlalu lama menimbang atau kurang cepat menuntaskan bila tanggung jawab dan rasa memiliki lebih rendah.',
                'cocok' => 'Peran yang butuh pertimbangan dan pemeriksaan: QC/QA, regulatory, audit, finance.', 'fokus' => 'Dorong ketuntasan dan inisiatif; beri tanggung jawab hasil, bukan hanya penilaian.', 'catatan' => $caveat],
            'good+resp' => ['nama' => 'Penjaga Amanah', 'kata' => 'Dapat diandalkan', 'arti' => 'Kuat di nilai dan etika serta di tanggung jawab. Cenderung jujur, menepati janji, dan menuntaskan.',
                'kuat' => 'Dipercaya, konsisten, menjaga aset dan nama baik perusahaan.', 'waspada' => 'Bisa terlalu menanggung sendiri, atau kurang mengembangkan cara berpikir dan keterampilan baru bila bagian Smart dan Growing lebih rendah.',
                'cocok' => 'Peran yang memegang kepercayaan: gudang, kasir, admin, purchasing, penjaga proses.', 'fokus' => 'Tambah ketelitian analitis dan kemauan belajar.', 'catatan' => $caveat],
            'good+grow' => ['nama' => 'Teladan Bertumbuh', 'kata' => 'Beretika dan mau maju', 'arti' => 'Kuat di nilai dan etika serta di ketangguhan dan kemauan belajar.',
                'kuat' => 'Menjadi contoh, terbuka pada koreksi, tidak mudah menyerah.', 'waspada' => 'Bisa kurang terasa dampaknya pada ketuntasan harian bila bagian Responsible lebih rendah.',
                'cocok' => 'Peran pembinaan dan pembelajaran: mentor, trainer, koordinator tim muda.', 'fokus' => 'Arahkan energi ke ketuntasan dan lintas bagian.', 'catatan' => $caveat],
            'smart+resp' => ['nama' => 'Pelaksana Andal', 'kata' => 'Teliti dan tuntas', 'arti' => 'Kuat di cara berpikir dan di tanggung jawab. Cenderung teliti lalu menyelesaikan sampai akhir.',
                'kuat' => 'Hasil kerja akurat dan selesai tepat waktu; mudah dipercaya untuk tugas operasional.', 'waspada' => 'Bisa kurang peka pada sisi orang atau kurang terbuka pada cara baru bila bagian Good dan Growing lebih rendah.',
                'cocok' => 'Peran operasional kritis: produksi, packaging, QC lapangan, logistik, perencana.', 'fokus' => 'Kembangkan komunikasi dan kemauan mencoba cara baru.', 'catatan' => $caveat],
            'smart+grow' => ['nama' => 'Pembelajar Analitis', 'kata' => 'Cepat paham, cepat tumbuh', 'arti' => 'Kuat di cara berpikir dan di kemauan belajar serta ketangguhan.',
                'kuat' => 'Cepat menyerap hal baru, menganalisis masalah, memperbaiki cara kerja.', 'waspada' => 'Bisa kurang memperhatikan ketuntasan dan serah terima bila bagian Responsible lebih rendah.',
                'cocok' => 'Peran perbaikan dan pengembangan: R&D, analis, perbaikan proses, digital.', 'fokus' => 'Latih ketuntasan, dokumentasi, dan serah terima.', 'catatan' => $caveat],
            'resp+grow' => ['nama' => 'Penggerak Tangguh', 'kata' => 'Gigih dan bertanggung jawab', 'arti' => 'Kuat di tanggung jawab dan di ketangguhan serta kemauan belajar.',
                'kuat' => 'Gigih menuntaskan hal sulit, memiliki pekerjaannya, mau dikoreksi.', 'waspada' => 'Bisa bekerja keras tanpa ketelitian yang cukup bila bagian Smart lebih rendah; juga perhatikan beban kerja.',
                'cocok' => 'Peran lapangan dan target: produksi, sales, proyek, supervisor.', 'fokus' => 'Perkuat ketelitian, analisis penyebab, dan pemeriksaan ulang.', 'catatan' => $caveat],
            'seimbang' => ['nama' => 'Serba Seimbang', 'kata' => 'Merata di empat pilar', 'arti' => 'Keempat pilar berada pada tingkat yang mirip dibanding kelompok, tanpa satu pilar yang jauh menonjol.',
                'kuat' => 'Fleksibel dan tidak punya titik lemah yang mencolok.', 'waspada' => 'Belum terlihat kekuatan khas; lihat dimensi per dimensi untuk arah pengembangan.',
                'cocok' => 'Peran serbaguna; arah ditentukan oleh minat dan kebutuhan posisi.', 'fokus' => 'Pilih 1 sampai 2 dimensi untuk didalami sesuai minat.', 'catatan' => $caveat],
            'belum' => ['nama' => 'Profil Belum Utuh', 'kata' => 'Data belum cukup', 'arti' => 'Peserta baru menyelesaikan sedikit bagian, sehingga gaya profil belum bisa ditentukan.',
                'kuat' => '-', 'waspada' => 'Bagian yang belum dikerjakan dihitung nol, jadi angkanya belum menggambarkan kemampuan.',
                'cocok' => '-', 'fokus' => 'Beri kesempatan melengkapi bagian yang tertinggal bila memungkinkan.', 'catatan' => 'Bukti tidak cukup (IE) bukan nilai rendah.'],
        ];
    }
}
