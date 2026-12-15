@extends('layouts.learner')
@section('title', 'Beranda')

@section('content')
@php
    $hour = now()->hour;
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
@endphp

@unless($user->origin_type)
    {{-- Accounts made before sign-up asked this; the box goes away once answered. --}}
    <form method="POST" action="{{ route('profile.origin') }}" class="db-box db-origin" x-data="{ type: @js(old('origin_type', '')) }">
        @csrf @method('PUT')
        <div>
            <h2 class="db-h2">Kamu belajar dari mana?</h2>
            <p class="db-sub" style="font-size:.86rem;">Isi sekali saja, supaya kami tahu asal kampus atau kantor peserta.</p>
        </div>
        <div class="db-origin-fields">
            <label class="sr-only" for="db-origin-type">Kamu saat ini</label>
            <select id="db-origin-type" name="origin_type" x-model="type" required>
                <option value="" disabled>Kamu saat ini…</option>
                @foreach(\App\Models\User::ORIGINS as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @include('partials.institution-picker', ['id' => 'db-institution', 'value' => old('institution'), 'inputClass' => '', 'labelClass' => 'sr-only'])
            <button type="submit" class="db-btn">Simpan</button>
        </div>
        @if($errors->has('origin_type') || $errors->has('institution'))
            <p class="db-origin-error" role="alert">{{ $errors->first('origin_type') ?: $errors->first('institution') }}</p>
        @endif
    </form>
@endunless


<div class="db-hero-grid">
    <div class="db-me">
        <div class="db-avatar" aria-hidden="true">@if($user->avatarUrl())<img src="{{ $user->avatarUrl() }}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">@else{{ $user->initials() }}@endif</div>
        <div>
            <p class="db-greet">{{ $greeting }},</p>
            <h1 class="db-hello">{{ $user->name }}</h1>
            <p class="db-sub">
                @if($todo->isNotEmpty())
                    Ada <strong>{{ $todo->count() }} assessment</strong> yang perlu kamu kerjakan.
                @elseif($resume)
                    Kamu sedang mengikuti <strong>{{ $resume['course']->title }}</strong>. Ayo lanjutkan!
                @else
                    {{ $user->origin() ? $user->origin().' · ' : '' }}Ayo mulai belajar hari ini.
                @endif
            </p>
        </div>
    </div>
    <div class="db-stats" data-tour="stats">
        <a href="{{ route('dashboard.assessments') }}" class="db-stat c4" style="text-decoration:none;"><i class="fas fa-clipboard-check" aria-hidden="true"></i><strong>{{ $stats['assessments'] }}</strong><span>Assessment</span></a>
        <a href="{{ route('dashboard.courses') }}" class="db-stat c1" style="text-decoration:none;"><i class="fas fa-book-open" aria-hidden="true"></i><strong>{{ $stats['courses'] }}</strong><span>Kelas diikuti</span></a>
        <div class="db-stat c2"><i class="fas fa-play" aria-hidden="true"></i><strong>{{ $stats['lessons'] }}</strong><span>Materi dipelajari</span></div>
        <div class="db-stat c3"><i class="fas fa-trophy" aria-hidden="true"></i><strong>{{ $stats['finished'] }}</strong><span>Kelas selesai</span></div>
    </div>
</div>

<div class="db-body" style="padding-top:0;">
    <div>
            @if($next = $myEvents->first())
                {{-- The nearest event goes on top: on phones the sidebar list sits below the courses. --}}
                <div class="db-evnext">
                    <div class="db-evnext-date"><b>{{ $next->event->event_date->format('j') }}</b><span>{{ $next->event->event_date->locale('id')->translatedFormat('M') }}</span></div>
                    <div class="db-evnext-info">
                        <small>{{ $next->event->event_date->isToday() ? 'Event hari ini' : 'Event berikutnya' }}</small>
                        <b>{{ $next->event->title }}</b>
                        <span>{{ $next->session->label }} · {{ $next->session->timeLabel() }} {{ $next->event->timezone }} · {{ $next->event->isOnline() ? 'Online' : $next->event->venue }}</span>
                    </div>
                    @if($next->event->isOnline() && $next->event->meeting_url)
                        <a href="{{ $next->event->meeting_url }}" target="_blank" rel="noopener" class="db-btn" style="background:#6d4ed8;"><i class="fas fa-video" aria-hidden="true"></i> Masuk acara</a>
                    @else
                        <a href="{{ route('tickets.show', $next) }}" class="db-btn ghost">Lihat tiket</a>
                    @endif
                </div>
            @endif


        @if($todo->isNotEmpty() || $maganghubCourse)
            <section data-tour="todo" style="margin-bottom:2.25rem;">
                <h2 class="db-h2">Perlu dikerjakan</h2>
                <div class="db-list">
                    @if($maganghubCourse)
                        @include('dashboard._maganghub', ['course' => $maganghubCourse])
                    @endif
                    @foreach($todo as $item)
                        @include('dashboard._assessment-row', $item + ['score' => null])
                    @endforeach
                </div>
            </section>
        @endif

            @if($resume)
                @php
                    $p = $resume['progress'];
                    $nextSectionId = $p->nextStep()['section']->id ?? null;
                    $modules = $p->sections->map(function ($section) use ($p, $nextSectionId) {
                        $steps = $p->steps->filter(fn ($step) => $step['section']->id === $section->id);
                        $done = $steps->filter(fn ($step) => $p->isStepDone($step))->count();

                        return ['title' => $section->title, 'state' => $steps->isNotEmpty() && $done === $steps->count() ? 'done' : ($section->id === $nextSectionId ? 'now' : 'lock')];
                    });
                    $current = $modules->search(fn ($m) => $m['state'] === 'now');
                @endphp
                <h2 class="db-h2">Lanjutkan belajar</h2>
                <div class="db-box db-resume" data-tour="resume">
                    <a href="{{ route('course.show', $resume['course']->slug) }}" class="db-resume-thumb" tabindex="-1" aria-hidden="true">
                        @if($resume['course']->thumbnail_url)<img src="{{ $resume['course']->thumbnail_url }}" alt="">@endif
                    </a>
                    <div class="db-resume-body">
                        <div>
                            @if($resume['course']->category)<div class="db-cat">{{ $resume['course']->category->name }}</div>@endif
                            <h3 class="db-resume-title">{{ $resume['course']->title }}</h3>
                        </div>
                        <div class="db-nextbox">
                            <i class="fas fa-play" aria-hidden="true"></i>
                            <div><small>Langkah berikutnya</small><b>{{ $p->nextStepLabel() }}</b></div>
                        </div>
                        <div>
                            <div class="db-mods" role="img" aria-label="{{ $modules->where('state', 'done')->count() }} dari {{ $modules->count() }} modul selesai">
                                @foreach($modules as $m)<span class="{{ $m['state'] }}" title="{{ $m['title'] }}"></span>@endforeach
                            </div>
                            <div class="db-mods-meta">
                                <span>{{ $current !== false ? 'Sedang di modul '.($current + 1).' dari '.$modules->count() : $modules->count().' modul' }}</span>
                                <strong>{{ $p->percent() }}% selesai</strong>
                            </div>
                        </div>
                        <div>
                            <a href="{{ route('course.learn', $resume['course']->slug) }}" class="db-btn">
                                <i class="fas fa-play" aria-hidden="true"></i> {{ $p->percent() > 0 ? ('Lanjut Belajar') : 'Mulai Belajar' }}
                            </a>
                        </div>
                    </div>
                </div>
            @endif


        @if($recommended->isNotEmpty())
            <h2 class="db-h2">Rekomendasi untukmu</h2>
            <div class="cc-grid">
                @foreach($recommended as $course)
                    @include('course._card')
                @endforeach
            </div>
        @endif
    </div>

    <aside class="db-side">
            @if($user->internship_position)
                <div class="db-box">
                    <h3><i class="fas fa-briefcase" aria-hidden="true"></i> Info Magang</h3>
                    <ol class="db-steps">
                        <li><i class="fas fa-building" style="background:#e3f0fb;color:#1474bc;" aria-hidden="true"></i><span><b>{{ $user->company_code }}</b>Company Code</span></li>
                        <li><i class="fas fa-briefcase" style="background:#dff6ec;color:#0f8a5f;" aria-hidden="true"></i><span><b>{{ ucfirst(str_replace('_', ' ', $user->internship_position)) }}</b>Posisi Magang</span></li>
                        <li><i class="fas fa-envelope" style="background:#fff1db;color:#b45f06;" aria-hidden="true"></i><span><b style="word-break: break-all;">{{ $user->email }}</b>Email</span></li>
                        <li><i class="fas fa-phone" style="background:#efeafe;color:#6d4ed8;" aria-hidden="true"></i><span><b>{{ $user->phone }}</b>Nomor Telepon</span></li>
                    </ol>
                </div>
            @endif

                <div class="db-box">
                    <h3><i class="fas fa-chart-line" aria-hidden="true"></i> Nilai tes terakhir</h3>
                    @forelse($recentTests as $attempt)
                        @php
                            $state = $attempt->isPending() ? 'wait' : ($attempt->kind === 'pre' ? 'pre' : ($attempt->passed ? 'ok' : 'no'));
                            $label = ['wait' => 'Sedang diverifikasi', 'pre' => 'Nilai awal', 'ok' => 'Lulus', 'no' => 'Belum lulus'][$state];
                        @endphp
                        <div class="db-test">
                            <div class="db-score {{ $state }}">{{ $state === 'wait' ? '…' : $attempt->score }}</div>
                            <div class="db-test-info">
                                <b>{{ $attempt->kind === 'pre' ? 'Pre-test' : ($attempt->course?->is_assessment ? 'Assessment' : 'Post-test') }} · {{ $attempt->section?->title }}</b>
                                <small>{{ $attempt->course?->title }}</small>
                                <em class="{{ $state }}">{{ $label }}</em>
                            </div>
                        </div>
                    @empty
                        <p class="db-note" style="font-size:.85rem;margin:0;">Nilai pre-test dan post-test akan muncul di sini setelah kamu mengerjakannya.</p>
                    @endforelse
                </div>

            <div class="db-box" data-tour="events">
                <h3><i class="fas fa-calendar-days" aria-hidden="true"></i> Event saya</h3>
                @forelse($myEvents as $reg)
                    <div class="db-ev">
                        <div class="db-ev-date"><b>{{ $reg->event->event_date->format('j') }}</b><span>{{ $reg->event->event_date->locale('id')->translatedFormat('M') }}</span></div>
                        <div class="db-ev-info">
                            <a class="t" href="{{ route('tickets.show', $reg) }}">{{ $reg->event->title }}</a>
                            <small>{{ $reg->session->label }} · {{ $reg->session->timeLabel() }} {{ $reg->event->timezone }}</small>
                            <small>{{ $reg->event->isOnline() ? 'Online' : $reg->event->venue }}</small>
                            @if($reg->event->isOnline() && $reg->event->meeting_url)
                                <a class="db-ev-go" href="{{ $reg->event->meeting_url }}" target="_blank" rel="noopener"><i class="fas fa-video" aria-hidden="true"></i> Masuk acara</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="db-note" style="font-size:.85rem;margin:0;">Kamu belum mendaftar event. Ada kelas praktik dan workshop gratis, offline maupun online.</p>
                @endforelse
                <a href="{{ route('events.index') }}" class="db-ev-more">{{ $myEvents->isEmpty() ? 'Lihat event mendatang' : 'Lihat event lainnya' }} <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            </div>

            @if($user->internship_position === null)
            <div class="db-box">
                <h3><i class="fas fa-route" aria-hidden="true"></i> Cara belajar di sini</h3>
                <ol class="db-steps">
                    <li><i class="fas fa-clipboard-list" style="background:#e3f0fb;color:#1474bc;" aria-hidden="true"></i><span><b>Pre-test</b>Ukur pemahaman awalmu di tiap modul.</span></li>
                    <li><i class="fas fa-play" style="background:#dff6ec;color:#0f8a5f;" aria-hidden="true"></i><span><b>Pelajari materi</b>Tonton video dan baca materi secara berurutan.</span></li>
                    <li><i class="fas fa-clipboard-check" style="background:#fff1db;color:#b45f06;" aria-hidden="true"></i><span><b>Post-test</b>Lulus post-test supaya modul berikutnya terbuka.</span></li>
                    <li><i class="fas fa-trophy" style="background:#efeafe;color:#6d4ed8;" aria-hidden="true"></i><span><b>Selesaikan kelas</b>Tuntaskan semua modul sampai akhir.</span></li>
                </ol>
            </div>
            @endif
    </aside>
</div>
@endsection

@push('scripts')
@include('partials.tour-assets')
<script>
KATour.page('student-dashboard', [
  { popover: { title: 'Selamat datang di Ray Academy!', description: 'Ini beranda belajarmu. Menu di kiri (atau di bawah layar HP) membawamu ke Assessment, Kelas Saya, dan Profil.' } },
  { element: '[data-tour="stats"]', popover: { title: 'Ringkasan belajar', description: 'Jumlah kelas, materi yang sudah dipelajari, modul yang sudah lulus post-test, dan kelas yang selesai.', side: 'bottom' } },
  { element: '[data-tour="resume"]', popover: { title: 'Lanjutkan belajar', description: 'Kelas yang sedang kamu pelajari dan langkah berikutnya. Garis berwarna menunjukkan modul yang sudah selesai. Klik tombolnya untuk langsung lanjut.', side: 'bottom' } },
  { element: '[data-tour="todo"]', popover: { title: 'Perlu dikerjakan', description: 'Assessment yang diberikan untukmu dan belum selesai muncul di sini.', side: 'bottom' } },
  { popover: { title: 'Cara belajar', description: 'Setiap modul dimulai dengan pre-test, lalu materi video/bacaan berurutan, lalu post-test. Tombol Panduan di pojok kanan bawah bisa diklik kapan saja.' } }
]);
</script>
@endpush
