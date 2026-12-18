<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $section->title }} · {{ $course->title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
    :root { --blue:#1474bc; --blue-d:#0d5a96; --blue-xl:#e8f4fd; --navy:#0a1628; --ink:#0a1628; --ink-2:#2d3a4e; --muted:#5b6b82; --border:#e1e8f0; --surf:#f3f6fa; --green:#10b981; --amber:#b45309; --red:#dc2626; }
    * { box-sizing:border-box; }
    html, body { margin:0; min-height:100%; background:var(--surf); }
    body { font-family:'DM Sans',sans-serif; color:var(--ink); -webkit-font-smoothing:antialiased; -webkit-user-select:none; user-select:none; -webkit-touch-callout:none; }
    textarea { -webkit-user-select:text; user-select:text; }
    [hidden] { display:none !important; }
    /* Instruction pages an admin adds to a part, shown before it starts. */
    .ex-page { margin:1.25rem 0; padding:1.1rem 1.2rem; border:1px solid var(--border); border-radius:14px; background:#fff; text-align:left; }
    .ex-page h3 { margin:0 0 .6rem; font-size:1.05rem; }
    .ex-text { font-size:1rem; line-height:1.65; color:var(--ink-2); -webkit-user-select:text; user-select:text; }
    .ex-text img { max-width:100%; height:auto; border-radius:10px; }
    .ex-video { position:relative; aspect-ratio:16/9; border-radius:12px; overflow:hidden; background:#000; }
    .ex-video iframe { position:absolute; inset:0; width:100%; height:100%; border:0; }
    .ex-pdf { display:inline-flex; align-items:center; gap:.5rem; min-height:44px; padding:.6rem 1rem; border-radius:10px; background:var(--blue-xl); color:var(--blue-d); font-weight:700; text-decoration:none; }
    h1, h2, h3 { font-family:'Sora',sans-serif; letter-spacing:-.01em; }
    .sr { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }

    /* Top bar */
    .ex-top { position:sticky; top:0; z-index:5; background:var(--navy); color:#fff; }
    .ex-top-in { display:flex; align-items:center; gap:1rem; max-width:1080px; margin:0 auto; padding:.8rem 1.25rem; }
    .ex-mark { width:38px; height:38px; flex-shrink:0; border-radius:11px; display:flex; align-items:center; justify-content:center; background:var(--blue); font-size:.95rem; }
    .ex-id { min-width:0; }
    .ex-id h1 { margin:0; font-size:.98rem; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .ex-id small { display:block; color:#9fb3cb; font-size:.78rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .ex-chips { display:flex; align-items:center; gap:.5rem; margin-left:auto; }
    .ex-chip { display:inline-flex; align-items:center; gap:.45rem; padding:.42rem .8rem; border-radius:999px; font-size:.8rem; font-weight:700; white-space:nowrap; font-variant-numeric:tabular-nums; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.12); }
    .ex-chip i { color:#9fb3cb; }
    .ex-chip.warn { background:#fef3c7; border-color:#fde68a; color:#92400e; }
    .ex-chip.warn i { color:#b45309; }
    .ex-bar { height:4px; background:rgba(255,255,255,.1); }
    .ex-bar span { display:block; height:100%; background:linear-gradient(90deg,#38bdf8,var(--blue)); transition:width .35s ease; }

    .ex-main { max-width:780px; margin:0 auto; padding:2rem 1.25rem 3rem; }
    .ex-card { background:#fff; border:1px solid var(--border); border-radius:22px; box-shadow:0 1px 2px rgba(10,22,40,.04), 0 12px 32px rgba(10,22,40,.05); }

    /* Ready / end */
    .ex-intro { padding:2.25rem; }
    .ex-eyebrow { margin:0 0 .4rem; font-size:.75rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--blue); }
    .ex-intro h2 { margin:0 0 1.5rem; font-size:1.55rem; line-height:1.25; }
    .ex-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:.75rem; margin-bottom:1.75rem; }
    .ex-stat { padding:1rem; border-radius:16px; background:var(--surf); border:1px solid var(--border); }
    .ex-stat b { display:block; font-family:'Sora',sans-serif; font-size:1.35rem; font-variant-numeric:tabular-nums; }
    .ex-stat span { color:var(--muted); font-size:.8rem; font-weight:600; }
    .ex-rules { list-style:none; margin:0 0 2rem; padding:0; display:grid; gap:.85rem; }
    .ex-rules li { display:flex; gap:.85rem; align-items:center; color:var(--ink-2); font-size:.92rem; line-height:1.55; }
    .ex-rules li i { flex-shrink:0; width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:var(--blue-xl); color:var(--blue); font-size:.85rem; }
    .ex-rules li.warn i { background:#fff7e6; color:var(--amber); }
    .ex-center { padding:3rem 2rem; text-align:center; }
    .ex-center h2 { margin:1.1rem 0 .5rem; font-size:1.4rem; }
    .ex-center p { max-width:460px; margin:0 auto 1.75rem; color:var(--ink-2); line-height:1.6; }
    .ex-icon { width:76px; height:76px; margin:0 auto; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.8rem; background:var(--blue-xl); color:var(--blue); }
    .ex-icon.ok { background:#d1fae5; color:#059669; box-shadow:0 0 0 10px #ecfdf5; }
    .ex-icon.warn { background:#fef3c7; color:var(--amber); box-shadow:0 0 0 10px #fffbeb; }

    /* Question */
    .ex-q { padding:1.75rem 2rem 2rem; }
    .ex-qhead { display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; }
    .ex-qno { margin:0; font-size:.78rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); }
    .ex-qtype { display:inline-block; margin-top:.35rem; padding:.25rem .65rem; border-radius:8px; background:var(--surf); color:var(--ink-2); font-size:.78rem; font-weight:700; }
    .ex-ring { position:relative; width:64px; height:64px; flex-shrink:0; }
    .ex-ring svg { width:64px; height:64px; transform:rotate(-90deg); }
    .ex-ring circle { fill:none; stroke-width:5; }
    .ex-ring .bg { stroke:#e8eef5; }
    .ex-ring .fg { stroke:var(--blue); stroke-linecap:round; transition:stroke-dashoffset .25s linear, stroke .3s; }
    .ex-ring b { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; font-family:'Sora',sans-serif; font-size:.92rem; font-variant-numeric:tabular-nums; }
    .ex-ring.low .fg { stroke:var(--red); }
    .ex-ring.low b { color:var(--red); }
    .ex-text { margin:0 0 1.5rem; font-size:1.18rem; font-weight:600; line-height:1.6; color:var(--ink); }
    .ex-opts { display:grid; gap:.7rem; }
    .ex-opt { position:relative; display:flex; align-items:center; gap:.9rem; min-height:58px; padding:.75rem 1rem; border:1.5px solid var(--border); border-radius:16px; background:#fff; cursor:pointer; line-height:1.5; font-size:1rem; transition:border-color .15s, background .15s, box-shadow .15s; }
    .ex-opt:hover { border-color:#b5c9df; background:#fbfdff; }
    .ex-opt input { position:absolute; opacity:0; pointer-events:none; }
    .ex-key { flex-shrink:0; width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:var(--surf); border:1px solid var(--border); font-family:'Sora',sans-serif; font-weight:700; font-size:.88rem; color:var(--ink-2); transition:background .15s, color .15s, border-color .15s; }
    .ex-opt.multi .ex-key { border-radius:8px; }
    .ex-opt:has(input:checked) { border-color:var(--blue); background:var(--blue-xl); box-shadow:0 0 0 3px rgba(20,116,188,.12); }
    .ex-opt:has(input:checked) .ex-key { background:var(--blue); border-color:var(--blue); color:#fff; }
    .ex-opt:has(input:focus-visible) { outline:2px solid var(--blue); outline-offset:2px; }
    .ex-essay { width:100%; min-height:240px; padding:1rem 1.1rem; border:1.5px solid var(--border); border-radius:16px; font:inherit; font-size:1rem; line-height:1.65; resize:vertical; background:#fff; }
    .ex-essay:focus { outline:none; border-color:var(--blue); box-shadow:0 0 0 3px rgba(20,116,188,.12); }
    .ex-essay-meta { display:flex; justify-content:space-between; gap:1rem; margin-top:.5rem; color:var(--muted); font-size:.8rem; }
    .ex-foot { display:flex; justify-content:space-between; align-items:center; gap:1rem; margin-top:1.75rem; padding-top:1.25rem; border-top:1px solid var(--border); }
    .ex-foot small { color:var(--muted); font-size:.82rem; }

    .ex-btn { display:inline-flex; align-items:center; justify-content:center; gap:.55rem; min-height:52px; padding:.8rem 1.6rem; border:0; border-radius:14px; background:var(--blue); color:#fff; font:inherit; font-weight:700; font-size:1rem; cursor:pointer; text-decoration:none; touch-action:manipulation; transition:background .15s, transform .1s; }
    .ex-btn:hover { background:var(--blue-d); }
    .ex-btn:active { transform:scale(.98); }
    .ex-btn:disabled { opacity:.6; cursor:not-allowed; }
    .ex-btn.block { width:100%; }
    .ex-btn:focus-visible { outline:2px solid var(--blue); outline-offset:3px; }

    /* Warning */
    .ex-modal { position:fixed; inset:0; z-index:20; display:flex; align-items:center; justify-content:center; padding:1.25rem; background:rgba(10,22,40,.62); backdrop-filter:blur(3px); overscroll-behavior:contain; }
    .ex-modal .ex-card { max-width:440px; width:100%; }
    .ex-meter { display:flex; gap:.4rem; justify-content:center; margin:-.75rem 0 1.5rem; }
    .ex-meter i { width:42px; height:6px; border-radius:99px; background:#e8eef5; }
    .ex-meter i.on { background:var(--amber); }
    .ex-toast { position:fixed; left:50%; bottom:1.5rem; transform:translateX(-50%); z-index:30; padding:.75rem 1.1rem; border-radius:12px; background:var(--navy); color:#fff; font-size:.88rem; box-shadow:0 10px 30px rgba(10,22,40,.25); }

    @media (max-width:640px) {
        .ex-top-in { padding:.65rem .9rem; gap:.65rem; }
        .ex-mark { display:none; }
        .ex-chip { padding:.38rem .6rem; font-size:.76rem; }
        .ex-chip .lbl { display:none; }
        .ex-main { padding:1rem .75rem 6.5rem; }
        .ex-intro, .ex-q { padding:1.35rem 1.15rem; }
        .ex-intro h2 { font-size:1.3rem; }
        .ex-stat { padding:.75rem; }
        .ex-stat b { font-size:1.1rem; }
        .ex-text { font-size:1.06rem; }
        .ex-ring, .ex-ring svg { width:54px; height:54px; }
        .ex-foot { position:fixed; left:0; right:0; bottom:0; z-index:4; margin:0; padding:.75rem .9rem calc(.75rem + env(safe-area-inset-bottom)); background:#fff; border-top:1px solid var(--border); box-shadow:0 -6px 20px rgba(10,22,40,.06); }
        .ex-foot small { display:none; }
        .ex-foot .ex-btn { width:100%; }
    }
    /* Phones: the on-screen keyboard must never hide the answer or leave the page stuck. */
    .ex-hidekb { display:none; align-items:center; gap:.4rem; min-height:40px; padding:.4rem .8rem; border:1.5px solid var(--border); border-radius:10px; background:#fff; color:var(--ink-2); font:inherit; font-size:.85rem; font-weight:700; }
    @media (pointer:coarse) { .ex-hidekb { display:inline-flex; } }
    .ex-essay { scroll-margin-top:90px; scroll-margin-bottom:24px; }
    @media (max-width:640px) {
        .ex-essay { min-height:170px; }
    }
    /* Essay on a phone: the page is one screen tall. The question scrolls in its own box, the answer fills the rest
       and scrolls inside itself, and everything follows the visible area (--vvh) so the keyboard never covers the text. */
    @media (max-width:640px) {
        .ex-q.essay { display:flex; flex-direction:column; height:calc(var(--vvh, 100dvh) - 5.5rem); min-height:300px; padding-bottom:.75rem; }
        /* The save button stays on screen, in the card, right under the answer, also while the keyboard is open. */
        .ex-q.essay .ex-foot { position:static; flex:none; margin:.6rem 0 0; padding:.6rem 0 0; box-shadow:none; background:none; border-top:1px solid var(--border); }
        .ex-q.essay .ex-foot .ex-btn { min-height:48px; }
        .ex-q.essay .ex-qhead { margin-bottom:.6rem; }
        .ex-q.essay .ex-text { flex:0 1 auto; max-height:34%; overflow-y:auto; -webkit-overflow-scrolling:touch; overscroll-behavior:contain; margin-bottom:.75rem; padding:.6rem .8rem; border:1px solid var(--border); border-radius:12px; background:var(--surf); font-size:1rem; line-height:1.55; -webkit-user-select:text; user-select:text; }
        .ex-q.essay #q-essay-box { flex:1 1 0; min-height:0; display:flex; flex-direction:column; }
        .ex-q.essay #q-essay-box:not([hidden]) { display:flex; }
        .ex-q.essay .ex-essay { flex:1 1 0; min-height:96px; resize:none; overflow-y:auto; -webkit-overflow-scrolling:touch; overscroll-behavior:contain; }
        .ex-q.essay .ex-hidekb { align-self:flex-end; margin-top:.5rem; }
        body.kb .ex-q.essay { height:calc(var(--vvh, 100dvh) - 4.5rem); }
        body.kb .ex-q.essay .ex-qhead { margin-bottom:.3rem; }
        body.kb .ex-q.essay .ex-ring, body.kb .ex-q.essay .ex-ring svg { width:38px; height:38px; }
        body.kb .ex-q.essay .ex-ring b { font-size:.7rem; }
        body.kb .ex-q.essay .ex-text { max-height:20%; }
        body.kb .ex-main { padding-bottom:.5rem; }
    }
    @media (prefers-reduced-motion:reduce) { * { transition:none !important; } }
    @media print { body { display:none !important; } }
    </style>
</head>
<body>
<header class="ex-top">
    <div class="ex-top-in">
        <span class="ex-mark" aria-hidden="true"><i class="fas fa-clipboard-check"></i></span>
        <div class="ex-id">
            <h1>{{ $section->title }}</h1>
            <small>{{ $user->name }} · {{ $course->title }}</small>
        </div>
        <div class="ex-chips">
            <span class="ex-chip warn" id="strikes" hidden></span>
            <span class="ex-chip" id="close-box" hidden title="Bagian ditutup dalam"><i class="far fa-clock" aria-hidden="true"></i><span class="lbl">Ditutup dalam</span> <b id="close-left">--:--</b></span>
        </div>
    </div>
    <div class="ex-bar" aria-hidden="true"><span id="bar" style="width:0"></span></div>
</header>

<main class="ex-main">
    <div class="ex-card ex-center" id="screen-loading"><p>Memuat…</p></div>

    <div class="ex-card ex-intro" id="screen-ready" hidden>
        <p class="ex-eyebrow" id="ready-title">Siap mengerjakan?</p>
        <h2>{{ $section->title }}</h2>
        <div class="ex-stats">
            <div class="ex-stat"><b>{{ $count }}</b><span>soal</span></div>
            <div class="ex-stat"><b>±{{ $minutes }}</b><span>menit</span></div>
            <div class="ex-stat"><b>{{ $section->closes_at?->format('H.i') ?? '–' }}</b><span>jam tutup</span></div>
        </div>
        @foreach($pages as $page)
            <section class="ex-page" aria-labelledby="page-{{ $page->id }}">
                <h3 id="page-{{ $page->id }}">{{ $page->title }}</h3>
                @if($page->isVideo())
                    <div class="ex-video"><iframe src="https://www.youtube-nocookie.com/embed/{{ $page->youtube_video_id }}?rel=0" title="{{ $page->title }}" allow="encrypted-media; picture-in-picture" allowfullscreen loading="lazy"></iframe></div>
                @elseif($page->isPdf())
                    <a class="ex-pdf" href="{{ route('course.lesson.pdf', [$course->slug, $page]) }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf" aria-hidden="true"></i> Buka petunjuk (PDF)</a>
                @else
                    <div class="ex-text">{!! $page->safeContent() !!}</div>
                @endif
            </section>
        @endforeach
        <ul class="ex-rules">
            <li><i class="fas fa-expand" aria-hidden="true"></i><span>Layar akan menjadi penuh. Tetap di layar ini sampai bagian selesai.</span></li>
            <li><i class="far fa-clock" aria-hidden="true"></i><span>Setiap soal punya waktu sendiri. Soal yang sudah lewat tidak bisa dibuka lagi.</span></li>
            <li class="warn"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i><span>Pindah tab atau aplikasi, keluar dari layar penuh, dan Print Screen dicatat. Setelah {{ \App\Models\QuizAttempt::rule('max_warnings') }} peringatan, bagian ini diulang dari soal pertama.</span></li>
        </ul>
        <button type="button" class="ex-btn block" id="btn-start"><i class="fas fa-play" aria-hidden="true"></i> <span id="btn-start-label">Mulai dalam layar penuh</span></button>
    </div>

    <form class="ex-card ex-q" id="screen-question" hidden autocomplete="off">
        <div class="ex-qhead">
            <div>
                <p class="ex-qno" id="q-no"></p>
                <span class="ex-qtype" id="q-type"></span>
            </div>
            <div class="ex-ring" id="q-timer" role="timer" aria-label="Sisa waktu soal">
                <svg viewBox="0 0 64 64" aria-hidden="true"><circle class="bg" cx="32" cy="32" r="28"/><circle class="fg" id="q-ring" cx="32" cy="32" r="28" stroke-dasharray="175.9" stroke-dashoffset="0"/></svg>
                <b id="q-left">--</b>
            </div>
        </div>
        <div class="ex-text" id="q-text"></div>
        <fieldset style="border:0;margin:0;padding:0;min-width:0;">
            <legend class="sr">Pilihan jawaban</legend>
            <div class="ex-opts" id="q-opts"></div>
        </fieldset>
        <div id="q-essay-box" hidden>
            <label for="q-essay" class="sr">Jawaban esai</label>
            <textarea class="ex-essay" id="q-essay" maxlength="5000" spellcheck="false" placeholder="Tulis jawabanmu di sini…"></textarea>
            <div class="ex-essay-meta"><span>Diketik sendiri, tidak bisa ditempel.</span><span id="q-count">0/5000</span></div>
            <button type="button" class="ex-hidekb" id="q-hidekb"><i class="fas fa-keyboard" aria-hidden="true"></i> Tutup keyboard</button>
        </div>
        <div class="ex-foot">
            <small><i class="fas fa-circle-info" aria-hidden="true"></i> Jawaban terkirim otomatis saat waktu soal habis.</small>
            <button type="submit" class="ex-btn" id="btn-next">Simpan &amp; lanjut</button>
        </div>
    </form>

    <div class="ex-card ex-center" id="screen-end" hidden>
        <div class="ex-icon" id="end-icon"><i class="fas fa-check" aria-hidden="true"></i></div>
        <h2 id="end-title"></h2>
        <p id="end-text"></p>
        <a href="{{ $roomUrl ?? route('assessment.room', $course->slug) }}" class="ex-btn" data-leave><i class="far fa-calendar" aria-hidden="true"></i> Kembali ke jadwal</a>
    </div>
</main>

<div class="ex-modal" id="modal" hidden role="alertdialog" aria-modal="true" aria-labelledby="modal-title" aria-describedby="modal-text">
    <div class="ex-card ex-center">
        <div class="ex-icon warn"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i></div>
        <h2 id="modal-title"></h2>
        <p id="modal-text"></p>
        <div class="ex-meter" id="modal-meter" aria-hidden="true"></div>
        <button type="button" class="ex-btn block" id="modal-btn">Kembali mengerjakan</button>
    </div>
</div>
<div class="ex-toast" id="toast" role="status" hidden></div>

<script>
(function () {
    var urls = {
        state: @json($urls['state'] ?? route('assessment.state', [$course->slug, $section])),
        start: @json($urls['start'] ?? route('assessment.start', [$course->slug, $section])),
        answer: @json($urls['answer'] ?? route('assessment.answer', [$course->slug, $section])),
        violation: @json($urls['violation'] ?? route('assessment.violation', [$course->slug, $section])),
    };
    var token = document.querySelector('meta[name=csrf-token]').content;
    var $ = function (id) { return document.getElementById(id); };
    var screens = ['loading', 'ready', 'question', 'end'];
    var state = null, limit = 60, armed = false, busy = false, lastStrike = 0, qEnd = 0, closeEnd = 0;
    // Phones and tablets: full screen makes the on-screen keyboard cover the answer and its exit counted as leaving, so it is desktop only.
    // Switching apps or tabs is still counted through visibilitychange.
    var coarse = !!(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
    var canFull = !coarse && !!(document.documentElement.requestFullscreen && document.fullscreenEnabled);
    // The essay being typed survives a reload or a dropped connection on this device; it is removed once sent.
    var draftPrefix = 'rx-draft:' + @json(auth()->id()) + ':' + urls.answer + ':';
    function draftGet(i) { try { return localStorage.getItem(draftPrefix + i) || ''; } catch (e) { return ''; } }
    function draftSet(i, v) { try { v ? localStorage.setItem(draftPrefix + i, v) : localStorage.removeItem(draftPrefix + i); } catch (e) {} }
    function draftsClear() { try { Object.keys(localStorage).filter(function (k) { return k.indexOf(draftPrefix) === 0; }).forEach(function (k) { localStorage.removeItem(k); }); } catch (e) {} }

    function show(name) { screens.forEach(function (s) { $('screen-' + s).hidden = s !== name; }); }
    function clock(s) {
        s = Math.max(0, s);
        var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), r = s % 60;
        return (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(r).padStart(2, '0');
    }
    function toast(text) {
        var t = $('toast'); t.textContent = text; t.hidden = false;
        clearTimeout(toast.t); toast.t = setTimeout(function () { t.hidden = true; }, 3500);
    }
    function send(url, body) {
        return fetch(url, {
            method: body ? 'POST' : 'GET',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
            body: body ? JSON.stringify(body) : undefined,
            credentials: 'same-origin',
        }).then(function (r) {
            if (r.status === 419 || r.status === 401) { location.reload(); throw new Error('session'); }
            if (!r.ok) throw new Error('http ' + r.status);
            return r.json();
        });
    }
    function fullscreen() {
        if (canFull && !document.fullscreenElement) document.documentElement.requestFullscreen().catch(function () {});
    }

    function render(s) {
        state = s;
        closeEnd = s.closesIn === null ? 0 : Date.now() + s.closesIn * 1000;
        $('close-box').hidden = s.closesIn === null || s.status !== 'question';
        armed = s.status === 'question';

        if (s.status === 'question') return renderQuestion(s);
        $('strikes').hidden = true;
        if (document.fullscreenElement) document.exitFullscreen().catch(function () {});

        if (s.status === 'ready') {
            $('ready-title').textContent = 'Siap mengerjakan?';
            return show('ready');
        }
        var texts = {
            done: ['Bagian ini selesai', 'Jawabanmu sudah tersimpan. Kembali ke jadwal untuk langsung lanjut ke bagian berikutnya, atau istirahat dulu selama bagian itu belum ditutup.', 'ok'],
            soon: ['Bagian ini belum dibuka', 'Bagian ini dibuka dalam ' + clock(s.opensIn) + '. Silakan kembali ke jadwal.', ''],
            waiting: ['Selesaikan bagian sebelumnya dulu', 'Bagian ini dikerjakan setelah bagian sebelumnya selesai. Kembali ke jadwal untuk melanjutkan.', ''],
            closed: ['Bagian ini sudah ditutup', 'Waktu pengerjaan bagian ini sudah lewat.', 'warn'],
        }[s.status];
        $('end-title').textContent = texts[0];
        $('end-text').textContent = texts[1];
        $('end-icon').className = 'ex-icon ' + texts[2];
        if (s.status === 'done') $('bar').style.width = '100%';
        show('end');
    }

    function renderQuestion(s) {
        var q = s.question;
        $('q-no').textContent = 'Soal ' + (s.index + 1) + ' dari ' + s.total;
        $('q-type').textContent = q.picks ? 'Pilih tepat ' + q.picks + ' jawaban'
            : ({ single: 'Pilih satu jawaban', multiple: 'Pilih semua yang benar', essay: 'Esai' }[q.type] || 'Pilih satu jawaban');
        limit = s.limit;
        $('bar').style.width = (s.index / s.total * 100) + '%';
        $('q-text').innerHTML = q.html; // built and escaped on the server by CourseQuestion::html()

        var box = $('q-opts'); box.innerHTML = '';
        box.onchange = countPicks;
        q.options.forEach(function (o, i) {
            var label = document.createElement('label'); label.className = 'ex-opt' + (q.type === 'multiple' ? ' multi' : '');
            var input = document.createElement('input');
            input.type = q.type === 'multiple' ? 'checkbox' : 'radio';
            input.name = 'answer'; input.value = o.id;
            var key = document.createElement('span'); key.className = 'ex-key'; key.setAttribute('aria-hidden', 'true');
            key.textContent = String.fromCharCode(65 + i);
            var span = document.createElement('span'); span.textContent = o.text;
            label.append(input, key, span); box.append(label);
        });
        $('q-essay-box').hidden = q.type !== 'essay';
        $('screen-question').classList.toggle('essay', q.type === 'essay');
        var draft = q.type === 'essay' ? draftGet(s.index) : '';
        $('q-essay').value = draft; $('q-count').textContent = draft.length + '/5000';

        drawStrikes(s);

        qEnd = Date.now() + s.left * 1000;
        nextLabel = s.index + 1 === s.total ? 'Simpan &amp; selesai <i class="fas fa-check" aria-hidden="true"></i>' : 'Simpan &amp; lanjut <i class="fas fa-arrow-right" aria-hidden="true"></i>';
        countPicks();
        show('question');
        window.scrollTo(0, 0);
    }

    // The next button waits for an answer: one choice, exactly N for "pick N", any tick for "pick all", or some essay text.
    // A time-up still sends whatever is there (submit() does not check the button).
    var nextLabel = '';
    function countPicks(e) {
        var q = state.question, need = q.picks, btn = $('btn-next');
        var checked = document.querySelectorAll('#q-opts input:checked');
        if (need && e && e.target.checked && checked.length > need) { e.target.checked = false; toast('Cukup ' + need + ' jawaban. Hapus satu dulu kalau mau ganti.'); checked = document.querySelectorAll('#q-opts input:checked'); }
        var label = nextLabel;
        if (q.type === 'essay') { if (!$('q-essay').value.trim()) label = 'Tulis jawaban dulu'; }
        else if (need) { if (checked.length !== need) label = 'Pilih ' + need + ' jawaban (' + checked.length + '/' + need + ')'; }
        else if (!checked.length) label = 'Pilih jawaban dulu';
        btn.disabled = label !== nextLabel;
        btn.innerHTML = label;
    }

    function drawStrikes(s) {
        $('strikes').hidden = !s.violations;
        $('strikes').innerHTML = '<i class="fas fa-triangle-exclamation" aria-hidden="true"></i> <span class="lbl">Peringatan</span> ' + s.violations + '/' + s.maxWarnings;
    }

    function answerValue() {
        var q = state.question;
        if (q.type === 'essay') return $('q-essay').value;
        var picked = Array.prototype.map.call(document.querySelectorAll('#q-opts input:checked'), function (i) { return i.value; });
        return q.type === 'multiple' ? picked : (picked[0] || null);
    }

    function submit() {
        if (busy || !state || state.status !== 'question') return;
        busy = true; $('btn-next').disabled = true;
        var sent = state.index;
        send(urls.answer, { index: sent, answer: answerValue() })
            .then(function (s) { draftSet(sent, ''); return s; })
            .then(render)
            .catch(function () { toast('Koneksi terputus. Mencoba lagi…'); setTimeout(function () { busy = false; submit(); }, 2000); return 'retry'; })
            .then(function (r) { if (r !== 'retry') busy = false; });
    }

    function strike(reason) {
        if (!armed || Date.now() - lastStrike < 3000) return;
        lastStrike = Date.now();
        send(urls.violation, { reason: reason }).then(function (s) {
            // Same question still on screen: keep what the participant already picked or typed.
            if (s.status === 'question' && !s.restarted && state && s.index === state.index) {
                state.violations = s.violations; drawStrikes(s);
            } else {
                render(s);
            }
            if (s.status !== 'question') return;
            if (s.restarted) draftsClear();
            if (s.restarted) warn('Bagian ini diulang dari awal', 'Kamu sudah melewati batas ' + s.maxWarnings + ' peringatan. Jawabanmu di bagian ini dikosongkan dan kamu mulai lagi dari soal pertama. Jam tutup tidak berubah.');
            else warn('Peringatan ' + s.violations + ' dari ' + s.maxWarnings, s.violations >= s.maxWarnings
                ? 'Ini peringatan terakhir. Kalau keluar dari layar ujian sekali lagi, bagian ini diulang dari soal pertama.'
                : 'Tercatat: ' + reason + '. Tetap di layar ini sampai bagian selesai.');
        }).catch(function () {});
    }
    function warn(title, text) {
        $('modal-title').textContent = title; $('modal-text').textContent = text;
        var meter = $('modal-meter'); meter.innerHTML = '';
        for (var i = 0; i < state.maxWarnings; i++) { var bar = document.createElement('i'); if (i < state.violations) bar.className = 'on'; meter.append(bar); }
        $('modal').hidden = false; $('modal-btn').focus();
    }

    $('modal-btn').addEventListener('click', function () { $('modal').hidden = true; fullscreen(); });
    $('btn-start').addEventListener('click', function () {
        fullscreen();
        $('btn-start').disabled = true;
        send(urls.start, {}).then(render).catch(function () { toast('Gagal memulai. Coba lagi.'); })
            .then(function () { $('btn-start').disabled = false; });
    });
    $('screen-question').addEventListener('submit', function (e) { e.preventDefault(); if (!$('btn-next').disabled) submit(); });

    // Leaving the exam screen.
    document.addEventListener('visibilitychange', function () { if (document.hidden) strike('Pindah tab atau aplikasi'); });
    window.addEventListener('blur', function () { strike('Pindah ke jendela lain'); });
    document.addEventListener('fullscreenchange', function () {
        if (armed && canFull && !document.fullscreenElement) {
            strike('Keluar dari layar penuh');
        }
    });
    document.addEventListener('keyup', function (e) { if (e.key === 'PrintScreen') strike('Menekan Print Screen'); });
    document.addEventListener('keydown', function (e) {
        var k = (e.key || '').toLowerCase();
        if ((e.ctrlKey || e.metaKey) && (k === 'p' || k === 's' || k === 'u' || (e.target.id !== 'q-essay' && ['c', 'x', 'a'].indexOf(k) !== -1))) e.preventDefault();
    });
    // Closing or reloading the page mid-part also counts; sendBeacon still goes out while the page unloads,
    // and the server drops it if the tab switch just before was already counted.
    window.addEventListener('pagehide', function () {
        if (!armed) return;
        var data = new FormData(); data.append('_token', token); data.append('reason', 'Menutup atau memuat ulang halaman');
        navigator.sendBeacon(urls.violation, data);
    });
    document.querySelectorAll('[data-leave]').forEach(function (a) { a.addEventListener('click', function () { armed = false; }); });

    // No copying the questions, and essays are typed, not pasted.
    ['copy', 'cut', 'contextmenu', 'dragstart', 'selectstart'].forEach(function (type) {
        // In the essay a long press (contextmenu on phones) must work to move the cursor and select text; cutting your own text is fine. Pasting stays blocked below.
        document.addEventListener(type, function (e) { if (e.target.id !== 'q-essay' || type === 'copy' || (type === 'contextmenu' && !coarse)) e.preventDefault(); });
    });
    $('q-essay').addEventListener('input', function () { $('q-count').textContent = this.value.length + '/5000'; draftSet(state.index, this.value); countPicks(); });
    // Keyboard handling: bring the text into view when it opens, let the footer follow the page while it is open, and give a way to close it.
    $('q-essay').addEventListener('focus', function () { setTimeout(function () { window.scrollTo(0, 0); }, 300); });
    // Back button and accidental leaving: stay on the exam, the answer is not lost.
    history.pushState({ ex: 1 }, '');
    window.addEventListener('popstate', function () {
        history.pushState({ ex: 1 }, '');
        if (armed) toast('Tidak bisa kembali. Tekan Simpan & lanjut kalau sudah selesai; jawabanmu tersimpan otomatis.');
    });
    window.addEventListener('beforeunload', function (e) { if (armed) { e.preventDefault(); e.returnValue = ''; } });
    $('q-hidekb').addEventListener('click', function () { $('q-essay').blur(); });
    // Follow the visible area (it shrinks when the keyboard opens, on iOS too) and keep the card in view.
    if (window.visualViewport) {
        var vv = window.visualViewport, root = document.documentElement;
        var fit = function () {
            root.style.setProperty('--vvh', vv.height + 'px');
            var open = window.innerHeight - vv.height > 120 || (document.activeElement === $('q-essay') && vv.height < screen.height * .75);
            document.body.classList.toggle('kb', open && state && state.question && state.question.type === 'essay');
            if (open) window.scrollTo(0, 0);
        };
        vv.addEventListener('resize', fit); vv.addEventListener('scroll', fit); fit();
    }
    ['paste', 'drop'].forEach(function (type) {
        $('q-essay').addEventListener(type, function (e) { e.preventDefault(); toast('Jawaban harus diketik sendiri.'); });
    });

    setInterval(function () {
        if (closeEnd) $('close-left').textContent = clock(Math.round((closeEnd - Date.now()) / 1000));
        if (!state || state.status !== 'question') return;
        var left = Math.round((qEnd - Date.now()) / 1000);
        $('q-left').textContent = clock(left);
        $('q-ring').style.strokeDashoffset = String(175.9 * (1 - Math.max(0, left) / Math.max(1, limit)));
        $('q-timer').classList.toggle('low', left <= 10);
        if (left <= 0) submit();
    }, 250);

    send(urls.state).then(function (s) {
        // Back on the page with a part running (after a reload or a dropped connection): full screen needs a click,
        // and the start button returns the running part.
        if (s.status !== 'question') return render(s);
        $('ready-title').textContent = 'Lanjutkan bagian ini';
        $('btn-start-label').textContent = 'Lanjutkan dalam layar penuh';
        show('ready');
    }).catch(function () { toast('Gagal memuat. Muat ulang halaman ini.'); });
})();
</script>
</body>
</html>
