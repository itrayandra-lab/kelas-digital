<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Expert;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Mime\MimeTypes;

class CourseCreateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:course:create
                            {--title= : Judul kelas}
                            {--expert= : ID atau nama instruktur (expert)}
                            {--category= : ID atau nama kategori kursus}
                            {--level= : Tingkat (Beginner, Intermediate, Advanced)}
                            {--type= : Tipe kelas (paid atau free)}
                            {--price= : Harga (minimal Rp1.000, hanya untuk paid)}
                            {--description= : Deskripsi kelas}
                            {--trailer= : Link atau ID YouTube trailer}
                            {--thumbnail= : Path file thumbnail gambar}
                            {--benefits= : Yang akan didapat (pisah dengan |)}
                            {--topics= : Preview topik/materi (pisah dengan |)}
                            {--schedule-start= : Jadwal mulai (YYYY-MM-DD HH:MM)}
                            {--schedule-end= : Jadwal selesai (YYYY-MM-DD HH:MM)}
                            {--meeting-platform= : Platform meeting (Zoom, Google Meet, dst)}
                            {--meeting-link= : Link meeting}
                            {--non-interactive : Jalankan tanpa tanya-tanya (butuh --title, --expert, --category, --description)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Buat kursus baru via command line (mirror form admin /admin/courses/create)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $nonInteractive = $this->option('non-interactive');

        // ---------- Title ----------
        $title = $this->option('title');
        if (!$title && $nonInteractive) {
            $this->error('Option --title wajib diisi saat --non-interactive.');
            return 1;
        }
        while (!$title) {
            $title = $this->ask('Judul kelas (title)');
        }
        if (mb_strlen($title) > 255) {
            $this->error('Judul terlalu panjang (maksimal 255 karakter).');
            return 1;
        }

        // ---------- Expert / Instructor ----------
        $expertId = null;
        $expertInput = $this->option('expert');
        if (!$expertInput && $nonInteractive) {
            $this->error('Option --expert wajib diisi saat --non-interactive.');
            return 1;
        }
        while (!$expertId) {
            $expertId = $this->resolveExpert($expertInput);
            if (!$expertId) {
                $expertInput = $this->ask('ID atau nama instruktur (expert) tidak ditemukan, coba lagi');
            }
        }

        // ---------- Category ----------
        $categoryId = null;
        $categoryInput = $this->option('category');
        if (!$categoryInput && $nonInteractive) {
            $this->error('Option --category wajib diisi saat --non-interactive.');
            return 1;
        }
        while (!$categoryId) {
            $categoryId = $this->resolveCategory($categoryInput);
            if (!$categoryId) {
                $categoryInput = $this->ask('ID atau nama kategori tidak ditemukan, coba lagi');
            }
        }

        // ---------- Description ----------
        $description = $this->option('description');
        if (!$description && $nonInteractive) {
            $this->error('Option --description wajib diisi saat --non-interactive.');
            return 1;
        }
        while (trim($description) === '') {
            $description = $this->ask('Deskripsi kelas (description)');
        }

        // ---------- Course type ----------
        $courseType = $this->option('type') ?? 'paid';
        if (!in_array($courseType, ['paid', 'free'], true)) {
            if ($nonInteractive) {
                $this->error("Option --type harus 'paid' atau 'free'.");
                return 1;
            }
            $courseType = $this->choice('Tipe kelas (course_type)', ['paid', 'free'], 'paid');
        }

        // ---------- Price ----------
        $price = null;
        if ($courseType === 'paid') {
            $priceInput = $this->option('price');
            if (!$priceInput && $nonInteractive) {
                $this->error('Option --price wajib diisi untuk kelas paid saat --non-interactive.');
                return 1;
            }
            while (!$priceInput) {
                $priceInput = $this->ask('Harga (Price, minimal Rp1.000)');
            }
            $price = (int) $priceInput;
            if ($price < 1000) {
                $this->error('Harga minimal Rp1.000.');
                return 1;
            }
        } else {
            $price = 0;
        }

        // ---------- Thumbnail ----------
        $thumbnail = 'default-course.jpg';
        $thumbnailPath = $this->option('thumbnail');
        if ($thumbnailPath) {
            $thumbnail = $this->storeThumbnail($thumbnailPath);
            if ($thumbnail === null) {
                return 1;
            }
        } elseif (!$nonInteractive && $this->confirm('Apakah ingin mengunggah thumbnail gambar?', false)) {
            $path = $this->ask('Path file thumbnail (contoh: C:\\foto\\cover.jpg)');
            if ($path !== '') {
                $thumbnail = $this->storeThumbnail($path);
                if ($thumbnail === null) {
                    return 1;
                }
            }
        }

        // ---------- Trailer video ----------
        $trailerVideoId = $this->option('trailer');
        if (!$trailerVideoId && !$nonInteractive) {
            $trailerVideoId = $this->ask('Trailer Video (link atau ID YouTube, kosongkan jika tidak ada)');
        }

        // ---------- Level ----------
        $level = $this->option('level');
        if (!$level && $nonInteractive) {
            $this->error('Option --level wajib diisi saat --non-interactive.');
            return 1;
        }
        while (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
            if ($nonInteractive) {
                $this->error("Option --level harus 'Beginner', 'Intermediate', atau 'Advanced'.");
                return 1;
            }
            $level = $this->choice('Level', ['Beginner', 'Intermediate', 'Advanced'], 'Beginner');
        }

        // ---------- Benefits ----------
        $benefits = $this->option('benefits');
        if (!$benefits && !$nonInteractive) {
            $benefits = $this->ask('Yang akan didapat (Benefits, pisahkan dengan | jika lebih dari satu, kosongkan jika tidak ada)');
        }

        // ---------- Topics preview ----------
        $topicsPreview = $this->option('topics');
        if (!$topicsPreview && !$nonInteractive) {
            $topicsPreview = $this->ask('Preview Topik / Materi (pisahkan dengan | jika lebih dari satu, kosongkan jika tidak ada)');
        }

        // ---------- Schedule start ----------
        $scheduleStart = $this->option('schedule-start');
        if (!$scheduleStart && !$nonInteractive) {
            $scheduleStart = $this->ask('Jadwal Mulai (YYYY-MM-DD HH:MM, kosongkan jika tidak ada)');
        }
        if ($scheduleStart !== '' && $scheduleStart !== null) {
            $scheduleStart = $this->parseDate($scheduleStart);
            if (!$scheduleStart) {
                $this->error('Format Jadwal Mulai tidak valid. Gunakan YYYY-MM-DD HH:MM.');
                return 1;
            }
        } else {
            $scheduleStart = null;
        }

        // ---------- Schedule end ----------
        $scheduleEnd = $this->option('schedule-end');
        if (!$scheduleEnd && !$nonInteractive) {
            $scheduleEnd = $this->ask('Jadwal Selesai (YYYY-MM-DD HH:MM, kosongkan jika tidak ada)');
        }
        if ($scheduleEnd !== '' && $scheduleEnd !== null) {
            $scheduleEnd = $this->parseDate($scheduleEnd);
            if (!$scheduleEnd) {
                $this->error('Format Jadwal Selesai tidak valid. Gunakan YYYY-MM-DD HH:MM.');
                return 1;
            }
        }
        if ($scheduleStart && $scheduleEnd && $scheduleEnd < $scheduleStart) {
            $this->error('Jadwal Selesai tidak boleh lebih awal dari Jadwal Mulai.');
            return 1;
        }

        // ---------- Meeting platform ----------
        $meetingPlatform = $this->option('meeting-platform');
        if (!$meetingPlatform && !$nonInteractive) {
            $meetingPlatform = $this->ask('Platform Meeting (contoh: Zoom, Google Meet, kosongkan jika tidak ada)');
        }
        if ($meetingPlatform !== null && mb_strlen($meetingPlatform) > 100) {
            $this->error('Platform meeting terlalu panjang (maksimal 100 karakter).');
            return 1;
        }

        // ---------- Meeting link ----------
        $meetingLink = $this->option('meeting-link');
        if (!$meetingLink && !$nonInteractive) {
            $meetingLink = $this->ask('Link Meeting (URL, kosongkan jika tidak ada)');
        }
        if ($meetingLink !== '' && $meetingLink !== null && !filter_var($meetingLink, FILTER_VALIDATE_URL)) {
            $this->error('Link Meeting harus berupa URL yang valid.');
            return 1;
        }

        // ---------- Create course ----------
        $course = Course::create([
            'title' => $title,
            'expert_id' => $expertId,
            'description' => $description,
            'course_type' => $courseType,
            'price' => $price,
            'thumbnail' => $thumbnail,
            'trailer_video_id' => $trailerVideoId ?? '',
            'course_category_id' => $categoryId,
            'level' => $level,
            'benefits' => $benefits ?: null,
            'topics_preview' => $topicsPreview ?: null,
            'schedule_start' => $scheduleStart,
            'schedule_end' => $scheduleEnd,
            'meeting_platform' => $meetingPlatform ?: null,
            'meeting_link' => $meetingLink ?: null,
        ]);

        $this->newLine();
        $this->info('Kursus berhasil dibuat.');
        $this->table(
            ['Field', 'Nilai'],
            [
                ['ID', $course->id],
                ['Slug', $course->slug],
                ['Judul', $course->title],
                ['Instruktur', $course->expert?->name ?? '-'],
                ['Kategori', $course->category?->name ?? '-'],
                ['Tipe', $course->course_type],
                ['Harga', 'Rp'.number_format($course->price, 0, ',', '.')],
                ['Level', $course->level],
                ['Thumbnail', $course->thumbnail],
                ['Trailer Video', $course->trailer_video_id ?: '-'],
            ]
        );

        $this->newLine();
        $this->warn('Langkah berikutnya: susun kurikulum (modul, materi, pre-test, post-test) lewat halaman Kurikulum & Tes.');

        return 0;
    }

    /**
     * Resolve expert by ID or name.
     */
    protected function resolveExpert(string $input): ?int
    {
        if ($input === '') {
            return null;
        }

        // By ID?
        if (is_numeric($input)) {
            $expert = Expert::find($input);
            if ($expert) {
                return (int) $expert->id;
            }
            return null;
        }

        // By name (exact match)
        $expert = Expert::where('name', $input)->first();
        if ($expert) {
            return (int) $expert->id;
        }

        // By name (case-insensitive contains)
        $expert = Expert::where('name', 'LIKE', "%{$input}%")->first();
        if ($expert) {
            $this->warn("Ditemukan instruktur '{$expert->name}' (ID: {$expert->id}) berdasarkan pencarian nama.");
            return (int) $expert->id;
        }

        $this->info('Daftar instruktur yang tersedia:');
        foreach (Expert::orderBy('name')->get(['id', 'name']) as $e) {
            $this->info("  [{$e->id}] {$e->name}");
        }

        return null;
    }

    /**
     * Resolve category by ID or name.
     */
    protected function resolveCategory(string $input): ?int
    {
        if ($input === '') {
            return null;
        }

        if (is_numeric($input)) {
            $category = CourseCategory::find($input);
            if ($category) {
                return (int) $category->id;
            }
            return null;
        }

        $category = CourseCategory::where('name', $input)->first();
        if ($category) {
            return (int) $category->id;
        }

        $category = CourseCategory::where('name', 'LIKE', "%{$input}%")->first();
        if ($category) {
            $this->warn("Ditemukan kategori '{$category->name}' (ID: {$category->id}) berdasarkan pencarian nama.");
            return (int) $category->id;
        }

        $this->info('Daftar kategori yang tersedia:');
        foreach (CourseCategory::orderBy('name')->get(['id', 'name']) as $c) {
            $this->info("  [{$c->id}] {$c->name}");
        }

        return null;
    }

    /**
     * Store thumbnail file to public storage.
     */
    protected function storeThumbnail(string $path): ?string
    {
        if (!file_exists($path)) {
            $this->error("File thumbnail tidak ditemukan: {$path}");
            return null;
        }

        $mime = (new MimeTypes())->getMimeType($path);
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/jpg'];
        if (!in_array($mime, $allowed, true)) {
            $this->error("File bukan gambar yang diizinkan (mime: {$mime}).");
            return null;
        }

        $size = filesize($path);
        $maxSize = 2048 * 1024; // 2 MB
        if ($size > $maxSize) {
            $this->error('File terlalu besar (maksimal 2 MB).');
            return null;
        }

        $extension = Str::lower(pathinfo($path, PATHINFO_EXTENSION));
        $filename = 'courses/'.Str::uuid().'.'.$extension;

        $stored = Storage::disk('public')->putFileAs(
            'courses',
            new UploadedFile($path, basename($path), $mime, null, true, null),
            $filename
        );

        return $stored ? $filename : null;
    }

    /**
     * Parse date string to Y-m-d H:i:s.
     */
    protected function parseDate(string $value): ?string
    {
        $formats = ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'];
        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date !== false) {
                return $date->format('Y-m-d H:i:s');
            }
        }
        return null;
    }
}
