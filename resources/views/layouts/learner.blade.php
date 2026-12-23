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
    .ln-tabs { display:grid; grid-auto-flow:column; grid-auto-columns:minmax(0,1fr); position:fixed; left:0; right:0; bottom:0; z-index:40; padding:.35rem .25rem calc(.35rem + env(safe-area-inset-bottom)); background:#fff; border-top:1px solid var(--border); box-shadow:0 -4px 16px rgba(10,22,40,.06); }
    .ln-tab { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.2rem; min-height:52px; border-radius:12px; color:var(--muted); font-size:.7rem; font-weight:700; text-decoration:none; }
    .ln-tab i { font-size:1.1rem; }
    .ln-tab.on { color:var(--blue); }
    body .ka-tour-btn { bottom:calc(78px + env(safe-area-inset-bottom)); }
}
@media (prefers-reduced-motion: reduce) { .ln-link { transition:none; } }

/* ── Learner design: flat cards, one message per card, to-dos first ── */
.lx-head { display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.5rem; }
.lx-title { font-size:clamp(1.3rem,2.4vw,1.6rem); font-weight:700; letter-spacing:-.02em; margin:0; }
.lx-lead { color:#4b5b73; font-size:.92rem; margin:.3rem 0 0; }
.lx-h2 { display:flex; align-items:center; justify-content:space-between; gap:1rem; font-size:1.02rem; font-weight:700; margin:0 0 .8rem; }
.lx-h2 a { font-family:'DM Sans',sans-serif; font-size:.85rem; font-weight:600; color:var(--blue); text-decoration:none; }
.lx-h2 a:hover { text-decoration:underline; }
.lx-card { background:#fff; border:1px solid var(--border); border-radius:16px; }
.lx-pad { padding:1.25rem; }
.lx-sec { margin-bottom:2rem; }
.lx-note { color:var(--muted); font-size:.86rem; margin:0; line-height:1.55; }

.lx-btn { display:inline-flex; align-items:center; justify-content:center; gap:.5rem; min-height:44px; padding:.6rem 1.15rem; border-radius:12px; border:1px solid transparent; background:var(--blue); color:#fff; font:inherit; font-weight:700; font-size:.88rem; text-decoration:none; white-space:nowrap; cursor:pointer; transition:background .15s, border-color .15s, color .15s; }
.lx-btn:hover { background:var(--blue-d); color:#fff; }
.lx-btn.ghost { background:#fff; color:var(--ink); border-color:var(--border); }
.lx-btn.ghost:hover { border-color:#c5d3e3; background:var(--surf); }
.lx-btn.warn { background:#b45309; }
.lx-btn.warn:hover { background:#92400e; }
.lx-btn.light { background:#fff; color:var(--blue-d); }
.lx-btn.light:hover { background:#e8f4fd; }
.lx-btn:focus-visible, .lx-tab:focus-visible, .lx-item a:focus-visible { outline:2px solid var(--blue); outline-offset:2px; }

/* Welcome */
.lx-welcome { position:relative; overflow:hidden; display:grid; grid-template-columns:minmax(0,1fr) auto; gap:1.25rem 2rem; align-items:center; padding:1.75rem; margin-bottom:1.25rem; border-radius:22px; background:radial-gradient(circle at 85% 0%, rgba(255,255,255,.16), transparent 45%), linear-gradient(135deg, #1474bc 0%, #0d5a96 60%, #0a4a7d 100%); color:#fff; box-shadow:0 12px 32px -14px rgba(13,90,150,.55); }
.lx-welcome::after { content:''; position:absolute; right:-60px; top:-80px; width:260px; height:260px; border-radius:50%; background:rgba(255,255,255,.08); pointer-events:none; }
.lx-welcome-me { display:flex; align-items:center; gap:1rem; min-width:0; }
.lx-welcome small { display:block; font-size:.85rem; opacity:.85; }
.lx-welcome h1 { font-size:clamp(1.3rem,2.6vw,1.75rem); font-weight:700; letter-spacing:-.02em; margin:.1rem 0 .2rem; color:#fff; }
.lx-welcome p { margin:0; font-size:.9rem; opacity:.92; }
.lx-welcome .lx-btn { position:relative; z-index:1; }
.lx-stats { grid-column:1 / -1; display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.6rem; position:relative; z-index:1; }
.lx-stat { display:grid; grid-template-columns:auto minmax(0,1fr); grid-template-rows:auto auto; column-gap:.7rem; align-items:center; padding:.8rem .9rem; border-radius:14px; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.14); color:#fff; text-decoration:none; transition:background .15s; }
.lx-stat i { grid-row:1 / 3; width:38px; height:38px; border-radius:11px; display:flex; align-items:center; justify-content:center; background:rgba(255,255,255,.18); font-size:.95rem; }
a.lx-stat:hover { background:rgba(255,255,255,.2); }
.lx-stat b { display:block; font-family:'Sora',sans-serif; font-size:1.35rem; line-height:1.1; font-variant-numeric:tabular-nums; }
.lx-stat span { font-size:.78rem; opacity:.9; }
.lx-next { grid-column:1 / -1; position:relative; z-index:1; display:flex; align-items:center; gap:.8rem; padding:.75rem 1rem; border-radius:14px; background:#fff; color:var(--ink); text-decoration:none; font-size:.88rem; font-weight:600; }
.lx-next > i:first-child { width:36px; height:36px; flex-shrink:0; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#f1edff; color:#6d4ed8; }
.lx-next span { flex:1; min-width:0; }
.lx-next small { display:block; font-size:.72rem; font-weight:700; color:#6d4ed8; text-transform:uppercase; letter-spacing:.04em; }
.lx-next > i:last-child { color:var(--muted); }
.lx-next:hover { background:#f6f9fc; }
.lx-quick { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.75rem; margin-bottom:2rem; }
.lx-quick a { display:flex; align-items:center; gap:.8rem; min-height:72px; padding:.9rem 1rem; border-radius:16px; background:#fff; border:1px solid var(--border); color:var(--ink); text-decoration:none; transition:border-color .15s, box-shadow .15s, transform .15s; }
.lx-quick a:hover { border-color:#b9d4ec; box-shadow:0 8px 20px -12px rgba(20,116,188,.45); transform:translateY(-1px); }
.lx-quick a:focus-visible, .lx-next:focus-visible, .lx-stat:focus-visible { outline:2px solid #fff; outline-offset:2px; }
.lx-quick a:focus-visible { outline-color:var(--blue); }
.lx-quick i { width:42px; height:42px; flex-shrink:0; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.05rem; background:#e8f4fd; color:var(--blue); }
.lx-quick a:nth-child(2) i { background:#f1edff; color:#6d4ed8; }
.lx-quick a:nth-child(3) i { background:#e7f8ef; color:#15803d; }
.lx-quick a:nth-child(4) i { background:#fff4e0; color:#b45309; }
.lx-quick b { display:block; font-family:'Sora',sans-serif; font-size:.88rem; line-height:1.3; }
.lx-quick small { display:block; font-size:.76rem; color:var(--muted); line-height:1.35; margin-top:.1rem; }
.lx-ava { width:56px; height:56px; flex-shrink:0; border-radius:50%; overflow:hidden; display:flex; align-items:center; justify-content:center; background:#fff; color:var(--blue-d); font-family:'Sora',sans-serif; font-weight:700; font-size:1.15rem; }
.lx-ava img { width:100%; height:100%; object-fit:cover; }

/* Lists of courses and assessments */
.lx-list { display:flex; flex-direction:column; }
.lx-list > .lx-item + .lx-item { border-top:1px solid var(--border); }
.lx-item { display:grid; grid-template-columns:auto minmax(0,1fr) auto; gap:1rem; align-items:center; padding:1rem 1.25rem; }
.lx-thumb { width:84px; aspect-ratio:16/10; border-radius:10px; overflow:hidden; display:flex; align-items:center; justify-content:center; background:#e8f4fd; color:var(--blue); font-size:1.1rem; flex-shrink:0; }
.lx-thumb img { width:100%; height:100%; object-fit:cover; }
.lx-thumb.amber { background:#fff4e0; color:#b45309; }
.lx-item-t { display:block; font-family:'Sora',sans-serif; font-size:.95rem; font-weight:700; line-height:1.35; color:var(--ink); text-decoration:none; }
a.lx-item-t:hover { color:var(--blue); }
.lx-meta { display:flex; flex-wrap:wrap; align-items:center; gap:.35rem .6rem; margin-top:.3rem; font-size:.8rem; color:var(--muted); }
.lx-meta .dot::before { content:'·'; margin-right:.6rem; }
.lx-pill { display:inline-flex; align-items:center; gap:.3rem; padding:.15rem .55rem; border-radius:999px; font-size:.72rem; font-weight:700; background:#e8f4fd; color:var(--blue-d); }
.lx-pill.done { background:#dcfce7; color:#15803d; }
.lx-pill.warn { background:#fef3c7; color:#92400e; }
.lx-bar { display:flex; align-items:center; gap:.6rem; margin-top:.55rem; font-size:.76rem; color:var(--muted); font-variant-numeric:tabular-nums; }
.lx-bar > div { flex:1; max-width:240px; height:6px; border-radius:999px; background:#e4eaf2; overflow:hidden; }
.lx-bar > div > div { height:100%; border-radius:999px; background:var(--blue); }
.lx-bar.done > div > div { background:#10b981; }

/* Home grid */
.lx-grid { display:grid; grid-template-columns:minmax(0,1fr) 320px; gap:1.75rem; align-items:start; }
.lx-side { display:flex; flex-direction:column; gap:1.25rem; }
.lx-score { display:flex; align-items:center; gap:.8rem; padding:.7rem 0; }
.lx-score + .lx-score { border-top:1px solid var(--border); }
.lx-score-n { width:44px; height:44px; flex-shrink:0; border-radius:12px; display:flex; align-items:center; justify-content:center; font-family:'Sora',sans-serif; font-weight:700; font-size:.95rem; background:#e8f4fd; color:var(--blue-d); }
.lx-score-n.ok { background:#dcfce7; color:#15803d; }
.lx-score-n.no { background:#fee2e2; color:#b91c1c; }
.lx-score-n.wait { background:#fef3c7; color:#92400e; }
.lx-score-i { min-width:0; flex:1; }
.lx-score-i b { display:block; font-size:.85rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.lx-score-i small { display:block; font-size:.76rem; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.lx-ev { display:flex; gap:.8rem; padding:.7rem 0; }
.lx-ev + .lx-ev { border-top:1px solid var(--border); }
.lx-ev-d { width:46px; flex-shrink:0; border-radius:12px; background:#f1edff; text-align:center; padding:.35rem 0; line-height:1.1; }
.lx-ev-d b { display:block; font-family:'Sora',sans-serif; font-size:1.1rem; }
.lx-ev-d span { font-size:.64rem; font-weight:700; text-transform:uppercase; color:#6d4ed8; }

/* Tabs and groups */
.lx-tabs { display:inline-flex; flex-wrap:wrap; gap:.35rem; padding:.3rem; margin-bottom:1.25rem; border-radius:14px; background:#e9eef5; }
.lx-tab { display:inline-flex; align-items:center; gap:.4rem; min-height:40px; padding:.45rem .95rem; border:0; border-radius:10px; background:none; font:inherit; font-size:.86rem; font-weight:600; color:var(--ink-2); cursor:pointer; }
.lx-tab.on { background:#fff; color:var(--ink); box-shadow:0 1px 2px rgba(10,22,40,.08); }
.lx-tab b { min-width:1.4rem; padding:0 .35rem; border-radius:999px; background:rgba(10,22,40,.07); font-size:.72rem; }
.lx-group { margin-bottom:1.5rem; }
.lx-group-h { display:flex; align-items:center; gap:.5rem; margin:0 0 .6rem; font-family:'DM Sans',sans-serif; font-size:.82rem; font-weight:700; color:var(--muted); }
.lx-group-h i { color:var(--blue); }
.lx-empty { text-align:center; padding:2.5rem 1.5rem; }
.lx-empty-i { width:56px; height:56px; margin:0 auto .9rem; border-radius:16px; display:flex; align-items:center; justify-content:center; background:#e8f4fd; color:var(--blue); font-size:1.3rem; }
.lx-empty h2 { font-size:1.05rem; margin:0 0 .35rem; }
.lx-empty-row { display:grid; grid-template-columns:auto minmax(0,1fr) auto; gap:1rem; align-items:center; padding:1.1rem 1.25rem; }
.lx-empty-row .lx-empty-i { margin:0; }
.lx-empty-row h2 { font-size:.98rem; margin:0 0 .2rem; }
@media (max-width:560px) { .lx-empty-row { grid-template-columns:auto minmax(0,1fr); } .lx-empty-row .lx-btn { grid-column:1 / -1; } }
.lx-alert { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; padding:1rem 1.25rem; margin-bottom:1.5rem; border-radius:16px; background:#fffbeb; border:1px solid #fcd34d; }
.lx-alert h2 { font-size:.98rem; margin:0 0 .15rem; }
.lx-origin-fields { display:flex; flex-wrap:wrap; gap:.5rem; flex:1 1 24rem; justify-content:flex-end; align-items:flex-start; }
.lx-origin-fields select, .lx-origin-fields input { min-height:44px; padding:.6rem .8rem; border:1px solid var(--border); border-radius:12px; font:inherit; font-size:.9rem; background:#fff; min-width:0; width:100%; }
.lx-origin-fields > select { flex:1 1 10rem; width:auto; }
.lx-origin-fields .ip { flex:2 1 16rem; }
.ln-content .cc-grid { grid-template-columns:repeat(auto-fill, minmax(185px, 1fr)); }

@media (max-width: 1180px) { .lx-grid { grid-template-columns:minmax(0,1fr); } .lx-quick { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media (max-width: 720px) {
    .lx-welcome { grid-template-columns:minmax(0,1fr); padding:1.25rem; }
    .lx-welcome .lx-btn { width:100%; }
    .lx-stats { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .lx-item { grid-template-columns:auto minmax(0,1fr); padding:.9rem 1rem; }
    .lx-item > .lx-btn { grid-column:1 / -1; }
    .lx-thumb { width:64px; }
}
@media (max-width:560px) { .ln-content .cc-grid { grid-template-columns:repeat(2, 1fr); } }
@media (max-width:480px) { .lx-quick { gap:.6rem; } .lx-quick a { flex-direction:column; align-items:flex-start; gap:.55rem; padding:.85rem; } .lx-quick small { display:none; } }
@media (prefers-reduced-motion: reduce) { .lx-btn, .lx-stat, .lx-quick a { transition:none; } .lx-quick a:hover { transform:none; } }
    </style>
    @stack('styles')
</head>
@php
    $me = auth()->user();
    // Staff only reach this layout through their profile; their home is the admin panel.
    $menu = $me->hasRole('student') ? [
        ['dashboard', 'fa-gauge-high', 'Dashboard'],
        ['dashboard.assessments', 'fa-clipboard-check', 'Assessment'],
        ['dashboard.courses', 'fa-book-open', 'Kelas Saya'],
        ['dashboard.tickets', 'fa-ticket', 'Tiket'],
        ['profile.index', 'fa-user', 'Profil'],
        ...($me->can('access admin panel') ? [['admin.dashboard', 'fa-gauge-high', 'Panel admin']] : []),
    ] : [
        ['admin.dashboard', 'fa-gauge-high', 'Panel admin'],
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
