<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $section->title }} · {{ $course->title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
    :root { --blue:#1474bc; --blue-d:#0d5a96; --blue-xl:#e8f4fd; --ink:#0a1628; --ink-2:#2d3a4e; --muted:#6b7a92; --border:#e4eaf2; --surf:#f4f7fb; --green:#10b981; --amber:#b45309; --red:#dc2626; }
    * { box-sizing:border-box; }
    html, body { margin:0; min-height:100%; background:var(--surf); }
    body { font-family:'DM Sans',sans-serif; color:var(--ink); -webkit-font-smoothing:antialiased; -webkit-user-select:none; user-select:none; -webkit-touch-callout:none; }
    textarea { -webkit-user-select:text; user-select:text; }
    [hidden] { display:none !important; }
    h1, h2 { font-family:'Sora',sans-serif; }

    .ex-top { position:sticky; top:0; z-index:5; display:flex; align-items:center; gap:1rem; padding:.75rem 1.25rem; background:#fff; border-bottom:1px solid var(--border); }
    .ex-top h1 { margin:0; font-size:.98rem; line-height:1.3; }
    .ex-top small { display:block; color:var(--muted); font-size:.78rem; }
    .ex-close { margin-left:auto; text-align:right; font-size:.78rem; color:var(--muted); }
    .ex-close b { display:block; font-size:1rem; color:var(--ink); font-variant-numeric:tabular-nums; }
    .ex-strikes { padding:.3rem .7rem; border-radius:999px; background:#fffbeb; color:var(--amber); font-size:.8rem; font-weight:700; white-space:nowrap; }
    .ex-progress { height:4px; background:var(--border); }
    .ex-progress span { display:block; height:100%; background:var(--blue); transition:width .3s; }

    .ex-main { max-width:760px; margin:0 auto; padding:1.5rem 1.25rem 3rem; }
    .ex-card { background:#fff; border:1px solid var(--border); border-radius:18px; padding:1.5rem; }
    .ex-center { text-align:center; padding:2.5rem 1.5rem; }
    .ex-center h2 { margin:.75rem 0 .5rem; font-size:1.3rem; }
    .ex-center p { color:var(--ink-2); line-height:1.6; margin:0 auto 1.25rem; max-width:520px; }
    .ex-icon { width:64px; height:64px; margin:0 auto; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.6rem; background:var(--blue-xl); color:var(--blue); }
    .ex-icon.ok { background:#ecfdf5; color:var(--green); }
    .ex-icon.warn { background:#fffbeb; color:var(--amber); }
    .ex-rules { text-align:left; margin:0 auto 1.5rem; max-width:520px; padding-left:1.1rem; color:var(--ink-2); font-size:.92rem; line-height:1.7; }

    .ex-qhead { display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1rem; }
    .ex-qno { font-weight:700; color:var(--muted); font-size:.88rem; }
    .ex-timer { display:flex; align-items:center; gap:.5rem; padding:.4rem .8rem; border-radius:999px; background:var(--blue-xl); color:var(--blue-d); font-weight:700; font-variant-numeric:tabular-nums; }
    .ex-timer.low { background:#fef2f2; color:var(--red); }
    .ex-text { font-size:1.08rem; font-weight:600; line-height:1.65; white-space:pre-line; margin:0 0 1.25rem; }
    .ex-hint { font-size:.82rem; font-weight:700; color:var(--blue); margin:-.75rem 0 1rem; }
    .ex-opts { display:grid; gap:.6rem; }
    .ex-opt { display:flex; align-items:flex-start; gap:.75rem; padding:.85rem 1rem; min-height:52px; border:1.5px solid var(--border); border-radius:14px; cursor:pointer; line-height:1.5; transition:border-color .15s, background .15s; }
    .ex-opt:hover { border-color:#b9cde3; }
    .ex-opt input { margin-top:.2rem; width:18px; height:18px; accent-color:var(--blue); flex-shrink:0; }
    .ex-opt:has(input:checked) { border-color:var(--blue); background:var(--blue-xl); }
    .ex-opt:has(input:focus-visible) { outline:2px solid var(--blue); outline-offset:2px; }
    .ex-essay { width:100%; min-height:220px; padding:.9rem 1rem; border:1.5px solid var(--border); border-radius:14px; font:inherit; font-size:1rem; line-height:1.6; resize:vertical; }
    .ex-essay:focus { outline:none; border-color:var(--blue); }
    .ex-meta { font-size:.8rem; color:var(--muted); margin-top:.4rem; }
    .ex-foot { display:flex; justify-content:space-between; align-items:center; gap:1rem; margin-top:1.5rem; }

    .ex-btn { display:inline-flex; align-items:center; justify-content:center; gap:.5rem; min-height:48px; padding:.7rem 1.4rem; border:0; border-radius:12px; background:var(--blue); color:#fff; font:inherit; font-weight:700; font-size:.95rem; cursor:pointer; text-decoration:none; touch-action:manipulation; }
    .ex-btn:hover { background:var(--blue-d); }
    .ex-btn:disabled { opacity:.6; cursor:wait; }
    .ex-btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--border); }
    .ex-btn:focus-visible { outline:2px solid var(--blue); outline-offset:2px; }

    .ex-modal { position:fixed; inset:0; z-index:20; display:flex; align-items:center; justify-content:center; padding:1.25rem; background:rgba(10,22,40,.55); overscroll-behavior:contain; }
    .ex-modal .ex-card { max-width:440px; width:100%; }
    .ex-toast { position:fixed; left:50%; bottom:1.25rem; transform:translateX(-50%); z-index:30; padding:.7rem 1rem; border-radius:12px; background:var(--ink); color:#fff; font-size:.88rem; }

    @media (max-width:600px) {
        .ex-top { padding:.6rem 1rem; gap:.6rem; }
        .ex-main { padding:1rem .75rem 2rem; }
        .ex-card { padding:1.1rem; }
    }
    @media (prefers-reduced-motion:reduce) { * { transition:none !important; } }
    @media print { body { display:none !important; } }
    </style>
</head>
<body>
<header class="ex-top">
    <div>
        <h1>{{ $section->title }}</h1>
        <small>{{ $user->name }} · {{ $course->title }}</small>
    </div>
    <div class="ex-strikes" id="strikes" hidden></div>
    <div class="ex-close" id="close-box" hidden>Bagian ditutup dalam<b id="close-left">--:--</b></div>
</header>
<div class="ex-progress" aria-hidden="true"><span id="bar" style="width:0"></span></div>

<main class="ex-main">
    <div class="ex-card ex-center" id="screen-loading"><p>Memuat…</p></div>

    <div class="ex-card ex-center" id="screen-ready" hidden>
        <div class="ex-icon"><i class="fas fa-expand" aria-hidden="true"></i></div>
        <h2 id="ready-title">Siap mengerjakan?</h2>
        <ul class="ex-rules">
            <li>Layar akan menjadi penuh. Tetap di layar ini sampai bagian selesai.</li>
            <li>Setiap soal punya waktu sendiri dan tidak bisa diulang.</li>
            <li>Pindah tab atau aplikasi, keluar dari layar penuh, dan Print Screen dihitung pelanggaran. Setelah {{ \App\Models\QuizAttempt::MAX_WARNINGS }} peringatan, bagian ini diulang dari awal.</li>
        </ul>
        <button type="button" class="ex-btn" id="btn-start"><i class="fas fa-play" aria-hidden="true"></i> <span id="btn-start-label">Mulai dalam layar penuh</span></button>
    </div>

    <form class="ex-card" id="screen-question" hidden autocomplete="off">
        <div class="ex-qhead">
            <span class="ex-qno" id="q-no"></span>
            <span class="ex-timer" id="q-timer" role="timer" aria-live="off"><i class="far fa-clock" aria-hidden="true"></i> <span id="q-left">--:--</span></span>
        </div>
        <p class="ex-text" id="q-text"></p>
        <p class="ex-hint" id="q-hint" hidden>Pilih semua jawaban yang benar</p>
        <div class="ex-opts" id="q-opts"></div>
        <div id="q-essay-box" hidden>
            <label for="q-essay" class="ex-meta">Tulis jawabanmu sendiri (tidak bisa ditempel)</label>
            <textarea class="ex-essay" id="q-essay" maxlength="5000" spellcheck="false"></textarea>
        </div>
        <div class="ex-foot">
            <span class="ex-meta">Jawaban terkirim otomatis saat waktu habis.</span>
            <button type="submit" class="ex-btn" id="btn-next">Simpan &amp; lanjut <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
        </div>
    </form>

    <div class="ex-card ex-center" id="screen-end" hidden>
        <div class="ex-icon" id="end-icon"><i class="fas fa-check" aria-hidden="true"></i></div>
        <h2 id="end-title"></h2>
        <p id="end-text"></p>
        <a href="{{ route('assessment.room', $course->slug) }}" class="ex-btn" data-leave>Kembali ke jadwal</a>
    </div>
</main>

<div class="ex-modal" id="modal" hidden role="alertdialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="ex-card ex-center">
        <div class="ex-icon warn"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i></div>
        <h2 id="modal-title"></h2>
        <p id="modal-text"></p>
        <button type="button" class="ex-btn" id="modal-btn">Kembali mengerjakan</button>
    </div>
</div>
<div class="ex-toast" id="toast" role="status" hidden></div>

<script>
(function () {
    var urls = {
        state: @json(route('assessment.state', [$course->slug, $section])),
        start: @json(route('assessment.start', [$course->slug, $section])),
        answer: @json(route('assessment.answer', [$course->slug, $section])),
        violation: @json(route('assessment.violation', [$course->slug, $section])),
    };
    var token = document.querySelector('meta[name=csrf-token]').content;
    var $ = function (id) { return document.getElementById(id); };
    var screens = ['loading', 'ready', 'question', 'end'];
    var state = null, armed = false, busy = false, lastStrike = 0, qEnd = 0, closeEnd = 0;
    var canFull = !!(document.documentElement.requestFullscreen && document.fullscreenEnabled);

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
            done: ['Bagian ini selesai', 'Jawabanmu sudah tersimpan. Kamu boleh menutup layar penuh dan istirahat sampai bagian berikutnya dibuka.', 'ok'],
            soon: ['Bagian ini belum dibuka', 'Bagian ini dibuka dalam ' + clock(s.opensIn) + '. Silakan kembali ke jadwal.', ''],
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
        $('bar').style.width = (s.index / s.total * 100) + '%';
        $('q-text').textContent = q.text;
        $('q-hint').hidden = q.type !== 'multiple';

        var box = $('q-opts'); box.innerHTML = '';
        q.options.forEach(function (o) {
            var label = document.createElement('label'); label.className = 'ex-opt';
            var input = document.createElement('input');
            input.type = q.type === 'multiple' ? 'checkbox' : 'radio';
            input.name = 'answer'; input.value = o.id;
            var span = document.createElement('span'); span.textContent = o.text;
            label.append(input, span); box.append(label);
        });
        $('q-essay-box').hidden = q.type !== 'essay';
        $('q-essay').value = '';

        drawStrikes(s);

        qEnd = Date.now() + s.left * 1000;
        $('btn-next').disabled = false;
        $('btn-next').innerHTML = s.index + 1 === s.total ? 'Simpan &amp; selesai <i class="fas fa-check" aria-hidden="true"></i>' : 'Simpan &amp; lanjut <i class="fas fa-arrow-right" aria-hidden="true"></i>';
        show('question');
        window.scrollTo(0, 0);
    }

    function drawStrikes(s) {
        $('strikes').hidden = !s.violations;
        $('strikes').innerHTML = '<i class="fas fa-triangle-exclamation" aria-hidden="true"></i> Peringatan ' + s.violations + '/' + s.maxWarnings;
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
        send(urls.answer, { index: state.index, answer: answerValue() })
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
            if (s.restarted) warn('Bagian ini diulang dari awal', 'Kamu sudah melewati batas ' + s.maxWarnings + ' peringatan. Jawabanmu di bagian ini dikosongkan dan kamu mulai lagi dari soal pertama. Jam tutup tidak berubah.');
            else warn('Peringatan ' + s.violations + ' dari ' + s.maxWarnings, s.violations >= s.maxWarnings
                ? 'Ini peringatan terakhir. Kalau keluar dari layar ujian sekali lagi, bagian ini diulang dari soal pertama.'
                : 'Tercatat: ' + reason + '. Tetap di layar ini sampai bagian selesai.');
        }).catch(function () {});
    }
    function warn(title, text) {
        $('modal-title').textContent = title; $('modal-text').textContent = text;
        $('modal').hidden = false; $('modal-btn').focus();
    }

    $('modal-btn').addEventListener('click', function () { $('modal').hidden = true; fullscreen(); });
    $('btn-start').addEventListener('click', function () {
        fullscreen();
        $('btn-start').disabled = true;
        send(urls.start, {}).then(render).catch(function () { toast('Gagal memulai. Coba lagi.'); })
            .then(function () { $('btn-start').disabled = false; });
    });
    $('screen-question').addEventListener('submit', function (e) { e.preventDefault(); submit(); });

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
        document.addEventListener(type, function (e) { if (e.target.id !== 'q-essay' || type === 'copy' || type === 'cut' || type === 'contextmenu') e.preventDefault(); });
    });
    ['paste', 'drop'].forEach(function (type) {
        $('q-essay').addEventListener(type, function (e) { e.preventDefault(); toast('Jawaban harus diketik sendiri.'); });
    });

    setInterval(function () {
        if (closeEnd) $('close-left').textContent = clock(Math.round((closeEnd - Date.now()) / 1000));
        if (!state || state.status !== 'question') return;
        var left = Math.round((qEnd - Date.now()) / 1000);
        $('q-left').textContent = clock(left);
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
