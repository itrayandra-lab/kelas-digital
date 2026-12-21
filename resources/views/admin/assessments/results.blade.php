@extends('layouts.admin')

@section('title', 'Hasil & Peringkat — '.$assessment->title)

{{-- Expects $assessment, $rows (AssessmentResults::for), $pillars, $multi (analysis participants by email) and $sections (scored parts). --}}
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

{{-- ===================== Pilar ===================== --}}
@if ($pillars->isNotEmpty() && $rows->isNotEmpty())
    <section class="mb-6 bg-white rounded-lg shadow-sm p-5" aria-labelledby="pillar-title">
        <h2 id="pillar-title" class="text-lg font-bold text-gray-900">Rata-rata per pilar</h2>
        <p class="mt-1 text-sm text-gray-600">Nilai pilar = persentase poin dari semua soal di kompetensi pilar itu. Rata-rata dari peserta yang sudah punya nilai di pilar tersebut.</p>
        <dl class="mt-4 grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach ($pillars as $pillar)
                @php $scored = $rows->pluck('pillars')->map(fn ($p) => $p[$pillar])->reject(fn ($v) => $v === null); @endphp
                <div class="p-4 rounded-lg bg-indigo-50 border border-indigo-100">
                    <dt class="text-sm font-semibold text-indigo-900">{{ $pillar }}</dt>
                    <dd class="mt-1 text-2xl font-bold text-gray-900 tabular-nums">{{ $scored->isEmpty() ? '–' : round($scored->avg(), 1).'%' }}</dd>
                    <dd class="text-xs text-gray-600">{{ $scored->count() }} peserta</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif

{{-- ===================== Peringkat dari berbagai aspek ===================== --}}
@php
    $people = $multi->filter(fn ($p) => ! empty($p['rk']['gabungan']));
    $boards = [['gabungan', 'Gabungan', 'Rata-rata peringkat empat pilar (bobot sama) dan konsistensi profil.', null], ['nilai', 'Nilai akhir', 'Rata-rata semua soal bernilai.', fn ($p) => $p['final']]];
    foreach ($pillars as $pl) { $boards[] = ['pilar:'.$pl, $pl, 'Peringkat di pilar '.$pl.'.', fn ($p) => $p['pillars'][$pl] ?? null]; }
    foreach (\App\Support\AssessmentInterpretation::LENSES as $k => $lens) { $boards[] = ['lensa:'.$k, $lens['nama'], $lens['arti'], fn ($p) => $p['lens'][$k] ?? null]; }
    $boards[] = ['terkalibrasi', 'Terkalibrasi terhadap rekan', 'Posisi tiap dimensi dibanding rekan, bukan angka mentah.', fn ($p) => $p['calibrated']];
    $boards[] = ['konsistensi', 'Konsistensi profil', 'Profil merata mengalahkan profil bergelombang.', fn ($p) => $p['consistency']];
@endphp
@if ($people->isNotEmpty())
    <section class="mb-6 bg-white rounded-lg shadow-sm p-5" aria-labelledby="multi-title">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="multi-title" class="text-lg font-bold text-gray-900">Peringkat dari berbagai aspek</h2>
        </div>
        <p class="mt-1 text-sm text-gray-600">5 teratas di tiap perspektif. Satu nilai akhir menyembunyikan banyak hal: orang yang peringkat 1 di satu aspek bisa jauh di bawah di aspek lain. Hanya peserta dengan minimal 3 bagian selesai.</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($boards as [$key, $title, $hint, $score])
                @php $top = $people->filter(fn ($p) => isset($p['rk'][$key]))->sortBy(fn ($p) => $p['rk'][$key])->take(5); @endphp
                <div class="rounded-lg border border-gray-200 p-3">
                    <div class="text-sm font-bold text-gray-900" title="{{ $hint }}">{{ $title }}</div>
                    <div class="text-xs text-gray-500 mb-2">{{ $hint }}</div>
                    <ol class="space-y-1 text-sm">
                        @forelse ($top as $p)
                            <li class="flex justify-between gap-2"><span class="truncate"><b class="tabular-nums text-gray-500">{{ $p['rk'][$key] }}.</b> {{ $p['name'] }}</span><span class="tabular-nums text-gray-700">{{ $score ? round($score($p), 1).'%' : '#'.$p['rk']['nilai'].' nilai' }}</span></li>
                        @empty
                            <li class="text-gray-500">Belum ada data.</li>
                        @endforelse
                    </ol>
                </div>
            @endforeach
        </div>
        @php
            $moved = $people->filter(fn ($p) => ($p['shift'] ?? 0) !== 0)->sortByDesc('shift');
            $up = $moved->take(5);
            $down = $moved->reverse()->filter(fn ($p) => $p['shift'] < 0)->take(5);
        @endphp
        @if ($moved->isNotEmpty())
            <h3 class="mt-5 text-sm font-bold text-gray-900">Peringkat yang paling bergeser</h3>
            <p class="text-xs text-gray-500">Selisih antara peringkat nilai akhir dan peringkat gabungan. Naik: profilnya merata. Turun: nilainya ditopang pilar dengan soal terbanyak.</p>
            <div class="mt-2 grid gap-3 sm:grid-cols-2 text-sm">
                <ul class="space-y-1">@foreach ($up as $p)<li class="flex justify-between gap-2"><span class="truncate">{{ $p['name'] }}</span><span class="tabular-nums text-green-700 font-semibold">#{{ $p['rk']['nilai'] }} → #{{ $p['rk']['gabungan'] }} ▲{{ $p['shift'] }}</span></li>@endforeach</ul>
                <ul class="space-y-1">@foreach ($down as $p)<li class="flex justify-between gap-2"><span class="truncate">{{ $p['name'] }}</span><span class="tabular-nums text-red-700 font-semibold">#{{ $p['rk']['nilai'] }} → #{{ $p['rk']['gabungan'] }} ▼{{ abs($p['shift']) }}</span></li>@endforeach</ul>
            </div>
        @endif
    </section>
@endif

{{-- ===================== Peringkat ===================== --}}
<section class="bg-white rounded-lg shadow-sm overflow-hidden" aria-labelledby="ranking-title">
    <div class="p-5 border-b border-gray-200">
        <h2 id="ranking-title" class="text-lg font-bold text-gray-900">Peringkat peserta</h2>
        <p class="mt-1 text-sm text-gray-600">
            {{ $rows->count() }} peserta sudah mengumpulkan minimal satu bagian. Nilai per kompetensi adalah persentase poin yang didapat di soal-soal kompetensi itu.
            @if ($dimensions->where('weight', '>', 0)->isEmpty()) Nilai akhir adalah rata-rata semua soal, karena belum ada kompetensi berbobot. @endif
        </p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <label for="rank-by" class="text-sm font-semibold text-gray-700">Urutkan peringkat menurut</label>
            <select id="rank-by" class="min-h-[40px] rounded-lg border border-gray-300 text-sm px-3">
                <option value="gabungan">Gabungan (4 pilar + konsistensi)</option>
                <option value="nilai">Nilai akhir (rata-rata semua soal)</option>
                @foreach ($pillars as $pillar)<option value="pilar:{{ $pillar }}">Pilar {{ $pillar }}</option>@endforeach
                @foreach (\App\Support\AssessmentInterpretation::LENSES as $k => $lens)<option value="lensa:{{ $k }}">Lensa: {{ $lens['nama'] }}</option>@endforeach
                <option value="terkalibrasi">Terkalibrasi terhadap rekan</option>
                <option value="konsistensi">Konsistensi profil</option>
            </select>
        </div>
        <p class="mt-2 text-sm text-gray-600">
            <strong>Peringkat gabungan</strong> melihat peserta dari beberapa sisi sekaligus: rata-rata peringkat empat pilar (bobot sama) dan konsistensi profil, bukan satu nilai akhir. Panah menunjukkan naik atau turun dibanding peringkat nilai akhir. Hanya untuk peserta yang menyelesaikan minimal 3 bagian.
        </p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">
                <tr>
                    <th scope="col" class="px-4 py-3">#</th>
                    <th scope="col" class="px-4 py-3">Peserta</th>
                    <th scope="col" class="px-4 py-3">Bagian</th>
                    <th scope="col" class="px-4 py-3 whitespace-nowrap bg-emerald-50 text-emerald-800" title="Rata-rata peringkat empat pilar (bobot sama) dan konsistensi profil">Peringkat gabungan</th>
                    @foreach ($sections as $section)
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">{{ $section->title }}</th>
                    @endforeach
                    @foreach ($pillars as $pillar)
                        <th scope="col" class="px-4 py-3 whitespace-nowrap bg-indigo-50 text-indigo-800">Pilar {{ $pillar }}</th>
                    @endforeach
                    @foreach ($dimensions as $dimension)
                        <th scope="col" class="px-4 py-3 whitespace-nowrap">{{ $dimension->name }}@if ($dimension->weight) <span class="font-normal normal-case">({{ $dimension->weight }}%)</span>@endif</th>
                    @endforeach
                    <th scope="col" class="px-4 py-3 whitespace-nowrap">Nilai akhir</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($rows as $row)
                    @php $m = $multi[$row['user']->email] ?? []; @endphp
                    <tr data-rk='@json($m['rk'] ?? [])'>
                        <td class="px-4 py-3 font-semibold text-gray-900 tabular-nums" data-rank>{{ $row['rank'] }}</td>
                        <td class="px-4 py-3 min-w-[220px]">
                            <div class="font-medium text-gray-900">{{ $row['user']->name }}</div>
                            <div class="text-xs text-gray-500 break-all">{{ $row['user']->email }}{{ $row['user']->phone ? ' · '.$row['user']->phone : '' }}</div>
                            @if (! empty($m['rk']))<div class="mt-1 flex flex-wrap gap-x-2 gap-y-0.5 text-xs text-gray-600">@foreach (\App\Support\AssessmentInterpretation::LENSES as $k => $lens)@if ($m['rk']['lensa:'.$k] ?? null)<span title="{{ $lens['nama'] }}: {{ $lens['arti'] }}">{{ \Illuminate\Support\Str::before($lens['nama'], ' ') }} <b>#{{ $m['rk']['lensa:'.$k] }}</b></span>@endif @endforeach</div>@endif
                            <div class="mt-1 flex flex-wrap gap-1 text-xs">
                                @if ($row['user']->employee)<span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-700">{{ collect([$row['user']->employee->company, $row['user']->employee->division])->filter()->implode(' · ') ?: 'Karyawan' }}</span>@endif
                                @if ($row['user']->internship_position)<span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-700">{{ $row['user']->company_code }} · {{ ucfirst(str_replace('_', ' ', $row['user']->internship_position)) }}</span>@endif
                                @if ($row['duplicate'])<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800" title="Ada akun lain dengan nama atau nomor HP yang sama">Kemungkinan akun ganda</span>@endif
                                @if ($row['unmarked'])<span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700">{{ $row['unmarked'] }} essay belum dinilai</span>@endif
                                @if ($row['restarts'])<span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700" title="Bagian diulang dari soal pertama karena terlalu sering keluar layar; soalnya sudah pernah dilihat">Diulang {{ $row['restarts'] }}×</span>@endif
                                @if ($row['leaves'])<span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-700" title="Pindah tab, pindah jendela, atau menutup halaman selama ujian">Keluar layar {{ $row['leaves'] }}×</span>@endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-gray-700 tabular-nums">{{ $row['parts'] }}</td>
                        <td class="px-4 py-3 tabular-nums whitespace-nowrap bg-emerald-50/40">
                            @if ($m['rk']['gabungan'] ?? null)
                                <span class="font-bold text-gray-900">{{ $m['rk']['gabungan'] }}</span>
                                @if (($m['shift'] ?? 0) !== 0)<span class="text-xs font-semibold {{ $m['shift'] > 0 ? 'text-green-700' : 'text-red-700' }}">{{ $m['shift'] > 0 ? '▲' : '▼' }}{{ abs($m['shift']) }}</span>@endif
                                <div class="text-[11px] font-normal text-gray-500">nilai akhir #{{ $row['rank'] }}</div>
                            @else –@endif
                        </td>
                        @foreach ($sections as $section)
                            <td class="px-4 py-3 text-gray-700 tabular-nums whitespace-nowrap">{{ ($row['partScores'][$section->id] ?? null) === null ? '–' : $row['partScores'][$section->id].'%' }}</td>
                        @endforeach
                        @foreach ($pillars as $pillar)
                            <td class="px-4 py-3 font-semibold text-gray-900 tabular-nums whitespace-nowrap bg-indigo-50/40">{{ $row['pillars'][$pillar] === null ? '–' : $row['pillars'][$pillar].'%' }}@if ($m['rk']['pilar:'.$pillar] ?? null)<div class="text-xs font-normal text-gray-500">peringkat {{ $m['rk']['pilar:'.$pillar] }}</div>@endif</td>
                        @endforeach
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
                    <tr><td colspan="{{ 5 + $sections->count() + $pillars->count() + $dimensions->count() }}" class="px-4 py-8 text-center text-gray-500">Belum ada peserta yang mengumpulkan jawaban.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<script>
(function () {
    const sel = document.getElementById('rank-by'), body = document.querySelector('#ranking-title').closest('section').querySelector('tbody');
    if (!sel || !body) return;
    const rows = Array.from(body.querySelectorAll('tr[data-rk]')), orig = new Map(rows.map((r, i) => [r, i])), first = new Map(rows.map(r => [r, r.querySelector('[data-rank]').textContent]));
    const rk = r => { try { return JSON.parse(r.dataset.rk); } catch (e) { return {}; } };
    function apply() {
        const k = sel.value;
        // Nilai akhir is the server order, which also covers people with fewer than three parts.
        if (k === 'nilai') { rows.sort((a, b) => orig.get(a) - orig.get(b)); rows.forEach(r => { body.appendChild(r); r.querySelector('[data-rank]').textContent = first.get(r); }); return; }
        rows.sort((a, b) => { const x = rk(a)[k], y = rk(b)[k]; if (x == null && y == null) return orig.get(a) - orig.get(b); if (x == null) return 1; if (y == null) return -1; return x - y || orig.get(a) - orig.get(b); });
        rows.forEach(r => { body.appendChild(r); const v = rk(r)[k]; r.querySelector('[data-rank]').textContent = v == null ? '–' : v; });
    }
    sel.onchange = apply; apply();
})();
</script>
@endsection
