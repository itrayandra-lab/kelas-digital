@extends('layouts.learner')
@section('title', $course->title)

@php
    $open = $course->assessmentIsOpen();
    $rows = $parts->map(function ($p) use ($open) {
        // Worked out once per part: each call runs a few queries for the participant's earlier parts.
        $schedule = ($sim ?? false) || $p['done'] ? null : $p['section']->schedule(auth()->id());
        $p['state'] = match (true) {
            ($sim ?? false) => $p['done'] ? 'done' : ($p['started'] ? 'going' : 'ready'),
            $p['done'] => 'done',
            in_array($schedule, ['soon', 'waiting'], true) => $schedule,
            $schedule === 'closed' || ! $open => $p['started'] ? 'done' : 'missed',
            $p['started'] => 'going',
            default => 'ready',
        };
        return $p;
    });
    $now = $rows->first(fn ($p) => in_array($p['state'], ['ready', 'going']));
    $next = $rows->first(fn ($p) => $p['state'] === 'soon');
    $doneCount = $rows->where('state', 'done')->count();
    $total = max(1, $rows->count());
    $finished = $rows->isNotEmpty() && $rows->every(fn ($p) => in_array($p['state'], ['done', 'missed']));
    $hm = fn ($t) => $t?->format('H.i');
    $first = $rows->first()['section'] ?? null;
    $last = $rows->last()['section'] ?? null;
@endphp

@push('styles')
<style>
.ar { max-width:880px; }
.ar-top { display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:1rem 2rem; margin-bottom:1.5rem; }
.ar-eyebrow { display:inline-flex; align-items:center; gap:.45rem; margin:0 0 .5rem; font-size:.75rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--blue); }
.ar-top h1 { margin:0; font-family:'Sora',sans-serif; font-size:clamp(1.4rem,3vw,1.85rem); font-weight:700; letter-spacing:-.02em; line-height:1.2; text-wrap:balance; }
.ar-date { display:flex; flex-wrap:wrap; gap:.4rem 1.1rem; margin:.6rem 0 0; color:var(--ink-2); font-size:.9rem; }
.ar-date i { color:var(--muted); margin-right:.3rem; }
.ar-prog { min-width:190px; }
.ar-prog b { font-family:'Sora',sans-serif; font-size:1.05rem; }
.ar-prog span { color:var(--muted); font-size:.85rem; }
.ar-prog-bar { height:8px; margin-top:.5rem; border-radius:99px; background:#e6edf5; overflow:hidden; }
.ar-prog-bar i { display:block; height:100%; border-radius:99px; background:var(--accent); }

/* Status card */
.ar-hero { position:relative; overflow:hidden; display:grid; grid-template-columns:1fr auto; gap:1.5rem 2rem; align-items:center; padding:1.75rem; border-radius:20px; margin-bottom:2rem; }
.ar-hero h2 { margin:.35rem 0 .4rem; font-family:'Sora',sans-serif; font-size:1.3rem; font-weight:700; letter-spacing:-.01em; }
.ar-hero p { margin:0; line-height:1.55; font-size:.92rem; }
.ar-hero .ar-act { margin-top:1.25rem; }
.ar-live { background:linear-gradient(135deg,#0a1628 0%,#10325a 55%,#1474bc 130%); color:#fff; }
.ar-live p { color:#c4d6ea; }
.ar-live::after { content:''; position:absolute; right:-80px; top:-80px; width:260px; height:260px; border-radius:50%; background:radial-gradient(circle,rgba(20,116,188,.45),transparent 70%); pointer-events:none; }
.ar-wait { background:#fff; border:1px solid var(--border); }
.ar-wait p { color:var(--ink-2); }
.ar-end { background:var(--acc-bg); border:1px solid #a7f3d0; }
.ar-end p { color:#065f46; }
.ar-badge { display:inline-flex; align-items:center; gap:.45rem; padding:.3rem .7rem; border-radius:999px; font-size:.75rem; font-weight:700; letter-spacing:.02em; }
.ar-live .ar-badge { background:rgba(255,255,255,.12); color:#fff; }
.ar-wait .ar-badge { background:#fff7e6; color:#a15c07; }
.ar-end .ar-badge { background:#d1fae5; color:#047857; }
.ar-dot { width:8px; height:8px; border-radius:50%; background:#34d399; box-shadow:0 0 0 0 rgba(52,211,153,.7); animation:ar-pulse 1.8s infinite; }
@keyframes ar-pulse { 70% { box-shadow:0 0 0 8px rgba(52,211,153,0); } 100% { box-shadow:0 0 0 0 rgba(52,211,153,0); } }
.ar-clock-l { margin:0 0 .5rem; font-size:.78rem; font-weight:600; text-align:center; }
.ar-live .ar-clock-l { color:#c4d6ea; }
.ar-wait .ar-clock-l { color:var(--muted); }
.ar-clock { display:flex; gap:.5rem; align-items:flex-start; position:relative; z-index:1; }
.ar-clock div { min-width:74px; padding:.7rem .4rem .55rem; border-radius:14px; text-align:center; }
.ar-clock b { display:block; font-family:'Sora',sans-serif; font-size:2rem; font-weight:700; line-height:1; font-variant-numeric:tabular-nums; }
.ar-clock small { display:block; margin-top:.35rem; font-size:.68rem; font-weight:600; letter-spacing:.06em; text-transform:uppercase; }
.ar-live .ar-clock div { background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.14); }
.ar-live .ar-clock small { color:#a9c2dc; }
.ar-wait .ar-clock div { background:var(--surf); border:1px solid var(--border); }
.ar-wait .ar-clock small { color:var(--muted); }
.ar-hero .lx-btn { min-height:50px; padding:.75rem 1.5rem; font-size:.95rem; position:relative; z-index:1; }

/* Timeline */
.ar-h { margin:0 0 1rem; font-family:'Sora',sans-serif; font-size:1.05rem; font-weight:700; }
.ar-tl { list-style:none; margin:0 0 2.25rem; padding:0; }
.ar-step { position:relative; display:grid; grid-template-columns:64px 32px 1fr; gap:0 .9rem; }
.ar-step::before { content:''; position:absolute; left:calc(64px + .9rem + 15px); top:34px; bottom:-6px; width:2px; background:var(--border); }
.ar-step:last-child::before { display:none; }
.ar-when { padding-top:.95rem; text-align:right; font-variant-numeric:tabular-nums; }
.ar-when b { display:block; font-size:.95rem; }
.ar-when small { color:var(--muted); font-size:.76rem; }
.ar-node { position:relative; z-index:1; width:32px; height:32px; margin-top:.75rem; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:.8rem; font-weight:700; background:#fff; border:2px solid var(--border); color:var(--muted); }
.ar-step.done .ar-node { background:var(--accent); border-color:var(--accent); color:#fff; }
.ar-step.live .ar-node { background:var(--blue); border-color:var(--blue); color:#fff; box-shadow:0 0 0 5px var(--blue-xl); }
.ar-step.missed .ar-node { border-color:#fecaca; color:#dc2626; }
.ar-box { display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:.75rem; padding:1rem 1.15rem; background:#fff; border:1px solid var(--border); border-radius:16px; }
.ar-step.live .ar-box { border-color:var(--blue); box-shadow:0 6px 20px rgba(20,116,188,.12); }
.ar-box h3 { margin:0 0 .3rem; font-size:1rem; font-weight:700; }
.ar-facts { display:flex; flex-wrap:wrap; gap:.3rem .9rem; color:var(--muted); font-size:.82rem; }
.ar-facts i { margin-right:.3rem; }
.ar-tag { display:inline-flex; align-items:center; gap:.4rem; padding:.35rem .75rem; border-radius:999px; font-size:.78rem; font-weight:700; white-space:nowrap; }
.ar-tag.done { background:var(--acc-bg); color:#047857; }
.ar-tag.soon { background:var(--surf); color:var(--ink-2); border:1px solid var(--border); }
.ar-tag.missed { background:#fef2f2; color:#b91c1c; }
.ar-brk .ar-node { width:32px; height:32px; border-style:dashed; color:#a15c07; background:#fffbeb; border-color:#fcd34d; font-size:.8rem; }
.ar-brk .ar-box { background:transparent; border:1px dashed #e7d7b0; color:#8a5a12; font-size:.88rem; font-weight:600; padding:.65rem 1rem; }

/* Rules */
.ar-rules { display:grid; grid-template-columns:repeat(2,1fr); gap:.75rem; margin:0 0 1rem; padding:0; list-style:none; }
.ar-rules li { display:flex; gap:.85rem; padding:1rem; background:#fff; border:1px solid var(--border); border-radius:16px; font-size:.86rem; line-height:1.5; color:var(--ink-2); }
.ar-rules li > i { flex-shrink:0; width:38px; height:38px; border-radius:12px; display:flex; align-items:center; justify-content:center; background:var(--blue-xl); color:var(--blue); font-size:.95rem; }
.ar-rules li.warn > i { background:#fff7e6; color:#b45309; }
.ar-rules b { display:block; color:var(--ink); font-size:.9rem; margin-bottom:.15rem; }

@media (max-width:720px) {
    .ar-hero { grid-template-columns:1fr; padding:1.35rem; }
    .ar-rules { grid-template-columns:1fr; }
    .ar-prog { width:100%; }
    .ar-clock { justify-content:flex-start; }
    .ar-clock div { min-width:64px; }
    .ar-clock b { font-size:1.65rem; }
    .ar-clock-l { text-align:left; }
    .ar-hero .lx-btn { width:100%; }
    .ar-step { grid-template-columns:32px 1fr; }
    .ar-step::before { left:15px; }
    .ar-when { grid-column:2; grid-row:1; text-align:left; padding-top:.85rem; }
    .ar-when b, .ar-when small { display:inline; }
    .ar-node { grid-column:1; grid-row:1 / span 2; }
    .ar-box { grid-column:2; flex-wrap:wrap; margin-top:.25rem; }
    .ar-box .lx-btn { width:100%; }
}
@media (prefers-reduced-motion:reduce) { .ar-dot { animation:none; } }
</style>
@endpush

@section('content')
<div class="ar">
    @if($sim ?? false)
        <div style="margin-bottom:1rem;padding:.75rem 1rem;border-radius:12px;background:#fef3c7;color:#92400e;font-weight:600;display:flex;flex-wrap:wrap;gap:.5rem 1rem;align-items:center;justify-content:space-between;">
            <span><i class="fas fa-vial" aria-hidden="true"></i> Mode simulasi admin: jadwal diabaikan, tidak ada jawaban yang disimpan.</span>
            <form method="POST" action="{{ route('admin.assessments.simulation.reset', $course) }}" style="margin:0;">@csrf<button class="lx-btn ghost" type="submit">Ulangi dari awal</button></form>
        </div>
    @endif
    <header class="ar-top">
        <div>
            <p class="ar-eyebrow"><i class="fas fa-clipboard-check" aria-hidden="true"></i> Assessment</p>
            <h1>{{ $course->title }}</h1>
            <p class="ar-date">
                @if($first?->opens_at)<span><i class="far fa-calendar" aria-hidden="true"></i>{{ $first->opens_at->translatedFormat('l, j F Y') }}</span>@endif
                @if($first?->opens_at && $last?->closes_at)<span><i class="far fa-clock" aria-hidden="true"></i>{{ $hm($first->opens_at) }}–{{ $hm($last->closes_at) }} WIB</span>@endif
            </p>
        </div>
        <div class="ar-prog" aria-label="Kemajuan">
            <b>{{ $doneCount }}/{{ $rows->count() }}</b> <span>bagian selesai</span>
            <div class="ar-prog-bar"><i style="width:{{ round($doneCount / $total * 100) }}%"></i></div>
        </div>
    </header>

    @if(session('message'))<div class="lx-alert" role="status">{{ session('message') }}</div>@endif
    @if(session('error'))<div class="lx-alert" role="alert">{{ session('error') }}</div>@endif

    @if($now)
        <section class="ar-hero ar-live" aria-live="polite">
            <div>
                <span class="ar-badge"><span class="ar-dot" aria-hidden="true"></span> Sedang berlangsung</span>
                <h2>{{ $now['section']->title }}</h2>
                <p>{{ $now['count'] }} {{ $now['section']->is_profiling ? 'pertanyaan, tanpa nilai benar/salah' : 'soal' }} @if($now['section']->closes_at)· ditutup pukul {{ $hm($now['section']->closes_at) }} WIB @endif</p>
                <div class="ar-act">
                    <a href="{{ $now['url'] }}" class="lx-btn light">
                        <i class="fas {{ $now['section']->is_profiling ? 'fa-pen' : 'fa-play' }}" aria-hidden="true"></i>
                        @if($now['section']->is_profiling){{ $now['state'] === 'going' ? 'Lanjutkan mengisi' : 'Mulai isi form' }}@else{{ $now['state'] === 'going' ? 'Lanjutkan mengerjakan' : 'Mulai kerjakan' }}@endif
                    </a>
                </div>
            </div>
            @if($now['section']->closes_at)
                <div>
                    <p class="ar-clock-l">Sisa waktu bagian ini</p>
                    @include('assessments._clock', ['seconds' => $now['section']->secondsToClose()])
                </div>
            @endif
        </section>
    @elseif($next && $next['section']->opens_at)
        <section class="ar-hero ar-wait">
            <div>
                <span class="ar-badge"><i class="fas {{ $doneCount ? 'fa-mug-hot' : 'fa-hourglass-half' }}" aria-hidden="true"></i> {{ $doneCount ? 'Istirahat' : 'Belum dimulai' }}</span>
                <h2>{{ $doneCount ? 'Waktunya istirahat sejenak' : 'Assessment segera dimulai' }}</h2>
                <p>Berikutnya <b>{{ $next['section']->title }}</b>, pukul {{ $hm($next['section']->opens_at) }} WIB.
                    {{ $doneCount ? 'Kamu boleh membuka aplikasi lain dulu.' : 'Biarkan halaman ini terbuka.' }} Halaman ini terbuka sendiri saat waktunya tiba.</p>
            </div>
            <div>
                <p class="ar-clock-l">Dimulai dalam</p>
                @include('assessments._clock', ['seconds' => max(0, (int) now()->diffInSeconds($next['section']->opens_at, false))])
            </div>
        </section>
    @elseif($finished)
        <section class="ar-hero ar-end">
            <div>
                <span class="ar-badge"><i class="fas fa-check" aria-hidden="true"></i> Selesai</span>
                <h2>Terima kasih, semua bagian sudah selesai</h2>
                <p>Jawabanmu sudah tersimpan. Hasilnya diumumkan oleh panitia.</p>
                <div class="ar-act"><a href="{{ $back ?? route('dashboard.assessments') }}" class="lx-btn ghost">Kembali ke daftar assessment</a></div>
            </div>
        </section>
    @elseif(! $open)
        <section class="ar-hero ar-wait">
            <div>
                <span class="ar-badge"><i class="fas fa-lock" aria-hidden="true"></i> Ditutup</span>
                <h2>Assessment belum dibuka atau sudah ditutup</h2>
                <p>Hubungi panitia kalau menurutmu ini keliru.</p>
            </div>
        </section>
    @endif

    <h2 class="ar-h">Jadwal</h2>
    <ol class="ar-tl">
        @foreach($rows as $i => $p)
            @php
                $s = $p['section'];
                $prev = $i > 0 ? $rows[$i - 1]['section'] : null;
                $gap = $prev?->closes_at && $s->opens_at ? (int) $prev->closes_at->diffInMinutes($s->opens_at, false) : 0;
                $cls = ['done' => 'done', 'missed' => 'missed', 'ready' => 'live', 'going' => 'live'][$p['state']] ?? '';
            @endphp
            @if($gap > 0)
                <li class="ar-step ar-brk">
                    <span class="ar-when"><b>{{ $hm($prev->closes_at) }}</b></span>
                    <span class="ar-node"><i class="fas fa-mug-hot" aria-hidden="true"></i></span>
                    <div class="ar-box">Istirahat {{ $gap }} menit</div>
                </li>
            @endif
            <li class="ar-step {{ $cls }}">
                <span class="ar-when">
                    @if($s->opens_at && $s->closes_at)<b>{{ $hm($s->opens_at) }}</b> <small>s.d. {{ $hm($s->closes_at) }}</small>
                    @elseif($s->opens_at)<b>{{ $hm($s->opens_at) }}</b> <small>s.d. selesai</small>
                    @elseif($s->closes_at)<small>s.d.</small> <b>{{ $hm($s->closes_at) }}</b>
                    @else<b>Bebas</b>@endif
                </span>
                <span class="ar-node">
                    @if($p['state'] === 'done')<i class="fas fa-check" aria-hidden="true"></i>
                    @elseif($p['state'] === 'missed')<i class="fas fa-xmark" aria-hidden="true"></i>
                    @else{{ $loop->iteration }}@endif
                </span>
                <div class="ar-box">
                    <div>
                        <h3>{{ $s->title }}</h3>
                        <div class="ar-facts">
                            <span><i class="far fa-file-lines" aria-hidden="true"></i>{{ $p['count'] }} {{ $s->is_profiling ? 'pertanyaan · tanpa nilai' : 'soal' }}</span>
                            <span><i class="far fa-clock" aria-hidden="true"></i>±{{ $p['minutes'] }} menit</span>
                        </div>
                    </div>
                    @switch($p['state'])
                        @case('done')<span class="ar-tag done"><i class="fas fa-check" aria-hidden="true"></i> Selesai</span>@break
                        @case('missed')<span class="ar-tag missed">Terlewat</span>@break
                        @case('waiting')<span class="ar-tag soon"><i class="fas fa-lock" aria-hidden="true"></i> Selesaikan bagian sebelumnya</span>@break
                        @case('soon')<span class="ar-tag soon"><i class="fas fa-lock" aria-hidden="true"></i> Belum dibuka</span>@break
                        @default
                            <a href="{{ $p['url'] }}" class="lx-btn">{{ $p['state'] === 'going' ? 'Lanjutkan' : ($s->is_profiling ? 'Isi form' : 'Mulai') }}</a>
                    @endswitch
                </div>
            </li>
        @endforeach
    </ol>

    <h2 class="ar-h">Sebelum mulai</h2>
    <ul class="ar-rules">
        <li><i class="fas fa-expand" aria-hidden="true"></i><span><b>Layar penuh</b>Setiap bagian dikerjakan dalam layar penuh. Pastikan internet stabil.</span></li>
        <li><i class="far fa-clock" aria-hidden="true"></i><span><b>Waktu per soal</b>Soal yang sudah lewat tidak bisa dibuka lagi. Telat mulai, waktumu ikut berkurang.</span></li>
        <li class="warn"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i><span><b>{{ \App\Models\QuizAttempt::rule('max_warnings') }} kali peringatan</b>Pindah tab, keluar layar penuh, atau Print Screen dicatat. Setelah itu bagian diulang dari awal, jam tutup tetap.</span></li>
        <li><i class="fas fa-keyboard" aria-hidden="true"></i><span><b>Ketik sendiri</b>Soal tidak bisa disalin dan jawaban esai tidak bisa ditempel.</span></li>
    </ul>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-clock]').forEach(function (el) {
    var end = Date.now() + Number(el.dataset.clock) * 1000;
    var parts = { h: el.querySelector('[data-h]'), m: el.querySelector('[data-m]'), s: el.querySelector('[data-s]') };
    function tick() {
        var s = Math.max(0, Math.round((end - Date.now()) / 1000));
        parts.h.textContent = String(Math.floor(s / 3600)).padStart(2, '0');
        parts.m.textContent = String(Math.floor(s % 3600 / 60)).padStart(2, '0');
        parts.s.textContent = String(s % 60).padStart(2, '0');
        if (s === 0) { clearInterval(timer); setTimeout(function () { location.reload(); }, 1500); }
    }
    var timer = setInterval(tick, 1000);
    tick();
});
</script>
@endpush
