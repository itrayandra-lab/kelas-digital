@extends('layouts.admin')

@section('title', 'Form Profil Karyawan')

{{-- Expects $steps (with questions) and $responses (how many forms were started). --}}
@section('content')
@php
    $input = 'w-full px-3 py-2 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500';
    $btn = 'inline-flex items-center justify-center min-h-[44px] px-4 rounded-lg text-sm font-semibold';
    $icon = 'inline-flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 disabled:opacity-30';
    $number = 0;
@endphp

<p class="max-w-3xl text-gray-600">
    Pertanyaan yang diisi karyawan sebelum tes, tanpa jawaban benar atau salah. Form ini dipakai di setiap assessment yang punya bagian
    <em>form profil</em>. Ubah satu per satu di bawah, atau sekaligus lewat Excel.
</p>

@if (session('success'))
    <div role="status" class="mt-4 p-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-800">{{ session('success') }}</div>
@endif
@if ($errors->has('file') || ($errors->any() && ! old('_form')))
    <div role="alert" class="mt-4 p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800 whitespace-pre-line">@foreach ($errors->all() as $error){{ $error }}
@endforeach</div>
@endif
@if ($responses)
    <div class="mt-4 p-4 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-900">
        <strong>{{ $responses }} karyawan sudah mulai mengisi form ini.</strong> Memperbaiki kalimat atau menambah pilihan aman.
        Menghapus pertanyaan atau langkah membuat jawabannya tidak tampil lagi di halaman Jawaban (datanya tetap tersimpan).
    </div>
@endif

{{-- Excel --}}
<section class="mt-6 bg-white rounded-lg shadow-sm p-5" aria-labelledby="excel-title">
    <h2 id="excel-title" class="text-lg font-bold text-gray-900">Ubah sekaligus lewat Excel</h2>
    <ol class="mt-2 space-y-1 text-sm text-gray-700 list-decimal list-inside">
        <li>Unduh form yang sekarang. Satu baris = satu pertanyaan.</li>
        <li>Ubah di Excel: perbaiki kalimat, tambah baris, atau hapus baris. Pilihan jawaban dipisah tanda <strong>|</strong>. Kolom Kode biarkan apa adanya, dan kosongkan untuk pertanyaan baru.</li>
        <li>Unggah lagi di sini. Seluruh form diganti dengan isi file. Kalau ada baris yang salah, tidak ada yang berubah dan barisnya disebutkan.</li>
    </ol>
    <div class="mt-4 flex flex-col md:flex-row md:items-end gap-3">
        <a href="{{ route('admin.profiling.export') }}" class="{{ $btn }} bg-white border border-gray-300 text-gray-800 hover:bg-gray-50"><i class="fas fa-file-arrow-down mr-2" aria-hidden="true"></i> Unduh form sekarang</a>
        <form method="POST" action="{{ route('admin.profiling.import') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-center gap-2"
            onsubmit="if (! confirm('Seluruh form akan diganti dengan isi file ini. Lanjutkan?')) return false; this.querySelector('button').disabled = true">
            @csrf
            <label for="profiling-file" class="sr-only">File form profil</label>
            <input id="profiling-file" type="file" name="file" accept=".xlsx,.csv" required class="text-sm text-gray-700 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-primary-50 file:text-primary-700">
            <button class="{{ $btn }} bg-primary-600 text-white hover:bg-primary-700 disabled:opacity-60"><i class="fas fa-file-arrow-up mr-2" aria-hidden="true"></i> Unggah dan ganti form</button>
        </form>
    </div>
    <p class="mt-2 text-xs text-gray-500">Mau mulai dari nol? <a href="{{ route('admin.profiling.export', ['kosong' => 1]) }}" class="text-primary-700 font-semibold underline">Unduh template berisi contoh setiap jenis jawaban</a>.</p>
</section>

{{-- Steps --}}
<div class="mt-6 space-y-4">
    @forelse ($steps as $step)
        <section class="bg-white rounded-lg shadow-sm" aria-labelledby="step-{{ $step->id }}" x-data="{ renaming: false }">
            <header class="flex flex-col sm:flex-row sm:items-start gap-2 p-4 border-b border-gray-200">
                <div class="flex-1 min-w-0">
                    <h2 id="step-{{ $step->id }}" class="font-bold text-gray-900"><span class="text-gray-500 font-normal">Langkah {{ $loop->iteration }}:</span> {{ $step->title }}</h2>
                    @if ($step->intro)<p class="text-sm text-gray-600">{{ $step->intro }}</p>@endif
                </div>
                <div class="flex shrink-0 -ml-2 sm:ml-0">
                <form method="POST" action="{{ route('admin.profiling.steps.move', [$step, 'up']) }}">@csrf<button class="{{ $icon }}" @disabled($loop->first) aria-label="Naikkan langkah"><i class="fas fa-chevron-up" aria-hidden="true"></i></button></form>
                <form method="POST" action="{{ route('admin.profiling.steps.move', [$step, 'down']) }}">@csrf<button class="{{ $icon }}" @disabled($loop->last) aria-label="Turunkan langkah"><i class="fas fa-chevron-down" aria-hidden="true"></i></button></form>
                <button type="button" @click="renaming = !renaming" class="{{ $icon }}" aria-label="Ubah judul langkah"><i class="fas fa-pen" aria-hidden="true"></i></button>
                <form method="POST" action="{{ route('admin.profiling.steps.destroy', $step) }}" onsubmit="return confirm(@js('Hapus langkah '.$step->title.' beserta '.$step->questions->count().' pertanyaannya?'))">
                    @csrf @method('DELETE')
                    <button class="{{ $icon }} hover:text-red-600" aria-label="Hapus langkah"><i class="fas fa-trash" aria-hidden="true"></i></button>
                </form>
                </div>
            </header>

            <form x-show="renaming" x-cloak method="POST" action="{{ route('admin.profiling.steps.update', $step) }}" class="p-4 bg-gray-50 border-b border-gray-200 grid md:grid-cols-2 gap-3">
                @csrf @method('PUT')
                <label class="text-sm font-semibold text-gray-800">Judul langkah<input type="text" name="title" value="{{ $step->title }}" required maxlength="150" class="{{ $input }} mt-1 font-normal"></label>
                <label class="text-sm font-semibold text-gray-800">Keterangan <span class="font-normal text-gray-500">(boleh kosong)</span><input type="text" name="intro" value="{{ $step->intro }}" maxlength="300" class="{{ $input }} mt-1 font-normal"></label>
                <div><button class="{{ $btn }} bg-primary-600 text-white hover:bg-primary-700">Simpan langkah</button></div>
            </form>

            <ol class="divide-y divide-gray-100">
                @foreach ($step->questions as $question)
                    @php $number++; $formId = 'question_'.$question->id; @endphp
                    <li x-data="{ editing: @js(old('_form') === $formId) }" @close-form="editing = false">
                        <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-2 p-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs text-gray-500">{{ $number }}. {{ \App\Models\ProfilingQuestion::TYPES[$question->type] ?? $question->type }}@if ($question->optional) · boleh kosong @endif · kode {{ $question->code }}</p>
                                <p class="text-gray-900">{{ $question->text }}</p>
                                @if ($question->options)<p class="mt-1 text-sm text-gray-600">{{ implode(' · ', $question->options) }}@if ($question->max) <span class="text-gray-500">(maks. {{ $question->max }})</span>@endif</p>@endif
                                @if ($question->type === 'matrix')<p class="mt-1 text-sm text-gray-600">{{ count($question->rows ?? []) }} baris · kolom: {{ implode(' · ', $question->columns()) }}</p>@endif
                            </div>
                            <div class="flex shrink-0 -ml-2 sm:ml-0">
                            <form method="POST" action="{{ route('admin.profiling.questions.move', [$question, 'up']) }}">@csrf<button class="{{ $icon }}" @disabled($loop->first) aria-label="Naikkan pertanyaan"><i class="fas fa-chevron-up" aria-hidden="true"></i></button></form>
                            <form method="POST" action="{{ route('admin.profiling.questions.move', [$question, 'down']) }}">@csrf<button class="{{ $icon }}" @disabled($loop->last) aria-label="Turunkan pertanyaan"><i class="fas fa-chevron-down" aria-hidden="true"></i></button></form>
                            <button type="button" @click="editing = !editing" class="{{ $icon }}" aria-label="Ubah pertanyaan"><i class="fas fa-pen" aria-hidden="true"></i></button>
                            <form method="POST" action="{{ route('admin.profiling.questions.destroy', $question) }}" onsubmit="return confirm('Hapus pertanyaan ini?')">
                                @csrf @method('DELETE')
                                <button class="{{ $icon }} hover:text-red-600" aria-label="Hapus pertanyaan"><i class="fas fa-trash" aria-hidden="true"></i></button>
                            </form>
                            </div>
                        </div>
                        <div x-show="editing" x-cloak class="px-4 pb-4 bg-gray-50 pt-3">
                            @include('admin.profiling._question-form', ['action' => route('admin.profiling.questions.update', $question), 'method' => 'PUT', 'question' => $question, 'formId' => $formId])
                        </div>
                    </li>
                @endforeach
            </ol>

            @php $formId = 'new_'.$step->id; @endphp
            <div class="p-4 border-t border-gray-100" x-data="{ adding: @js(old('_form') === $formId) }" @close-form="adding = false">
                <button type="button" x-show="!adding" @click="adding = true" class="{{ $btn }} border border-primary-300 bg-primary-50 text-primary-700 hover:bg-primary-100"><i class="fas fa-plus mr-2" aria-hidden="true"></i> Tambah pertanyaan</button>
                <div x-show="adding" x-cloak>
                    @include('admin.profiling._question-form', ['action' => route('admin.profiling.questions.store', $step), 'method' => 'POST', 'question' => null, 'formId' => $formId])
                </div>
            </div>
        </section>
    @empty
        <p class="p-8 text-center text-gray-500 bg-white rounded-lg border-2 border-dashed border-gray-200">Form masih kosong. Tambah langkah di bawah, atau unggah file Excel di atas.</p>
    @endforelse
</div>

<form method="POST" action="{{ route('admin.profiling.steps.store') }}" class="mt-6 p-4 bg-white rounded-lg shadow-sm grid md:grid-cols-[1fr_1fr_auto] gap-3 items-end">
    @csrf
    <label class="text-sm font-semibold text-gray-800">Judul langkah baru<input type="text" name="title" required maxlength="150" placeholder="Contoh: Pengembangan diri" class="{{ $input }} mt-1 font-normal"></label>
    <label class="text-sm font-semibold text-gray-800">Keterangan <span class="font-normal text-gray-500">(boleh kosong)</span><input type="text" name="intro" maxlength="300" class="{{ $input }} mt-1 font-normal"></label>
    <button class="{{ $btn }} bg-primary-600 text-white hover:bg-primary-700"><i class="fas fa-plus mr-2" aria-hidden="true"></i> Tambah langkah</button>
</form>
@endsection
