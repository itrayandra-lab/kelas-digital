@extends('layouts.admin')

@section('title', $assessment ? 'Edit Assessment' : 'Tambah Assessment')

{{-- Expects $assessment (or null). Parts and questions are added on the curriculum page after saving. --}}
@section('content')
@php
    $input = 'w-full block px-4 py-3 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent';
    $label = 'block text-sm font-semibold text-gray-800 mb-2';
@endphp

<a href="{{ route('admin.assessments.index') }}" class="inline-flex items-center mb-4 text-sm font-medium text-gray-500 hover:text-gray-700">
    <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Kembali ke Kelola Assessment
</a>

@if ($errors->any())
    <div role="alert" tabindex="-1" x-data x-init="$el.focus()" class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 focus:outline-none">
        <p class="font-semibold">Ada {{ $errors->count() }} isian yang perlu dibenahi:</p>
        <ul class="mt-1 list-disc pl-5 text-sm">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ $assessment ? route('admin.assessments.update', $assessment) : route('admin.assessments.store') }}"
    class="bg-white rounded-lg shadow-sm p-6 md:p-8 space-y-6 max-w-3xl">
    @csrf
    @if ($assessment) @method('PUT') @endif

    <p class="text-sm text-gray-600">Kolom bertanda <span class="text-red-600 font-bold">*</span> wajib diisi.{{ $assessment ? '' : ' Setelah disimpan, kamu langsung diarahkan ke halaman untuk menambah bagian dan soal.' }}</p>

    <div>
        <label for="title" class="{{ $label }}">Nama assessment <span class="text-red-600">*</span></label>
        <input type="text" name="title" id="title" value="{{ old('title', $assessment?->title) }}" required maxlength="255" placeholder="Contoh: Assessment Magang Batch 2" class="{{ $input }}">
    </div>

    <div>
        <label for="description" class="{{ $label }}">Penjelasan untuk peserta <span class="text-red-600">*</span></label>
        <textarea name="description" id="description" rows="4" required maxlength="5000" class="{{ $input }}"
            placeholder="Untuk siapa assessment ini, apa yang dinilai, dan berapa lama kira-kira.">{{ old('description', $assessment?->description) }}</textarea>
        <p class="mt-1 text-xs text-gray-500">Tampil di halaman assessment sebelum peserta mulai.</p>
    </div>

    <fieldset>
        <legend class="{{ $label }}">Jadwal <span class="font-normal text-gray-500">(boleh dikosongkan)</span></legend>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="assessment_start_datetime" class="block text-sm text-gray-700 mb-1">Dibuka</label>
                <input type="datetime-local" name="assessment_start_datetime" id="assessment_start_datetime" class="{{ $input }}"
                    value="{{ old('assessment_start_datetime', $assessment?->assessment_start_datetime?->format('Y-m-d\TH:i')) }}">
            </div>
            <div>
                <label for="assessment_end_datetime" class="block text-sm text-gray-700 mb-1">Ditutup</label>
                <input type="datetime-local" name="assessment_end_datetime" id="assessment_end_datetime" class="{{ $input }}"
                    value="{{ old('assessment_end_datetime', $assessment?->assessment_end_datetime?->format('Y-m-d\TH:i')) }}">
            </div>
        </div>
        <p class="mt-1 text-xs text-gray-500">Di luar jam ini peserta tidak bisa memulai bagian mana pun. Kosongkan kalau boleh dikerjakan kapan saja.</p>
    </fieldset>

    <div>
        <label for="access_code" class="{{ $label }}">Kode akses <span class="font-normal text-gray-500">(boleh dikosongkan)</span></label>
        <input type="text" name="access_code" id="access_code" maxlength="32" autocomplete="off" spellcheck="false" class="{{ $input }} uppercase sm:max-w-xs"
            placeholder="Misalnya MAGANG-2026" value="{{ old('access_code', $assessment?->access_code) }}">
        @error('access_code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-gray-500">Kalau diisi, hanya orang yang memasukkan kode ini (atau membuka tautan undangan) yang bisa ikut. Kosongkan kalau siapa pun yang punya tautan boleh ikut. Peserta yang sudah terdaftar tidak terpengaruh.</p>
    </div>

    <div class="flex flex-wrap gap-3">
        <button type="submit" class="px-6 py-3 bg-primary-600 text-white font-semibold rounded-lg shadow-sm hover:bg-primary-700">{{ $assessment ? 'Simpan perubahan' : 'Simpan & tambah soal' }}</button>
        <a href="{{ route('admin.assessments.index') }}" class="px-6 py-3 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200">Batal</a>
    </div>
</form>
@endsection
