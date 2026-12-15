@extends('layouts.learner')
@section('title', $course->title)

@php
    $open = $course->assessmentIsOpen();
    $rows = $parts->map(function ($p) use ($open) {
        $s = $p['section'];
        $a = $p['attempt'];
        $p['state'] = match (true) {
            $a && ! $a->isInProgress() => 'done',
            $s->schedule() === 'soon' => 'soon',
            $s->schedule() === 'closed' || ! $open => $a ? 'done' : 'missed',
            (bool) $a => 'going',
            default => 'ready',
        };
        return $p;
    });
    $now = $rows->first(fn ($p) => in_array($p['state'], ['ready', 'going']));
    $next = $rows->first(fn ($p) => $p['state'] === 'soon');
    $doneCount = $rows->where('state', 'done')->count();
    $hm = fn ($t) => $t?->format('H.i');
@endphp

@push('styles')
<style>
.ar-hero { padding:1.4rem 1.5rem; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; }
.ar-hero h2 { margin:0 0 .25rem; font-family:'Sora',sans-serif; font-size:1.15rem; font-weight:700; }
.ar-hero.now { background:var(--blue); border-color:var(--blue); color:#fff; }
.ar-hero.now .lx-note { color:#d6ebfa; }
.ar-hero.wait { background:#fffbeb; border-color:#fde68a; }
.ar-hero.end { background:var(--acc-bg); border-color:#a7f3d0; }
.ar-count { font-family:'Sora',sans-serif; font-size:2rem; font-weight:700; font-variant-numeric:tabular-nums; letter-spacing:.02em; }
.ar-line { list-style:none; margin:0; padding:0; }
.ar-row { display:grid; grid-template-columns:92px 1fr auto; gap:1rem; align-items:center; padding:1rem 1.25rem; border-top:1px solid var(--border); }
.ar-row:first-child { border-top:0; }
.ar-time { font-variant-numeric:tabular-nums; font-weight:700; font-size:.9rem; color:var(--ink-2); }
.ar-time small { display:block; font-weight:500; color:var(--muted); }
.ar-row b { display:block; font-size:.95rem; }
.ar-row.brk { padding:.55rem 1.25rem; background:var(--surf); color:var(--muted); font-size:.84rem; }
.ar-row.is-now { background:var(--blue-xl); }
.ar-tag { display:inline-flex; align-items:center; gap:.35rem; padding:.3rem .7rem; border-radius:999px; font-size:.76rem; font-weight:700; white-space:nowrap; }
.ar-tag.done { background:var(--acc-bg); color:#047857; }
.ar-tag.soon { background:#f1f5f9; color:var(--ink-2); }
.ar-tag.missed { background:#fef2f2; color:#b91c1c; }
.ar-rules { margin:0; padding-left:1.1rem; color:var(--ink-2); font-size:.88rem; line-height:1.7; }
@media (max-width:640px) {
    .ar-row { grid-template-columns:1fr auto; }
    .ar-time { grid-column:1 / -1; }
    .ar-count { font-size:1.6rem; }
}
</style>
@endpush

@section('content')
<div class="lx-head">
    <div>
        <h1 class="lx-title">{{ $course->title }}</h1>
        <p class="lx-lead">
            {{ $course->assessment_start_datetime?->translatedFormat('l, j F Y') ?? 'Assessment' }}
            · {{ $doneCount }} dari {{ $rows->count() }} bagian selesai
        </p>
    </div>
</div>

@if(session('message'))<div class="lx-alert" role="status">{{ session('message') }}</div>@endif
@if(session('error'))<div class="lx-alert" role="alert">{{ session('error') }}</div>@endif

<section class="lx-sec">
    @if($now)
        <div class="lx-card ar-hero now">
            <div>
                <h2>{{ $now['section']->title }} sedang berlangsung</h2>
                <p class="lx-note">
                    {{ $now['count'] }} soal
                    @if($now['section']->closes_at) · ditutup pukul {{ $hm($now['section']->closes_at) }} WIB @endif
                </p>
            </div>
            @if($now['section']->closes_at)
                <div>
                    <p class="lx-note">Sisa waktu bagian ini</p>
                    <div class="ar-count" data-count="{{ $now['section']->secondsToClose() }}">--:--</div>
                </div>
            @endif
            <a href="{{ route('assessment.exam', [$course->slug, $now['section']]) }}" class="lx-btn light">
                <i class="fas fa-play" aria-hidden="true"></i> {{ $now['state'] === 'going' ? 'Lanjutkan' : 'Mulai kerjakan' }}
            </a>
        </div>
    @elseif($next && $next['section']->opens_at)
        <div class="lx-card ar-hero wait">
            <div>
                <h2>{{ $doneCount ? 'Waktunya istirahat' : 'Assessment belum dimulai' }}</h2>
                <p class="lx-note">
                    Berikutnya: <b>{{ $next['section']->title }}</b>, mulai pukul {{ $hm($next['section']->opens_at) }} WIB.
                    {{ $doneCount ? 'Selama menunggu, kamu boleh membuka aplikasi lain.' : 'Halaman ini akan terbuka sendiri saat waktunya tiba.' }}
                </p>
            </div>
            <div class="ar-count" data-count="{{ max(0, (int) now()->diffInSeconds($next['section']->opens_at, false)) }}">--:--</div>
        </div>
    @elseif($rows->isNotEmpty() && $rows->every(fn ($p) => in_array($p['state'], ['done', 'missed'])))
        <div class="lx-card ar-hero end">
            <div>
                <h2>Assessment selesai</h2>
                <p class="lx-note">Terima kasih. Jawabanmu sudah tersimpan, nilai akan diumumkan oleh panitia.</p>
            </div>
            <a href="{{ route('dashboard.assessments') }}" class="lx-btn ghost">Kembali ke daftar</a>
        </div>
    @elseif(! $open)
        <div class="lx-card ar-hero wait">
            <div>
                <h2>Assessment belum dibuka atau sudah ditutup</h2>
                <p class="lx-note">Hubungi panitia kalau menurutmu ini keliru.</p>
            </div>
        </div>
    @endif
</section>

<section class="lx-sec">
    <h2 class="lx-h2">Jadwal</h2>
    <ol class="lx-card ar-line">
        @foreach($rows as $i => $p)
            @php
                $s = $p['section'];
                $prev = $i > 0 ? $rows[$i - 1]['section'] : null;
                $gap = $prev?->closes_at && $s->opens_at ? (int) $prev->closes_at->diffInMinutes($s->opens_at, false) : 0;
            @endphp
            @if($gap > 0)
                <li class="ar-row brk">
                    <span class="ar-time">{{ $hm($prev->closes_at) }}</span>
                    <span><i class="fas fa-mug-hot" aria-hidden="true"></i> Istirahat {{ $gap }} menit</span>
                </li>
            @endif
            <li class="ar-row {{ in_array($p['state'], ['ready', 'going']) ? 'is-now' : '' }}">
                <span class="ar-time">
                    @if($s->opens_at){{ $hm($s->opens_at) }}<small>s.d. {{ $hm($s->closes_at) }}</small>@else Bebas @endif
                </span>
                <span>
                    <b>{{ $s->title }}</b>
                    <span class="lx-note">{{ $p['count'] }} soal · ±{{ $p['minutes'] }} menit</span>
                </span>
                @switch($p['state'])
                    @case('done')<span class="ar-tag done"><i class="fas fa-check" aria-hidden="true"></i> Selesai</span>@break
                    @case('missed')<span class="ar-tag missed">Terlewat</span>@break
                    @case('soon')<span class="ar-tag soon">Belum dibuka</span>@break
                    @default
                        <a href="{{ route('assessment.exam', [$course->slug, $s]) }}" class="lx-btn">{{ $p['state'] === 'going' ? 'Lanjutkan' : 'Mulai' }}</a>
                @endswitch
            </li>
        @endforeach
    </ol>
</section>

<section class="lx-sec">
    <h2 class="lx-h2">Aturan saat mengerjakan</h2>
    <div class="lx-card lx-pad">
        <ul class="ar-rules">
            <li>Setiap bagian dikerjakan dalam layar penuh. Siapkan koneksi internet yang stabil.</li>
            <li>Setiap soal punya batas waktu sendiri. Soal yang sudah lewat tidak bisa dibuka lagi.</li>
            <li>Waktu bagian mengikuti jam tutup. Kalau mulai terlambat, waktumu ikut berkurang.</li>
            <li>Pindah tab, membuka aplikasi lain, keluar dari layar penuh, atau menekan tombol Print Screen dihitung pelanggaran.
                Kamu diingatkan sampai {{ \App\Models\QuizAttempt::MAX_WARNINGS }} kali. Pelanggaran berikutnya membuat bagian itu diulang dari soal pertama, dan jam tutupnya tidak berubah.</li>
            <li>Soal tidak bisa disalin, dan jawaban esai harus diketik sendiri.</li>
            <li>Saat istirahat kamu bebas membuka aplikasi lain.</li>
        </ul>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-count]').forEach(function (el) {
    var end = Date.now() + Number(el.dataset.count) * 1000;
    function tick() {
        var s = Math.max(0, Math.round((end - Date.now()) / 1000));
        var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), r = s % 60;
        el.textContent = (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(r).padStart(2, '0');
        if (s === 0) { clearInterval(timer); setTimeout(function () { location.reload(); }, 1500); }
    }
    var timer = setInterval(tick, 1000);
    tick();
});
</script>
@endpush
