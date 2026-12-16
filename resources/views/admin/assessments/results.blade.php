@extends('layouts.admin')

@section('title', 'Hasil & Peringkat — '.$assessment->title)

{{-- Expects $assessment (with dimensions) and $rows from AssessmentResults::for(). --}}
@section('content')
@php
    $input = 'w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent';
    $dimensions = $assessment->dimensions;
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

{{-- ===================== Kompetensi & bobot ===================== --}}
<section class="bg-white rounded-lg shadow-sm p-5 mb-6" aria-labelledby="dimensions-title">
    <h2 id="dimensions-title" class="text-lg font-bold text-gray-900">Kompetensi dan bobot nilai</h2>
    <p class="mt-1 text-sm text-gray-600 max-w-3xl">
        Setiap soal diberi satu kompetensi (diatur di form soal atau kolom Dimensi saat impor). Bobot menentukan seberapa besar kompetensi itu
        dihitung di nilai akhir. Isi semua bobot sampai totalnya 100%, atau biarkan semuanya 0 supaya nilai akhir memakai rata-rata semua soal.
    </p>

    <details class="mt-3 rounded-lg border border-gray-200 bg-gray-50 text-sm text-gray-700">
        <summary class="cursor-pointer select-none px-4 py-2.5 font-semibold text-gray-800">Cara nilai dihitung (contoh angka)</summary>
        <div class="px-4 pb-4 space-y-2 max-w-3xl">
            <p><b>1. Nilai tiap soal, 0 sampai 1.</b> Single Choice benar = 1, salah = 0. Multiple Choice pilih 3: setiap pilihan benar +⅓, setiap pilihan salah −⅓, paling rendah 0.
                Skala: skor terendah = 0, skor tertinggi = 1 (skor 0/2/4, memilih 2 = 0,5). Essay: dinilai AI lalu dicek admin.</p>
            <p><b>2. Nilai kompetensi = rata-rata soalnya × 100.</b> D08 punya 10 soal, totalnya 7 → D08 = 70.</p>
            <p><b>3. Nilai akhir = rata-rata kompetensi yang ditimbang bobotnya.</b> D07 = 80 dengan bobot 30%, D08 = 70 dengan bobot 70% → (80 × 30 + 70 × 70) ÷ 100 = <b>73</b>.</p>
            <p>Kompetensi berbobot 0% tetap tampil di laporan, tapi tidak ikut nilai akhir. Bobot resmi Annual Human Assessment ditetapkan di DOC 03.</p>
        </div>
    </details>

    @if ($dimensions->isEmpty())
        <form method="POST" action="{{ route('admin.assessments.dimensions.framework', $assessment) }}" class="mt-4 p-4 rounded-lg bg-indigo-50 border border-indigo-100 flex flex-col md:flex-row md:items-center gap-3 justify-between">
            @csrf
            <p class="text-sm text-indigo-900 max-w-2xl">
                <strong>Belum ada kompetensi.</strong> Pasang 12 kompetensi Human Framework (Good, Smart, Responsible, Growing Human) sekaligus.
                Impor soal yang memakai kode D01 sampai D12 juga memasangnya otomatis.
            </p>
            <button type="submit" class="shrink-0 px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700"><i class="fas fa-layer-group mr-1" aria-hidden="true"></i> Pasang Human Framework</button>
        </form>
    @else
        @php $initial = $dimensions->mapWithKeys(fn ($d) => [$d->id => (int) $d->weight]); @endphp
        <form method="POST" action="{{ route('admin.assessments.weights', $assessment) }}" class="mt-4"
            x-data="{ w: @js($initial), get total() { return Object.values(this.w).reduce((a, b) => a + (parseInt(b) || 0), 0) },
                      get ok() { return this.total === 100 || this.total === 0 },
                      even() { const ids = Object.keys(this.w), base = Math.floor(100 / ids.length); ids.forEach((id, i) => this.w[id] = base + (i < 100 - base * ids.length ? 1 : 0)) },
                      clear() { Object.keys(this.w).forEach(id => this.w[id] = 0) } }">
            @csrf @method('PUT')
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wide border-b border-gray-200">
                            <th scope="col" class="py-2 pr-3">Kompetensi</th>
                            <th scope="col" class="py-2 px-3 text-right">Jumlah soal</th>
                            <th scope="col" class="py-2 pl-3 w-36">Bobot (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dimensions as $dimension)
                            <tr class="border-b border-gray-100 align-top">
                                <td class="py-2 pr-3">
                                    <label for="weight-{{ $dimension->id }}" class="font-medium text-gray-900">{{ $dimension->name }}</label>
                                    @if ($dimension->pillar)<span class="block text-xs text-indigo-700">{{ $dimension->pillar }}</span>@endif
                                </td>
                                <td class="py-2 px-3 text-right tabular-nums {{ ($questionCounts[$dimension->id] ?? 0) ? 'text-gray-700' : 'text-amber-700' }}">
                                    {{ $questionCounts[$dimension->id] ?? 0 }}@unless ($questionCounts[$dimension->id] ?? 0)<span class="block text-xs">belum ada soal</span>@endunless
                                </td>
                                <td class="py-2 pl-3">
                                    <input type="number" id="weight-{{ $dimension->id }}" name="weights[{{ $dimension->id }}]" x-model.number="w[{{ $dimension->id }}]"
                                        min="0" max="100" inputmode="numeric" required class="{{ $input }} text-right tabular-nums">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="pt-3 pr-3 text-right font-semibold text-gray-800">Total</td>
                            <td class="pt-3 pl-3"><span class="block px-3 py-2 rounded-lg text-right font-bold tabular-nums" :class="ok ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-800'" x-text="total + '%'" aria-live="polite"></span></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="mt-2 text-sm" :class="ok ? 'text-gray-600' : 'text-amber-800'"
                x-text="total === 100 ? 'Pas 100%. Siap disimpan.' : (total === 0 ? 'Semua 0%: nilai akhir memakai rata-rata semua soal.' : (total < 100 ? 'Kurang ' + (100 - total) + '% lagi supaya pas 100%.' : 'Lebih ' + (total - 100) + '%. Kurangi supaya pas 100%.'))"></p>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="submit" :disabled="!ok" class="px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed">Simpan bobot</button>
                <button type="button" @click="even()" class="px-4 py-2 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50">Bagi rata</button>
                <button type="button" @click="clear()" class="px-4 py-2 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50">Kosongkan semua</button>
            </div>
        </form>

        <details class="mt-6 rounded-lg border border-gray-200">
            <summary class="cursor-pointer select-none px-4 py-2.5 text-sm font-semibold text-gray-800">Ubah nama, tambah, atau hapus kompetensi</summary>
            <div class="px-4 pb-4">
                @foreach ($dimensions as $dimension)
                    <div class="grid grid-cols-2 md:grid-cols-12 gap-2 items-end py-2 border-b border-gray-100">
                        <form id="dimension-{{ $dimension->id }}" method="POST" action="{{ route('admin.assessments.dimensions.update', $dimension) }}" class="contents">
                            @csrf @method('PUT')
                            @include('admin.assessments._dimension-fields', ['dimension' => $dimension, 'withWeight' => false])
                        </form>
                        <div class="col-span-2 md:col-span-4 flex gap-4 text-sm font-medium md:pb-2">
                            <button type="submit" form="dimension-{{ $dimension->id }}" class="text-primary-600 hover:text-primary-800">Simpan</button>
                            <form method="POST" action="{{ route('admin.assessments.dimensions.destroy', $dimension) }}" onsubmit="return confirm(@js('Hapus kompetensi '.$dimension->name.'? Soalnya tetap ada.'));">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                            </form>
                        </div>
                        @if ($dimension->pillar)
                            @php $indicators = collect(\App\Models\AssessmentDimension::HUMAN_FRAMEWORK[$dimension->pillar] ?? [])->first(fn ($i, $name) => str_starts_with($name, substr($dimension->name, 0, 3))); @endphp
                            @if ($indicators)<p class="col-span-2 md:col-span-12 text-xs text-gray-500">Indikator: {{ $indicators }}</p>@endif
                        @endif
                    </div>
                @endforeach

                <form method="POST" action="{{ route('admin.assessments.dimensions.store', $assessment) }}" class="mt-4 grid grid-cols-2 md:grid-cols-12 gap-2 items-end">
                    @csrf
                    <p class="col-span-2 md:col-span-12 text-sm font-semibold text-gray-800">Tambah kompetensi</p>
                    @include('admin.assessments._dimension-fields', ['dimension' => null, 'withWeight' => false])
                    <button type="submit" class="col-span-2 md:col-span-2 px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700"><i class="fas fa-plus mr-1" aria-hidden="true"></i> Tambah</button>
                </form>
            </div>
        </details>
    @endif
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
