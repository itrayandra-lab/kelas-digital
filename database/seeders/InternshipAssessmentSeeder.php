<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseCategory;
use Illuminate\Database\Seeder;

class InternshipAssessmentSeeder extends Seeder
{
    /**
     * Create an assessment course for the Maganghub internship program
     * with 3 modules: each module has instruction lesson + test.
     *
     * Module 1: Part 01 Single Choice (20 questions, 60 detik each)
     * Module 2: Part 02 Multiple Choice (20 questions, 60 detik each)
     * Module 3: Part 03 Essay (5 questions, 180 detik each)
     */
    public function run(): void
    {
        // Find or create the assessment category
        $category = CourseCategory::firstOrCreate(
            ['name' => 'Penilaian & Asesmen'],
            ['slug' => 'penilaian-asesmen', 'description' => 'Program Penilaian dan Asesmen'],
        );

        // Delete existing internship assessment if it exists
        Course::where('slug', 'assessment-maganghub-kemnaker')->delete();

        // Create the main course
        $course = Course::create([
            'slug' => 'assessment-maganghub-kemnaker',
            'title' => 'Assessment Program Maganghub Kemnaker',
            'course_type' => 'free',
            'price' => 0,
            'level' => 'Beginner',
            'instructor' => 'Tim Ray Academy × Maganghub',
            'description' => 'Platform asesmen online untuk mendukung proses seleksi peserta Program Maganghub Kemnaker. Ikuti 3 bagian tes yang mengevaluasi kemampuan logical thinking, decision-making, communication, integrity, analytics, dan teamwork.',
            'course_category_id' => $category->id,
            'thumbnail' => 'default-course.jpg',
            'trailer_video_id' => null,
            'post_test_pass_score' => 70,
            'assessment_start_datetime' => now()->setHour(7)->setMinute(0)->setSecond(0), // 7:00 AM today
            'assessment_end_datetime' => now()->setHour(12)->setMinute(0)->setSecond(0), // 12:00 PM today
        ]);

        // ========================================================================
        // MODULE 1: Part 01 - Single Choice (20 questions)
        // ========================================================================
        $section1 = $course->sections()->create([
            'title' => 'Modul 1: Instruksi & Tes Part 01 (Single Choice)',
            'order' => 1,
        ]);

        // Lesson: Instruksi Modul 1
        $section1->lessons()->create([
            'course_id' => $course->id,
            'title' => 'Instruksi Part 01 - Single Choice',
            'type' => 'text',
            'content' => '<p>Bagian pertama terdiri dari 20 soal pilihan ganda (single choice). Setiap soal memiliki 5 opsi (a–e), pilih satu jawaban yang paling benar. Waktu yang tersedia 60 detik per soal. Soal muncul satu per satu dan tidak dapat kembali ke soal sebelumnya.</p>',
            'order' => 1,
        ]);

        // Questions: Part 01 (Single Choice)
        $part01Questions = [
            [
                'question' => 'Jika pola berikut adalah: 2, 4, 8, 16, ?, berapa angka berikutnya?',
                'options' => ['30' => false, '32' => true, '36' => false, '40' => false],
            ],
            [
                'question' => 'Dalam suatu ruangan terdapat 3 orang. Setiap orang berjabat tangan dengan orang lain tepat satu kali. Berapa total jabat tangan yang terjadi?',
                'options' => ['3' => false, '4' => false, '6' => true, '9' => false],
            ],
            [
                'question' => 'Semua makhluk hidup membutuhkan air. Manusia adalah makhluk hidup. Kesimpulannya?',
                'options' => ['Manusia tidak membutuhkan air' => false, 'Manusia membutuhkan air' => true, 'Air membutuhkan manusia' => false, 'Makhluk hidup adalah air' => false],
            ],
            [
                'question' => 'Jika A lebih besar dari B, dan B lebih besar dari C, maka A ... C',
                'options' => ['sama dengan' => false, 'lebih kecil dari' => false, 'lebih besar dari' => true, 'tidak bisa ditentukan' => false],
            ],
            [
                'question' => 'Angka 15 adalah berapa persen dari 60?',
                'options' => ['15%' => false, '25%' => true, '30%' => false, '40%' => false],
            ],
            [
                'question' => 'Urutan dari yang terkecil hingga terbesar: 0.5, 1/3, 25%, 0.2 adalah?',
                'options' => ['0.2, 25%, 1/3, 0.5' => true, '1/3, 0.2, 25%, 0.5' => false, '0.5, 25%, 1/3, 0.2' => false, '0.2, 1/3, 0.5, 25%' => false],
            ],
            [
                'question' => 'Jika Anda menghabiskan 3 jam untuk mengerjakan tugas yang seharusnya 2 jam, berapa persen waktu Anda terbuang?',
                'options' => ['25%' => false, '33%' => false, '50%' => true, '66%' => false],
            ],
            [
                'question' => 'Data penjualan Januari: 100 unit, Februari: 150 unit. Berapa kenaikan persentasenya?',
                'options' => ['25%' => false, '30%' => false, '50%' => true, '60%' => false],
            ],
            [
                'question' => 'Mana yang bukan merupakan elemen dari critical thinking?',
                'options' => ['Analisis' => false, 'Evaluasi' => false, 'Penerimaan tanpa pertanyaan' => true, 'Inferensi' => false],
            ],
            [
                'question' => 'Jika sebuah proyek memiliki 5 tahap dan hanya 3 minggu untuk menyelesaikannya, pendekatan apa yang paling logis?',
                'options' => ['Lakukan semua tahap secara bersamaan' => false, 'Prioritaskan berdasarkan urgency dan importance' => true, 'Lakukan satu per satu sesuai urutan' => false, 'Tambahkan tahap baru' => false],
            ],
            [
                'question' => 'Mana yang bukan ciri dari problem solving yang efektif?',
                'options' => ['Mendefinisikan masalah dengan jelas' => false, 'Mengumpulkan data yang relevan' => false, 'Mengabaikan perspektif orang lain' => true, 'Mengevaluasi solusi' => false],
            ],
            [
                'question' => 'Jika grafik menunjukkan tren naik yang konsisten selama 6 bulan, apa yang dapat disimpulkan?',
                'options' => ['Pasti naik terus selamanya' => false, 'Ada kecenderungan positif namun perlu monitoring' => true, 'Data tidak valid' => false, 'Tidak ada kesimpulan' => false],
            ],
            [
                'question' => 'Dalam analisis SWOT, "Kekuatan" (Strength) adalah?',
                'options' => ['Tantangan dari lingkungan' => false, 'Keunggulan internal organisasi' => true, 'Kesempatan di pasar' => false, 'Ancaman eksternal' => false],
            ],
            [
                'question' => 'Mana yang merupakan contoh bias kognitif dalam pengambilan keputusan?',
                'options' => ['Mengandalkan data empiris' => false, 'Confirmation bias' => true, 'Analisis mendalam' => false, 'Konsultasi dengan ahli' => false],
            ],
            [
                'question' => 'Jika variabel X meningkat dan variabel Y juga meningkat, hubungan mereka adalah?',
                'options' => ['Negatif' => false, 'Positif' => true, 'Tidak ada korelasi' => false, 'Inverse' => false],
            ],
            [
                'question' => 'Dalam kelompok kerja, siapa yang seharusnya membuat keputusan strategis?',
                'options' => ['Orang tertua' => false, 'Yang paling senior atau berwenang' => true, 'Semua suara sama rata' => false, 'Yang paling vokal' => false],
            ],
            [
                'question' => 'Mana yang bukan termasuk dalam analytical framework?',
                'options' => ['Root cause analysis' => false, 'Fishbone diagram' => false, 'Intuisi semata' => true, 'Data mining' => false],
            ],
            [
                'question' => 'Jika target realistis adalah mencapai 80% dari goal dan kini baru 60%, berapa lagi yang dibutuhkan?',
                'options' => ['10%' => false, '20%' => true, '25%' => false, '30%' => false],
            ],
            [
                'question' => 'Mana yang merupakan metrik KPI yang baik?',
                'options' => ['SMART (Specific, Measurable, Achievable, Relevant, Time-bound)' => true, 'Vague dan general' => false, 'Hanya fokus pada input' => false, 'Tidak memiliki deadline' => false],
            ],
            [
                'question' => 'Dalam penelitian, populasi adalah?',
                'options' => ['Jumlah sampel yang diteliti' => false, 'Seluruh unit yang diteliti' => true, 'Jumlah pertanyaan survei' => false, 'Metode pengumpulan data' => false],
            ],
        ];

        foreach ($part01Questions as $index => $q) {
            $question = $section1->questions()->create([
                'course_id' => $course->id,
                'kind' => 'post',
                'type' => 'single',
                'question' => $q['question'],
                'order' => $index + 1,
                'duration_seconds' => 60,
            ]);

            foreach ($q['options'] as $text => $isCorrect) {
                $question->options()->create([
                    'text' => $text,
                    'is_correct' => $isCorrect,
                ]);
            }
        }

        // ========================================================================
        // MODULE 2: Part 02 - Multiple Choice (20 questions, select 3)
        // ========================================================================
        $section2 = $course->sections()->create([
            'title' => 'Modul 2: Instruksi & Tes Part 02 (Multiple Choice)',
            'order' => 2,
        ]);

        // Lesson: Instruksi Modul 2
        $section2->lessons()->create([
            'course_id' => $course->id,
            'title' => 'Instruksi Part 02 - Multiple Choice',
            'type' => 'text',
            'content' => '<p>Bagian kedua terdiri dari 20 soal multiple choice. Setiap soal memiliki 6 opsi (a–f), pilih tepat tiga jawaban yang paling benar. Waktu yang tersedia 60 detik per soal. Soal muncul satu per satu dan tidak dapat kembali ke soal sebelumnya.</p>',
            'order' => 1,
        ]);

        // Questions: Part 02 (Multiple Choice)
        $part02Questions = [
            [
                'question' => 'Mana saja yang termasuk soft skills yang penting dalam dunia kerja? (Pilih 3)',
                'options' => ['Komunikasi' => true, 'Leadership' => true, 'Teamwork' => true, 'Programming' => false],
            ],
            [
                'question' => 'Mana yang merupakan cara efektif berkomunikasi dalam tim? (Pilih 3)',
                'options' => ['Jelas dan tepat waktu' => true, 'Mendengarkan aktif' => true, 'Feedback konstruktif' => true, 'Menunda informasi penting' => false],
            ],
            [
                'question' => 'Dalam situasi konflik tim, langkah apa yang sebaiknya diambil? (Pilih 3)',
                'options' => ['Dengarkan semua pihak' => true, 'Identifikasi akar masalah' => true, 'Cari solusi win-win' => true, 'Ambil pihak tertentu' => false],
            ],
            [
                'question' => 'Mana saja kriteria keputusan yang baik dalam organisasi? (Pilih 3)',
                'options' => ['Berbasis data' => true, 'Melibatkan stakeholder' => true, 'Terukur dampaknya' => true, 'Impulsif dan cepat' => false],
            ],
            [
                'question' => 'Mana yang termasuk cara menjaga integritas dalam pekerjaan? (Pilih 3)',
                'options' => ['Jujur dan transparan' => true, 'Bertanggung jawab atas kesalahan' => true, 'Ikuti etika bisnis' => true, 'Menutupi kesalahan' => false],
            ],
            [
                'question' => 'Mana saja yang merupakan elemen dari team building yang efektif? (Pilih 3)',
                'options' => ['Kepercayaan antar anggota' => true, 'Tujuan bersama yang jelas' => true, 'Komunikasi terbuka' => true, 'Kompetisi berlebihan' => false],
            ],
            [
                'question' => 'Mana yang termasuk dalam decision-making framework yang baik? (Pilih 3)',
                'options' => ['Definisikan masalah' => true, 'Kumpulkan informasi' => true, 'Evaluasi alternatif' => true, 'Ambil keputusan berdasarkan emosi' => false],
            ],
            [
                'question' => 'Mana saja yang menunjukkan leadership yang positif? (Pilih 3)',
                'options' => ['Inspiratif dan visioner' => true, 'Delegasi yang tepat' => true, 'Accountability dan tanggung jawab' => true, 'Otoriter tanpa diskusi' => false],
            ],
            [
                'question' => 'Dalam menangani tantangan di pekerjaan, mana yang efektif? (Pilih 3)',
                'options' => ['Lihat sebagai peluang belajar' => true, 'Analisis penyebab akar' => true, 'Kembangkan strategi alternatif' => true, 'Hindari dan putus asa' => false],
            ],
            [
                'question' => 'Mana saja yang termasuk dalam professional ethics? (Pilih 3)',
                'options' => ['Confidentiality' => true, 'Fairness' => true, 'Accountability' => true, 'Mencuri informasi rahasia' => false],
            ],
            [
                'question' => 'Mana yang merupakan bagian dari customer-centric mindset? (Pilih 3)',
                'options' => ['Pahami kebutuhan customer' => true, 'Prioritaskan kepuasan customer' => true, 'Feedback improvement' => true, 'Abaikan kritik customer' => false],
            ],
            [
                'question' => 'Mana saja yang menunjukkan initiative dan proactive? (Pilih 3)',
                'options' => ['Identifikasi peluang tanpa diminta' => true, 'Ambil tindakan preventif' => true, 'Terus belajar dan develop' => true, 'Menunggu instruksi selalu' => false],
            ],
            [
                'question' => 'Dalam kolaborasi lintas departemen, mana yang penting? (Pilih 3)',
                'options' => ['Pahami tujuan bersama' => true, 'Hormati perspektif berbeda' => true, 'Komunikasi terbuka' => true, 'Prioritaskan departemen sendiri saja' => false],
            ],
            [
                'question' => 'Mana saja yang termasuk dalam personal development plan? (Pilih 3)',
                'options' => ['Identifikasi gap skills' => true, 'Target pembelajaran spesifik' => true, 'Timeline yang jelas' => true, 'Tidak perlu evaluasi' => false],
            ],
            [
                'question' => 'Mana yang merupakan tanda dari emotional intelligence tinggi? (Pilih 3)',
                'options' => ['Self-awareness' => true, 'Empati' => true, 'Self-regulation' => true, 'Impulsif tanpa filter' => false],
            ],
            [
                'question' => 'Dalam mengelola sumber daya, mana yang efisien? (Pilih 3)',
                'options' => ['Prioritas berdasarkan impact' => true, 'Hindari waste' => true, 'Optimalisasi ROI' => true, 'Gunakan semua tanpa pertimbangan' => false],
            ],
            [
                'question' => 'Mana saja yang merupakan indikator kesuksesan proyek? (Pilih 3)',
                'options' => ['On budget' => true, 'On schedule' => true, 'Quality terjaga' => true, 'Tidak ada stakeholder engagement' => false],
            ],
            [
                'question' => 'Mana yang termasuk dalam risk management yang baik? (Pilih 3)',
                'options' => ['Identifikasi risiko potensial' => true, 'Analisis dampak' => true, 'Mitigation planning' => true, 'Abaikan semua risiko' => false],
            ],
            [
                'question' => 'Mana saja yang menunjukkan analytical thinking? (Pilih 3)',
                'options' => ['Breakdown masalah kompleks' => true, 'Identifikasi pattern' => true, 'Evidence-based reasoning' => true, 'Generalisasi tanpa data' => false],
            ],
            [
                'question' => 'Dalam adaptasi perubahan, mana yang positif? (Pilih 3)',
                'options' => ['Lihat sebagai kesempatan' => true, 'Flexible dan open-minded' => true, 'Terus belajar hal baru' => true, 'Resist dan keluh-kesah' => false],
            ],
        ];

        foreach ($part02Questions as $index => $q) {
            $question = $section2->questions()->create([
                'course_id' => $course->id,
                'kind' => 'post',
                'type' => 'multiple',
                'question' => $q['question'],
                'order' => $index + 1,
                'duration_seconds' => 60,
            ]);

            foreach ($q['options'] as $text => $isCorrect) {
                $question->options()->create([
                    'text' => $text,
                    'is_correct' => $isCorrect,
                ]);
            }
        }

        // ========================================================================
        // MODULE 3: Part 03 - Essay (5 questions)
        // ========================================================================
        $section3 = $course->sections()->create([
            'title' => 'Modul 3: Instruksi & Tes Part 03 (Essay)',
            'order' => 3,
        ]);

        // Lesson: Instruksi Modul 3
        $section3->lessons()->create([
            'course_id' => $course->id,
            'title' => 'Instruksi Part 03 - Essay',
            'type' => 'text',
            'content' => '<p>Bagian ketiga terdiri dari 5 soal essay. Jawablah setiap soal dengan kata-kata Anda sendiri. Waktu yang tersedia berbeda per soal (120, 180, atau 240 detik). Jawaban essay dinilai AI berdasarkan kunci jawaban, atau dapat dinilai sendiri oleh admin di tab Jawaban.</p>',
            'order' => 1,
        ]);

        // Questions: Part 03 (Essay)
        $part03Questions = [
            [
                'question' => 'Ceritakan pengalaman Anda mengatasi konflik atau tantangan dalam kelompok. Bagaimana Anda menyelesaikannya dan apa yang Anda pelajari?',
                'answer_key' => 'Jawaban yang baik menunjukkan: (1) Deskripsi situasi yang jelas, (2) Tindakan konkret yang diambil, (3) Fokus pada komunikasi atau kolaborasi, (4) Pembelajaran yang didapat, (5) Aplikasi di masa depan.',
                'duration_seconds' => 120,
            ],
            [
                'question' => 'Jelaskan bagaimana Anda mengambil keputusan penting dalam situasi yang penuh ketidakpastian. Metode atau framework apa yang Anda gunakan?',
                'answer_key' => 'Jawaban yang baik mencakup: (1) Proses structured (define problem, gather info, evaluate options), (2) Consideration dari multiple perspectives, (3) Risk assessment, (4) Contoh konkret, (5) Reflection tentang hasil.',
                'duration_seconds' => 120,
            ],
            [
                'question' => 'Apa yang Anda pahami tentang integritas dan bagaimana hal tersebut diterapkan dalam konteks profesional? Berikan contoh nyata.',
                'answer_key' => 'Jawaban yang baik meliputi: (1) Pemahaman jelas tentang integritas (konsistensi antara nilai dan tindakan), (2) Relevansi di dunia kerja, (3) Contoh situasi nyata, (4) Konsekuensi dari menjaga atau melanggar integritas, (5) Personal commitment.',
                'duration_seconds' => 180,
            ],
            [
                'question' => 'Bagaimana Anda membangun dan mempertahankan kepercayaan dalam tim? Apa langkah-langkah konkret yang dapat dilakukan?',
                'answer_key' => 'Jawaban yang baik menunjukkan: (1) Understanding trust sebagai foundation kolaborasi, (2) Concrete actions (komunikasi terbuka, deliver promises, transparency), (3) Handling ketika trust tergoyahkan, (4) Long-term perspective, (5) Evidence dari pengalaman personal.',
                'duration_seconds' => 180,
            ],
            [
                'question' => 'Bayangkan Anda menghadapi kegagalan atau kesalahan besar di pekerjaan. Bagaimana cara Anda mengatasinya dan memastikan tidak terulang?',
                'answer_key' => 'Jawaban yang baik mencakup: (1) Acknowledgment jujur atas kesalahan, (2) Analisis root cause, (3) Immediate corrective actions, (4) Communication dengan stakeholders, (5) Long-term preventive measures, (6) Growth mindset.',
                'duration_seconds' => 240,
            ],
        ];

        foreach ($part03Questions as $index => $q) {
            $section3->questions()->create([
                'course_id' => $course->id,
                'kind' => 'post',
                'type' => 'essay',
                'question' => $q['question'],
                'answer_key' => $q['answer_key'],
                'order' => $index + 1,
                'duration_seconds' => $q['duration_seconds'],
            ]);
        }
    }
}
