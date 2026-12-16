@extends('layouts.admin')

@section('title', 'Slide Beranda')

@section('content')
@php
    $btn = 'inline-flex items-center justify-center min-h-[44px] px-4 rounded-lg text-sm font-semibold';
    $icon = 'inline-flex items-center justify-center w-11 h-11 rounded-lg text-gray-500 hover:bg-gray-100 disabled:opacity-30';
@endphp

<div class="max-w-4xl">
    <p class="text-gray-600">
        Gambar besar yang bergeser di paling atas beranda. Slide tampil berurutan dari atas ke bawah.
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="text-primary-700 font-semibold underline">Lihat beranda</a>
    </p>

    @if (session('success'))
        <div role="status" class="mt-4 p-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mt-4 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('admin.homepage.slides.create') }}" class="{{ $btn }} bg-primary-600 text-white hover:bg-primary-700"><i class="fas fa-plus mr-2" aria-hidden="true"></i> Tambah slide</a>
        <a href="{{ route('admin.homepage.faq') }}" class="{{ $btn }} bg-white border border-gray-300 text-gray-800 hover:bg-gray-50"><i class="fas fa-circle-question mr-2" aria-hidden="true"></i> Ubah FAQ beranda</a>
    </div>

    <ol class="mt-4 space-y-3">
        @foreach ($slides as $i => $slide)
            @php
                $base = \App\Models\Setting::heroImage($slide);
                $hidden = ! empty($slide['hidden']);
            @endphp
            <li class="bg-white rounded-lg shadow-sm p-3 flex flex-col sm:flex-row sm:items-center gap-3 {{ $hidden ? 'opacity-70' : '' }}">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <span class="w-7 shrink-0 text-center font-bold text-gray-500">{{ $i + 1 }}</span>
                    @if ($base)
                        <img src="{{ asset($base.'-m.webp') }}" alt="" width="128" height="72" loading="lazy" class="w-32 h-[72px] shrink-0 rounded object-cover bg-gray-100">
                    @else
                        <span class="w-32 h-[72px] shrink-0 rounded bg-[#0b2f66] flex items-center justify-center text-xs text-white/80">Tanpa gambar</span>
                    @endif
                    <div class="min-w-0">
                        <p class="text-xs text-gray-500 truncate">{{ $slide['label'] }}</p>
                        <p class="font-semibold text-gray-900">{{ implode(' ', $slide['lines']) }}</p>
                        @if ($hidden)<span class="inline-block mt-1 px-2 py-0.5 rounded bg-gray-200 text-xs font-semibold text-gray-700">Disembunyikan</span>@endif
                    </div>
                </div>
                <div class="flex items-center shrink-0 -ml-1 sm:ml-0">
                    <form method="POST" action="{{ route('admin.homepage.slides.move', [$i, 'up']) }}">@csrf<button class="{{ $icon }}" @disabled($loop->first) aria-label="Naikkan slide {{ $i + 1 }}"><i class="fas fa-chevron-up" aria-hidden="true"></i></button></form>
                    <form method="POST" action="{{ route('admin.homepage.slides.move', [$i, 'down']) }}">@csrf<button class="{{ $icon }}" @disabled($loop->last) aria-label="Turunkan slide {{ $i + 1 }}"><i class="fas fa-chevron-down" aria-hidden="true"></i></button></form>
                    <a href="{{ route('admin.homepage.slides.edit', $i) }}" class="{{ $btn }} ml-1 bg-white border border-gray-300 text-gray-800 hover:bg-gray-50"><i class="fas fa-pen mr-2" aria-hidden="true"></i> Ubah</a>
                    <form method="POST" action="{{ route('admin.homepage.slides.destroy', $i) }}" onsubmit="return confirm('Hapus slide {{ $i + 1 }}? Kalau hanya ingin menyembunyikan sementara, pilih Ubah lalu matikan Tampilkan.')">
                        @csrf @method('DELETE')
                        <button class="{{ $icon }} hover:text-red-600" aria-label="Hapus slide {{ $i + 1 }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
                    </form>
                </div>
            </li>
        @endforeach
    </ol>

    <section class="mt-8 bg-white rounded-lg shadow-sm p-5" aria-labelledby="intro-title">
        <h2 id="intro-title" class="text-lg font-bold text-gray-900">Teks pembuka "Explore What You Can Learn"</h2>
        <p class="text-sm text-gray-600">Tampil di bawah judul bagian sekolah di beranda dan di halaman Sekolah. Daftar sekolahnya diatur di menu Kelola Sekolah.</p>
        <form method="POST" action="{{ route('admin.homepage.intro') }}" class="mt-3">
            @csrf @method('PUT')
            <label for="intro" class="sr-only">Teks pembuka</label>
            <textarea id="intro" name="intro" rows="4" maxlength="600" required class="w-full px-3 py-2 text-base border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">{{ old('intro', $intro) }}</textarea>
            <button class="{{ $btn }} mt-2 bg-primary-600 text-white hover:bg-primary-700">Simpan teks</button>
        </form>
    </section>
</div>
@endsection
