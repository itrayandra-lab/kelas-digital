@extends('layouts.admin')

@section('title', 'Jawaban Peserta — '.$assessment->title)

{{-- Expects $assessment (with sections), $people (paginated users with employee), $cells [user id => [section id => [state, label]|null]]. --}}
@section('content')
@php $input = 'px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500'; @endphp

<a href="{{ route('admin.assessments.index') }}" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700">
    <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Kembali ke Kelola Assessment
</a>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mt-2 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Jawaban peserta</h1>
        <p class="mt-1 text-gray-600">{{ $assessment->title }}. Klik nama untuk membaca semua jawabannya, termasuk form profil.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.assessments.live', $assessment) }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50"><i class="fas fa-tower-broadcast mr-2" aria-hidden="true"></i> Pantau langsung</a>
        <a href="{{ route('admin.assessments.results', $assessment) }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50"><i class="fas fa-ranking-star mr-2" aria-hidden="true"></i> Peringkat</a>
    </div>
</div>

<section class="bg-white rounded-lg shadow-sm overflow-hidden">
    <form method="GET" class="p-4 border-b border-gray-200 flex flex-col md:flex-row gap-3" role="search">
        <label for="q" class="sr-only">Cari nama</label>
        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama" class="{{ $input }} md:w-64">
        @if ($companies->isNotEmpty())
            <label for="company" class="sr-only">Perusahaan</label>
            <select id="company" name="company" class="{{ $input }}">
                <option value="">Semua perusahaan</option>
                @foreach ($companies as $company)<option value="{{ $company }}" @selected(($filters['company'] ?? '') === $company)>{{ $company }}</option>@endforeach
            </select>
            <label for="division" class="sr-only">Divisi</label>
            <select id="division" name="division" class="{{ $input }}">
                <option value="">Semua divisi</option>
                @foreach ($divisions as $division)<option value="{{ $division }}" @selected(($filters['division'] ?? '') === $division)>{{ $division }}</option>@endforeach
            </select>
        @endif
        <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm font-semibold rounded-lg">Tampilkan</button>
    </form>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">
                <tr>
                    <th scope="col" class="px-4 py-3">Nama</th>
                    @foreach ($assessment->sections as $section)
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">{{ $section->title }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($people as $person)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 min-w-[240px]">
                            <a href="{{ route('admin.assessments.person', [$assessment, $person]) }}" class="font-semibold text-primary-700 hover:underline text-base">{{ $person->name }}</a>
                            @if ($person->employee)
                                <div class="text-xs text-gray-500">{{ collect([$person->employee->division, $person->employee->company])->filter()->implode(' · ') }}</div>
                            @endif
                        </td>
                        @foreach ($assessment->sections as $section)
                            @php $cell = $cells[$person->id][$section->id] ?? null; @endphp
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if (! $cell)
                                    <span class="text-gray-400">Belum</span>
                                @elseif ($cell[0] === 'going')
                                    <span class="px-2 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold">{{ $cell[1] }}</span>
                                @else
                                    <span class="px-2 py-1 rounded-full bg-green-50 text-green-700 text-xs font-semibold"><i class="fas fa-check mr-1" aria-hidden="true"></i>{{ $cell[1] }}</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ 1 + $assessment->sections->count() }}" class="px-4 py-10 text-center text-gray-500">Belum ada peserta{{ array_filter($filters) ? ' yang cocok dengan pencarian ini' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $people->links() }}</div>
</section>
<p class="mt-3 text-xs text-gray-500">Persentase adalah nilai soal pilihan di bagian itu. Essay dinilai terpisah dan form profil tidak punya nilai.</p>
@endsection
