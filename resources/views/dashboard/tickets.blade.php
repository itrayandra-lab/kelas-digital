@extends('layouts.learner')
@section('title', 'Tiket Event')

@push('styles')
<style>
.tk-list { display:flex; flex-direction:column; gap:.75rem; }
.tk { display:grid; grid-template-columns:auto minmax(0,1fr) auto; gap:1rem; align-items:center; padding:1rem 1.15rem; border:1px solid var(--border); border-radius:16px; background:#fff; }
.tk-date { width:58px; padding:.45rem 0; border-radius:12px; background:#eef6fc; color:var(--blue); text-align:center; line-height:1.1; }
.tk-date b { display:block; font-family:'Sora',sans-serif; font-size:1.35rem; }
.tk-date span { font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; }
.tk-past .tk-date { background:#f1f5f9; color:var(--muted); }
.tk-t { display:block; font-weight:700; color:var(--ink); text-decoration:none; line-height:1.35; }
.tk-t:hover { color:var(--blue); }
.tk-meta { margin-top:.25rem; color:var(--muted); font-size:.85rem; line-height:1.5; }
.tk-code { font-family:ui-monospace,monospace; letter-spacing:.06em; color:var(--ink-2); }
.tk-act { display:flex; flex-wrap:wrap; gap:.5rem; justify-content:flex-end; }
.tk-badge { display:inline-flex; align-items:center; gap:.35rem; padding:.2rem .6rem; border-radius:999px; font-size:.75rem; font-weight:700; }
.tk-badge.ok { background:#d1fae5; color:#047857; }
.tk-badge.soon { background:#e0f2fe; color:#0369a1; }
.tk-badge.miss { background:#f1f5f9; color:var(--muted); }
@media (max-width:640px) {
    .tk { grid-template-columns:auto minmax(0,1fr); }
    .tk-act { grid-column:1 / -1; justify-content:flex-start; }
}
</style>
@endpush

@section('content')
<div class="lx-head">
    <div>
        <h1 class="lx-title">Tiket Event</h1>
        <p class="lx-lead">Semua event yang kamu daftar. Tunjukkan tiket (kode QR) ke petugas saat datang.</p>
    </div>
    <a href="{{ route('events.index') }}" class="lx-btn"><i class="fas fa-calendar-plus" aria-hidden="true"></i> Cari event</a>
</div>

@if($upcoming->isEmpty() && $past->isEmpty())
    <div class="lx-card lx-empty">
        <div class="lx-empty-i"><i class="fas fa-ticket" aria-hidden="true"></i></div>
        <h2>Belum ada tiket</h2>
        <p class="lx-note">Daftar ke event, lalu tiketnya otomatis tersimpan di sini.</p>
    </div>
@endif

@foreach([['Akan datang', $upcoming, false], ['Sudah lewat', $past, true]] as [$heading, $list, $isPast])
    @continue($list->isEmpty())
    <section class="lx-sec">
        <h2 class="lx-h2">{{ $heading }} <span class="lx-note" style="font-weight:500">({{ $list->count() }})</span></h2>
        <div class="tk-list">
            @foreach($list as $reg)
                <article class="tk {{ $isPast ? 'tk-past' : '' }}">
                    <div class="tk-date" aria-hidden="true"><b>{{ $reg->event->event_date->format('j') }}</b><span>{{ $reg->event->event_date->locale('id')->translatedFormat('M') }}</span></div>
                    <div style="min-width:0">
                        <a class="tk-t" href="{{ route('tickets.show', $reg) }}">{{ $reg->event->title }}</a>
                        <div class="tk-meta">
                            {{ $reg->event->event_date->locale('id')->translatedFormat('l, j F Y') }} · {{ $reg->session->label }} · {{ $reg->session->timeLabel() }} {{ $reg->event->timezone }}<br>
                            {{ $reg->event->isOnline() ? 'Online' : $reg->event->venue }} · Kode tiket <span class="tk-code">{{ $reg->code }}</span>
                        </div>
                        <div style="margin-top:.45rem">
                            @if($reg->checked_in_at)
                                <span class="tk-badge ok"><i class="fas fa-circle-check" aria-hidden="true"></i> Sudah hadir</span>
                            @elseif($isPast)
                                <span class="tk-badge miss">Tidak tercatat hadir</span>
                            @else
                                <span class="tk-badge soon"><i class="fas fa-clock" aria-hidden="true"></i> Terdaftar</span>
                            @endif
                        </div>
                    </div>
                    <div class="tk-act">
                        @unless($isPast)
                            @if($reg->event->isOnline() && $reg->event->meeting_url)
                                <a class="lx-btn" style="background:#6d4ed8" href="{{ $reg->event->meeting_url }}" target="_blank" rel="noopener"><i class="fas fa-video" aria-hidden="true"></i> Masuk acara</a>
                            @endif
                        @endunless
                        <a class="lx-btn" href="{{ route('tickets.show', $reg) }}"><i class="fas fa-qrcode" aria-hidden="true"></i> Lihat tiket</a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endforeach
@endsection
