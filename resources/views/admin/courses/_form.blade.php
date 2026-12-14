{{-- The class form, shared by Tambah Kelas and Edit Kelas. Written for people who rarely use admin panels: numbered
     steps, plain Indonesian, required fields marked, optional parts folded away. Expects $schools, $experts and
     optionally $course. --}}
@php
    $course ??= null;
    $input = 'w-full block px-4 py-3 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent';
    $date = fn ($field) => old($field, $course?->{$field}?->format('Y-m-d\TH:i'));
    $hasExtra = collect(['schedule_start', 'schedule_end', 'meeting_platform', 'meeting_link', 'assessment_start_datetime', 'assessment_end_datetime'])
        ->contains(fn ($f) => filled(old($f, $course?->{$f})) || $errors->has($f));
    // A pakar or mentor keeps seeing the price they asked for while it waits; an admin sees the price in force.
    $isAdmin = auth()->user()->can('publish courses');
    $asked = $course?->pending_price !== null && ! $isAdmin ? $course->pending_price : null;
    $shownPrice = $asked ?? $course?->price;
    $shownType = $asked === null ? ($course->course_type ?? 'paid') : ($asked ? 'paid' : 'free');
    $hasFreeModules = $course?->freeSections()->exists() ?? false;
    if ($shownType === 'paid' && $hasFreeModules) {
        $shownType = 'partial';
    }
    $price = old('price', $shownPrice > 0 ? number_format($shownPrice, 0, ',', '.') : '');
@endphp

@if ($errors->any())
    <div role="alert" tabindex="-1" x-data x-init="$el.focus()" class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 focus:outline-none">
        <p class="font-semibold">Ada {{ $errors->count() }} isian yang perlu dibenahi:</p>
        <ul class="mt-1 list-disc pl-5 text-sm">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<p class="mb-4 text-sm text-gray-600">Kolom bertanda <span class="text-red-600 font-bold">*</span> wajib diisi. Bagian lain boleh dilewati dan diisi kapan saja lewat Edit.</p>

<div class="space-y-6" x-data="{ courseType: @js(old('course_type', $shownType)) }">

    {{-- 1. Tentang kelas --}}
    <section class="bg-white rounded-lg shadow-sm p-6 md:p-8">
        <h2 class="text-lg font-bold text-gray-900 mb-5"><span class="inline-flex w-8 h-8 mr-2 items-center justify-center rounded-full bg-primary-600 text-white text-sm">1</span> Tentang kelas</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
            <div class="md:col-span-2">
                <label for="title" class="block text-sm font-semibold text-gray-800 mb-2">Judul kelas <span class="text-red-600">*</span></label>
                <input type="text" name="title" id="title" value="{{ old('title', $course?->title) }}" required maxlength="255"
                    placeholder="Contoh: Dasar Merawat Kulit untuk Pemula" class="{{ $input }}">
                @error('title')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            @php
                $current = (int) old('course_category_id', $course?->course_category_id);
                // The school of the chosen program; with only one school to choose from, that one.
                $startSchool = $schools->first(fn ($s) => $s->id === $current || $s->children->contains('id', $current))?->id
                    ?? ($schools->count() === 1 ? $schools->first()->id : null);
            @endphp
            @include('admin.courses._category-select', ['current' => $current, 'startSchool' => $startSchool])
            @include('admin.courses._people-select', ['startSchool' => $startSchool])

            <div class="md:col-span-2">
                <label for="description" class="block text-sm font-semibold text-gray-800 mb-2">Deskripsi singkat <span class="text-red-600">*</span></label>
                <textarea name="description" id="description" rows="4" required
                    placeholder="Ceritakan dalam 2-3 kalimat: kelas ini untuk siapa dan apa hasilnya setelah ikut."
                    class="{{ $input }}">{{ old('description', $course?->description) }}</textarea>
                @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="level" class="block text-sm font-semibold text-gray-800 mb-2">Tingkat kesulitan <span class="text-red-600">*</span></label>
                <select name="level" id="level" required class="{{ $input }}">
                    @foreach (\App\Models\Course::LEVELS as $value => $label)
                        <option value="{{ $value }}" @selected(old('level', $course->level ?? 'Beginner') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('level')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    {{-- 2. Harga --}}
    <section class="bg-white rounded-lg shadow-sm p-6 md:p-8">
        <h2 class="text-lg font-bold text-gray-900 mb-5"><span class="inline-flex w-8 h-8 mr-2 items-center justify-center rounded-full bg-primary-600 text-white text-sm">2</span> Harga <span class="text-red-600">*</span></h2>
        <div class="grid sm:grid-cols-3 gap-3 max-w-3xl">
            @foreach([
                'free' => ['Gratis', 'Siapa saja bisa langsung ikut dari awal sampai akhir.', 'border-green-500 bg-green-50', 'text-green-600'],
                'partial' => ['Sebagian gratis', 'Modul awal gratis untuk dicoba, modul berikutnya dibuka setelah membayar.', 'border-amber-500 bg-amber-50', 'text-amber-600'],
                'paid' => ['Berbayar penuh', 'Peserta membayar dulu sebelum bisa membuka modul apa pun.', 'border-primary-500 bg-primary-50', 'text-primary-600'],
            ] as $value => [$label, $hint, $active, $radio])
                <label class="flex items-start gap-3 cursor-pointer p-4 border-2 rounded-lg" :class="courseType === '{{ $value }}' ? '{{ $active }}' : 'border-gray-200'">
                    <input type="radio" name="course_type" value="{{ $value }}" x-model="courseType" class="mt-1 h-5 w-5 {{ $radio }}">
                    <span><span class="block font-semibold text-gray-900">{{ $label }}</span><span class="text-sm text-gray-600">{{ $hint }}</span></span>
                </label>
            @endforeach
        </div>
        @error('course_type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        @if($course?->pending_price !== null)
            <p class="mt-3 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 max-w-2xl">
                Harga baru <strong>{{ \App\Models\Course::priceLabel($course->pending_price) }}</strong> menunggu persetujuan admin. Sampai disetujui, harga <strong>{{ \App\Models\Course::priceLabel($course->price) }}</strong> yang berlaku.
                @if($isAdmin) Setujui atau tolak di <a href="{{ route('admin.courses.index', ['harga' => 1]) }}" class="font-semibold underline">daftar Kelas</a>.@endif
            </p>
        @elseif($course?->is_published && ! $isAdmin)
            <p class="mt-3 text-sm text-gray-600 max-w-2xl"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i> Kelas ini sudah terbit, jadi harga baru perlu disetujui admin dulu. Sampai disetujui, harga sekarang yang berlaku.</p>
        @endif

        <div x-show="courseType !== 'free'" class="mt-5 max-w-xs">
            <label for="price" class="block text-sm font-semibold text-gray-800 mb-2">Harga <span class="text-red-600">*</span></label>
            <div class="flex items-center">
                <span class="px-4 py-3 text-base bg-gray-100 border border-r-0 border-gray-300 rounded-l-lg text-gray-700">Rp</span>
                <input type="text" inputmode="numeric" name="price" id="price" value="{{ $price }}" placeholder="150.000"
                    class="{{ str_replace('rounded-lg', 'rounded-r-lg', $input) }}">
            </div>
            <p class="mt-1 text-sm text-gray-500">Boleh pakai titik, misalnya 150.000. Minimal Rp1.000.</p>
            @error('price')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <p x-show="courseType === 'partial'" class="mt-3 text-sm text-gray-600 max-w-2xl"><i class="fas fa-gift text-amber-500 mr-1" aria-hidden="true"></i>
            @if($hasFreeModules)
                Modul yang gratis diatur di halaman Kurikulum &amp; Tes dengan tombol <strong>Modul gratis</strong>.
            @else
                Modul pertama otomatis dijadikan gratis{{ $course?->sections()->exists() ? '' : ' (dibuatkan "Modul 1" kalau belum ada modul)' }}. Modul lain bisa ikut digratiskan di halaman Kurikulum &amp; Tes dengan tombol <strong>Modul gratis</strong>.
            @endif
        </p>
        @if($hasFreeModules)
            <p x-show="courseType === 'paid'" class="mt-3 text-sm text-amber-800 max-w-2xl"><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i> Semua modul gratis di kelas ini akan dijadikan berbayar setelah disimpan.</p>
        @endif
    </section>

    {{-- 3. Gambar & video --}}
    <section class="bg-white rounded-lg shadow-sm p-6 md:p-8">
        <h2 class="text-lg font-bold text-gray-900 mb-1"><span class="inline-flex w-8 h-8 mr-2 items-center justify-center rounded-full bg-primary-600 text-white text-sm">3</span> Gambar &amp; video</h2>
        <p class="mb-5 text-sm text-gray-600">Boleh dilewati. Cukup isi salah satu: kalau gambar sampul kosong, kelas memakai gambar dari video.</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
            <div>
                <label for="trailer_video_id" class="block text-sm font-semibold text-gray-800 mb-2">Link video perkenalan (YouTube)</label>
                <input type="text" name="trailer_video_id" id="trailer_video_id" value="{{ old('trailer_video_id', $course?->trailer_video_id ? 'https://youtu.be/'.$course->trailer_video_id : '') }}"
                    placeholder="https://youtu.be/…" class="{{ $input }}">
                <p class="mt-1 text-sm text-gray-500">Salin link dari tombol Bagikan di YouTube, lalu tempel di sini. Kosongkan untuk menghapus video.</p>
                @error('trailer_video_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div x-data="{ preview: null }">
                <label for="thumbnail" class="block text-sm font-semibold text-gray-800 mb-2">Gambar sampul</label>
                <img x-show="preview" :src="preview" alt="Gambar sampul yang dipilih" class="mb-3 w-48 aspect-video object-cover rounded-lg border">
                @if ($course?->thumbnail_url)
                    <img x-show="! preview" src="{{ $course->thumbnail_url }}" alt="Gambar sampul sekarang" class="mb-3 w-48 aspect-video object-cover rounded-lg border">
                @endif
                <input type="file" name="thumbnail" id="thumbnail" accept="image/jpeg,image/png,image/webp,image/gif"
                    @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                    class="w-full text-base text-gray-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                <p class="mt-1 text-sm text-gray-500">JPG, PNG, atau WebP, paling besar 2 MB. Ukuran ideal 1280 × 720.</p>
                @if ($course && $course->thumbnail && $course->thumbnail !== 'default-course.jpg')
                    <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="remove_thumbnail" value="1" class="rounded border-gray-300"> Hapus gambar ini dan pakai gambar dari video
                    </label>
                @endif
                @error('thumbnail')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    {{-- 4. Yang dipelajari --}}
    <section class="bg-white rounded-lg shadow-sm p-6 md:p-8">
        <h2 class="text-lg font-bold text-gray-900 mb-1"><span class="inline-flex w-8 h-8 mr-2 items-center justify-center rounded-full bg-primary-600 text-white text-sm">4</span> Yang didapat peserta</h2>
        <p class="mb-5 text-sm text-gray-600">Boleh dilewati. Tulis satu poin per baris; tampil sebagai daftar centang di halaman kelas.</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
            <div>
                <label for="benefits" class="block text-sm font-semibold text-gray-800 mb-2">Keuntungan ikut kelas</label>
                <textarea name="benefits" id="benefits" rows="4" placeholder="Sertifikat&#10;Tanya jawab langsung dengan pengajar&#10;Contoh kasus nyata"
                    class="{{ $input }}">{{ old('benefits', $course?->benefits) }}</textarea>
                @error('benefits')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="topics_preview" class="block text-sm font-semibold text-gray-800 mb-2">Topik yang dibahas</label>
                <textarea name="topics_preview" id="topics_preview" rows="4" placeholder="Mengenal jenis kulit&#10;Urutan pemakaian produk&#10;Kesalahan yang sering terjadi"
                    class="{{ $input }}">{{ old('topics_preview', $course?->topics_preview) }}</textarea>
                @error('topics_preview')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    {{-- 5. Rarely used settings, folded away --}}
    <details class="bg-white rounded-lg shadow-sm group" @if($hasExtra) open @endif>
        <summary class="p-6 md:px-8 cursor-pointer list-none flex items-center justify-between">
            <span>
                <span class="block text-lg font-bold text-gray-900">Pengaturan tambahan</span>
                <span class="text-sm text-gray-600">Sesi live lewat Zoom/Meet dan jadwal tes MagangHub. Lewati kalau tidak perlu.</span>
            </span>
            <i class="fas fa-chevron-down text-gray-400 group-open:rotate-180 transition-transform" aria-hidden="true"></i>
        </summary>
        <div class="px-6 md:px-8 pb-8 grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
            <p class="md:col-span-2 text-sm font-semibold text-gray-800 border-t border-gray-100 pt-5">Sesi live</p>
            <div>
                <label for="schedule_start" class="block text-sm text-gray-800 mb-2">Mulai</label>
                <input type="datetime-local" name="schedule_start" id="schedule_start" value="{{ $date('schedule_start') }}" class="{{ $input }}">
                @error('schedule_start')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="schedule_end" class="block text-sm text-gray-800 mb-2">Selesai</label>
                <input type="datetime-local" name="schedule_end" id="schedule_end" value="{{ $date('schedule_end') }}" class="{{ $input }}">
                @error('schedule_end')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="meeting_platform" class="block text-sm text-gray-800 mb-2">Aplikasi</label>
                <input type="text" name="meeting_platform" id="meeting_platform" value="{{ old('meeting_platform', $course?->meeting_platform) }}" placeholder="Zoom atau Google Meet" class="{{ $input }}">
                @error('meeting_platform')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="meeting_link" class="block text-sm text-gray-800 mb-2">Link sesi live</label>
                <input type="url" name="meeting_link" id="meeting_link" value="{{ old('meeting_link', $course?->meeting_link) }}" placeholder="https://zoom.us/j/…" class="{{ $input }}">
                <p class="mt-1 text-sm text-gray-500">Hanya terlihat oleh peserta yang sudah terdaftar.</p>
                @error('meeting_link')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <p class="md:col-span-2 text-sm font-semibold text-gray-800 border-t border-gray-100 pt-5">Jadwal tes MagangHub</p>
            <p class="md:col-span-2 -mt-4 text-sm text-gray-500">Peserta MagangHub hanya bisa mulai tes di antara dua waktu ini. Kosongkan untuk kelas biasa.</p>
            <div>
                <label for="assessment_start_datetime" class="block text-sm text-gray-800 mb-2">Tes dibuka</label>
                <input type="datetime-local" name="assessment_start_datetime" id="assessment_start_datetime" value="{{ $date('assessment_start_datetime') }}" class="{{ $input }}">
                @error('assessment_start_datetime')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="assessment_end_datetime" class="block text-sm text-gray-800 mb-2">Tes ditutup</label>
                <input type="datetime-local" name="assessment_end_datetime" id="assessment_end_datetime" value="{{ $date('assessment_end_datetime') }}" class="{{ $input }}">
                @error('assessment_end_datetime')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </details>

    {{-- 5. Tampil di katalog --}}
    @can('publish classes')
        @php $show = (string) old('is_published', $course ? (int) $course->is_published : 1); @endphp
        <fieldset class="bg-white rounded-lg shadow-sm p-6 md:p-8" x-data="{ show: @js($show) }">
            <legend class="sr-only">Tampil di katalog</legend>
            <h2 class="text-lg font-bold text-gray-900 mb-5" aria-hidden="true"><span class="inline-flex w-8 h-8 mr-2 items-center justify-center rounded-full bg-primary-600 text-white text-sm">5</span> Tampil di katalog</h2>
            <div class="grid sm:grid-cols-2 gap-3 max-w-2xl">
                @foreach(['1' => ['Tampilkan sekarang', 'Kelas langsung terlihat di katalog dan halaman sekolah.'], '0' => ['Simpan sebagai draf', 'Belum terlihat pengunjung. Tampilkan nanti dari daftar Kelas.']] as $value => [$label, $hint])
                    <label class="flex items-start gap-3 cursor-pointer p-4 border-2 rounded-lg" :class="show === '{{ $value }}' ? 'border-primary-500 bg-primary-50' : 'border-gray-200'">
                        <input type="radio" name="is_published" value="{{ $value }}" x-model="show" @checked($show === (string) $value) class="mt-1 h-5 w-5 text-primary-600">
                        <span><span class="block font-semibold text-gray-900">{{ $label }}</span><span class="text-sm text-gray-600">{{ $hint }}</span></span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @elseif(! $course?->is_published)
        <p class="text-sm text-gray-600"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i> Kelas disimpan sebagai draf. Pakar atau admin yang menampilkannya di katalog.</p>
    @endcan
</div>
