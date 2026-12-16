@extends('layouts.admin')

@section('title', $slide ? 'Ubah Slide '.($index + 1) : 'Tambah Slide')

{{-- Expects $slide (null for a new one) and $index. --}}
@section('content')
@php
    $input = 'w-full mt-1 px-3 py-2 text-base font-normal border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500';
    $label = 'block text-sm font-semibold text-gray-800';
    $hint = 'mt-1 text-xs text-gray-500 font-normal';
    $btn = 'inline-flex items-center justify-center min-h-[44px] px-4 rounded-lg text-sm font-semibold';
    $value = fn (string $key, $default = '') => old($key, $slide[$key] ?? $default);
    $base = $slide ? \App\Models\Setting::heroImage($slide) : null;
    $extras = collect(['cards' => 'kartu melayang', 'steps' => 'baris Learn-Explore-Discuss-Apply', 'panel' => 'tulisan di panel kaca', 'journey' => 'kotak tingkat belajar'])
        ->filter(fn ($name, $key) => ! empty($slide[$key]));
@endphp

<div class="max-w-3xl">
    <a href="{{ route('admin.homepage.index') }}" class="inline-flex items-center min-h-[44px] text-sm font-semibold text-primary-700"><i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Kembali ke daftar slide</a>

    @if ($errors->any())
        <div role="alert" class="mt-2 p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800">
            <p class="font-semibold">Belum tersimpan. Perbaiki dulu:</p>
            <ul class="mt-1 list-disc list-inside">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" class="mt-4 bg-white rounded-lg shadow-sm p-5 space-y-5"
        action="{{ $slide ? route('admin.homepage.slides.update', $index) : route('admin.homepage.slides.store') }}"
        onsubmit="this.querySelector('[type=submit]').disabled = true">
        @csrf
        @if ($slide) @method('PUT') @endif

        <div>
            <label for="image" class="{{ $label }}">Gambar latar {{ $slide ? '' : '(wajib)' }}</label>
            @if ($base)
                <img src="{{ asset($base.'-m.webp') }}" alt="Gambar slide sekarang" width="320" height="180" class="mt-2 w-full max-w-xs rounded border border-gray-200">
            @endif
            <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" @required(! $slide)
                class="mt-2 block w-full text-sm text-gray-700 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-primary-50 file:text-primary-700">
            <p class="{{ $hint }}">JPG, PNG, atau WEBP, paling besar 5 MB, lebar paling sedikit 1000 piksel. Paling bagus 1920 x 1080 (mendatar). Sisakan bagian kosong di sisi tulisan.
                {{ $slide ? 'Kosongkan kalau gambarnya tidak diganti.' : '' }}</p>
        </div>

        <div>
            <label for="label" class="{{ $label }}">Tulisan kecil di atas judul</label>
            <input id="label" name="label" value="{{ $value('label') }}" required maxlength="80" class="{{ $input }}" placeholder="Contoh: amAIzing CLASS · BY RAYACADEMY">
        </div>

        <div>
            <label for="lines" class="{{ $label }}">Judul besar</label>
            <textarea id="lines" name="lines" rows="3" required maxlength="200" class="{{ $input }}" placeholder="MAKE AI&#10;WORK FOR YOU.">{{ old('lines', implode("\n", $slide['lines'] ?? [])) }}</textarea>
            <p class="{{ $hint }}">Satu baris di sini = satu baris di layar, paling banyak 4 baris. Baris kedua dan seterusnya memakai warna aksen.</p>
        </div>

        <div>
            <label for="text" class="{{ $label }}">Teks penjelasan</label>
            <textarea id="text" name="text" rows="4" required maxlength="600" class="{{ $input }}">{{ $value('text') }}</textarea>
            <p class="{{ $hint }}">Di HP tulisan ini ikut mengecil, jadi usahakan tidak lebih dari 3 kalimat.</p>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="cta" class="{{ $label }}">Tulisan tombol</label>
                <input id="cta" name="cta" value="{{ $value('cta') }}" required maxlength="50" class="{{ $input }}" placeholder="Jelajahi amAIzing Class">
            </div>
            <div>
                <label for="href" class="{{ $label }}">Link tombol</label>
                <input id="href" name="href" value="{{ $value('href') }}" required maxlength="255" class="{{ $input }}" placeholder="/schools/amaizing-class" inputmode="url" autocapitalize="off" spellcheck="false">
                <p class="{{ $hint }}">Halaman di situs ini diawali <b>/</b> (contoh /courses), bagian di beranda diawali <b>#</b> (contoh #faq), situs lain diawali https://.</p>
            </div>
        </div>

        <fieldset class="grid sm:grid-cols-3 gap-4">
            <legend class="sr-only">Tampilan</legend>
            <div>
                <label for="button" class="{{ $label }}">Warna tombol</label>
                <select id="button" name="button" class="{{ $input }}">
                    @foreach (\App\Http\Controllers\Admin\HomepageController::BUTTONS as $key => $name)
                        <option value="{{ $key }}" @selected($value('button', 'white') === $key)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="align" class="{{ $label }}">Letak tulisan</label>
                <select id="align" name="align" class="{{ $input }}">
                    <option value="left" @selected($value('align', 'left') === 'left')>Kiri</option>
                    <option value="right" @selected($value('align') === 'right')>Kanan</option>
                </select>
            </div>
            <div>
                <label for="theme" class="{{ $label }}">Warna tulisan</label>
                <select id="theme" name="theme" class="{{ $input }}">
                    <option value="dark" @selected($value('theme', 'dark') === 'dark')>Putih (gambar gelap)</option>
                    <option value="light" @selected($value('theme') === 'light')>Biru tua (gambar terang)</option>
                </select>
            </div>
            <div>
                <label for="accent" class="{{ $label }}">Warna aksen judul</label>
                <input id="accent" type="color" name="accent" value="{{ $value('accent', '#38c8f5') }}" class="mt-1 h-11 w-full rounded-lg border border-gray-300 bg-white p-1">
            </div>
            <div>
                <label for="bar" class="{{ $label }}">Warna garis kecil</label>
                <input id="bar" type="color" name="bar" value="{{ $value('bar', '#f5b544') }}" class="mt-1 h-11 w-full rounded-lg border border-gray-300 bg-white p-1">
            </div>
        </fieldset>

        <div class="space-y-2">
            @foreach (['italic' => 'Judul baris kedua dan seterusnya miring', 'arrow' => 'Tampilkan panah → di tombol'] as $key => $text)
                <label class="flex items-center gap-3 min-h-[44px] text-sm text-gray-800">
                    <input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $slide ? ! empty($slide[$key]) : $key === 'arrow')) class="w-5 h-5 rounded border-gray-300 text-primary-600">
                    {{ $text }}
                </label>
            @endforeach
            <label class="flex items-center gap-3 min-h-[44px] text-sm font-semibold text-gray-900">
                <input type="checkbox" name="visible" value="1" @checked(old('visible', $slide ? empty($slide['hidden']) : true)) class="w-5 h-5 rounded border-gray-300 text-primary-600">
                Tampilkan di beranda
            </label>
        </div>

        @if ($extras->isNotEmpty())
            <p class="p-3 rounded-lg bg-blue-50 border border-blue-200 text-sm text-blue-900">
                Slide ini punya hiasan khusus ({{ $extras->implode(', ') }}). Hiasan itu tetap ada saat disimpan, tapi isinya hanya bisa diubah programmer.
            </p>
        @endif

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="{{ $btn }} bg-primary-600 text-white hover:bg-primary-700 disabled:opacity-60">{{ $slide ? 'Simpan slide' : 'Tambah slide' }}</button>
            <a href="{{ route('admin.homepage.index') }}" class="{{ $btn }} bg-white border border-gray-300 text-gray-800 hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>
@endsection
