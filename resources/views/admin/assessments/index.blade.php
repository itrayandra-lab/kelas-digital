@extends('layouts.admin')

@section('title', 'Kelola Assessment')

@section('content')

<div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
    <p class="text-sm text-gray-600 max-w-2xl">
        Assessment adalah ujian yang bukan kelas, misalnya tes MagangHub. Isinya bagian-bagian soal tanpa materi dan tanpa pre-test, tidak tampil di katalog,
        dan pesertanya membuka lewat link. Hasilnya dihitung per kompetensi lalu diurutkan jadi peringkat.
    </p>
    <a href="{{ route('admin.assessments.create') }}" class="inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white font-semibold text-sm rounded-lg shadow-sm hover:bg-primary-700 transition-colors shrink-0">
        <i class="fas fa-plus mr-2" aria-hidden="true"></i> Tambah Assessment
    </a>
</div>

@if (session('error'))
    <div role="alert" class="bg-amber-50 border border-amber-200 text-sm text-amber-800 px-4 py-3 rounded-lg mb-6">{{ session('error') }}</div>
@endif
@if (session('success'))
    <div role="status" class="bg-green-50 border border-green-200 text-sm text-green-700 px-4 py-3 rounded-lg mb-6">{{ session('success') }}</div>
@endif

<div class="space-y-4">
    @forelse ($assessments as $assessment)
        @php
            $start = $assessment->assessment_start_datetime;
            $end = $assessment->assessment_end_datetime;
            [$state, $tone] = match (true) {
                $start && now()->lt($start) => ['Belum dibuka', 'bg-gray-100 text-gray-700'],
                $end && now()->gt($end) => ['Sudah ditutup', 'bg-amber-50 text-amber-800'],
                default => ['Sedang dibuka', 'bg-green-50 text-green-700'],
            };
        @endphp
        <section class="bg-white rounded-lg shadow-sm p-5" aria-labelledby="assessment-{{ $assessment->id }}">
            <div class="flex flex-col md:flex-row md:items-start gap-4">
                <div class="flex-1 min-w-0">
                    <h2 id="assessment-{{ $assessment->id }}" class="text-lg font-bold text-gray-900">{{ $assessment->title }}</h2>
                    <div class="mt-1 flex flex-wrap gap-2 text-xs">
                        <span class="px-2 py-0.5 rounded-full {{ $tone }}">{{ $state }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700">{{ $assessment->sections_count }} bagian · {{ $assessment->questions_count }} soal</span>
                        <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700">{{ $assessment->enrollments_count }} peserta terdaftar</span>
                    </div>
                    <p class="mt-2 text-sm text-gray-600">
                        @if ($start || $end)
                            Dibuka {{ $start?->locale('id')->translatedFormat('d M Y, H:i') ?? 'kapan saja' }} · ditutup {{ $end?->locale('id')->translatedFormat('d M Y, H:i') ?? 'tidak ada batas' }}
                        @else
                            Tanpa jadwal: bisa dikerjakan kapan saja.
                        @endif
                    </p>
                    @php $invite = route('assessment.join', ['kode' => $assessment->access_code]); @endphp
                    <div class="mt-2 p-3 rounded-lg bg-gray-50 border border-gray-200 text-sm text-gray-600 space-y-1" x-data="{ copied: false }">
                        <p>Kode akses: <strong class="font-mono text-base text-gray-900 tracking-wider">{{ $assessment->access_code }}</strong></p>
                        <p class="break-all">Tautan undangan (kode terisi otomatis):
                            <a href="{{ $invite }}" target="_blank" class="text-primary-600 hover:underline">{{ $invite }}</a>
                            <button type="button" class="ml-1 text-primary-700 font-semibold hover:underline" @click="navigator.clipboard.writeText(@js($invite)); copied = true; setTimeout(() => copied = false, 2000)">
                                <span x-show="!copied">Salin</span><span x-show="copied" x-cloak>Tersalin</span>
                            </button>
                        </p>
                        <p class="text-xs text-gray-500">Peserta bisa juga membuka {{ route('assessment.join') }} lalu mengetik kodenya.@if($assessment->for_employees) Karyawan tidak perlu kode: cukup masuk lewat {{ route('employee.sso') }}.@endif</p>
                    </div>
                </div>
                <div class="flex flex-wrap md:flex-col items-start gap-x-4 gap-y-2 text-sm font-medium shrink-0">
                    <a href="{{ route('admin.curriculum.show', $assessment) }}" class="text-primary-600 hover:text-primary-800"><i class="fas fa-list-ol mr-1" aria-hidden="true"></i> Bagian &amp; soal</a>
                    <a href="{{ route('admin.assessments.results', $assessment) }}" class="text-primary-600 hover:text-primary-800"><i class="fas fa-ranking-star mr-1" aria-hidden="true"></i> Hasil &amp; peringkat</a>
                    <a href="{{ route('admin.assessments.live', $assessment) }}" class="text-primary-600 hover:text-primary-800"><i class="fas fa-tower-broadcast mr-1" aria-hidden="true"></i> Pantau langsung</a>
                    <a href="{{ route('admin.assessments.answers', $assessment) }}" class="text-primary-600 hover:text-primary-800"><i class="fas fa-file-lines mr-1" aria-hidden="true"></i> Jawaban peserta</a>
                    <a href="{{ route('admin.assessments.edit', $assessment) }}" class="text-gray-600 hover:text-gray-900"><i class="fas fa-pen mr-1" aria-hidden="true"></i> Edit</a>
                    <form action="{{ route('admin.assessments.destroy', $assessment) }}" method="POST" onsubmit="return confirm('Hapus {{ e($assessment->title) }}?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-600 hover:text-red-800"><i class="fas fa-trash mr-1" aria-hidden="true"></i> Hapus</button>
                    </form>
                </div>
            </div>
        </section>
    @empty
        <div class="p-8 text-center text-gray-500 bg-white rounded-lg border-2 border-dashed border-gray-200">
            Belum ada assessment. Klik <strong>Tambah Assessment</strong> untuk membuat yang pertama.
        </div>
    @endforelse
</div>
@endsection
