<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Csv;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Homepage content the admin edits: hero slides, the "Explore" lead text and the FAQ. All of it lives in the
 * settings table; until the admin saves, the starting content in config/homepage.php and config/faq.php shows.
 * shortcut: slides are addressed by their position, so two admins reordering at the same moment can edit the wrong one;
 * fine for one or two content admins, give slides an id if more people edit at once.
 */
class HomepageController extends Controller
{
    public const BUTTONS = ['white' => 'Putih', 'navy' => 'Biru tua', 'rose' => 'Merah muda', 'orange' => 'Oranye', 'green' => 'Hijau'];

    private const FAQ_HEADER = ['Pertanyaan', 'Jawaban'];

    public function index()
    {
        return view('admin.homepage.index', [
            'slides' => Setting::heroSlides(),
            'intro' => Setting::get('families_intro', config('homepage.families_intro')),
        ]);
    }

    public function create()
    {
        return view('admin.homepage.slide', ['slide' => null, 'index' => null]);
    }

    public function edit(int $slide)
    {
        $slides = Setting::heroSlides();
        abort_unless(isset($slides[$slide]), 404);

        return view('admin.homepage.slide', ['slide' => $slides[$slide], 'index' => $slide]);
    }

    public function store(Request $request)
    {
        $request->validate(['image' => 'required'], ['image.required' => 'Slide baru perlu gambar.']);
        $slides = Setting::heroSlides();
        $slides[] = $this->slideFrom($request, []);
        Setting::put('homepage_hero', $slides, 'array');

        return redirect()->route('admin.homepage.index')->with('success', 'Slide baru ditambahkan di urutan terakhir.');
    }

    public function update(Request $request, int $slide)
    {
        $slides = Setting::heroSlides();
        abort_unless(isset($slides[$slide]), 404);
        // Keeps the special decorations (cards, steps, panel, journey) that some built-in slides have.
        $slides[$slide] = $this->slideFrom($request, $slides[$slide]);
        Setting::put('homepage_hero', $slides, 'array');

        return redirect()->route('admin.homepage.index')->with('success', 'Slide '.($slide + 1).' disimpan.');
    }

    public function move(int $slide, string $direction)
    {
        $slides = Setting::heroSlides();
        $other = $direction === 'up' ? $slide - 1 : $slide + 1;
        abort_unless(isset($slides[$slide], $slides[$other]), 404);
        [$slides[$slide], $slides[$other]] = [$slides[$other], $slides[$slide]];
        Setting::put('homepage_hero', $slides, 'array');

        return back()->with('success', 'Urutan slide diubah.');
    }

    public function destroy(int $slide)
    {
        $slides = Setting::heroSlides();
        abort_unless(isset($slides[$slide]), 404);
        if (count($slides) === 1) {
            return back()->withErrors(['slide' => 'Beranda butuh paling sedikit satu slide. Sembunyikan atau ubah slide ini saja.']);
        }
        $this->deleteImage($slides[$slide]['image'] ?? null);
        array_splice($slides, $slide, 1);
        Setting::put('homepage_hero', $slides, 'array');

        return back()->with('success', 'Slide dihapus.');
    }

    public function intro(Request $request)
    {
        Setting::put('families_intro', $request->validate(['intro' => 'required|string|max:600'])['intro']);

        return back()->with('success', 'Teks pembuka disimpan.');
    }

    public function faq()
    {
        return view('admin.homepage.faq', ['faqs' => Setting::faq()]);
    }

    public function saveFaq(Request $request)
    {
        $data = $request->validate([
            'faq' => 'required|array|min:1|max:50',
            'faq.*.q' => 'required|string|max:300',
            'faq.*.a' => 'required|string|max:2000',
        ], [
            'faq.required' => 'Isi paling sedikit satu pertanyaan.',
            'faq.*.q.required' => 'Pertanyaan nomor :position masih kosong.',
            'faq.*.a.required' => 'Jawaban nomor :position masih kosong.',
        ]);
        Setting::put('faq', array_map(fn ($f) => ['q' => trim($f['q']), 'a' => trim($f['a'])], array_values($data['faq'])), 'array');

        return back()->with('success', 'FAQ disimpan. Enam pertanyaan pertama tampil di beranda.');
    }

    public function exportFaq(Request $request)
    {
        $rows = $request->boolean('kosong')
            ? [['Contoh: Apakah kelas bisa diikuti dari HP?', 'Contoh: Bisa. Buka rayacademy.id dari browser HP, lalu masuk dengan akun yang sama.']]
            : array_map(fn ($f) => [$f['q'], $f['a']], Setting::faq());

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            Csv::put($out, self::FAQ_HEADER);
            foreach ($rows as $row) {
                Csv::put($out, $row);
            }
            fclose($out);
        }, $request->boolean('kosong') ? 'template-faq.csv' : 'faq-rayacademy.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importFaq(Request $request)
    {
        $file = $request->validate(['file' => 'required|file|mimes:xlsx,csv,txt|max:2048'])['file'];
        $grid = Spreadsheet::grid($file->getRealPath(), $file->getClientOriginalExtension());
        $head = array_map(fn ($cell) => trim((string) $cell), array_slice(array_shift($grid) ?? [], 0, 2));
        if ($head !== self::FAQ_HEADER) {
            throw ValidationException::withMessages(['file' => 'Baris 1 harus berisi judul kolom "Pertanyaan" dan "Jawaban". Pakai file dari tombol Unduh.']);
        }

        $faqs = $errors = [];
        foreach ($grid as $i => $cells) {
            [$q, $a] = [trim((string) ($cells[0] ?? '')), trim((string) ($cells[1] ?? ''))];
            $line = 'Baris '.($i + 2);
            if ($q === '' && $a === '') {
                continue;
            }
            if (str_starts_with($q, 'Contoh:')) {
                $errors[] = "{$line}: ini baris contoh dari template. Hapus atau ganti dengan pertanyaan sendiri.";
            } elseif ($q === '' || $a === '') {
                $errors[] = "{$line}: ".($q === '' ? 'pertanyaan' : 'jawaban').' masih kosong.';
            } elseif (mb_strlen($q) > 300 || mb_strlen($a) > 2000) {
                $errors[] = "{$line}: terlalu panjang (pertanyaan paling banyak 300 huruf, jawaban 2000 huruf).";
            } else {
                $faqs[] = ['q' => $q, 'a' => $a];
            }
        }
        if (! $faqs && ! $errors) {
            $errors[] = 'File tidak berisi pertanyaan. Isi mulai baris 2.';
        }
        if (count($faqs) > 50) {
            $errors[] = 'Paling banyak 50 pertanyaan, file ini berisi '.count($faqs).'.';
        }
        if ($errors) {
            throw ValidationException::withMessages(['file' => implode("\n", $errors)]);
        }

        Setting::put('faq', $faqs, 'array');

        return back()->with('success', count($faqs).' pertanyaan dari file disimpan. FAQ lama diganti.');
    }

    private function slideFrom(Request $request, array $slide): array
    {
        $data = $request->validate([
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:min_width=1000',
            'label' => 'required|string|max:80',
            'lines' => 'required|string|max:200',
            'text' => 'required|string|max:600',
            'cta' => 'required|string|max:50',
            'href' => ['required', 'string', 'max:255', 'regex:/^(#|\/|https?:\/\/)/'],
            'button' => 'required|in:'.implode(',', array_keys(self::BUTTONS)),
            'align' => 'required|in:left,right',
            'theme' => 'required|in:dark,light',
            'accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'bar' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'image.dimensions' => 'Gambar terlalu kecil. Lebarnya paling sedikit 1000 piksel (sebaiknya 1920 x 1080).',
            'image.max' => 'Gambar paling besar 5 MB.',
            'href.regex' => 'Link tombol harus diawali / (halaman di situs ini), # (bagian di beranda), atau https://.',
        ]);

        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $data['lines']))));
        if (count($lines) > 4) {
            throw ValidationException::withMessages(['lines' => 'Judul besar paling banyak 4 baris.']);
        }

        if ($request->hasFile('image')) {
            $old = $slide['image'] ?? null;
            $slide['image'] = $this->storeImage($request->file('image'));
            $this->deleteImage($old);
        }

        return array_merge($slide, collect($data)->except('image')->all(), [
            'lines' => $lines,
            'italic' => $request->boolean('italic'),
            'arrow' => $request->boolean('arrow'),
            'hidden' => ! $request->boolean('visible'),
        ]);
    }

    /** Saves the picture as a 1920px .webp for wide screens and a 1000px -m.webp for phones, like the built-in ones. */
    private function storeImage(UploadedFile $file): string
    {
        $source = imagecreatefromstring($file->get());
        if (! $source) {
            throw ValidationException::withMessages(['image' => 'Gambar tidak bisa dibaca. Simpan ulang sebagai JPG atau PNG lalu unggah lagi.']);
        }
        $disk = Storage::disk('public');
        $base = 'hero/'.Str::random(24);
        $disk->makeDirectory('hero');
        foreach (['' => 1920, '-m' => 1000] as $suffix => $width) {
            $resized = imagescale($source, min($width, imagesx($source)));
            imagewebp($resized, $disk->path($base.$suffix.'.webp'), 82);
        }

        return 'storage/'.$base;
    }

    /** Only uploaded pictures are removed; the built-in ones (a number) stay in public/img/hero. */
    private function deleteImage(mixed $image): void
    {
        if (is_string($image) && str_starts_with($image, 'storage/hero/')) {
            $base = Str::after($image, 'storage/');
            Storage::disk('public')->delete([$base.'.webp', $base.'-m.webp']);
        }
    }
}
