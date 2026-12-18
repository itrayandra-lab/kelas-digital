@extends('layouts.learner')
@section('title', 'Dashboard')

@section('content')
@php
    $hour = now()->hour;
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $first = $todo->first() ?? $continue->first();
@endphp

@if(session('success'))<div class="lx-alert" role="status">{{ session('success') }}</div>@endif

<section class="lx-welcome" data-tour="stats">
    <div class="lx-welcome-me">
        <div class="lx-ava" aria-hidden="true">@if($user->avatarUrl())<img src="{{ $user->avatarUrl() }}" alt="">@else{{ $user->initials() }}@endif</div>
        <div style="min-width:0;">
            <small>{{ $greeting }},</small>
            <h1>{{ $user->name }}</h1>
            <p>
                @if($todo->isNotEmpty())
                    Ada {{ $todo->count() }} assessment yang menunggu kamu kerjakan.
                @elseif($continue->isNotEmpty())
                    Lanjutkan kelasmu, sedikit demi sedikit.
                @else
                    {{ collect([$user->job_title, $user->origin()])->filter()->implode(' · ') ?: 'Ayo mulai belajar hari ini.' }}
                @endif
            </p>
        </div>
    </div>
    @if($first)
        <a href="{{ route('course.learn', $first['course']->slug) }}" class="lx-btn light">
            <i class="fas fa-play" aria-hidden="true"></i> {{ $first['course']->is_assessment ? 'Kerjakan assessment' : 'Lanjut belajar' }}
        </a>
    @else
        <a href="{{ route('course.index') }}" class="lx-btn light"><i class="fas fa-compass" aria-hidden="true"></i> Cari kelas</a>
    @endif
    <div class="lx-stats">
        <a href="{{ route('dashboard.assessments') }}" class="lx-stat"><i class="fas fa-clipboard-check" aria-hidden="true"></i><b>{{ $stats['assessments'] }}</b><span>Assessment</span></a>
        <a href="{{ route('dashboard.courses') }}" class="lx-stat"><i class="fas fa-book-open" aria-hidden="true"></i><b>{{ $stats['courses'] }}</b><span>Kelas diikuti</span></a>
        <div class="lx-stat"><i class="fas fa-circle-check" aria-hidden="true"></i><b>{{ $stats['lessons'] }}</b><span>Materi dipelajari</span></div>
        <div class="lx-stat"><i class="fas fa-trophy" aria-hidden="true"></i><b>{{ $stats['finished'] }}</b><span>Kelas selesai</span></div>
    </div>
    @if($next = $myEvents->first())
        <a href="{{ route('tickets.show', $next) }}" class="lx-next">
            <i class="fas fa-calendar-day" aria-hidden="true"></i>
            <span><small>Event terdekat</small>{{ $next->event->title }} · {{ $next->event->event_date->locale('id')->translatedFormat('l, j F') }}, {{ $next->session->timeLabel() }} {{ $next->event->timezone }}</span>
            <i class="fas fa-chevron-right" aria-hidden="true"></i>
        </a>
    @endif
</section>

<nav class="lx-quick" aria-label="Pintasan">
    <a href="{{ route('dashboard.assessments') }}"><i class="fas fa-key" aria-hidden="true"></i><span><b>Punya kode assessment?</b><small>Masukkan kode dari panitia</small></span></a>
    <a href="{{ route('dashboard.tickets') }}"><i class="fas fa-ticket" aria-hidden="true"></i><span><b>Tiket saya</b><small>{{ $myEvents->isNotEmpty() ? $myEvents->count().' event akan datang' : 'Tiket event yang kamu ikuti' }}</small></span></a>
    <a href="{{ route('course.index') }}"><i class="fas fa-compass" aria-hidden="true"></i><span><b>Katalog kelas</b><small>Cari kelas baru, ada yang gratis</small></span></a>
    <a href="{{ route('events.index') }}"><i class="fas fa-calendar-days" aria-hidden="true"></i><span><b>Event</b><small>Workshop dan webinar terbaru</small></span></a>
</nav>

@unless($user->origin_type)
    {{-- Accounts made before sign-up asked this; the box goes away once answered. --}}
    <form method="POST" action="{{ route('profile.origin') }}" class="lx-alert" x-data="{ type: @js(old('origin_type', '')) }">
        @csrf @method('PUT')
        <div>
            <h2>Kamu belajar atau bekerja di mana?</h2>
            <p class="lx-note">Isi sekali saja.</p>
        </div>
        <div class="lx-origin-fields">
            <label class="sr-only" for="db-origin-type">Kamu saat ini</label>
            <select id="db-origin-type" name="origin_type" x-model="type" required>
                <option value="" disabled>Kamu saat ini…</option>
                @foreach(\App\Models\User::ORIGINS as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @include('partials.institution-picker', ['id' => 'db-institution', 'value' => old('institution'), 'inputClass' => '', 'labelClass' => 'sr-only'])
            <button type="submit" class="lx-btn">Simpan</button>
        </div>
        @if($errors->has('origin_type') || $errors->has('institution'))
            <p role="alert" style="flex-basis:100%;margin:0;color:#dc2626;font-size:.85rem;">{{ $errors->first('origin_type') ?: $errors->first('institution') }}</p>
        @endif
    </form>
@endunless

<div class="lx-grid">
    <div>
        @if($todo->isNotEmpty() || $maganghubCourse)
            <section class="lx-sec" data-tour="todo">
                <h2 class="lx-h2">Perlu dikerjakan <a href="{{ route('dashboard.assessments') }}">Semua assessment</a></h2>
                <div class="lx-card lx-list">
                    @if($maganghubCourse)@include('dashboard._maganghub', ['course' => $maganghubCourse])@endif
                    @foreach($todo as $item)@include('dashboard._assessment-row', $item + ['score' => null])@endforeach
                </div>
            </section>
        @endif

        <section class="lx-sec" data-tour="resume">
            <h2 class="lx-h2">Lanjutkan belajar <a href="{{ route('dashboard.courses') }}">Kelas saya</a></h2>
            @if($continue->isNotEmpty())
                <div class="lx-card lx-list">
                    @foreach($continue as $item)@include('dashboard._course-card', $item)@endforeach
                </div>
            @else
                <div class="lx-card lx-empty-row">
                    <div class="lx-empty-i"><i class="fas fa-book-open" aria-hidden="true"></i></div>
                    <div>
                        <h2>Belum ada kelas yang sedang dipelajari</h2>
                        <p class="lx-note">Pilih kelas dari katalog. Ada juga kelas gratis.</p>
                    </div>
                    <a href="{{ route('course.index') }}" class="lx-btn">Jelajahi kelas</a>
                </div>
            @endif
        </section>

        @if($recommended->isNotEmpty())
            <section class="lx-sec">
                <h2 class="lx-h2">Rekomendasi untukmu <a href="{{ route('course.index') }}">Lihat katalog</a></h2>
                <div class="cc-grid">
                    @foreach($recommended as $course)@include('course._card')@endforeach
                </div>
            </section>
        @endif
    </div>

    <aside class="lx-side">
        @if($user->internship_position)
            <div class="lx-card lx-pad">
                <h2 class="lx-h2">Info magang</h2>
                <dl style="margin:0;display:grid;gap:.6rem;font-size:.86rem;">
                    <div><dt class="lx-note">Company code</dt><dd style="margin:0;font-weight:600;">{{ $user->company_code }}</dd></div>
                    <div><dt class="lx-note">Posisi</dt><dd style="margin:0;font-weight:600;">{{ ucfirst(str_replace('_', ' ', $user->internship_position)) }}</dd></div>
                </dl>
            </div>
        @endif

        <div class="lx-card lx-pad">
            <h2 class="lx-h2">Nilai terakhir</h2>
            {{-- An assessment is a measurement, not an exam: its result is for the reviewers, so no score and no pass/fail reach the participant. --}}
            @forelse($recentTests->reject(fn ($a) => $a->course?->is_assessment) as $attempt)
                @php
                    $state = $attempt->isPending() ? 'wait' : ($attempt->kind === 'pre' ? 'pre' : ($attempt->passed ? 'ok' : 'no'));
                    $label = ['wait' => 'Sedang dinilai', 'pre' => 'Nilai awal', 'ok' => 'Lulus', 'no' => 'Belum lulus'][$state];
                @endphp
                <div class="lx-score">
                    <div class="lx-score-n {{ $state }}">{{ $state === 'wait' ? '…' : $attempt->score }}</div>
                    <div class="lx-score-i">
                        <b>{{ $attempt->kind === 'pre' ? 'Pre-test' : ($attempt->course?->is_assessment ? 'Assessment' : 'Post-test') }} · {{ $attempt->section?->title }}</b>
                        <small>{{ $label }} · {{ $attempt->course?->title }}</small>
                    </div>
                </div>
            @empty
                <p class="lx-note">Nilai tes kelas akan muncul di sini. Hasil assessment disampaikan oleh panitia.</p>
            @endforelse
        </div>

        <div class="lx-card lx-pad" data-tour="events">
            <h2 class="lx-h2">Event saya</h2>
            @forelse($myEvents as $reg)
                <div class="lx-ev">
                    <div class="lx-ev-d"><b>{{ $reg->event->event_date->format('j') }}</b><span>{{ $reg->event->event_date->locale('id')->translatedFormat('M') }}</span></div>
                    <div style="min-width:0;">
                        <a class="lx-item-t" style="font-size:.88rem;" href="{{ route('tickets.show', $reg) }}">{{ $reg->event->title }}</a>
                        <div class="lx-meta">{{ $reg->session->label }} · {{ $reg->session->timeLabel() }} {{ $reg->event->timezone }} · {{ $reg->event->isOnline() ? 'Online' : $reg->event->venue }}</div>
                        @if($reg->event->isOnline() && $reg->event->meeting_url)
                            <a class="lx-btn" style="margin-top:.5rem;min-height:38px;padding:.4rem .8rem;font-size:.8rem;background:#6d4ed8;" href="{{ $reg->event->meeting_url }}" target="_blank" rel="noopener"><i class="fas fa-video" aria-hidden="true"></i> Masuk acara</a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="lx-note">Belum ada event yang kamu ikuti.</p>
            @endforelse
            <a href="{{ route('dashboard.tickets') }}" style="display:inline-block;margin-top:.75rem;font-size:.85rem;font-weight:600;color:var(--blue);text-decoration:none;">Semua tiket <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
@include('partials.tour-assets')
<script>
KATour.page('student-dashboard', [
  { popover: { title: 'Selamat datang di Ray Academy!', description: 'Ini beranda belajarmu. Menu di kiri (atau di bawah layar HP) membawamu ke Assessment, Kelas Saya, dan Profil.' } },
  { element: '[data-tour="stats"]', popover: { title: 'Ringkasan', description: 'Jumlah assessment, kelas, materi yang sudah dipelajari, dan kelas yang selesai. Tombol putih langsung membawamu ke tugas berikutnya.', side: 'bottom' } },
  { element: '[data-tour="resume"]', popover: { title: 'Lanjutkan belajar', description: 'Kelas yang sedang kamu pelajari beserta langkah berikutnya.', side: 'top' } },
  { popover: { title: 'Cara belajar', description: 'Setiap modul dimulai dengan pre-test, lalu materi berurutan, lalu post-test. Tombol Panduan di pojok kanan bawah bisa diklik kapan saja.' } }
]);
</script>
@endpush
