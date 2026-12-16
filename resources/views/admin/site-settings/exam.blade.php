@extends('layouts.admin')

@section('title', 'Pengaturan Ujian')

{{-- Expects $rules: QuizAttempt::RULES with the values in use now. --}}
@section('content')
@php
    $input = 'w-28 px-3 py-2 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500';
    $fields = [
        ['choice_seconds', $rules['choice_seconds'], 'detik', 'Waktu per soal pilihan', 'Pilihan ganda, pilih beberapa, dan skala. Berlaku di pre-test, post-test, dan assessment.', 10, 600],
        ['essay_minutes', intdiv($rules['essay_seconds'], 60), 'menit', 'Waktu per soal essay di kelas', 'Essay di pre-test dan post-test kelas biasa.', 1, 30],
        ['assessment_essay_minutes', intdiv($rules['assessment_essay_seconds'], 60), 'menit', 'Waktu per soal essay assessment', 'Essay studi kasus di assessment karyawan dan magang.', 1, 30],
        ['retake_minutes', $rules['retake_minutes'], 'menit', 'Jeda sebelum tes boleh diulang', 'Dihitung dari percobaan terakhir selesai. Isi 0 kalau boleh langsung diulang.', 0, 1440],
        ['max_warnings', $rules['max_warnings'], 'kali', 'Batas peringatan di assessment', 'Berapa kali peserta boleh pindah tab atau keluar layar penuh. Lewat dari ini, bagian itu diulang dari awal.', 0, 10],
    ];
@endphp

<div class="max-w-3xl">
    <p class="text-gray-600">
        Waktu bawaan untuk setiap soal dan aturan pengulangan. Soal yang diberi waktu sendiri di form soal tetap memakai waktunya sendiri.
    </p>

    @if (session('success'))
        <div role="status" class="mt-4 p-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mt-4 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.exam-settings.update') }}" class="mt-6 bg-white rounded-lg shadow-sm divide-y divide-gray-100">
        @csrf @method('PUT')
        @foreach ($fields as [$name, $value, $unit, $label, $hint, $min, $max])
            <div class="p-5 flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex-1">
                    <label for="{{ $name }}" class="font-semibold text-gray-900">{{ $label }}</label>
                    <p id="{{ $name }}-hint" class="text-sm text-gray-500">{{ $hint }}</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <input id="{{ $name }}" type="number" name="{{ $name }}" value="{{ old($name, $value) }}" min="{{ $min }}" max="{{ $max }}" required inputmode="numeric" aria-describedby="{{ $name }}-hint" class="{{ $input }}">
                    <span class="w-12 text-sm text-gray-700">{{ $unit }}</span>
                </div>
            </div>
        @endforeach
        <div class="p-5">
            <p class="text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3">Perubahan langsung berlaku, juga untuk peserta yang sedang mengerjakan. Paling aman diubah saat tidak ada ujian berjalan.</p>
            <button class="mt-4 inline-flex items-center justify-center min-h-[44px] px-5 rounded-lg text-sm font-semibold bg-primary-600 text-white hover:bg-primary-700">Simpan pengaturan</button>
        </div>
    </form>
</div>
@endsection
