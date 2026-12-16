@extends('layouts.admin')

@section('title', 'Hasil & Peringkat — '.$assessment->title)

{{-- Expects $assessment (with dimensions) and $rows from AssessmentResults::for(). --}}
@section('content')
@php
    $input = 'w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent';
    $dimensions = $assessment->dimensions;
    $totalWeight = $dimensions->sum('weight');
@endphp

<a href="{{ route('admin.assessments.index') }}" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700">
    <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Kembali ke Kelola Assessment
</a>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mt-2 mb-6">
    <h1 class="text-2xl font-bold text-gray-900">{{ $assessment->title }}</h1>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.curriculum.show', $assessment) }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50"><i class="fas fa-list-ol mr-2" aria-hidden="true"></i> Bagian &amp; soal</a>
        <a href="{{ route('admin.assessments.results.export', $assessment) }}" class="inline-flex items-center px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700"><i class="fas fa-file-csv mr-2" aria-hidden="true"></i> Unduh CSV</a>
    </div>
</div>

@if (session('success'))
    <div role="status" class="bg-green-50 border border-green-200 text-sm text-green-700 px-4 py-3 rounded-lg mb-6">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div role="alert" class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif

{{-- ===================== Kompetensi ===================== --}}
<section class="bg-white rounded-lg shadow-sm p-5 mb-6" aria-labelledby="dimensions-title">
    <h2 id="dimensions-title" class="text-lg font-bold text-gray-900">Kompetensi yang dinilai</h2>
    <p class="mt-1 text-sm text-gray-600 max-w-3xl">
        Kompetensi adalah hal yang ingin diukur, misalnya <em>Problem solving</em>, <em>Tahan tekanan</em>, atau <em>Sosial</em> dengan ujung
        <em>Introvert</em> (skor rendah) dan <em>Ekstrovert</em> (skor tinggi). Setelah dibuat, pilih kompetensinya di setiap soal.
        Bobot menentukan seberapa besar kompetensi itu dihitung di nilai akhir; jumlahkan sampai 100%.
    </p>

    @php $hasFramework = $dimensions->filter(fn ($d) => $d->pillar)->count() >= 12; @endphp
    @unless ($hasFramework)
        <form method="POST" action="{{ route('admin.assessments.dimensions.framework', $assessment) }}" class="mt-4 p-4 rounded-lg bg-indigo-50 border border-indigo-100 flex flex-col md:flex-row md:items-center gap-3 justify-between">
            @csrf
            <p class="text-sm text-indigo-900 max-w-2xl">
                <strong>Annual Human Assessment V1.5?</strong> Pasang 12 dimensi Human Framework (Good, Smart, Responsible, Growing Human) sekaligus.
                Bobotnya dimulai dari 0 karena blueprint menetapkan bobot di DOC 03; isi sendiri setelah DOC 03 disetujui.
            </p>
            <button type="submit" class="shrink-0 px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700"><i class="fas fa-layer-group mr-1" aria-hidden="true"></i> Pasang Human Framework</button>
        </form>
    @endunless

    @if ($dimensions->isNotEmpty())
        <div class="mt-4 hidden md:grid grid-cols-12 gap-2 text-xs font-semibold text-gray-500 uppercase tracking-wide" aria-hidden="true">
            <span class="col-span-4">Nama</span><span class="col-span-2">Bobot (%)</span><span class="col-span-2">Skor rendah berarti</span><span class="col-span-2">Skor tinggi berarti</span>
        </div>
    @endif
    <div class="mt-2 space-y-4 md:space-y-2">
        @foreach ($dimensions as $dimension)
            <div class="grid grid-cols-2 md:grid-cols-12 gap-2 items-end">
                <form id="dimension-{{ $dimension->id }}" method="POST" action="{{ route('admin.assessments.dimensions.update', $dimension) }}" class="contents">
                    @csrf @method('PUT')
                    @include('admin.assessments._dimension-fields', ['dimension' => $dimension])
                </form>
                <div class="col-span-2 md:col-span-2 flex gap-4 text-sm font-medium md:pb-2">
                    <button type="submit" form="dimension-{{ $dimension->id }}" class="text-primary-600 hover:text-primary-800">Simpan</button>
                    <form method="POST" action="{{ route('admin.assessments.dimensions.destroy', $dimension) }}" onsubmit="return confirm(@js('Hapus kompetensi '.$dimension->name.'? Soalnya tetap ada.'));">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                    </form>
                </div>
                @if ($dimension->pillar)
                    @php $indicators = collect(\App\Models\AssessmentDimension::HUMAN_FRAMEWORK[$dimension->pillar] ?? [])->first(fn ($i, $name) => str_starts_with($name, substr($dimension->name, 0, 3))); @endphp
                    <p class="col-span-2 md:col-span-12 -mt-1 text-xs text-gray-500"><span class="font-semibold text-indigo-700">{{ $dimension->pillar }}</span>@if ($indicators) · Indikator: {{ $indicators }}@endif</p>
                @endif
            </div>
        @endforeach
    </div>

    @if ($dimensions->isNotEmpty() && $totalWeight !== 100)
        <p class="mt-3 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
            Jumlah bobot sekarang {{ $totalWeight }}%. {{ $totalWeight ? 'Nilai akhir tetap dihitung sebanding, tapi sebaiknya dibuat pas 100%.' : 'Semua bobot 0, jadi nilai akhir memakai rata-rata semua soal.' }}
        </p>
    @endif

    <form method="POST" action="{{ route('admin.assessments.dimensions.store', $assessment) }}" class="mt-4 pt-4 border-t border-dashed border-gray-200 grid grid-cols-2 md:grid-cols-12 gap-2 items-end">
        @csrf
        <p class="col-span-2 md:col-span-12 text-sm font-semibold text-gray-800">Tambah kompetensi</p>
        @include('admin.assessments._dimension-fields', ['dimension' => null])
        <button type="submit" class="col-span-2 md:col-span-2 px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700"><i class="fas fa-plus mr-1" aria-hidden="true"></i> Tambah</button>
    </form>
</section>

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
