@extends('layouts.admin')

@section('title', 'FAQ Beranda')

{{-- Expects $faqs: list of ['q' => question, 'a' => answer]. --}}
@section('content')
@php
    $input = 'w-full mt-1 px-3 py-2 text-base font-normal border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500';
    $btn = 'inline-flex items-center justify-center min-h-[44px] px-4 rounded-lg text-sm font-semibold';
    $icon = 'inline-flex items-center justify-center w-11 h-11 rounded-lg text-gray-500 hover:bg-gray-100 disabled:opacity-30';
@endphp

<div class="max-w-4xl">
    <p class="text-gray-600">
        Pertanyaan yang sering ditanyakan, di bagian bawah beranda. <strong>Enam pertanyaan pertama</strong> langsung tampil, sisanya muncul setelah pengunjung menekan "Lihat Semua FAQ".
        Semua pertanyaan juga dibaca mesin pencari dan RAYA (paling lambat satu jam setelah disimpan).
    </p>

    @if (session('success'))
        <div role="status" class="mt-4 p-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mt-4 p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800 whitespace-pre-line">@foreach (collect($errors->all())->unique() as $error){{ $error }}
@endforeach</div>
    @endif

    <form method="POST" action="{{ route('admin.homepage.faq.save') }}" class="mt-6"
        {{-- Each question carries its own key so its boxes move with it; keyed by position, a moved box kept the old text. --}}
        x-data="{ faqs: @js(array_values(old('faq', $faqs))).map((f, n) => ({ ...f, key: n })), next: 1000, move(i, step) { this.faqs.splice(i + step, 0, this.faqs.splice(i, 1)[0]) } }">
        @csrf @method('PUT')
        <ol class="space-y-3">
            <template x-for="(faq, i) in faqs" :key="faq.key">
                <li class="bg-white rounded-lg shadow-sm p-4" :class="i === 5 && 'mb-6'">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-gray-500" x-text="'No. ' + (i + 1)"></span>
                        <span x-show="i < 6" class="px-2 py-0.5 rounded bg-primary-50 text-xs font-semibold text-primary-700">tampil di beranda</span>
                        <div class="ml-auto flex">
                            <button type="button" class="{{ $icon }}" :disabled="i === 0" @click="move(i, -1)" :aria-label="'Naikkan pertanyaan ' + (i + 1)"><i class="fas fa-chevron-up" aria-hidden="true"></i></button>
                            <button type="button" class="{{ $icon }}" :disabled="i === faqs.length - 1" @click="move(i, 1)" :aria-label="'Turunkan pertanyaan ' + (i + 1)"><i class="fas fa-chevron-down" aria-hidden="true"></i></button>
                            <button type="button" class="{{ $icon }} hover:text-red-600" :disabled="faqs.length === 1" @click="confirm('Hapus pertanyaan ' + (i + 1) + '? Belum tersimpan sampai tombol Simpan FAQ ditekan.') && faqs.splice(i, 1)" :aria-label="'Hapus pertanyaan ' + (i + 1)"><i class="fas fa-trash" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <label class="block mt-2 text-sm font-semibold text-gray-800">Pertanyaan
                        <input type="text" :name="'faq[' + i + '][q]'" x-model="faq.q" required maxlength="300" class="{{ $input }}">
                    </label>
                    <label class="block mt-3 text-sm font-semibold text-gray-800">Jawaban
                        <textarea :name="'faq[' + i + '][a]'" x-model="faq.a" rows="4" required maxlength="2000" class="{{ $input }}"></textarea>
                    </label>
                </li>
            </template>
        </ol>

        {{-- Stays in view on a phone so saving never means scrolling past every question. --}}
        <div class="sticky bottom-0 mt-4 -mx-4 px-4 py-3 bg-gray-100/95 border-t border-gray-200 flex flex-wrap gap-3">
            <button type="button" @click="faqs.push({ q: '', a: '', key: next++ }); $nextTick(() => $root.querySelectorAll('input[type=text]')[faqs.length - 1].focus())"
                class="{{ $btn }} bg-white border border-gray-300 text-gray-800 hover:bg-gray-50"><i class="fas fa-plus mr-2" aria-hidden="true"></i> Tambah pertanyaan</button>
            <button class="{{ $btn }} bg-primary-600 text-white hover:bg-primary-700"><i class="fas fa-floppy-disk mr-2" aria-hidden="true"></i> Simpan FAQ</button>
        </div>
    </form>

    <section class="mt-8 bg-white rounded-lg shadow-sm p-5" aria-labelledby="excel-title">
        <h2 id="excel-title" class="text-lg font-bold text-gray-900">Ubah sekaligus lewat Excel</h2>
        <ol class="mt-2 space-y-1 text-sm text-gray-700 list-decimal list-inside">
            <li>Unduh FAQ yang sekarang. Kolom A pertanyaan, kolom B jawaban, satu baris satu pertanyaan.</li>
            <li>Ubah di Excel, lalu simpan sebagai .xlsx atau .csv. Urutan baris = urutan di beranda.</li>
            <li>Unggah di sini. Seluruh FAQ diganti isi file. Kalau ada baris yang salah, tidak ada yang berubah dan barisnya disebutkan.</li>
        </ol>
        <div class="mt-4 flex flex-col md:flex-row md:items-end gap-3">
            <a href="{{ route('admin.homepage.faq.export') }}" class="{{ $btn }} bg-white border border-gray-300 text-gray-800 hover:bg-gray-50"><i class="fas fa-file-arrow-down mr-2" aria-hidden="true"></i> Unduh FAQ sekarang</a>
            <form method="POST" action="{{ route('admin.homepage.faq.import') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-center gap-2"
                onsubmit="if (! confirm('Seluruh FAQ akan diganti dengan isi file ini. Lanjutkan?')) return false; this.querySelector('button').disabled = true">
                @csrf
                <label for="faq-file" class="sr-only">File FAQ</label>
                <input id="faq-file" type="file" name="file" accept=".xlsx,.csv" required class="text-sm text-gray-700 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-primary-50 file:text-primary-700">
                <button class="{{ $btn }} bg-primary-600 text-white hover:bg-primary-700 disabled:opacity-60"><i class="fas fa-file-arrow-up mr-2" aria-hidden="true"></i> Unggah dan ganti FAQ</button>
            </form>
        </div>
        <p class="mt-2 text-xs text-gray-500">Mulai dari nol? <a href="{{ route('admin.homepage.faq.export', ['kosong' => 1]) }}" class="text-primary-700 font-semibold underline">Unduh template kosong</a>.</p>
    </section>
</div>
@endsection
