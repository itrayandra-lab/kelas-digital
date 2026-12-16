@extends('layouts.admin')

@section('title', 'Hasil & Peringkat — '.$assessment->title)

{{-- Expects $assessment (with dimensions) and $rows from AssessmentResults::for(). --}}
@section('content')
@php
    $dimensions = $assessment->dimensions;
@endphp

@include('admin.assessments._steps', ['active' => 'hasil'])
<div class="mb-4">
    <a href="{{ route('admin.assessments.results.export', $assessment) }}" class="inline-flex items-center min-h-[44px] px-4 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700"><i class="fas fa-file-csv mr-2" aria-hidden="true"></i> Unduh CSV</a>
</div>

@if (session('success'))
    <div role="status" class="bg-green-50 border border-green-200 text-sm text-green-700 px-4 py-3 rounded-lg mb-6">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div role="alert" class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif

{{-- ===================== Peringkat ===================== --}}
<section class="bg-white rounded-lg shadow-sm overflow-hidden" aria-labelledby="ranking-title">
    <div class="p-5 border-b border-gray-200">
        <h2 id="ranking-title" class="text-lg font-bold text-gray-900">Peringkat peserta</h2>
        <p class="mt-1 text-sm text-gray-600">
            {{ $rows->count() }} peserta sudah mengumpulkan minimal satu bagian. Nilai per kompetensi adalah persentase poin yang didapat di soal-soal kompetensi itu.
            @if ($dimensions->where('weight', '>', 0)->isEmpty()) Nilai akhir adalah rata-rata semua soal, karena belum ada kompetensi berbobot. @endif
        </p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">
                <tr>
                    <th scope="col" class="px-4 py-3">#</th>
                    <th scope="col" class="px-4 py-3">Peserta</th>
                    <th scope="col" class="px-4 py-3">Bagian</th>
                    @foreach ($dimensions as $dimension)
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">{{ $dimension->name }}@if ($dimension->weight) <span class="font-normal normal-case">({{ $dimension->weight }}%)</span>@endif</th>
                    @endforeach
                    <th scope="col" class="px-4 py-3 whitespace-nowrap">Nilai akhir</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($rows as $row)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-gray-900 tabular-nums">{{ $row['rank'] }}</td>
                        <td class="px-4 py-3 min-w-[220px]">
                            <div class="font-medium text-gray-900">{{ $row['user']->name }}</div>
                            <div class="text-xs text-gray-500 break-all">{{ $row['user']->email }}{{ $row['user']->phone ? ' · '.$row['user']->phone : '' }}</div>
                            <div class="mt-1 flex flex-wrap gap-1 text-xs">
                                @if ($row['user']->internship_position)<span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-700">{{ $row['user']->company_code }} · {{ ucfirst(str_replace('_', ' ', $row['user']->internship_position)) }}</span>@endif
                                @if ($row['duplicate'])<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800" title="Ada akun lain dengan nama atau nomor HP yang sama">Kemungkinan akun ganda</span>@endif
                                @if ($row['unmarked'])<span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700">{{ $row['unmarked'] }} essay belum dinilai</span>@endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-gray-700 tabular-nums">{{ $row['parts'] }}</td>
                        @foreach ($dimensions as $dimension)
                            @php $score = $row['scores'][$dimension->id]; @endphp
                            <td class="px-4 py-3 text-gray-700 tabular-nums whitespace-nowrap">
                                {{ $score === null ? '–' : $score.'%' }}
                                @if ($score !== null && $leaning = $dimension->leaning($score))<div class="text-xs text-gray-500">{{ $leaning }}</div>@endif
                            </td>
                        @endforeach
                        <td class="px-4 py-3 font-bold text-gray-900 tabular-nums">{{ $row['final'] ?? '–' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ 4 + $dimensions->count() }}" class="px-4 py-8 text-center text-gray-500">Belum ada peserta yang mengumpulkan jawaban.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
