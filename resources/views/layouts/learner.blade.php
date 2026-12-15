<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Ruang Belajar') - Ray Academy</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
:root { --blue:#1474bc; --blue-d:#0d5a96; --blue-xl:#e8f4fd; --ink:#0a1628; --ink-2:#2d3a4e; --muted:#6b7a92; --border:#e4eaf2; --surf:#f7f9fc; --white:#fff; --accent:#10b981; --acc-bg:#ecfdf5; }
*, *::before, *::after { box-sizing:border-box; }
body { margin:0; font-family:'DM Sans',sans-serif; color:var(--ink); background:var(--surf); -webkit-font-smoothing:antialiased; }
h1,h2,h3,h4 { font-family:'Sora',sans-serif; }

/* Learner frame: sidebar on wide screens, top bar + bottom bar on phones. No site header or footer. */
.ln { min-height:100vh; display:grid; grid-template-columns:248px minmax(0,1fr); background:linear-gradient(to right, #fff 248px, transparent 248px); }
.ln-side { position:sticky; top:0; height:100vh; display:flex; flex-direction:column; gap:.25rem; padding:1.25rem .9rem; background:#fff; border-right:1px solid var(--border); overflow-y:auto; }
.ln-logo { display:block; padding:.25rem .6rem 1.1rem; }
.ln-logo img { height:40px; display:block; }
.ln-label { margin:1rem .75rem .35rem; font-size:.7rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); }
.ln-link { display:flex; align-items:center; gap:.75rem; min-height:44px; padding:.55rem .75rem; border-radius:12px; color:var(--ink-2); font-weight:600; font-size:.92rem; text-decoration:none; transition:background .15s, color .15s; }
.ln-link i { width:20px; text-align:center; color:var(--muted); }
.ln-link:hover { background:var(--surf); color:var(--ink); }
.ln-link.on { background:var(--blue-xl); color:var(--blue-d); }
.ln-link.on i { color:var(--blue); }
.ln-link:focus-visible, .ln-tab:focus-visible, .ln-me:focus-visible { outline:2px solid var(--blue); outline-offset:2px; }
.ln-foot { margin-top:auto; padding-top:1rem; border-top:1px solid var(--border); }
.ln-me { display:flex; align-items:center; gap:.65rem; padding:.5rem .6rem; border-radius:12px; color:var(--ink); text-decoration:none; }
.ln-me:hover { background:var(--surf); }
.ln-me b { display:block; font-size:.86rem; line-height:1.25; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ln-me small { display:block; font-size:.74rem; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ln-me > span { min-width:0; }
.ln-ava { width:38px; height:38px; flex-shrink:0; border-radius:50%; background:var(--blue); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Sora',sans-serif; font-weight:700; font-size:.85rem; overflow:hidden; }
.ln-ava img { width:100%; height:100%; object-fit:cover; }
.ln-out { width:100%; border:0; background:none; font:inherit; cursor:pointer; text-align:left; }
.ln-main { min-width:0; display:flex; flex-direction:column; }
.ln-top { display:none; }
.ln-content { width:100%; max-width:1180px; margin:0 auto; padding:2rem 2rem 4rem; }
.ln-tabs { display:none; }
.ln-title { font-size:clamp(1.35rem,2.6vw,1.7rem); font-weight:700; letter-spacing:-.02em; margin:0 0 .3rem; }
.ln-lead { color:#4b5b73; font-size:.93rem; margin:0 0 1.5rem; }
@media (max-width: 960px) {
    .ln { grid-template-columns:minmax(0,1fr); background:none; }
    .ln-side { display:none; }
    .ln-top { display:flex; align-items:center; justify-content:space-between; gap:1rem; position:sticky; top:0; z-index:40; height:60px; padding:0 1rem; background:rgba(255,255,255,.92); backdrop-filter:blur(12px); border-bottom:1px solid var(--border); }
    .ln-top img { height:34px; display:block; }
    .ln-top .ln-ava img { height:100%; }
    .ln-pop { position:absolute; right:0; top:calc(100% + 8px); width:220px; padding:.4rem; background:#fff; border:1px solid var(--border); border-radius:14px; box-shadow:0 12px 32px rgba(10,22,40,.14); }
    .ln-content { padding:1.25rem 1rem calc(88px + env(safe-area-inset-bottom)); }
    .ln-tabs { display:grid; grid-template-columns:repeat(4,1fr); position:fixed; left:0; right:0; bottom:0; z-index:40; padding:.35rem .25rem calc(.35rem + env(safe-area-inset-bottom)); background:#fff; border-top:1px solid var(--border); box-shadow:0 -4px 16px rgba(10,22,40,.06); }
    .ln-tab { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.2rem; min-height:52px; border-radius:12px; color:var(--muted); font-size:.7rem; font-weight:700; text-decoration:none; }
    .ln-tab i { font-size:1.1rem; }
    .ln-tab.on { color:var(--blue); }
}
@media (prefers-reduced-motion: reduce) { .ln-link { transition:none; } }

/* Shared learner blocks */
.db-origin { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; padding:1.1rem 1.25rem; margin:0 0 1.75rem; background:#fffbeb; border-color:#fcd34d; }
.db-hero-grid { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:2rem; align-items:center; margin-bottom:2rem; }
@media (max-width: 1180px) { .db-hero-grid { grid-template-columns:minmax(0,1fr); } }
.db-group { margin:0 0 1.5rem; }
.ln-content .cc-grid { grid-template-columns:repeat(auto-fill, minmax(230px, 1fr)); }
@media (max-width:560px) { .ln-content .cc-grid { grid-template-columns:repeat(2, 1fr); } }
.db-group-h { display:flex; align-items:center; gap:.5rem; margin:0 0 .65rem; font-size:.8rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; }
.db-group-h b { color:var(--ink); }
.db-h2 { font-family:'Sora',sans-serif; font-size:1.15rem; font-weight:700; color:var(--ink); margin:0 0 1rem; }
.db-box { background:#fff; border:1px solid var(--border); border-radius:18px; }
.db-note { color:var(--muted); font-size:.9rem; }

/* Greeting */
.db-me { display:flex; align-items:center; gap:1.1rem; }
.db-avatar { width:64px; height:64px; flex-shrink:0; border-radius:50%; background:var(--blue); color:#fff; font-family:'Sora',sans-serif; font-weight:700; font-size:1.4rem; display:flex; align-items:center; justify-content:center; box-shadow:0 0 0 4px #fff; }
.db-greet { color:var(--muted); font-size:.92rem; margin:0; }
.db-hello { font-family:'Sora',sans-serif; font-size:clamp(1.45rem,3vw,1.9rem); font-weight:700; letter-spacing:-.02em; color:var(--ink); margin:.1rem 0 .3rem; }
.db-sub { color:#4b5b73; font-size:.93rem; margin:0; }
.db-sub strong { color:var(--ink); }
.db-stats { display:grid; grid-template-columns:repeat(4,minmax(120px,1fr)); gap:.75rem; }
.db-stat { background:#fff; border-radius:16px; padding:1rem; box-shadow:0 1px 2px rgba(10,22,40,.05); display:flex; flex-direction:column; gap:.15rem; }
.db-stat i { width:36px; height:36px; border-radius:12px; display:inline-flex; align-items:center; justify-content:center; font-size:.9rem; margin-bottom:.45rem; }
.db-stat strong, .db-score, .db-prog-line strong, .db-mods-meta strong { font-variant-numeric:tabular-nums; }
.db-stat strong { font-family:'Sora',sans-serif; font-size:1.5rem; line-height:1.1; color:var(--ink); }
.db-stat span { font-size:.78rem; color:var(--muted); line-height:1.3; }
.db-stat.c1 i { background:#e3f0fb; color:#1474bc; }
.db-stat.c2 i { background:#dff6ec; color:#0f8a5f; }
.db-stat.c3 i { background:#fff1db; color:#b45f06; }
.db-stat.c4 i { background:#efeafe; color:#6d4ed8; }

/* Origin prompt */
.db-origin .db-h2 { margin-bottom:.2rem; font-size:1.02rem; }
.db-origin-fields { display:flex; flex-wrap:wrap; gap:.5rem; flex:1 1 22rem; justify-content:flex-end; }
.db-origin-fields select, .db-origin-fields input { padding:.65rem .85rem; border:1px solid var(--border); border-radius:12px; font:inherit; font-size:.9rem; background:#fff; min-width:0; flex:1 1 10rem; min-height:44px; }
.db-origin-fields .ip { flex:1 1 12rem; min-width:0; }
.db-origin-fields .ip input { width:100%; }
.db-origin-error { flex-basis:100%; margin:0; color:#dc2626; font-size:.85rem; }

/* Buttons */
.db-btn { display:inline-flex; align-items:center; justify-content:center; gap:.5rem; min-height:44px; padding:.65rem 1.3rem; background:var(--blue); color:#fff; font-weight:700; font-size:.9rem; border:0; border-radius:12px; text-decoration:none; cursor:pointer; transition:background .2s; white-space:nowrap; }
.db-btn:hover { background:var(--blue-d); color:#fff; }
.db-btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--border); }
.db-btn.ghost:hover { background:var(--surf); color:var(--ink); }
.db-btn.warn { background:#d97706; }
.db-btn.warn:hover { background:#b45309; }
.db-btn:focus-visible, .db-tab:focus-visible, .db-row a:focus-visible, .db-origin-fields :focus-visible { outline:2px solid var(--blue); outline-offset:2px; }

.db-body { display:grid; grid-template-columns:minmax(0,1fr) 340px; gap:2rem; align-items:start; padding:2rem 0 1rem; }

/* Continue learning */
.db-resume { display:grid; grid-template-columns:300px minmax(0,1fr); overflow:hidden; box-shadow:0 10px 30px rgba(10,22,40,.07); margin-bottom:2.25rem; }
.db-resume-thumb { position:relative; display:block; background:linear-gradient(135deg,#1474bc,#10b981); min-height:100%; }
.db-resume-thumb img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
.db-resume-body { padding:1.4rem 1.5rem; display:flex; flex-direction:column; gap:.75rem; }
.db-cat { font-size:.72rem; font-weight:700; color:var(--blue); text-transform:uppercase; letter-spacing:.05em; }
.db-resume-title { font-family:'Sora',sans-serif; font-size:1.25rem; font-weight:700; line-height:1.3; color:var(--ink); margin:.15rem 0 0; }
.db-nextbox { display:flex; gap:.75rem; align-items:center; background:var(--blue-xl); border-radius:12px; padding:.7rem .9rem; }
.db-nextbox i { width:32px; height:32px; flex-shrink:0; border-radius:50%; background:#fff; color:var(--blue); display:flex; align-items:center; justify-content:center; font-size:.75rem; }
.db-nextbox small { display:block; font-size:.72rem; color:var(--muted); }
.db-nextbox b { display:block; font-size:.88rem; color:var(--ink); line-height:1.35; }
.db-mods { display:flex; gap:4px; }
.db-mods span { flex:1; height:8px; border-radius:999px; background:#e4eaf2; }
.db-mods span.done { background:#10b981; }
.db-mods span.now { background:var(--blue); }
.db-mods-meta { display:flex; justify-content:space-between; gap:1rem; font-size:.78rem; color:var(--muted); margin-top:.4rem; }
.db-mods-meta strong { color:var(--ink); }

/* My courses */
.db-tabs { display:flex; gap:1.5rem; border-bottom:1px solid var(--border); margin-bottom:1rem; overflow-x:auto; }
.db-tab { background:none; border:0; border-bottom:3px solid transparent; padding:.6rem 0; font:inherit; font-weight:600; font-size:.9rem; color:var(--muted); cursor:pointer; white-space:nowrap; min-height:44px; }
.db-tab:hover { color:var(--ink); }
.db-tab.on { color:var(--ink); border-color:var(--blue); }
.db-tab.warn.on { border-color:#d97706; }
.db-tab b { display:inline-block; min-width:1.5rem; padding:0 .4rem; margin-left:.3rem; border-radius:999px; background:var(--surf); font-size:.75rem; color:var(--muted); }
.db-list { display:flex; flex-direction:column; gap:.85rem; }
.db-row { display:grid; grid-template-columns:168px minmax(0,1fr) auto; gap:1.1rem; align-items:center; padding:.85rem; background:#fff; border:1px solid var(--border); border-radius:16px; transition:box-shadow .2s, border-color .2s; }
.db-row:hover { box-shadow:0 8px 24px rgba(10,22,40,.08); border-color:#d3dde9; }
.db-row-thumb { position:relative; display:block; aspect-ratio:16/9; border-radius:12px; overflow:hidden; background:linear-gradient(135deg,#1474bc,#10b981); }
.db-row-thumb img { width:100%; height:100%; object-fit:cover; display:block; }
.db-row-info { min-width:0; }
.db-row-title { font-family:'Sora',sans-serif; font-size:.98rem; font-weight:700; line-height:1.35; margin:.15rem 0 .3rem; }
.db-row-title a { color:var(--ink); text-decoration:none; }
.db-row-title a:hover { color:var(--blue); }
.db-row-next { font-size:.8rem; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-bottom:.55rem; }
.db-prog-line { display:flex; align-items:center; gap:.6rem; font-size:.78rem; color:var(--muted); }
.db-prog { flex:1; max-width:260px; height:7px; background:#e4eaf2; border-radius:999px; overflow:hidden; }
.db-prog div { height:100%; background:var(--blue); border-radius:999px; }
.db-prog.done div { background:#10b981; }
.db-prog-line strong { color:var(--ink); }
.db-badge { display:inline-flex; align-items:center; gap:.3rem; font-size:.72rem; font-weight:700; padding:.2rem .55rem; border-radius:999px; }
.db-badge.done { background:#dcfce7; color:#15803d; }
.db-badge.warn { background:#fef3c7; color:#92400e; }
.db-empty { text-align:center; background:#fff; border:2px dashed var(--border); border-radius:18px; padding:2.75rem 1.5rem; }
.db-empty-icon { width:64px; height:64px; margin:0 auto .9rem; border-radius:50%; background:var(--blue-xl); color:var(--blue); display:flex; align-items:center; justify-content:center; font-size:1.5rem; }

/* Sidebar */
.db-side { display:flex; flex-direction:column; gap:1.25rem; }
.db-side .db-box { padding:1.25rem; }
.db-side h3 { font-family:'Sora',sans-serif; font-size:1rem; font-weight:700; color:var(--ink); margin:0 0 .9rem; display:flex; align-items:center; gap:.5rem; }
.db-side h3 i { color:var(--blue); }
.db-test { display:flex; align-items:center; gap:.8rem; padding:.7rem 0; border-top:1px solid var(--border); }
.db-test:first-of-type { border-top:0; padding-top:0; }
.db-score { width:46px; height:46px; flex-shrink:0; border-radius:50%; display:flex; align-items:center; justify-content:center; font-family:'Sora',sans-serif; font-weight:700; font-size:.95rem; border:3px solid #cfe3f5; color:var(--blue); }
.db-score.ok { border-color:#86efac; color:#15803d; }
.db-score.no { border-color:#fca5a5; color:#b91c1c; }
.db-score.wait { border-color:#fcd34d; color:#92400e; font-size:.8rem; }
.db-test-info { flex:1; min-width:0; }
.db-test-info b { display:block; font-size:.85rem; color:var(--ink); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.db-test-info small { display:block; font-size:.75rem; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.db-test-info em { font-style:normal; font-size:.72rem; font-weight:700; }
.db-test-info em.ok { color:#15803d; }
.db-test-info em.no { color:#b91c1c; }
.db-test-info em.wait { color:#92400e; }
.db-test-info em.pre { color:var(--blue); }
.db-steps { margin:0; padding:0; display:flex; flex-direction:column; gap:.9rem; }
.db-steps li { list-style:none; display:flex; gap:.75rem; align-items:flex-start; font-size:.85rem; color:#4b5b73; line-height:1.45; }
.db-steps li i { width:34px; height:34px; flex-shrink:0; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:.85rem; }
.db-steps li b { display:block; color:var(--ink); font-size:.88rem; }
.db-evnext { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; padding:1rem 1.15rem; margin-bottom:2rem; border-radius:18px; background:linear-gradient(135deg,#eef4ff,#f3efff); border:1px solid #dcd3fb; }
.db-evnext-date { width:56px; flex-shrink:0; border-radius:14px; background:#fff; text-align:center; padding:.45rem 0; line-height:1.1; box-shadow:0 2px 8px rgba(10,22,40,.06); }
.db-evnext-date b { display:block; font-family:'Sora',sans-serif; font-size:1.35rem; color:var(--ink); }
.db-evnext-date span { font-size:.68rem; font-weight:700; text-transform:uppercase; color:#6d4ed8; }
.db-evnext-info { flex:1 1 14rem; min-width:0; }
.db-evnext-info small { display:block; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#6d4ed8; }
.db-evnext-info b { display:block; font-family:'Sora',sans-serif; font-size:1.02rem; color:var(--ink); margin:.1rem 0; }
.db-evnext-info span { font-size:.82rem; color:var(--muted); }
@media (max-width:720px) { .db-evnext .db-btn { width:100%; } }
.db-ev { display:flex; gap:.8rem; padding:.75rem 0; border-top:1px solid var(--border); }
.db-ev:first-of-type { border-top:0; padding-top:0; }
.db-ev-date { width:48px; flex-shrink:0; border-radius:12px; background:var(--blue-xl); text-align:center; padding:.35rem 0; line-height:1.1; }
.db-ev-date b { display:block; font-family:'Sora',sans-serif; font-size:1.15rem; color:var(--ink); }
.db-ev-date span { font-size:.64rem; font-weight:700; text-transform:uppercase; color:var(--blue); }
.db-ev-info { flex:1; min-width:0; }
.db-ev-info a.t { display:block; font-weight:700; font-size:.88rem; color:var(--ink); text-decoration:none; line-height:1.35; }
.db-ev-info a.t:hover { color:var(--blue); }
.db-ev-info small { display:block; font-size:.76rem; color:var(--muted); margin-top:.15rem; }
.db-ev-go { display:inline-flex; align-items:center; gap:.35rem; margin-top:.45rem; min-height:36px; padding:.35rem .8rem; border-radius:10px; background:#6d4ed8; color:#fff; font-size:.78rem; font-weight:700; text-decoration:none; }
.db-ev-go:hover { background:#5b3cc4; color:#fff; }
.db-ev-more { display:inline-block; margin-top:.8rem; font-size:.82rem; font-weight:700; color:var(--blue); text-decoration:none; }
.db-ev-more:hover { text-decoration:underline; }

@media (prefers-reduced-motion: reduce) { .db-row, .db-btn { transition:none; } }
@media (max-width: 1024px) {
    .db-body { grid-template-columns:minmax(0,1fr); }
}
@media (max-width: 720px) {
    .db-stats { grid-template-columns:1fr 1fr; }
    .db-resume { grid-template-columns:minmax(0,1fr); }
    .db-resume-thumb { aspect-ratio:16/9; }
    .db-row { grid-template-columns:110px minmax(0,1fr); }
    .db-row > .db-btn { grid-column:1 / -1; }
    .db-avatar { width:52px; height:52px; font-size:1.15rem; }
}
    </style>
    @stack('styles')
</head>
@php
    $me = auth()->user();
    $menu = [
        ['dashboard', 'fa-house', 'Beranda'],
        ['dashboard.assessments', 'fa-clipboard-check', 'Assessment'],
        ['dashboard.courses', 'fa-book-open', 'Kelas Saya'],
        ['profile.index', 'fa-user', 'Profil'],
    ];
    $active = fn ($route) => $route === 'profile.index' ? request()->routeIs('profile.*') : request()->routeIs($route);
@endphp
<body>
<div class="ln">
    <aside class="ln-side" aria-label="Menu peserta">
        <a href="{{ route('dashboard') }}" class="ln-logo"><img src="{{ asset('logo.png') }}" alt="Ray Academy"></a>
        <nav>
            @foreach($menu as [$route, $icon, $label])
                <a href="{{ route($route) }}" class="ln-link {{ $active($route) ? 'on' : '' }}" @if($active($route)) aria-current="page" @endif>
                    <i class="fas {{ $icon }}" aria-hidden="true"></i> {{ $label }}
                </a>
            @endforeach
            <p class="ln-label">Jelajahi</p>
            <a href="{{ route('course.index') }}" class="ln-link"><i class="fas fa-compass" aria-hidden="true"></i> Katalog kelas</a>
            <a href="{{ route('events.index') }}" class="ln-link"><i class="fas fa-calendar-days" aria-hidden="true"></i> Event</a>
            <a href="{{ url('/') }}" class="ln-link"><i class="fas fa-globe" aria-hidden="true"></i> Halaman utama</a>
        </nav>
        <div class="ln-foot">
            <a href="{{ route('profile.index') }}" class="ln-me">
                <span class="ln-ava" aria-hidden="true">@if($me->avatarUrl())<img src="{{ $me->avatarUrl() }}" alt="">@else{{ $me->initials() }}@endif</span>
                <span><b>{{ $me->name }}</b><small>{{ $me->origin() ?? $me->email }}</small></span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="ln-link ln-out"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Keluar</button>
            </form>
        </div>
    </aside>

    <div class="ln-main">
        <header class="ln-top">
            <a href="{{ route('dashboard') }}"><img src="{{ asset('logo.png') }}" alt="Ray Academy"></a>
            <div x-data="{ open: false }" style="position:relative;" @click.outside="open = false" @keydown.escape="open = false">
                <button type="button" class="ln-ava" style="border:0;cursor:pointer;" @click="open = !open" :aria-expanded="open" aria-label="Menu akun">@if($me->avatarUrl())<img src="{{ $me->avatarUrl() }}" alt="">@else{{ $me->initials() }}@endif</button>
                <div class="ln-pop" x-show="open" x-cloak>
                    <a href="{{ route('profile.index') }}" class="ln-link"><i class="fas fa-user" aria-hidden="true"></i> Profil</a>
                    <a href="{{ route('course.index') }}" class="ln-link"><i class="fas fa-compass" aria-hidden="true"></i> Katalog kelas</a>
                    <a href="{{ route('events.index') }}" class="ln-link"><i class="fas fa-calendar-days" aria-hidden="true"></i> Event</a>
                    <a href="{{ url('/') }}" class="ln-link"><i class="fas fa-globe" aria-hidden="true"></i> Halaman utama</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="ln-link ln-out"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Keluar</button></form>
                </div>
            </div>
        </header>
        <main class="ln-content">
            @yield('content')
        </main>
    </div>
</div>

<nav class="ln-tabs" aria-label="Menu peserta">
    @foreach($menu as [$route, $icon, $label])
        <a href="{{ route($route) }}" class="ln-tab {{ $active($route) ? 'on' : '' }}" @if($active($route)) aria-current="page" @endif>
            <i class="fas {{ $icon }}" aria-hidden="true"></i>{{ $label }}
        </a>
    @endforeach
</nav>
@stack('scripts')
</body>
</html>
