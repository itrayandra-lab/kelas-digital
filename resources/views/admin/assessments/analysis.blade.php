@extends('layouts.admin')

@section('title', 'Analisis — '.$assessment->title)

{{-- Expects $assessment and $data from AssessmentAnalysis::for(). Charts and tables are drawn in the browser from $data (plain SVG, no library). --}}
@section('content')
@include('admin.assessments._steps', ['active' => 'analisis'])

<style>
    .an { --good:#0f766e; --smart:#2563eb; --resp:#7c3aed; --grow:#d97706; --ink:#111827; --mut:#6b7280; --line:#e5e7eb; font-size:.84rem; }
    .an * { box-sizing:border-box; }
    .an-card { background:#fff; border:1px solid var(--line); border-radius:12px; padding:14px 16px; margin-bottom:14px; box-shadow:0 1px 2px rgba(16,24,40,.04); }
    .an-card > h2, .an-h { font-size:.98rem; font-weight:700; color:var(--ink); display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .an-sub { margin-top:3px; font-size:.78rem; color:var(--mut); max-width:90ch; line-height:1.45; }
    .an-grid { display:grid; gap:12px; } .an-g2 { grid-template-columns:repeat(2,minmax(0,1fr)); } .an-g3 { grid-template-columns:repeat(3,minmax(0,1fr)); } .an-g4 { grid-template-columns:repeat(4,minmax(0,1fr)); } .an-g6 { grid-template-columns:repeat(6,minmax(0,1fr)); }
    @media (max-width:1100px) { .an-g6 { grid-template-columns:repeat(3,minmax(0,1fr)); } .an-g4 { grid-template-columns:repeat(2,minmax(0,1fr)); } .an-g3 { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:760px) { .an-g2, .an-g3 { grid-template-columns:1fr; } .an-g6 { grid-template-columns:repeat(2,minmax(0,1fr)); } .an-card { padding:12px; } }
    .an-banner { display:flex; gap:10px; align-items:flex-start; padding:9px 12px; border-radius:10px; background:#fffbeb; border:1px solid #fde68a; color:#78350f; font-size:.78rem; line-height:1.45; margin-bottom:10px; }
    .an-bar { display:flex; flex-wrap:wrap; align-items:center; gap:8px 12px; justify-content:space-between; margin-bottom:10px; }
    .an-sel, .an-in { min-height:40px; border:1px solid #d1d5db; border-radius:9px; padding:0 10px; background:#fff; font-size:.84rem; color:var(--ink); }
    .an-btn { min-height:40px; padding:0 12px; border:1px solid #d1d5db; border-radius:9px; background:#fff; font-size:.8rem; font-weight:600; color:#374151; display:inline-flex; align-items:center; gap:6px; cursor:pointer; }
    .an-btn:hover { border-color:#6366f1; color:#4338ca; }
    .an-pill { display:inline-flex; align-items:center; gap:5px; padding:2px 8px; border-radius:999px; font-size:.7rem; font-weight:600; background:#f3f4f6; color:#374151; white-space:nowrap; }
    .an-pill.ok { background:#dcfce7; color:#166534; } .an-pill.warn { background:#fef3c7; color:#92400e; } .an-pill.na { background:#f3f4f6; color:#6b7280; } .an-pill.bad { background:#ffedd5; color:#9a3412; }
    .an-pill.menonjol { background:#dbeafe; color:#1d4ed8; } .an-pill.baik { background:#ccfbf1; color:#0f766e; } .an-pill.berkembang { background:#fef3c7; color:#92400e; } .an-pill.dibina { background:#ffedd5; color:#c2410c; }
    .an-tabs { display:flex; gap:4px; overflow-x:auto; border-bottom:1px solid var(--line); margin-bottom:12px; position:sticky; top:0; z-index:20; background:rgba(249,250,251,.96); backdrop-filter:blur(6px); padding-top:4px; }
    .an-tabs button { white-space:nowrap; font-size:.82rem; font-weight:600; color:#4b5563; padding:10px 14px; border:0; background:none; border-bottom:3px solid transparent; cursor:pointer; min-height:42px; display:inline-flex; align-items:center; gap:7px; }
    .an-tabs button.on { color:#4338ca; border-bottom-color:#4f46e5; } .an-tabs button:hover { color:#4338ca; }
    .an-panel { display:none; } .an-panel.on { display:block; }
    .an-kpi { border:1px solid var(--line); border-radius:10px; padding:9px 12px; background:linear-gradient(180deg,#fff,#f9fafb); }
    .an-kpi b { display:block; font-size:1.35rem; line-height:1.15; font-variant-numeric:tabular-nums; color:var(--ink); }
    .an-kpi span { font-size:.72rem; color:var(--mut); }
    .an-track { position:relative; height:8px; border-radius:999px; background:#f1f5f9; overflow:hidden; }
    .an-track i { position:absolute; top:0; bottom:0; border-radius:999px; }
    .an-tbl { overflow:auto; border:1px solid var(--line); border-radius:10px; max-height:560px; }
    .an-tbl table { border-collapse:separate; border-spacing:0; width:100%; font-size:.78rem; }
    .an-tbl th, .an-tbl td { padding:6px 9px; border-bottom:1px solid #f1f2f4; text-align:left; vertical-align:middle; }
    .an-tbl thead th { position:sticky; top:0; z-index:3; background:#f9fafb; font-weight:700; font-size:.68rem; color:#4b5563; text-transform:uppercase; letter-spacing:.03em; cursor:pointer; white-space:nowrap; user-select:none; }
    .an-tbl thead th:hover { color:#4338ca; }
    .an-tbl .r { text-align:right; font-variant-numeric:tabular-nums; } .an-tbl .c { text-align:center; font-variant-numeric:tabular-nums; }
    .an-tbl tbody tr.cl:hover td { background:#f5f7ff; cursor:pointer; }
    .an-tbl td.sticky, .an-tbl th.sticky { position:sticky; left:0; z-index:2; background:#fff; min-width:170px; max-width:220px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .an-tbl thead th.sticky { z-index:4; background:#f9fafb; }
    .an-tbl th.ie { background-image:repeating-linear-gradient(135deg,transparent 0 4px,rgba(0,0,0,.06) 4px 6px); }
    .an-tbl.heat td.h { font-weight:600; text-align:center; min-width:42px; font-variant-numeric:tabular-nums; }
    .an-stack { display:flex; height:10px; border-radius:999px; overflow:hidden; background:#f1f5f9; min-width:90px; }
    .an-stack i { display:block; height:100%; }
    .an-ins { list-style:none; display:grid; gap:8px; margin-top:8px; } .an-ins li { border-radius:10px; padding:9px 12px; line-height:1.5; border:1px solid var(--line); background:#f9fafb; }
    .an-ins .g { background:#f0fdf4; border-color:#bbf7d0; } .an-ins .r { background:#fff7ed; border-color:#fed7aa; } .an-ins .i { background:#eff6ff; border-color:#bfdbfe; } .an-ins .y { background:#fefce8; border-color:#fde68a; }
    .an-rec { border:1px solid var(--line); border-left:4px solid #ea580c; border-radius:10px; padding:10px 12px; background:#fff; }
    .an-rec h4 { font-weight:700; font-size:.86rem; } .an-rec dl { display:grid; grid-template-columns:96px 1fr; gap:3px 10px; margin-top:6px; font-size:.78rem; line-height:1.45; } .an-rec dt { color:var(--mut); font-weight:600; }
    .an-type { border:1px solid var(--line); border-left-width:5px; border-radius:12px; padding:12px 14px; background:#fff; }
    .an-type h3 { font-weight:800; font-size:1rem; } .an-type .tg { font-size:.78rem; font-weight:600; color:var(--mut); }
    .an-type dl { display:grid; grid-template-columns:90px 1fr; gap:4px 10px; margin-top:8px; font-size:.78rem; line-height:1.45; } .an-type dt { font-weight:700; color:#374151; }
    .an-chip { display:inline-flex; align-items:center; gap:6px; padding:5px 9px; border-radius:8px; font-size:.76rem; border:1px solid var(--line); background:#fff; margin:0 6px 6px 0; }
    .an-chip.s { border-color:#bbf7d0; background:#f0fdf4; } .an-chip.d { border-color:#fed7aa; background:#fff7ed; }
    .an-note { font-size:.78rem; line-height:1.55; color:#374151; }
    .an-note details { border:1px solid var(--line); border-radius:9px; padding:8px 12px; margin-top:6px; background:#fafafa; } .an-note summary { cursor:pointer; font-weight:600; }
    .an-legend { display:flex; flex-wrap:wrap; gap:12px; font-size:.72rem; color:var(--mut); margin-top:8px; } .an-legend i { display:inline-block; width:12px; height:9px; border-radius:3px; margin-right:5px; vertical-align:middle; }
    .an-empty { text-align:center; padding:40px 16px; color:var(--mut); }
    .an-svg text { font-family:inherit; }
    .an-cnt { display:inline-flex; min-width:24px; height:24px; border-radius:7px; align-items:center; justify-content:center; font-weight:700; background:#eef2ff; color:#3730a3; }
    .an-cnt.z { background:#f3f4f6; color:#9ca3af; font-weight:500; } .an-cnt.u { background:repeating-linear-gradient(135deg,#f3f4f6 0 4px,#e5e7eb 4px 6px); color:#6b7280; }
    .an-kv { display:grid; grid-template-columns:130px 1fr; gap:4px 12px; font-size:.78rem; line-height:1.5; } .an-kv dt { font-weight:700; color:#374151; }
    @media print { aside, header, nav, .an-tabs, .an-bar, .an-banner, .an-noprint, .an-panel:not(.on) { display:none !important; } .an-card { break-inside:avoid; box-shadow:none; } }
</style>

<div class="an" id="an-root">
@if ($data['source']['type'] === 'none')
    <div class="an-card an-empty">
        <i class="fas fa-chart-pie text-4xl text-gray-300" aria-hidden="true"></i>
        <p class="mt-3 font-semibold text-gray-800">Belum ada hasil untuk dianalisis</p>
        <p class="mt-1">Analisis muncul begitu ada peserta yang menyelesaikan minimal satu bagian. Punya file CSV dari halaman Hasil? Muat dengan:</p>
        <code class="mt-2 inline-block text-xs bg-gray-100 rounded px-2 py-1">php artisan assessment:impor-hasil {{ $assessment->slug }} "path\ke\hasil.csv"</code>
    </div>
@else
    <div class="an-banner" role="note"><i class="fas fa-circle-info mt-0.5" aria-hidden="true"></i>
        <div><b>Alat bantu diagnosis, bukan penentu keputusan.</b> Pre-pilot (Blueprint V1.7.2): bukan dasar tunggal promosi, sanksi, atau pemutusan kerja; wajib ditinjau manusia. Pertimbangan situasional bukan perilaku aktual. Bukti tidak cukup (IE) bukan nilai nol.</div></div>

    <div class="an-bar">
        <div class="flex flex-wrap items-center gap-2">
            <span class="an-pill ok"><i class="fas fa-database" aria-hidden="true"></i> {{ $data['source']['label'] }}@if ($data['source']['at']) · {{ $data['source']['at'] }}@endif</span>
            <label for="an-minparts" class="text-xs font-semibold text-gray-600">Peserta dengan minimal</label>
            <select id="an-minparts" class="an-sel"></select>
        </div>
    </div>

    <div class="an-tabs" role="tablist" aria-label="Bagian analisis">
        <button type="button" role="tab" data-tab="org"><i class="fas fa-building" aria-hidden="true"></i> Perusahaan</button>
        <button type="button" role="tab" data-tab="people"><i class="fas fa-users" aria-hidden="true"></i> Peserta</button>
        <button type="button" role="tab" data-tab="person"><i class="fas fa-id-card" aria-hidden="true"></i> Profil individu</button>
        <button type="button" role="tab" data-tab="persp"><i class="fas fa-layer-group" aria-hidden="true"></i> Talenta &amp; pola</button>
        <button type="button" role="tab" data-tab="matrix"><i class="fas fa-table-cells" aria-hidden="true"></i> Matriks &amp; bukti</button>
        <button type="button" role="tab" data-tab="item"><i class="fas fa-vial" aria-hidden="true"></i> Kualitas soal &amp; Part 4</button>
        <button type="button" role="tab" data-tab="dict"><i class="fas fa-book-open" aria-hidden="true"></i> Kamus &amp; cara baca</button>
    </div>

    {{-- ============ PERUSAHAAN ============ --}}
    <div class="an-panel" data-panel="org">
        <div class="an-grid an-g6" id="o-kpis"></div>
        <div class="an-card mt-3"><h2><i class="fas fa-file-lines text-indigo-500" aria-hidden="true"></i> Ringkasan untuk manajemen</h2><ul class="an-ins" id="o-summary"></ul></div>
        <div class="an-card"><div class="an-bar" style="margin:0 0 6px"><h2><i class="fas fa-microchip text-emerald-600" aria-hidden="true"></i> Temuan mesin analisis</h2></div><p class="an-sub">Dihitung otomatis dari peringkat multi-perspektif, pola lintas dimensi, korelasi, dan kualitas soal.</p><ul class="an-ins" id="o-engine"></ul></div>
        <div class="an-card"><div class="an-bar" style="margin:0 0 6px"><h2><i class="fas fa-wand-magic-sparkles text-violet-600" aria-hidden="true"></i> Analisis AI perusahaan</h2><button type="button" class="an-btn" id="o-ai-btn"><i class="fas fa-bolt" aria-hidden="true"></i> Minta analisis AI</button></div>
            <p class="an-sub">AI membaca angka agregat dari mesin (tanpa nama, email, atau jawaban peserta) dan harus mengutip angkanya. Hasilnya usulan untuk ditinjau manusia, disimpan sehari.</p><div id="o-ai" class="mt-2"></div></div>
        <div class="an-grid an-g2">
            <div class="an-card"><h2>Empat pilar</h2><p class="an-sub">Rata-rata, median, dan separuh peserta di tengah (persentil 25 sampai 75).</p>
                <div id="o-pillars" class="mt-2"></div><div id="o-radar" class="an-svg" style="max-width:380px;margin:6px auto 0"></div></div>
            <div class="an-card"><h2>Gaya profil di perusahaan</h2><p class="an-sub">Setiap peserta dibandingkan dengan kelompoknya. Klik satu gaya untuk melihat siapa saja.</p>
                <div id="o-types" class="mt-2"></div></div>
        </div>
        <div class="an-card"><div class="an-bar" style="margin:0 0 8px"><h2>12 dimensi</h2><button type="button" class="an-btn" data-csv="t-dims"><i class="fas fa-download" aria-hidden="true"></i> CSV</button></div>
            <p class="an-sub" style="margin:0 0 8px">Klik judul kolom untuk mengurutkan. Sebaran: oranye = perlu dibina (di bawah 50%), kuning = berkembang, hijau = baik, biru = menonjol (85% ke atas).</p>
            <div class="an-tbl"><table id="t-dims"></table></div></div>
        <div class="an-card"><h2><i class="fas fa-bullseye text-orange-500" aria-hidden="true"></i> Rekomendasi tindak lanjut</h2><p class="an-sub">Disusun otomatis dari dimensi dengan bukti cukup. Verifikasi dulu sebelum membuat program: penyebabnya bisa pengetahuan, ketelitian, sistem, atau kepemimpinan.</p>
            <div class="an-grid an-g3 mt-3" id="o-recs"></div><ul class="an-ins" id="o-quality"></ul></div>
        <div class="an-card" id="o-prof-card"><h2><i class="fas fa-heart-pulse text-rose-500" aria-hidden="true"></i> Profil kesehatan organisasi (dari Form Profiling)</h2>
            <p class="an-sub">Gabungan jawaban Employee Profiling Form: kesiapan digital, kesediaan berpindah, hambatan, dan kebutuhan belajar. Angka agregat; ini suara karyawan, bukan skor karakter, dan kemampuan yang dilaporkan sendiri perlu diverifikasi lewat praktik.</p>
            <div id="o-prof" class="mt-2"></div></div>
        <div class="an-grid an-g2">
            <div class="an-card"><h2>Sebaran nilai akhir</h2><div id="o-hist" class="an-svg"></div></div>
            <div class="an-card"><h2>Jumlah bagian yang diselesaikan</h2><div id="o-parts" class="an-svg"></div></div>
        </div>
        <div class="an-card"><div class="an-bar" style="margin:0 0 6px"><h2>Profil kelompok</h2></div><p class="an-sub">Kelompok kurang dari 5 orang disembunyikan untuk melindungi identitas.</p><div id="o-groups" class="mt-2"></div></div>
    </div>

    {{-- ============ PESERTA ============ --}}
    <div class="an-panel" data-panel="people">
        <div class="an-card">
            <div class="an-bar" style="margin:0 0 8px"><h2>Semua peserta</h2>
                <div class="flex flex-wrap gap-2 items-center">
                    <input id="p-search" class="an-in" type="search" placeholder="Cari nama atau email" aria-label="Cari peserta" style="min-width:210px">
                    <select id="p-type" class="an-sel" aria-label="Gaya profil"></select>
                    <select id="p-flag" class="an-sel" aria-label="Tanda"><option value="">Semua tanda</option><option value="perlu-tinjau">Perlu ditinjau manusia</option><option value="menonjol">Banyak yang menonjol</option><option value="belum-lengkap">Belum lengkap</option></select>
                    <button type="button" class="an-btn" data-csv="t-people"><i class="fas fa-download" aria-hidden="true"></i> CSV</button>
                </div></div>
            <p class="an-sub" id="p-count" style="margin:0 0 8px"></p>
            <div class="an-tbl" style="max-height:640px"><table id="t-people"></table></div>
        </div>
    </div>

    {{-- ============ PROFIL INDIVIDU ============ --}}
    <div class="an-panel" data-panel="person">
        <div class="an-bar"><div class="flex flex-wrap items-center gap-2"><label for="i-pick" class="text-xs font-semibold text-gray-600">Peserta</label><select id="i-pick" class="an-sel" style="min-width:280px"></select></div>
            <button type="button" class="an-btn an-noprint" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i> Cetak laporan</button></div>
        <div id="i-report"></div>
    </div>

    {{-- ============ PERSPEKTIF & TALENTA ============ --}}
    <div class="an-panel" data-panel="persp">
        
        <div class="an-grid an-g2">
            <div class="an-card"><h2>Peta talenta</h2><p class="an-sub">Sumbu tegak: berpikir dan belajar (Smart + Growing). Sumbu datar: sikap kerja (Good + Responsible). Posisi relatif terhadap rekan, bukan nilai mutlak. Klik sel untuk melihat siapa saja.</p>
                <div id="x-matrix" class="mt-2"></div><div id="x-cell" class="mt-2"></div></div>
            <div class="an-card"><h2>Pola lintas dimensi</h2><p class="an-sub">Gabungan dimensi yang bersama-sama menunjukkan sesuatu yang tidak terlihat dari satu angka. Petunjuk untuk diverifikasi, bukan sifat tetap. Klik baris untuk daftar orangnya.</p>
                <div class="an-tbl mt-2" style="max-height:none"><table id="t-patterns"></table></div><div id="x-pat" class="mt-2"></div></div>
        </div>
        <div class="an-grid an-g2">
            <div class="an-card"><h2>Bergerak bersama: korelasi antar dimensi</h2><p class="an-sub">Biru = cenderung searah, jingga = berlawanan. Hanya dimensi dengan bukti cukup. Korelasi bukan sebab-akibat.</p><div class="an-tbl heat mt-2" style="max-height:none"><table id="x-corr"></table></div></div>
            
        </div>
    </div>

    {{-- ============ MATRIKS & BUKTI ============ --}}
    <div class="an-panel" data-panel="matrix">
        <div class="an-card"><div class="an-bar" style="margin:0 0 6px"><h2>Matriks peserta × dimensi</h2>
            <div class="flex flex-wrap gap-2 items-center"><input id="m-search" class="an-in" type="search" placeholder="Cari peserta" aria-label="Cari peserta" style="min-width:180px">
                <select id="m-sort" class="an-sel" aria-label="Urutkan"><option value="final">Nilai akhir</option><option value="name">Nama</option><option value="parts">Bagian selesai</option></select>
                <button type="button" class="an-btn" data-csv="t-matrix"><i class="fas fa-download" aria-hidden="true"></i> CSV</button></div></div>
            <p class="an-sub" style="margin:0 0 8px">Jingga = rendah, abu = menengah, biru = tinggi. Kolom bergaris = bukti belum cukup (IE). Klik baris untuk membuka profil.</p>
            <div class="an-tbl heat" style="max-height:600px"><table id="t-matrix"></table></div><div class="an-legend" id="m-legend"></div></div>
        <div class="an-card"><h2>Kecukupan bukti: soal per dimensi × bagian</h2>
            <p class="an-sub">Indikator baru layak diberi skor bila ada minimal dua bukti substantif dari situasi berbeda. Satu bukti = indikasi awal (IE). Bagian tanpa nilai (pola kualitatif) tidak dihitung. Satu soal pilihan ganda atau satu kasus essay tetap satu bukti.</p>
            <div class="an-tbl mt-2"><table id="t-evidence"></table></div><p class="an-sub mt-2" id="m-evnote"></p></div>
    </div>

    {{-- ============ KUALITAS SOAL & PART 4 ============ --}}
    <div class="an-panel" data-panel="item">
        <div class="an-grid an-g6" id="q-kpis" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))"></div>
        <div class="an-card mt-3"><div class="an-bar" style="margin:0 0 6px"><h2>Kualitas soal (kerangka pilot)</h2>
            <div class="flex flex-wrap gap-2 items-center"><select id="q-part" class="an-sel" aria-label="Bagian"></select><select id="q-flag" class="an-sel" aria-label="Tanda"></select>
                <button type="button" class="an-btn" data-csv="t-items"><i class="fas fa-download" aria-hidden="true"></i> CSV</button></div></div>
            <p class="an-sub" style="margin:0 0 8px">Pemeriksaan yang diminta Blueprint sebelum soal dikunci: tingkat kesulitan, daya pembeda, sebaran jawaban per opsi (termasuk opsi bobot 0,00), dan efek langit-langit. <b>Kesulitan</b> = rata-rata nilai soal (100% = semua benar). <b>Daya beda</b> = korelasi nilai soal dengan nilai sisa tes: di bawah 0,10 lemah, negatif berarti kunci atau bobot perlu diperiksa. Klik baris untuk melihat sebaran opsi. Ini bahan revisi, bukan klaim validitas atau reliabilitas.</p>
            <div class="an-tbl" style="max-height:560px"><table id="t-items"></table></div><div id="q-detail" class="mt-2"></div></div>
        <div class="an-card"><div class="an-bar" style="margin:0 0 6px"><h2>Pola jawaban Part 4 (tanpa skor)</h2><button type="button" class="an-btn" data-csv="t-p4"><i class="fas fa-download" aria-hidden="true"></i> CSV</button></div>
            <p class="an-sub" style="margin:0 0 8px">Part 4 memilih tiga dari enam tindakan dan tidak punya kunci atau skor. Tiap pilihan dibaca lewat tabel orientasi DOC 03: tindakan apa yang diutamakan dan kombinasi mana yang perlu dicek. Opsi yang tidak dipilih bukan kelemahan, dan tiga pilihan dalam satu soal bukan tiga bukti terpisah. Klik baris untuk melihat sebaran tiap opsi.</p>
            <div class="an-tbl" style="max-height:none"><table id="t-p4"></table></div><div id="q-p4detail" class="mt-2"></div></div>
    </div>

    {{-- ============ KAMUS ============ --}}
    <div class="an-panel" data-panel="dict">
        <div class="an-card"><h2>Empat pilar dan 12 dimensi: arti singkatnya</h2><p class="an-sub">Pilar adalah struktur pelaporan, bukan bobot yang otomatis sama. Tiap dimensi punya 4 indikator inti (48 indikator).</p>
            <div class="an-tbl mt-2" style="max-height:none"><table id="t-dict"></table></div></div>
        <div class="an-card"><h2>Delapan gaya profil</h2><p class="an-sub">Dua pilar yang paling menonjol dibanding kelompok memberi nama gayanya. Bila keempat pilar mirip: Serba Seimbang. Bila peserta baru menyelesaikan kurang dari 3 bagian: Profil Belum Utuh. Ini bukan tipe kepribadian tetap dan bukan diagnosis.</p>
            <div class="an-grid an-g2 mt-3" id="d-types"></div></div>
        <div class="an-card"><h2>Lensa peran dan pola lintas dimensi</h2><p class="an-sub">Lensa menggabungkan dimensi yang relevan untuk satu kebutuhan; pola adalah kombinasi dimensi yang perlu diverifikasi. Keduanya usulan yang belum ditetapkan Blueprint.</p>
            <div class="an-tbl mt-2" style="max-height:none"><table><thead><tr><th style="cursor:default">Lensa</th><th style="cursor:default">Arti</th><th style="cursor:default">Dimensi</th></tr></thead><tbody>
                @foreach ($data['lenses'] as $lens)<tr><td><b>{{ $lens['nama'] }}</b></td><td style="white-space:normal">{{ $lens['arti'] }}</td><td>{{ implode(', ', $lens['dims']) }}</td></tr>@endforeach
            </tbody></table></div>
            <div class="an-tbl mt-3" style="max-height:none"><table><thead><tr><th style="cursor:default">Pola</th><th style="cursor:default">Artinya</th><th style="cursor:default">Verifikasi</th></tr></thead><tbody>
                @foreach ($data['patterns'] as $pattern)<tr><td><b>{{ $pattern[0] }}</b></td><td style="white-space:normal">{{ $pattern[1] }}</td><td style="white-space:normal">{{ $pattern[2] }}</td></tr>@endforeach
            </tbody></table></div></div>
        <div class="an-card an-note"><h2>Istilah dan cara baca</h2>
            <details open><summary>Apa arti angkanya</summary><p class="mt-1">Nilai dimensi dan pilar adalah persentase poin dari soal di dimensi atau pilar itu. Nilai akhir di halaman ini sementara: rata-rata semua soal bernilai, karena bobot dimensi dan rumus agregasi belum ditetapkan manajemen. Ini bukan IQ dan bukan diagnosis klinis.</p></details>
            <details><summary>Level: Menonjol, Baik, Berkembang, Perlu dibina</summary><p class="mt-1">Menonjol 85% ke atas, Baik 70 sampai 84,9%, Berkembang 50 sampai 69,9%, Perlu dibina di bawah 50%. Ambang ini usulan awal untuk membaca, belum divalidasi pilot.</p></details>
            <details><summary>Kekuatan dan area pengembangan seseorang</summary><p class="mt-1">Dihitung dibanding kelompoknya (bukan hanya angka mentah), karena soal di tiap dimensi berbeda tingkat sulitnya. Hanya dimensi dengan bukti cukup yang ikut. Kekuatan juga harus bernilai minimal 60%.</p></details>
            <details><summary>Keyakinan data: Sedang, Rendah, Belum cukup</summary><p class="mt-1">Dari jumlah bagian yang diselesaikan: 5 bagian atau lebih Sedang, 4 Rendah, kurang dari itu Belum cukup. Dari tes saja keyakinan tidak pernah Tinggi; Blueprint meminta bukti kerja aktual dan review manusia untuk itu.</p></details>
            <details><summary>Jenis bukti (K, C, J) dan batasnya</summary><p class="mt-1">K = pengetahuan, C = kemampuan yang ditunjukkan, J = pertimbangan atau kecenderungan situasional. Soal perilaku mengukur pilihan dalam kasus, bukan tindakan nyata di tempat kerja. Satu jawaban tidak menyimpulkan karakter.</p></details>
            <details><summary>Diagnosis sebelum tindakan</summary><div class="an-tbl mt-2" style="max-height:none"><table><thead><tr><th>Kemungkinan gap</th><th>Cara memverifikasi</th></tr></thead><tbody>
                <tr><td><b>Pengetahuan / kemampuan</b></td><td>Pelatihan, demonstrasi, kompetensi jabatan</td></tr><tr><td><b>Ketelitian / pertimbangan</b></td><td>Sampel pemeriksaan, catatan kesalahan, observasi</td></tr>
                <tr><td><b>Perilaku / komunikasi</b></td><td>Kejadian terverifikasi, konteks, dialog</td></tr><tr><td><b>Sistem / sumber daya</b></td><td>SOP, beban kerja, alat, waktu, informasi</td></tr>
                <tr><td><b>Kepemimpinan</b></td><td>Kejelasan arahan, dukungan, pengawasan</td></tr></tbody></table></div></details>
            <details><summary>Aturan penggunaan</summary><ul class="mt-1 list-disc pl-5"><li>Bukan satu-satunya dasar promosi, sanksi, atau pemutusan kerja.</li><li>Review manusia wajib; beri karyawan kesempatan menjelaskan konteks.</li><li>Temuan kelompok disajikan agregat; kelompok kecil dilindungi.</li><li>Perubahan skor antar tahun tidak boleh ditafsirkan tanpa bukti bahwa set soal setara.</li><li>Refleksi spiritual dan keyakinan pribadi tidak dinilai.</li></ul></details>
        </div>
    </div>
@endif
</div>

@if ($data['source']['type'] !== 'none')
<script>
(function () {
    const D = @json($data);
    const DICT = D.dictionary, BAND_COLOR = { menonjol: '#1d4ed8', baik: '#0f766e', berkembang: '#d97706', dibina: '#ea580c' };
    const PILLAR_COLOR = { 'Good Human': '#0f766e', 'Smart Human': '#2563eb', 'Responsible Human': '#7c3aed', 'Growing Human': '#d97706' };
    const TYPE_COLOR = { 'good+smart': '#0891b2', 'good+resp': '#0f766e', 'good+grow': '#65a30d', 'smart+resp': '#4f46e5', 'smart+grow': '#2563eb', 'resp+grow': '#c2410c', seimbang: '#64748b', belum: '#9ca3af' };
    const dims = []; D.framework.forEach(g => g.dims.forEach(d => dims.push({ ...d, pillar: g.pillar, ...DICT.dimensions[d.code] })));
    const dimBy = Object.fromEntries(dims.map(d => [d.code, d]));
    const cov = Object.fromEntries(D.coverage.rows.map(r => [r.code, r]));
    const pillars = D.framework.map(g => g.pillar);
    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const f1 = v => v == null ? '–' : (Math.round(v * 10) / 10).toString().replace('.', ',');
    const sgn = v => v == null ? '–' : (v > 0 ? '+' : '') + f1(v);
    const q = (a, p) => { if (!a.length) return null; const s = a.slice().sort((x, y) => x - y), i = (s.length - 1) * p, lo = Math.floor(i), hi = Math.ceil(i); return s[lo] + (s[hi] - s[lo]) * (i - lo); };
    const avg = a => a.length ? a.reduce((x, y) => x + y, 0) / a.length : null;
    const stat = a => ({ n: a.length, avg: avg(a), min: a.length ? Math.min(...a) : null, max: a.length ? Math.max(...a) : null, p25: q(a, .25), med: q(a, .5), p75: q(a, .75) });
    const enough = c => cov[c] && cov[c].status === 'kandidat';
    const evInfo = c => ({ kandidat: ['ok', 'Cukup'], awal: ['warn', 'IE · 1 soal'], kosong: ['na', 'IE · 0 soal'] })[cov[c]?.status || 'kosong'];
    const bandOf = v => v == null ? null : v >= 85 ? 'menonjol' : v >= 70 ? 'baik' : v >= 50 ? 'berkembang' : 'dibina';
    const pill = (cls, t) => '<span class="an-pill ' + cls + '">' + esc(t) + '</span>';
    const bandPill = b => b ? pill(b, DICT.bands[b]) : pill('na', 'IE');
    const typeOf = k => DICT.types[k] || DICT.types.belum;

    function heat(v) {
        if (v == null) return ['#e5e7eb', '#6b7280'];
        const lo = [234, 88, 12], mid = [243, 244, 246], hi = [29, 78, 216], t = Math.max(0, Math.min(100, v));
        const [a, b, k] = t < 60 ? [lo, mid, t / 60] : [mid, hi, (t - 60) / 40], c = a.map((x, i) => Math.round(x + (b[i] - x) * k));
        return ['rgb(' + c.join(',') + ')', (0.299 * c[0] + 0.587 * c[1] + 0.114 * c[2]) < 140 ? '#fff' : '#111827'];
    }

    // ---------- generic sortable table with CSV ----------
    const tables = {};
    function table(id, cols, rows, sort0, onRow) {
        const st = { k: sort0[0], d: sort0[1] };
        const t = tables[id] = { cols, rows, st };
        const draw = () => {
            const c = cols.find(x => x.k === st.k) || cols[0];
            const data = rows.slice().sort((a, b) => { const x = c.v(a), y = c.v(b); if (x == null && y == null) return 0; if (x == null) return 1; if (y == null) return -1; return (typeof x === 'string' ? x.localeCompare(y) : x - y) * st.d; });
            t.sorted = data;
            $(id).innerHTML = '<thead><tr>' + cols.map(x => '<th data-k="' + x.k + '" class="' + (x.cls || '') + (x.ie ? ' ie' : '') + '"' + (x.title ? ' title="' + esc(x.title) + '"' : '') + '>' + x.h + (x.k === st.k ? (st.d > 0 ? ' ▲' : ' ▼') : '') + '</th>').join('') + '</tr></thead><tbody>' +
                (data.map((r, i) => '<tr data-i="' + i + '"' + (onRow ? ' class="cl"' : '') + '>' + cols.map(x => '<td class="' + (x.cls || '') + '"' + (x.st ? ' style="' + x.st(r) + '"' : '') + '>' + (x.f ? x.f(r) : esc(x.v(r))) + '</td>').join('') + '</tr>').join('') || '<tr><td colspan="' + cols.length + '" class="c" style="padding:18px;color:#6b7280">Tidak ada data.</td></tr>') + '</tbody>';
            $(id).querySelectorAll('thead th').forEach(th => th.onclick = () => { const k = th.dataset.k; st.d = st.k === k ? -st.d : (cols.find(x => x.k === k).num ? -1 : 1); st.k = k; draw(); });
            if (onRow) $(id).querySelectorAll('tbody tr[data-i]').forEach(tr => tr.onclick = () => onRow(data[+tr.dataset.i]));
        };
        draw();
    }
    function csv(id, name) {
        const t = tables[id]; if (!t) return;
        const cell = v => { const s = v == null ? '' : String(v); return /[;"\n]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s; };
        const lines = [t.cols.map(c => cell(c.csv || c.h.replace(/<[^>]+>/g, ' '))).join(';')].concat((t.sorted || t.rows).map(r => t.cols.map(c => cell(c.v(r))).join(';')));
        const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + lines.join('\n')], { type: 'text/csv;charset=utf-8' })); a.download = name + '.csv'; a.click(); URL.revokeObjectURL(a.href);
    }
    document.querySelectorAll('[data-csv]').forEach(b => b.onclick = () => csv(b.dataset.csv, 'analisis-' + b.dataset.csv.replace('t-', '')));

    // ---------- radar ----------
    function radar(series, size) {
        const S = size || 440, c = S / 2, R = c - 56, n = dims.length, ang = i => -Math.PI / 2 + i * 2 * Math.PI / n, pt = (i, v) => [c + R * (v / 100) * Math.cos(ang(i)), c + R * (v / 100) * Math.sin(ang(i))];
        let g = '';
        [25, 50, 75, 100].forEach(r => { g += '<polygon points="' + dims.map((_, i) => pt(i, r).join(',')).join(' ') + '" fill="' + (r === 100 ? '#fafafa' : 'none') + '" stroke="#e5e7eb"/><text x="' + (c + 3) + '" y="' + (c - R * r / 100 - 2) + '" font-size="9" fill="#9ca3af">' + r + '</text>'; });
        dims.forEach((d, i) => { const [x, y] = pt(i, 100), [lx, ly] = pt(i, 119); g += '<line x1="' + c + '" y1="' + c + '" x2="' + x + '" y2="' + y + '" stroke="#e5e7eb"/><text x="' + lx + '" y="' + (ly + 4) + '" font-size="11" font-weight="700" text-anchor="middle" fill="' + PILLAR_COLOR[d.pillar] + '"><title>' + esc(d.name) + '</title>' + d.code + '</text>'; });
        series.forEach(s => {
            g += '<polygon points="' + dims.map((d, i) => pt(i, s.values[d.code] ?? 0).join(',')).join(' ') + '" fill="' + s.color + '" fill-opacity="' + (s.fill ?? .18) + '" stroke="' + s.color + '" stroke-width="2" ' + (s.dash ? 'stroke-dasharray="5 4"' : '') + '/>';
            if (!s.dash) dims.forEach((d, i) => { const v = s.values[d.code]; if (v != null) { const [x, y] = pt(i, v); g += '<circle cx="' + x + '" cy="' + y + '" r="3.3" fill="' + s.color + '"><title>' + esc(d.code + ' ' + d.name + ': ' + f1(v) + '%') + '</title></circle>'; } });
        });
        return '<svg viewBox="0 0 ' + S + ' ' + S + '" width="100%" role="img" aria-label="Radar 12 dimensi">' + g + '</svg>';
    }
    function bars(vals, labels, color, w, h) {
        const m = Math.max(1, ...vals), bw = (w - 36) / vals.length;
        return '<svg viewBox="0 0 ' + w + ' ' + (h + 30) + '" width="100%" role="img">' + vals.map((v, i) => { const bh = v / m * h, x = 30 + i * bw;
            return '<rect x="' + (x + 3) + '" y="' + (h - bh + 6) + '" width="' + (bw - 6) + '" height="' + bh + '" rx="4" fill="' + color(i) + '"><title>' + labels[i] + ': ' + v + ' peserta</title></rect><text x="' + (x + bw / 2) + '" y="' + (h - bh + 1) + '" font-size="10" font-weight="700" text-anchor="middle" fill="#374151">' + (v || '') + '</text><text x="' + (x + bw / 2) + '" y="' + (h + 20) + '" font-size="9" text-anchor="middle" fill="#6b7280">' + labels[i] + '</text>'; }).join('') + '<line x1="30" x2="' + w + '" y1="' + (h + 6) + '" y2="' + (h + 6) + '" stroke="#e5e7eb"/></svg>';
    }

    // ---------- state ----------
    const state = { min: 0, sel: null, type: '', flag: '', q: '', mq: '', msort: 'final' };
    const all = D.participants;
    let P = all;
    const dimVals = c => P.map(p => p.dims[c]).filter(v => v != null);
    const pilVals = pl => P.map(p => p.pillars[pl]).filter(v => v != null);
    const partsSet = [...new Set(all.map(p => p.parts))].sort((a, b) => a - b);
    $('an-minparts').innerHTML = '<option value="0">Semua peserta (' + all.length + ')</option>' + partsSet.slice(1).map(n => '<option value="' + n + '">' + n + ' bagian selesai atau lebih (' + all.filter(p => p.parts >= n).length + ')</option>').join('');
    $('an-minparts').onchange = e => { state.min = +e.target.value; render(); };

    function showTab(name) {
        document.querySelectorAll('.an-tabs button').forEach(b => b.classList.toggle('on', b.dataset.tab === name));
        document.querySelectorAll('.an-panel').forEach(p => p.classList.toggle('on', p.dataset.panel === name));
        try { history.replaceState(null, '', '#' + name); } catch (e) {}
    }
    document.querySelectorAll('.an-tabs button').forEach(b => b.onclick = () => showTab(b.dataset.tab));
    function openPerson(id) { state.sel = id; renderPerson(); showTab('person'); window.scrollTo({ top: 0, behavior: 'smooth' }); }

    // ================= PERUSAHAAN =================
    function renderOrg() {
        const fin = P.map(p => p.final).filter(v => v != null), s = stat(fin), review = P.filter(p => p.flags.includes('perlu-tinjau')).length, few = P.filter(p => p.parts < 3).length;
        $('o-kpis').innerHTML = [['Peserta dianalisis', P.length, 'dari ' + all.length], ['Rata-rata akhir', f1(s.avg) + '%', 'median ' + f1(s.med) + '%'], ['Tertinggi', f1(s.max) + '%', 'terendah ' + f1(s.min) + '%'], ['Separuh peserta di', f1(s.p25) + ' – ' + f1(s.p75), 'persentil 25 sampai 75'], ['Perlu ditinjau', review, 'banyak dimensi di bawah 50%'], ['Belum lengkap', few, 'kurang dari 3 bagian']]
            .map(k => '<div class="an-kpi"><span>' + k[0] + '</span><b>' + k[1] + '</b><span>' + k[2] + '</span></div>').join('');

        const ps = pillars.map(pl => ({ pl, s: stat(pilVals(pl)) })).filter(x => x.s.avg != null), best = ps.slice().sort((a, b) => b.s.avg - a.s.avg), ok = dims.filter(d => enough(d.code)).map(d => ({ d, s: stat(dimVals(d.code)) })).filter(x => x.s.avg != null).sort((a, b) => a.s.avg - b.s.avg);
        const sum = [];
        if (ps.length) sum.push('<li class="i">Dari <b>' + P.length + ' peserta</b>, rata-rata nilai akhir <b>' + f1(s.avg) + '%</b>. Pilar tertinggi <b>' + esc(best[0].pl) + '</b> (' + f1(best[0].s.avg) + '%), pilar yang paling perlu perhatian <b>' + esc(best[best.length - 1].pl) + '</b> (' + f1(best[best.length - 1].s.avg) + '%).</li>');
        if (ok.length >= 4) {
            sum.push('<li class="r">Prioritas pengembangan: ' + ok.slice(0, 3).map(x => '<b>' + x.d.code + ' ' + esc(x.d.kata) + '</b> (' + f1(x.s.avg) + '%)').join(', ') + '. Detail dan langkahnya ada di bagian Rekomendasi di bawah.</li>');
            sum.push('<li class="g">Kekuatan yang dijaga: ' + ok.slice(-3).reverse().map(x => '<b>' + x.d.code + ' ' + esc(x.d.kata) + '</b> (' + f1(x.s.avg) + '%)').join(', ') + '.</li>');
        }
        const ie = dims.filter(d => !enough(d.code));
        if (ie.length) sum.push('<li class="y"><b>Belum cukup bukti (IE):</b> ' + ie.map(d => d.code + ' ' + esc(d.kata)).join(', ') + '. Angkanya hanya indikasi awal; tambah soal bernilai sebelum dipakai untuk keputusan.</li>');
        $('o-summary').innerHTML = sum.join('');

        $('o-pillars').innerHTML = '<div class="an-tbl" style="max-height:none"><table><thead><tr><th style="cursor:default">Pilar</th><th style="cursor:default">Rata-rata</th><th class="r" style="cursor:default">Median</th><th class="r" style="cursor:default">P25–P75</th><th class="r" style="cursor:default">n</th></tr></thead><tbody>' +
            pillars.map(pl => { const x = stat(pilVals(pl)), c = PILLAR_COLOR[pl]; return '<tr><td><b style="color:' + c + '">' + esc(pl) + '</b><div class="text-xs text-gray-500">' + esc(DICT.pillars[pl].tag) + '</div></td><td style="min-width:130px"><b>' + f1(x.avg) + '%</b><div class="an-track mt-1"><i style="left:0;width:' + (x.avg || 0) + '%;background:' + c + '"></i></div></td><td class="r">' + f1(x.med) + '</td><td class="r">' + f1(x.p25) + '–' + f1(x.p75) + '</td><td class="r">' + x.n + '</td></tr>'; }).join('') + '</tbody></table></div>';
        const orgAvg = {}; dims.forEach(d => orgAvg[d.code] = stat(dimVals(d.code)).avg);
        $('o-radar').innerHTML = radar([{ values: orgAvg, color: '#4f46e5' }], 400);

        const count = {}; P.forEach(p => count[p.type] = (count[p.type] || 0) + 1);
        $('o-types').innerHTML = Object.keys(DICT.types).filter(k => count[k]).sort((a, b) => count[b] - count[a]).map(k => { const t = DICT.types[k], pct = Math.round(count[k] / P.length * 100);
            return '<div class="mb-2" style="cursor:pointer" data-type="' + k + '"><div class="flex justify-between gap-2"><span><b style="color:' + TYPE_COLOR[k] + '">' + esc(t.nama) + '</b> <span class="text-xs text-gray-500">' + esc(t.kata) + '</span></span><b class="tabular-nums">' + count[k] + ' <span class="text-xs text-gray-500">(' + pct + '%)</span></b></div><div class="an-track mt-1"><i style="left:0;width:' + pct + '%;background:' + TYPE_COLOR[k] + '"></i></div></div>'; }).join('');
        $('o-types').querySelectorAll('[data-type]').forEach(el => el.onclick = () => { state.type = el.dataset.type; $('p-type').value = state.type; renderPeople(); showTab('people'); });

        const rows = dims.map(d => { const v = dimVals(d.code), x = stat(v), n = v.length || 1, b = { dibina: 0, berkembang: 0, baik: 0, menonjol: 0 }; v.forEach(y => b[bandOf(y)]++); return { ...d, x, b, n, lo: v.filter(y => y < 50).length / n * 100, hi: v.filter(y => y >= 85).length / n * 100 }; });
        table('t-dims', [
            { k: 'code', h: 'Kode', v: r => r.code, f: r => '<b style="color:' + PILLAR_COLOR[r.pillar] + '">' + r.code + '</b>' },
            { k: 'kata', h: 'Dimensi', v: r => r.name, f: r => '<b>' + esc(r.kata) + '</b><div class="text-xs text-gray-500">' + esc(r.name) + '</div>' },
            { k: 'pillar', h: 'Pilar', v: r => r.pillar, f: r => '<span style="color:' + PILLAR_COLOR[r.pillar] + ';font-weight:600">' + esc(r.pillar.replace(' Human', '')) + '</span>' },
            { k: 'n', h: 'n', num: 1, cls: 'r', v: r => r.x.n },
            { k: 'avg', h: 'Rata-rata', num: 1, cls: 'r', v: r => r.x.avg == null ? null : Math.round(r.x.avg * 10) / 10, f: r => '<b>' + f1(r.x.avg) + '</b>', st: r => 'background:' + heat(r.x.avg)[0] + ';color:' + heat(r.x.avg)[1] },
            { k: 'med', h: 'Median', num: 1, cls: 'r', v: r => r.x.med == null ? null : Math.round(r.x.med * 10) / 10, f: r => f1(r.x.med) },
            { k: 'iqr', h: 'P25–P75', num: 1, cls: 'r', v: r => r.x.p25 == null ? null : Math.round(r.x.p25 * 10) / 10, f: r => f1(r.x.p25) + '–' + f1(r.x.p75), csv: 'P25' },
            { k: 'rng', h: 'Min–Maks', num: 1, cls: 'r', v: r => r.x.min, f: r => f1(r.x.min) + '–' + f1(r.x.max), csv: 'Min' },
            { k: 'lo', h: '&lt;50%', num: 1, cls: 'r', title: 'Persen peserta di bawah 50', v: r => Math.round(r.lo), f: r => Math.round(r.lo) + '%', csv: 'Persen di bawah 50' },
            { k: 'hi', h: '≥85%', num: 1, cls: 'r', title: 'Persen peserta 85 ke atas', v: r => Math.round(r.hi), f: r => Math.round(r.hi) + '%', csv: 'Persen 85 ke atas' },
            { k: 'spread', h: 'Sebaran', v: r => null, f: r => '<div class="an-stack" title="Perlu dibina ' + r.b.dibina + ' · Berkembang ' + r.b.berkembang + ' · Baik ' + r.b.baik + ' · Menonjol ' + r.b.menonjol + '">' + ['dibina', 'berkembang', 'baik', 'menonjol'].map(k => '<i style="width:' + (r.b[k] / r.n * 100) + '%;background:' + BAND_COLOR[k] + '"></i>').join('') + '</div>', csv: 'Sebaran' },
            { k: 'ev', h: 'Bukti', v: r => cov[r.code]?.scored ?? 0, f: r => { const [c, t] = evInfo(r.code); return pill(c, t); }, csv: 'Soal bernilai' },
            { k: 'lv', h: 'Level', v: r => r.x.avg, f: r => bandPill(bandOf(r.x.avg)), csv: 'Level' },
        ], rows, ['avg', 1]);

        // recommendations
        $('o-recs').innerHTML = ok.slice(0, 3).map((x, i) => { const d = x.d, lo = Math.round(dimVals(d.code).filter(y => y < 50).length / (dimVals(d.code).length || 1) * 100);
            return '<div class="an-rec"><h4>Prioritas ' + (i + 1) + ': ' + d.code + ' ' + esc(d.kata) + '</h4><dl><dt>Temuan</dt><dd>Rata-rata ' + f1(x.s.avg) + '%; ' + lo + '% peserta di bawah 50%.</dd><dt>Artinya</dt><dd>' + esc(d.rendah) + '</dd><dt>Risiko</dt><dd>' + esc(d.risiko) + '</dd><dt>Program</dt><dd><b>' + esc(d.program) + '</b>. ' + esc(d.aksi[0]) + '</dd><dt>Verifikasi dulu</dt><dd>' + esc(d.verifikasi) + '</dd></dl></div>'; }).join('') || '<p class="an-sub">Belum ada dimensi dengan bukti cukup.</p>';
        const qlt = [];
        if (few) qlt.push('<li class="y"><b>' + few + ' peserta</b> baru menyelesaikan kurang dari 3 bagian. Bagian yang belum dikerjakan dihitung nol, jadi angka mereka menarik rata-rata turun. Gunakan filter di atas untuk melihat tanpa mereka.</li>');
        if (ie.length) qlt.push('<li class="y"><b>' + ie.length + ' dimensi</b> masih berstatus IE (' + ie.map(d => d.code).join(', ') + '). Lengkapi soal bernilai agar layak diskor.</li>');
        const hi = ok.filter(x => x.s.avg >= 90); if (hi.length) qlt.push('<li class="y">Rata-rata ≥ 90% di ' + hi.map(x => x.d.code).join(', ') + '. Biasanya tanda soal terlalu mudah atau terlalu sedikit, bukan organisasi yang sudah unggul.</li>');
        qlt.push('<li class="i">Bobot dimensi, rumus agregasi, normalisasi essay, dan ambang IE belum ditetapkan manajemen. Angka di sini pre-pilot dan perlu validasi (reliabilitas dan validitas belum terbukti).</li>');
        $('o-quality').innerHTML = qlt.join('');

        const bins = Array(10).fill(0); fin.forEach(v => bins[Math.min(9, Math.floor(v / 10))]++);
        $('o-hist').innerHTML = bars(bins, bins.map((_, i) => i * 10 + '-' + (i * 10 + 10)), i => heat(i * 10 + 5)[0], 460, 130);
        const maxP = Math.max(...all.map(p => p.parts), 1), pc = Array.from({ length: maxP }, (_, i) => P.filter(p => p.parts === i + 1).length);
        $('o-parts').innerHTML = bars(pc, pc.map((_, i) => String(i + 1)), () => '#6366f1', 460, 130);

        const K = 5, grp = (key, label) => {
            const m = {}; P.forEach(p => { const k = (p[key] || '').trim(); if (k) (m[k] = m[k] || []).push(p); });
            const big = Object.entries(m).filter(([, v]) => v.length >= K), hid = Object.keys(m).length - big.length, blank = P.filter(p => !(p[key] || '').trim()).length;
            return '<h3 class="text-sm font-bold text-gray-800 mt-2">Per ' + label + '</h3>' + (big.length ? '<div class="an-tbl mt-1" style="max-height:none"><table><thead><tr><th style="cursor:default">' + label + '</th><th class="r" style="cursor:default">n</th><th class="r" style="cursor:default">Akhir</th>' + pillars.map(pl => '<th class="r" style="cursor:default">' + pl.replace(' Human', '') + '</th>').join('') + '</tr></thead><tbody>' + big.map(([k, v]) => '<tr><td><b>' + esc(k) + '</b></td><td class="r">' + v.length + '</td><td class="r">' + f1(avg(v.map(p => p.final).filter(x => x != null))) + '</td>' + pillars.map(pl => '<td class="r">' + f1(avg(v.map(p => p.pillars[pl]).filter(x => x != null))) + '</td>').join('') + '</tr>').join('') + '</tbody></table></div>' : '<p class="an-sub">Belum ada ' + label + ' dengan minimal ' + K + ' peserta.</p>') + '<p class="an-sub">' + blank + ' peserta belum mengisi ' + label + '; ' + hid + ' ' + label + ' lain berisi kurang dari ' + K + ' orang dan disembunyikan.</p>';
        };
        $('o-groups').innerHTML = grp('company', 'perusahaan') + grp('position', 'posisi');
    }

    // ================= PESERTA =================
    function renderPeople() {
        $('p-type').innerHTML = '<option value="">Semua gaya profil</option>' + Object.entries(DICT.types).map(([k, t]) => '<option value="' + k + '"' + (state.type === k ? ' selected' : '') + '>' + esc(t.nama) + '</option>').join('');
        const needle = state.q.trim().toLowerCase();
        const rows = P.filter(p => (!needle || (p.name + ' ' + (p.email || '')).toLowerCase().includes(needle)) && (!state.type || p.type === state.type) && (!state.flag || p.flags.includes(state.flag)));
        $('p-count').textContent = rows.length + ' dari ' + P.length + ' peserta. Klik baris untuk membuka laporan individunya.';
        const names = list => list.join(', '), lowGrow = r => r.grow.filter(c => (r.dims[c] ?? 100) < 85);
        table('t-people', [
            { k: 'rank', h: '#', num: 1, cls: 'r', v: r => r.rank, f: r => r.rank },
            { k: 'name', h: 'Peserta', cls: 'sticky', v: r => r.name, f: r => '<b>' + esc(r.name) + '</b><div class="text-xs text-gray-500" style="overflow:hidden;text-overflow:ellipsis">' + esc(r.email || '') + '</div>', csv: 'Nama' },
            { k: 'parts', h: 'Bagian', num: 1, cls: 'c', v: r => r.parts },
            { k: 'final', h: 'Akhir', num: 1, cls: 'r', v: r => r.final, f: r => '<b>' + f1(r.final) + '</b>', st: r => 'background:' + heat(r.final)[0] + ';color:' + heat(r.final)[1] },
            { k: 'gab', h: 'Gabungan', num: 1, cls: 'c', title: 'Peringkat gabungan: rata-rata peringkat empat pilar dan konsistensi profil', v: r => r.rk.gabungan, f: r => r.rk.gabungan ? '<b>' + r.rk.gabungan + '</b>' + shiftTag(r.shift) : '–' },
            { k: 'seg', h: 'Segmen', title: 'Posisi di peta talenta (relatif terhadap rekan)', v: r => r.segment ? r.segment.label : '', f: r => r.segment ? esc(r.segment.label) : '–' },
            ...pillars.map(pl => ({ k: pl, h: pl.replace(' Human', ''), num: 1, cls: 'r', v: r => r.pillars[pl], f: r => f1(r.pillars[pl]), st: r => 'background:' + heat(r.pillars[pl])[0] + ';color:' + heat(r.pillars[pl])[1] })),
            { k: 'type', h: 'Gaya profil', v: r => typeOf(r.type).nama, f: r => '<b style="color:' + TYPE_COLOR[r.type] + '">' + esc(typeOf(r.type).nama) + '</b><div class="text-xs text-gray-500">' + esc(typeOf(r.type).kata) + '</div>' },
            { k: 'strong', h: 'Kekuatan', v: r => names(r.strong), f: r => r.strong.map(c => '<span class="an-pill baik" title="' + esc(dimBy[c].kata) + '">' + c + '</span>').join(' ') || '–' },
            { k: 'grow', h: 'Pengembangan', v: r => names(lowGrow(r)), f: r => lowGrow(r).map(c => '<span class="an-pill dibina" title="' + esc(dimBy[c].kata) + '">' + c + '</span>').join(' ') || '–' },
            { k: 'conf', h: 'Keyakinan', v: r => DICT.conf[r.conf], f: r => pill(r.conf === 'sedang' ? 'ok' : r.conf === 'rendah' ? 'warn' : 'na', DICT.conf[r.conf]) },
            { k: 'rev', h: 'Tinjauan', title: 'Status tinjauan manusia (wajib sebelum keputusan apa pun)', v: r => D.reviews[r.email] || 'belum', f: r => pill(D.reviews[r.email] === 'selesai' ? 'ok' : D.reviews[r.email] === 'berjalan' ? 'warn' : 'na', REV[D.reviews[r.email] || 'belum']) },
            { k: 'flags', h: 'Tanda', v: r => r.flags.map(f => DICT.flags[f]).join(', '), f: r => r.flags.map(f => pill(f === 'perlu-tinjau' ? 'bad' : f === 'menonjol' ? 'menonjol' : 'na', DICT.flags[f])).join(' ') || '–' },
        ], rows, ['final', -1], r => openPerson(r.id));
    }
    function ranked() { P.slice().sort((a, b) => (b.final ?? -1) - (a.final ?? -1)).forEach((x, i) => x.rank = i + 1); }

    // ================= PROFIL INDIVIDU =================
    function renderPerson() {
        const list = P.slice().sort((a, b) => a.name.localeCompare(b.name));
        if (!list.find(p => p.id === state.sel)) state.sel = (P.slice().sort((a, b) => (b.final ?? -1) - (a.final ?? -1))[0] || {}).id ?? null;
        $('i-pick').innerHTML = list.map(p => '<option value="' + p.id + '"' + (p.id === state.sel ? ' selected' : '') + '>' + esc(p.name) + ' (' + f1(p.final) + '%)</option>').join('');
        const p = P.find(x => x.id === state.sel);
        if (!p) { $('i-report').innerHTML = '<div class="an-card an-empty">Tidak ada peserta.</div>'; return; }
        const gd = p.grow.filter(c => (p.dims[c] ?? 100) < 85), t = typeOf(p.type), tc = TYPE_COLOR[p.type], org = {}; dims.forEach(d => org[d.code] = stat(dimVals(d.code)).avg);
        const chip = (cls, c) => '<span class="an-chip ' + cls + '"><b>' + c + '</b> ' + esc(dimBy[c].kata) + ' <b>' + f1(p.dims[c]) + '%</b> <span class="text-gray-500">(rata-rata ' + f1(org[c]) + ')</span></span>';
        const confTxt = { sedang: 'Sedang: ' + p.parts + ' bagian selesai. Dari tes saja tidak lebih tinggi; perlu bukti kerja dan review manusia.', rendah: 'Rendah: baru ' + p.parts + ' bagian selesai.', belum: 'Belum cukup: baru ' + p.parts + ' bagian selesai.' }[p.conf];
        const zlabel = z => z == null ? '–' : z >= .5 ? 'di atas kelompok' : z <= -.5 ? 'di bawah kelompok' : 'setara kelompok';
        const rows = dims.map(d => { const v = p.dims[d.code], en = enough(d.code), b = en ? bandOf(v) : null;
            const note = !en ? 'Bukti belum cukup, jangan disimpulkan.' : b === 'menonjol' || b === 'baik' ? d.tinggi : d.rendah;
            const tag = p.strong.includes(d.code) ? pill('baik', 'Kekuatan') : gd.includes(d.code) ? pill('dibina', 'Pengembangan') : '';
            return '<tr><td><b style="color:' + PILLAR_COLOR[d.pillar] + '">' + d.code + '</b></td><td><b>' + esc(d.kata) + '</b><div class="text-xs text-gray-500">' + esc(d.name) + '</div></td><td class="r" style="background:' + heat(v)[0] + ';color:' + heat(v)[1] + '"><b>' + f1(v) + '</b></td><td class="r">' + f1(org[d.code]) + '</td><td class="r">' + sgn(v == null || org[d.code] == null ? null : v - org[d.code]) + '</td><td>' + (en ? bandPill(b) : pill('na', 'IE')) + '</td><td>' + tag + '</td><td style="min-width:260px;white-space:normal">' + esc(note) + '</td></tr>'; }).join('');
        const idp = gd.map(c => { const d = dimBy[c]; return '<tr><td><b>' + c + ' ' + esc(d.kata) + '</b><div class="text-xs text-gray-500">sekarang ' + f1(p.dims[c]) + '%</div></td><td style="white-space:normal">' + esc(d.aksi[0]) + '</td><td style="white-space:normal">' + esc(d.aksi[1]) + '</td><td style="white-space:normal">Perubahan cara kerja yang teramati atasan, lalu nilai ulang pada periode berikutnya.</td><td>90 hari</td></tr>'; }).join('');
        const ver = gd.map(c => '<li><b>' + c + ' ' + esc(dimBy[c].kata) + ':</b> ' + esc(dimBy[c].verifikasi) + '</li>').join('');
        const risk = p.risks.map(c => '<li><b>' + c + ' ' + esc(dimBy[c].kata) + ' (' + f1(p.dims[c]) + '%):</b> ' + esc(dimBy[c].risiko) + '</li>').join('');
        $('i-report').innerHTML =
            '<div class="an-card" style="border-left:6px solid ' + tc + '"><div class="flex flex-wrap items-start justify-between gap-3"><div><div class="text-xs font-semibold text-gray-500">Gaya profil</div><h3 style="font-size:1.35rem;font-weight:800;color:' + tc + '">' + esc(t.nama) + '</h3><div class="font-semibold text-gray-700">' + esc(t.kata) + '</div></div>' +
            '<div class="text-right"><div style="font-size:1.1rem;font-weight:800">' + esc(p.name) + '</div><div class="text-xs text-gray-500">' + esc(p.email || '') + '</div><div class="mt-1">' + p.flags.map(f => pill(f === 'perlu-tinjau' ? 'bad' : f === 'menonjol' ? 'menonjol' : 'na', DICT.flags[f])).join(' ') + '</div></div></div>' +
            '<p class="mt-2">' + esc(t.arti) + '</p><dl class="an-kv mt-3"><dt>Kekuatan khas</dt><dd>' + esc(t.kuat) + '</dd><dt>Perlu diwaspadai</dt><dd>' + esc(t.waspada) + '</dd><dt>Lingkungan yang menunjang</dt><dd>' + esc(t.cocok) + '</dd><dt>Fokus pengembangan</dt><dd>' + esc(t.fokus) + '</dd></dl><p class="an-sub mt-2">' + esc(t.catatan) + '</p></div>' +
            '<div class="an-grid an-g6" style="grid-template-columns:repeat(auto-fit,minmax(130px,1fr))">' + [['Nilai akhir', f1(p.final) + '%'], ['Peringkat', (p.rank || '–') + ' / ' + P.length], ['Persentil', p.pct == null ? '–' : p.pct], ['Bagian selesai', p.parts], ['Keyakinan data', DICT.conf[p.conf]]].map(k => '<div class="an-kpi"><span>' + k[0] + '</span><b>' + k[1] + '</b></div>').join('') + '</div>' +
            '<div class="an-grid an-g2 mt-3"><div class="an-card" style="margin:0"><h2>Dibanding rata-rata perusahaan</h2><div class="an-svg" style="max-width:400px;margin:4px auto 0">' + radar([{ values: org, color: '#9ca3af', dash: true, fill: .05 }, { values: p.dims, color: '#4f46e5', fill: .25 }], 400) + '</div><div class="an-legend" style="justify-content:center"><span><i style="background:#4f46e5"></i>' + esc(p.name) + '</span><span><i style="background:#9ca3af"></i>Rata-rata perusahaan</span></div></div>' +
            '<div class="an-card" style="margin:0"><h2>Empat pilar</h2><div class="an-tbl mt-2" style="max-height:none"><table><thead><tr><th style="cursor:default">Pilar</th><th class="r" style="cursor:default">Nilai</th><th class="r" style="cursor:default">Rata-rata</th><th style="cursor:default">Posisi</th></tr></thead><tbody>' +
            pillars.map(pl => '<tr><td><b style="color:' + PILLAR_COLOR[pl] + '">' + esc(pl) + '</b><div class="text-xs text-gray-500">' + esc(DICT.pillars[pl].tag) + '</div></td><td class="r"><b>' + f1(p.pillars[pl]) + '</b></td><td class="r">' + f1(stat(pilVals(pl)).avg) + '</td><td>' + zlabel(p.z[pl]) + '</td></tr>').join('') + '</tbody></table></div>' +
            '<h3 class="an-h mt-3" style="font-size:.86rem">Kekuatan</h3><div class="mt-1">' + (p.strong.map(c => chip('s', c)).join('') || '<span class="an-sub">Belum ada.</span>') + '</div><h3 class="an-h" style="font-size:.86rem">Area pengembangan (relatif terendah, di bawah 85%)</h3><div class="mt-1">' + (gd.map(c => chip('d', c)).join('') || '<span class="an-sub">Tidak ada: semua dimensi dengan bukti cukup berada di 85% ke atas.</span>') + '</div></div></div>' +
            '<div class="an-card mt-3"><h2>12 dimensi</h2><p class="an-sub">Level dari angka mutlak; kekuatan dan pengembangan dibandingkan dengan kelompok.</p><div class="an-tbl mt-2" style="max-height:none"><table><thead><tr><th style="cursor:default">Kode</th><th style="cursor:default">Dimensi</th><th class="r" style="cursor:default">Nilai</th><th class="r" style="cursor:default">Rata-rata</th><th class="r" style="cursor:default">Selisih</th><th style="cursor:default">Level</th><th style="cursor:default">Catatan</th><th style="cursor:default">Arti</th></tr></thead><tbody>' + rows + '</tbody></table></div></div>' +
            layersCard(p) + engineCard(p) + '<div id="i-ev"></div>' +
            '<div class="an-grid an-g2"><div class="an-card"><h2><i class="fas fa-triangle-exclamation text-orange-500" aria-hidden="true"></i> Risiko operasional yang perlu diverifikasi</h2>' + (risk ? '<ul class="an-note list-disc pl-5 mt-2">' + risk + '</ul><p class="an-sub mt-2">Ini kemungkinan, bukan temuan. Pertimbangan di tes tidak sama dengan perilaku nyata.</p>' : '<p class="an-sub mt-2">Tidak ada dimensi di bawah 50% dengan bukti cukup.</p>') + '</div>' +
            '<div class="an-card"><h2><i class="fas fa-magnifying-glass text-indigo-500" aria-hidden="true"></i> Verifikasi sebelum menyimpulkan</h2>' + (ver ? '<ul class="an-note list-disc pl-5 mt-2">' + ver + '</ul>' : '<p class="an-sub mt-2">Belum ada area pengembangan yang perlu diverifikasi.</p>') + '<p class="an-sub mt-2">Cocokkan dengan hasil kerja dan observasi, dan beri peserta kesempatan menjelaskan konteks.</p></div></div>' +
            '<div class="an-card"><h2><i class="fas fa-seedling text-emerald-600" aria-hidden="true"></i> Rencana pengembangan individu (usulan)</h2>' + (idp ? '<div class="an-tbl mt-2" style="max-height:none"><table><thead><tr><th style="cursor:default">Fokus</th><th style="cursor:default">Langkah 1</th><th style="cursor:default">Langkah 2</th><th style="cursor:default">Bukti kemajuan</th><th style="cursor:default">Tinjau</th></tr></thead><tbody>' + idp + '</tbody></table></div>' : '<p class="an-sub mt-2">Belum ada area pengembangan dengan bukti cukup.</p>') + '<p class="an-sub mt-2">Usulan awal untuk dibahas bersama atasan dan HR; sesuaikan dengan jabatan dan beban kerja.</p></div>' +
            '<div class="an-card an-note"><h2>Keyakinan dan batas interpretasi</h2><p class="mt-1"><b>Keyakinan data:</b> ' + esc(confTxt) + '</p><ul class="list-disc pl-5 mt-1"><li>Gambaran satu kali tes; bukan tipe kepribadian tetap dan bukan diagnosis klinis.</li><li>Bukan dasar tunggal promosi, sanksi, atau pemutusan kerja. Review manusia wajib.</li><li>Dimensi IE bukan nilai rendah.</li><li>Pertimbangan situasional berbeda dari perilaku aktual.</li></ul></div>';
        $('i-pick').value = String(state.sel);
        bindAi('i-ai-btn', 'i-ai', 'person', p.id);
        loadEv(p);
    }

    // ================= MESIN: AI, perspektif, talenta =================
    const AI_URL = @json(route('admin.assessments.analysis.ai', $assessment));
    const shiftTag = v => v ? ' <span style="font-size:.7rem;font-weight:700;color:' + (v > 0 ? '#15803d' : '#b91c1c') + '">' + (v > 0 ? '▲' : '▼') + Math.abs(v) + '</span>' : '';
    const LENS = Object.entries(D.lenses).map(([k, l]) => ({ k: 'lensa:' + k, h: l.nama, arti: l.arti, dims: l.dims, get: p => p.lens[k] }));
    function engineCard(p) {
        const n = D.org.ranked, seg = p.segment, pats = p.patterns.map(k => D.patterns[k]);
        const bars = LENS.map(l => { const v = l.get(p), r = p.rk[l.k]; return '<tr><td><b>' + esc(l.h) + '</b><div class="text-xs text-gray-500" style="white-space:normal">' + esc(l.arti) + ' (' + l.dims.join(', ') + ')</div></td><td class="r" style="background:' + heat(v)[0] + ';color:' + heat(v)[1] + '"><b>' + f1(v) + '</b></td><td class="c">' + (r ? '#' + r + ' <span class="text-xs text-gray-500">/ ' + n + '</span>' : '–') + '</td></tr>'; }).join('');
        const rk = (k, lab) => '<div class="an-kpi"><span>' + lab + '</span><b>' + (p.rk[k] ? '#' + p.rk[k] : '–') + '</b></div>';
        return '<div class="an-card"><h2><i class="fas fa-microchip text-emerald-600" aria-hidden="true"></i> Mesin analisis: dilihat dari banyak sisi</h2>' +
            '<div class="an-grid an-g6" style="grid-template-columns:repeat(auto-fit,minmax(120px,1fr))">' + rk('nilai', 'Peringkat nilai akhir') + rk('gabungan', 'Peringkat gabungan') + rk('terkalibrasi', 'Terkalibrasi') + rk('konsistensi', 'Konsistensi') +
            '<div class="an-kpi"><span>Segmen talenta</span><b style="font-size:.95rem;line-height:1.25">' + (seg ? esc(seg.label) : '–') + '</b></div></div>' +
            (p.shift ? '<p class="an-sub mt-2">Peringkat gabungan ' + (p.shift > 0 ? 'lebih tinggi ' : 'lebih rendah ') + Math.abs(p.shift) + ' tingkat dari peringkat nilai akhir: ' + (p.shift > 0 ? 'profilnya lebih merata atau kuat di pilar yang soalnya sedikit.' : 'nilainya ditopang pilar bersoal banyak, sedangkan pilar lain lebih lemah.') + '</p>' : '') +
            '<h3 class="an-h mt-3" style="font-size:.86rem">Kecocokan menurut lensa peran (usulan)</h3><div class="an-tbl mt-1" style="max-height:none"><table><thead><tr><th style="cursor:default">Lensa</th><th class="r" style="cursor:default">Nilai</th><th class="c" style="cursor:default">Peringkat</th></tr></thead><tbody>' + bars + '</tbody></table></div>' +
            '<h3 class="an-h mt-3" style="font-size:.86rem">Pola lintas dimensi</h3>' + (pats.length ? pats.map(t => '<div class="an-note" style="margin:6px 0"><b>' + esc(t[0]) + '.</b> ' + esc(t[1]) + '<div class="text-xs text-gray-600 mt-1"><b>Verifikasi:</b> ' + esc(t[2]) + '</div></div>').join('') : '<p class="an-sub">Tidak ada pola khusus yang terdeteksi.</p>') +
            '<div class="an-bar mt-3" style="margin-bottom:6px"><h3 class="an-h" style="font-size:.86rem;margin:0"><i class="fas fa-wand-magic-sparkles text-violet-600" aria-hidden="true"></i> Analisis AI untuk peserta ini</h3><button type="button" class="an-btn an-noprint" id="i-ai-btn"><i class="fas fa-bolt" aria-hidden="true"></i> Minta analisis AI</button></div>' +
            '<p class="an-sub">Yang dikirim ke AI hanya angka anonim (tanpa nama dan email).</p><div id="i-ai"></div></div>';
    }
    function aiHtml(r) {
        const li = (items, fn) => items.length ? '<ul class="list-disc pl-5 mt-1">' + items.map(fn).join('') + '</ul>' : '';
        const a = r.result;
        return '<div class="an-note" style="border-left:4px solid #7c3aed"><p><b>Ringkasan.</b> ' + esc(a.ringkasan) + '</p>' +
            (a.temuan.length ? '<h4 class="an-h" style="font-size:.84rem">Temuan</h4>' + li(a.temuan, t => '<li><b>' + esc(t.judul) + '.</b> ' + esc(t.isi) + ' <span class="text-xs text-gray-500">(' + esc(t.bukti) + ')</span></li>') : '') +
            (a.risiko.length ? '<h4 class="an-h" style="font-size:.84rem">Risiko</h4>' + li(a.risiko, t => '<li><b>' + esc(t.risiko) + '.</b> ' + esc(t.dampak) + ' <i>Verifikasi:</i> ' + esc(t.verifikasi) + '</li>') : '') +
            (a.rekomendasi.length ? '<h4 class="an-h" style="font-size:.84rem">Rekomendasi</h4>' + li(a.rekomendasi, t => '<li><b>' + esc(t.tindakan) + '</b> <span class="an-pill na">' + esc(t.jenis_masalah) + '</span> ' + esc(t.alasan) + ' <i>Verifikasi:</i> ' + esc(t.verifikasi) + '</li>') : '') +
            (a.pertanyaan_tinjau.length ? '<h4 class="an-h" style="font-size:.84rem">Pertanyaan untuk tinjauan manusia</h4>' + li(a.pertanyaan_tinjau, t => '<li>' + esc(t) + '</li>') : '') +
            (a.batas ? '<p class="text-xs text-gray-600 mt-2"><b>Batas:</b> ' + esc(a.batas) + '</p>' : '') +
            '<p class="text-xs text-gray-500 mt-1">Ditulis AI (' + esc(r.provider) + (r.cached ? ', dari cache' : '') + ') dari angka mesin. Usulan, bukan keputusan; wajib ditinjau manusia.</p></div>';
    }
    function bindAi(btnId, outId, scope, id) {
        const btn = $(btnId), out = $(outId); if (!btn || !out) return;
        btn.onclick = async () => {
            btn.disabled = true; out.innerHTML = '<p class="an-sub">AI sedang membaca angka… bisa sampai setengah menit.</p>';
            try {
                const res = await fetch(AI_URL, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ scope, id }) });
                const j = await res.json().catch(() => ({}));
                out.innerHTML = res.ok ? aiHtml(j) : '<div class="an-note" style="border-left:4px solid #ea580c">' + esc(j.message || 'Gagal menghubungi AI.') + '</div>';
            } catch (e) { out.innerHTML = '<div class="an-note">Gagal menghubungi server.</div>'; }
            btn.disabled = false;
        };
    }
    function renderEngineOrg() {
        $('o-engine').innerHTML = D.org.findings.map(f => '<li class="' + (f.tone === 'warn' ? 'y' : 'i') + '"><b>' + esc(f.title) + '.</b> ' + esc(f.text) + '</li>').join('');
        bindAi('o-ai-btn', 'o-ai', 'org', null);
    }
    function renderPersp() {


        // talent matrix, counted for the people currently shown
        const cnt = (x, y) => P.filter(p => p.segment && p.segment.x === x && p.segment.y === y);
        const lab = { tinggi: 'tinggi', sedang: 'sedang', rendah: 'rendah' };
        let m = '<div style="display:grid;grid-template-columns:auto repeat(3,1fr);gap:4px;align-items:stretch"><div></div>' + ['rendah', 'sedang', 'tinggi'].map(x => '<div class="text-xs text-gray-500 c" style="text-align:center">sikap ' + lab[x] + '</div>').join('');
        ['tinggi', 'sedang', 'rendah'].forEach(y => { m += '<div class="text-xs text-gray-500" style="writing-mode:vertical-rl;transform:rotate(180deg);text-align:center">berpikir ' + lab[y] + '</div>';
            ['rendah', 'sedang', 'tinggi'].forEach(x => { const c = D.org.matrix.find(z => z.x === x && z.y === y), k = cnt(x, y).length, sc = (x === 'tinggi' ? 1 : x === 'sedang' ? 0 : -1) + (y === 'tinggi' ? 1 : y === 'sedang' ? 0 : -1), bg = ['#fff7ed', '#fef3c7', '#f1f5f9', '#e0f2fe', '#dcfce7'][sc + 2];
                m += '<button type="button" data-x="' + x + '" data-y="' + y + '" style="background:' + bg + ';border:1px solid #e5e7eb;border-radius:8px;padding:8px 6px;text-align:center;cursor:pointer;min-height:74px"><div style="font-size:.74rem;font-weight:700;line-height:1.2">' + esc(c.label) + '</div><div style="font-size:1.3rem;font-weight:800">' + k + '</div></button>'; }); });
        $('x-matrix').innerHTML = m + '</div>'; $('x-cell').innerHTML = '';
        $('x-matrix').querySelectorAll('button').forEach(b => b.onclick = () => { const l = cnt(b.dataset.x, b.dataset.y).sort((a, c) => (c.final ?? 0) - (a.final ?? 0));
            $('x-cell').innerHTML = l.length ? '<div class="an-note"><b>' + l.length + ' peserta:</b> ' + l.map(p => '<a href="#person" data-id="' + p.id + '" style="color:#4338ca;text-decoration:underline">' + esc(p.name) + '</a>').join(', ') + '</div>' : '<p class="an-sub">Tidak ada.</p>';
            $('x-cell').querySelectorAll('a').forEach(a => a.onclick = e => { e.preventDefault(); openPerson(+a.dataset.id); }); });

        // cross-dimension patterns for the people currently shown
        const pr = Object.entries(D.patterns).map(([k, t]) => ({ k, t, who: P.filter(p => p.patterns.includes(k)) }));
        table('t-patterns', [
            { k: 'h', h: 'Pola', v: r => r.t[0], f: r => '<b>' + esc(r.t[0]) + '</b><div class="text-xs text-gray-500" style="white-space:normal;min-width:240px">' + esc(r.t[1]) + '</div>' },
            { k: 'n', h: 'Orang', num: 1, cls: 'r', v: r => r.who.length, f: r => '<b>' + r.who.length + '</b>' },
            { k: 'v', h: 'Cara memverifikasi', v: r => r.t[2], f: r => '<span style="white-space:normal;display:block;min-width:200px">' + esc(r.t[2]) + '</span>' },
        ], pr, ['n', -1], r => { $('x-pat').innerHTML = r.who.length ? '<div class="an-note"><b>' + esc(r.t[0]) + ':</b> ' + r.who.map(p => '<a href="#person" data-id="' + p.id + '" style="color:#4338ca;text-decoration:underline">' + esc(p.name) + '</a>').join(', ') + '</div>' : '<p class="an-sub">Tidak ada.</p>';
            $('x-pat').querySelectorAll('a').forEach(a => a.onclick = e => { e.preventDefault(); openPerson(+a.dataset.id); }); });

        // correlation matrix
        const cs = dims.filter(d => enough(d.code)).map(d => d.code), rm = {}; D.org.corr.forEach(c => { rm[c.a + c.b] = c.r; rm[c.b + c.a] = c.r; });
        const ch = r => r == null ? ['#f3f4f6', '#9ca3af'] : r >= 0 ? ['rgba(37,99,235,' + (0.12 + r * 0.7).toFixed(2) + ')', r > .5 ? '#fff' : '#111827'] : ['rgba(234,88,12,' + (0.12 + -r * 0.7).toFixed(2) + ')', r < -.5 ? '#fff' : '#111827'];
        $('x-corr').innerHTML = '<thead><tr><th></th>' + cs.map(c => '<th class="c" title="' + esc(dimBy[c].kata) + '" style="cursor:default">' + c + '</th>').join('') + '</tr></thead><tbody>' + cs.map(a => '<tr><th title="' + esc(dimBy[a].kata) + '" style="cursor:default">' + a + '</th>' + cs.map(b => { const r = a === b ? 1 : rm[a + b]; return '<td class="c" style="background:' + ch(r)[0] + ';color:' + ch(r)[1] + ';font-size:.72rem" title="' + a + ' × ' + b + '">' + (r == null ? '–' : (a === b ? '' : r.toFixed(2).replace('.', ','))) + '</td>'; }).join('') + '</tr>').join('') + '</tbody>';


    }

    // ================= LAPISAN, BUKTI, TINJAUAN =================
    const REV = { belum: 'Belum ditinjau', berjalan: 'Sedang ditinjau', selesai: 'Selesai ditinjau' };
    const EV_URL = @json(route('admin.assessments.analysis.person', $assessment));
    const REVIEW_URL = @json(route('admin.assessments.analysis.review', $assessment));
    const csrf = () => document.querySelector('meta[name=csrf-token]').content;
    const mean = a => { const v = a.filter(x => x != null); return v.length ? v.reduce((x, y) => x + y, 0) / v.length : null; };
    const partAvg = n => mean(P.map(p => (p.partScores || {})[n]));
    // The four interpretation layers of the Blueprint (hal. 17). Each source is shown on its own, never merged into one number,
    // so the same answers are not counted twice.
    const LAYERS = [
        { h: 'Yang bisa dilakukan', en: 'What they can do', icon: 'fa-screwdriver-wrench', note: 'Kemampuan yang ditunjukkan pada soal objektif. Terbatas pada kondisi yang diujikan: tahu cara yang benar belum membuktikan pelaksanaan.',
            src: p => [['Part 1 · objektif tunggal', (p.partScores || {})[1], partAvg(1)], ['Part 3 · objektif ganda', (p.partScores || {})[3], partAvg(3)]] },
        { h: 'Cara berpikir', en: 'How they think', icon: 'fa-brain', note: 'Pertimbangan dan prioritas pada kasus, serta logika dan keputusan. Bukan IQ dan bukan bukti cara bekerja sehari-hari.',
            src: p => [['Part 2 · pertimbangan situasional', (p.partScores || {})[2], partAvg(2)], ['Part 5 · essay (bila sudah dinilai)', (p.partScores || {})[5], partAvg(5)], ...['D06', 'D08'].map(c => [c + ' ' + dimBy[c].kata, enough(c) ? p.dims[c] : null, enough(c) ? stat(dimVals(c)).avg : null])] },
        { h: 'Nilai yang dipegang', en: 'What they value', icon: 'fa-scale-balanced', note: 'Pilihan dalam dilema profesional. Bukan bukti pasti karakter dan bukan bukti tindakan nyata di tempat kerja.',
            src: p => ['D01', 'D02', 'D10'].map(c => [c + ' ' + dimBy[c].kata, enough(c) ? p.dims[c] : null, enough(c) ? stat(dimVals(c)).avg : null]) },
        { h: 'Potensi bertumbuh', en: 'How they may grow', icon: 'fa-seedling', note: 'Kebutuhan pengembangan dan indikasi potensi. Aspirasi dan kebutuhan belajar dari Form Profiling ada di kartu sintesis di bawah.',
            src: p => ['D04', 'D05'].map(c => [c + ' ' + dimBy[c].kata, enough(c) ? p.dims[c] : null, enough(c) ? stat(dimVals(c)).avg : null]) },
    ];
    function layersCard(p) {
        const label = (v, m) => v == null ? ['na', 'Bukti belum cukup'] : m == null ? ['na', '–'] : v - m >= 8 ? ['baik', 'di atas rata-rata'] : v - m <= -8 ? ['dibina', 'di bawah rata-rata'] : ['berkembang', 'setara rata-rata'];
        return '<div class="an-card"><h2><i class="fas fa-layer-group text-indigo-500" aria-hidden="true"></i> Empat lapisan interpretasi</h2><p class="an-sub">Cara membaca profil menurut Blueprint: bisa apa, berpikir seperti apa, apa yang dipegang, dan ke mana bisa tumbuh. Tiap sumber ditampilkan sendiri dan dibandingkan dengan rata-rata perusahaan.</p>' +
            '<div class="an-grid an-g2 mt-2">' + LAYERS.map(L => {
                const rows = L.src(p), lab = rows.map(r => label(r[1], r[2])), up = lab.filter(x => x[1] === 'di atas rata-rata').length, dn = lab.filter(x => x[1] === 'di bawah rata-rata').length;
                const extra = L.h === 'Nilai yang dipegang' ? '<div class="text-xs mt-1" id="i-p4flag"></div>' : '';
                return '<div class="an-note" style="margin:0"><div style="font-weight:800"><i class="fas ' + L.icon + ' text-indigo-500" aria-hidden="true"></i> ' + L.h + ' <span class="text-xs text-gray-500">(' + L.en + ')</span></div>' +
                    '<table class="mt-1" style="width:100%;font-size:.78rem"><tbody>' + rows.map((r, i) => '<tr><td style="padding:2px 0">' + esc(r[0]) + '</td><td class="r" style="padding:2px 6px"><b>' + (r[1] == null ? 'IE' : f1(r[1]) + '%') + '</b></td><td>' + pill(lab[i][0], lab[i][1]) + '</td></tr>').join('') + '</tbody></table>' +
                    '<div class="text-xs mt-1">' + (rows.length - lab.filter(x => x[0] === 'na').length ? up + ' di atas, ' + dn + ' di bawah rata-rata pada sumber yang punya bukti.' : 'Belum ada sumber dengan bukti cukup.') + '</div>' + extra +
                    '<div class="text-xs text-gray-600 mt-1">' + esc(L.note) + '</div></div>';
            }).join('') + '</div></div>';
    }
    const letterChips = (o, l) => '<span class="an-pill na" title="' + esc(l) + '">' + l + ' ' + esc(o) + '</span>';
    function evHtml(ev, review, p) {
        const p4 = ev.part4 || [], flagged = p4.filter(x => x.flag), es = ev.essay || [], pr = ev.profile;
        const part4 = p4.length ? '<div class="an-card"><h2><i class="fas fa-diagram-project text-sky-600" aria-hidden="true"></i> Pola pilihan Part 4 (tanpa skor)</h2><p class="an-sub">Tiga tindakan yang dipilih tiap soal dibaca bersama lewat tabel orientasi DOC 03. Penanda berarti ada hal yang perlu dicek dengan percakapan atau kejadian nyata, bukan kesimpulan tentang karakter.</p>' +
            '<div class="an-tbl mt-2" style="max-height:420px"><table><thead><tr><th style="cursor:default">Soal</th><th style="cursor:default">Indikator</th><th style="cursor:default">Pilihan</th><th style="cursor:default">Orientasi terpilih</th><th style="cursor:default">Perlu dicek</th></tr></thead><tbody>' +
            p4.map(x => '<tr><td><b>' + x.id + '</b></td><td style="white-space:normal">' + x.indicator + ' ' + esc(x.title) + '</td><td class="c"><b>' + x.picks.split('').join(' ') + '</b></td><td style="white-space:normal">' + x.orient.map(o => '<span class="an-pill na">' + esc(o) + '</span>').join(' ') + '</td><td style="white-space:normal">' + (x.flag ? '<span style="color:#b45309">' + esc(x.flag) + '</span>' : '<span class="text-gray-400">–</span>') + '</td></tr>').join('') + '</tbody></table></div></div>' : '';
        const essay = '<div class="an-card"><h2><i class="fas fa-pen-to-square text-violet-600" aria-hidden="true"></i> Essay Part 5</h2>' + (es.length ? '<p class="an-sub">Nilai tiap kasus (0–4 setara persentase) dan jawabannya, untuk ditinjau manusia. Rubrik 0–4 atau IE per anak soal A–C dipakai penilai; nilai A, B, C per anak soal tampil di samping nilai kasus; IE berarti bukti belum cukup, bukan nol.</p>' +
            es.map(e => '<details class="mt-1"><summary><b>Kasus ' + e.case + '</b> · ' + (e.credit == null ? pill('warn', 'Belum dinilai') : '<b>' + f1(e.credit * 4) + ' / 4</b> (' + f1(e.credit * 100) + '%)') + (e.detail ? ' · ' + ['A', 'B', 'C'].map(k => k + ' ' + (e.detail[k] ?? '–')).join(' · ') : '') + '</summary><div class="an-note" style="white-space:pre-wrap;margin-top:4px">' + esc(e.answer || '(kosong)') + '</div></details>').join('') : '<p class="an-sub">Belum ada jawaban essay.</p>') + '</div>';
        const profile = pr ? '<div class="an-card"><h2><i class="fas fa-address-card text-teal-600" aria-hidden="true"></i> Sintesis Form Profiling (usulan, perlu diverifikasi)</h2><p class="an-sub">Menurut diri sendiri, bukan bukti. Kemampuan perlu diverifikasi lewat praktik; kesediaan pindah bukan loyalitas; harapan bukan janji perusahaan.</p><dl class="an-kv mt-2">' +
            [['Posisi', [pr.dept, pr.position, pr.tenure].filter(Boolean).join(' · ')], ['Kecocokan dengan pekerjaan', pr.fit], ['Bagian yang diinginkan', pr.prefer && pr.prefer !== pr.dept ? pr.prefer + ' (berbeda dari sekarang)' : pr.prefer], ['Kemampuan', pr.skills], ['Bakat tersembunyi', pr.hidden],
                ['Kesiapan digital', pr.digital ? 'Rata-rata ' + f1(pr.digital.avg) + ' dari 4. Terkuat: ' + pr.digital.top.join(', ') + (pr.digital.low.length ? '. Perlu dikuatkan: ' + pr.digital.low.join(', ') : '') : null],
                ['Aspirasi 2–3 tahun', pr.aspiration], ['Tanggung jawab baru', pr.responsibility], ['Harapan dari perusahaan', pr.expect], ['Ingin belajar', pr.learn], ['Pelatihan dibutuhkan', pr.training], ['Hambatan kerja', pr.obstacles], ['Saran perbaikan', pr.ideas],
                ['Kesediaan berpindah', pr.mobility.length ? pr.mobility.map(m => esc(m.row) + ': ' + ['bersedia', 'dengan pertimbangan', 'belum bersedia'][m.v]).join('; ') : null]]
                .filter(x => x[1]).map(x => '<dt>' + x[0] + '</dt><dd>' + (x[0] === 'Kesediaan berpindah' ? x[1] : esc(x[1])) + '</dd>').join('') + '</dl></div>' : '';
        const sel = Object.entries(REV).map(([k, v]) => '<option value="' + k + '"' + ((review && review.status) === k ? ' selected' : '') + '>' + v + '</option>').join('');
        const ta = (id, lab, hint, val) => '<label class="text-xs font-semibold text-gray-700" for="' + id + '">' + lab + '</label><div class="text-xs text-gray-500">' + hint + '</div><textarea id="' + id + '" class="an-in" rows="2" maxlength="2000" style="width:100%;margin-bottom:6px">' + esc(val || '') + '</textarea>';
        const rv = '<div class="an-card" style="border-left:6px solid #7c3aed"><h2><i class="fas fa-user-check text-violet-600" aria-hidden="true"></i> Tinjauan manusia (wajib)</h2><p class="an-sub">Tidak ada keputusan otomatis. Catat penjelasan karyawan, bukti yang diverifikasi, dan tindak lanjut yang disepakati. Kinerja aktual (KPI, hasil kerja, observasi) dan verifikasi keterampilan tidak dihasilkan tes dan dicatat di sini.</p>' +
            '<div class="flex flex-wrap items-center gap-2 mb-2"><label class="text-xs font-semibold" for="rv-status">Status</label><select id="rv-status" class="an-sel">' + sel + '</select><span class="text-xs text-gray-500" id="rv-meta">' + (review && review.at ? 'Terakhir disimpan ' + esc(review.at) + (review.by ? ' oleh ' + esc(review.by) : '') : 'Belum pernah disimpan') + '</span></div>' +
            ta('rv-context', 'Penjelasan dan konteks dari karyawan', 'Beri kesempatan menjelaskan sebelum menyimpulkan.', review && review.context) +
            ta('rv-verif', 'Bukti yang diverifikasi', 'Kejadian terverifikasi, sampel pemeriksaan, SOP, beban kerja, hasil kerja.', review && review.verification) +
            ta('rv-follow', 'Tindak lanjut yang disepakati', 'Coaching, pelatihan, rencana pengembangan, jadwal evaluasi.', review && review.follow_up) +
            '<button type="button" class="an-btn an-noprint" id="rv-save"><i class="fas fa-floppy-disk" aria-hidden="true"></i> Simpan tinjauan</button> <span class="text-xs" id="rv-msg"></span></div>';
        return part4 + essay + profile + rv;
    }
    async function loadEv(p) {
        const box = $('i-ev'); if (!box) return;
        box.innerHTML = '<div class="an-card"><p class="an-sub">Memuat bukti Part 4, essay, dan profiling…</p></div>';
        try {
            const res = await fetch(EV_URL + '?email=' + encodeURIComponent(p.email), { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error(res.status);
            const j = await res.json();
            if (state.sel !== p.id) return;
            const ev = j.ev || {};
            box.innerHTML = evHtml(ev, j.review, p);
            const fl = (ev.part4 || []).filter(x => x.flag).length;
            if ($('i-p4flag')) $('i-p4flag').innerHTML = (ev.part4 || []).length ? 'Pola Part 4: <b>' + fl + '</b> dari ' + ev.part4.length + ' soal punya kombinasi yang perlu dicek (lihat tabel di bawah).' : '';
            $('rv-save').onclick = async () => {
                const msg = $('rv-msg'); msg.textContent = 'Menyimpan…';
                const body = { email: p.email, status: $('rv-status').value, context: $('rv-context').value, verification: $('rv-verif').value, follow_up: $('rv-follow').value };
                const r = await fetch(REVIEW_URL, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify(body) });
                if (r.ok) { const o = await r.json(); D.reviews[p.email] = o.status; msg.textContent = 'Tersimpan.'; $('rv-meta').textContent = 'Terakhir disimpan ' + o.at + ' oleh ' + o.by; renderPeople(); } else { msg.textContent = 'Gagal menyimpan.'; }
            };
        } catch (e) { box.innerHTML = '<div class="an-card an-note">Bukti tambahan gagal dimuat. Muat ulang halaman.</div>'; }
    }

    // ================= KUALITAS SOAL & PART 4 =================
    const FLAG = { 'terlalu-mudah': ['menonjol', 'Terlalu mudah'], 'terlalu-sulit': ['dibina', 'Terlalu sulit'], 'daya-beda-rendah': ['warn', 'Daya beda lemah'], 'daya-beda-negatif': ['bad', 'Daya beda negatif'], 'pengecoh-sepi': ['warn', 'Pengecoh sepi'], 'satu-opsi-dominan': ['warn', 'Satu opsi dominan'] };
    function renderItems() {
        const Q = D.ev.quality || [], P4 = D.ev.part4 || [], st = state.qi || (state.qi = { part: '', flag: '' });
        const flagged = Q.filter(q => q.flags.length), cnt = k => Q.filter(q => q.flags.includes(k)).length;
        $('q-kpis').innerHTML = [['Soal dianalisis', Q.length, 'soal bernilai'], ['Ditandai', flagged.length, 'perlu ditinjau'], ['Terlalu mudah', cnt('terlalu-mudah'), 'efek langit-langit'], ['Daya beda lemah', cnt('daya-beda-rendah') + cnt('daya-beda-negatif'), 'kurang membedakan'], ['Pengecoh sepi', cnt('pengecoh-sepi'), 'opsi hampir tak dipilih']].map(k => '<div class="an-kpi"><span>' + k[0] + '</span><b>' + k[1] + '</b><span>' + k[2] + '</span></div>').join('');
        const parts = [...new Set(Q.map(q => q.part))].filter(x => x != null).sort();
        $('q-part').innerHTML = '<option value="">Semua bagian</option>' + parts.map(x => '<option value="' + x + '"' + (String(st.part) === String(x) ? ' selected' : '') + '>Part ' + x + '</option>').join('');
        $('q-flag').innerHTML = '<option value="">Semua soal</option><option value="any"' + (st.flag === 'any' ? ' selected' : '') + '>Hanya yang ditandai</option>' + Object.entries(FLAG).map(([k, v]) => '<option value="' + k + '"' + (st.flag === k ? ' selected' : '') + '>' + v[1] + '</option>').join('');
        const rows = Q.filter(q => (!st.part || String(q.part) === String(st.part)) && (!st.flag || (st.flag === 'any' ? q.flags.length : q.flags.includes(st.flag))));
        table('t-items', [
            { k: 'part', h: 'Part', num: 1, cls: 'c', v: q => q.part, f: q => q.part ? 'P' + q.part : '–' },
            { k: 'no', h: 'No', num: 1, cls: 'c', v: q => q.no },
            { k: 'dim', h: 'Dimensi', v: q => q.dim || '', f: q => q.dim ? '<span title="' + esc((dimBy[q.dim] || {}).kata || '') + '">' + q.dim + '</span>' : '–' },
            { k: 'text', h: 'Soal', v: q => q.text, f: q => '<span style="white-space:normal;display:block;min-width:300px">' + esc(q.text) + '</span>' },
            { k: 'n', h: 'N', num: 1, cls: 'r', v: q => q.n },
            { k: 'p', h: 'Kesulitan', num: 1, cls: 'r', title: 'Rata-rata nilai soal', v: q => q.p, f: q => q.p == null ? '–' : f1(q.p * 100) + '%', st: q => 'background:' + heat(q.p == null ? null : q.p * 100)[0] + ';color:' + heat(q.p == null ? null : q.p * 100)[1] },
            { k: 'disc', h: 'Daya beda', num: 1, cls: 'r', title: 'Korelasi nilai soal dengan nilai sisa tes', v: q => q.disc, f: q => q.disc == null ? '–' : f1(q.disc).replace('–', '') === '' ? '–' : q.disc.toFixed(2).replace('.', ',') },
            { k: 'flags', h: 'Tanda', v: q => q.flags.map(x => FLAG[x][1]).join(', '), f: q => q.flags.map(x => pill(FLAG[x][0], FLAG[x][1])).join(' ') || '–' },
        ], rows, ['part', 1], q => {
            $('q-detail').innerHTML = '<div class="an-note"><b>Part ' + (q.part || '–') + ' no. ' + q.no + '</b> · ' + esc(q.text) + (q.opts.length ? '<table class="mt-1" style="width:100%;font-size:.8rem"><tbody>' + q.opts.map(o => '<tr><td style="width:24px"><b>' + o.l + '</b></td><td>' + esc(o.t) + '</td><td style="width:170px"><div style="background:#e5e7eb;border-radius:4px;height:8px"><div style="width:' + o.share + '%;height:8px;border-radius:4px;background:' + (o.w >= 1 ? '#0f766e' : o.w > 0 ? '#d97706' : '#6b7280') + '"></div></div></td><td class="r" style="width:44px"><b>' + o.share + '%</b></td><td style="width:60px" class="text-xs text-gray-500">' + (o.w >= 1 ? 'kunci/1,00' : q.type === 'scale' ? 'bobot ' + String(o.w).replace('.', ',') : q.type === 'multiple' ? '' : 'pengecoh') + '</td></tr>').join('') + '</tbody></table>' : '<p class="an-sub">Essay: tidak ada opsi.</p>') + '</div>';
        });
        table('t-p4', [
            { k: 'id', h: 'Soal', v: r => r.id, f: r => '<b>' + r.id + '</b>' },
            { k: 'ind', h: 'Indikator', v: r => r.indicator + ' ' + r.title, f: r => '<span style="white-space:normal;display:block;min-width:200px">' + r.indicator + ' ' + esc(r.title) + '</span>' },
            { k: 'n', h: 'N', num: 1, cls: 'r', v: r => r.n },
            { k: 'flagged', h: 'Kombinasi perlu dicek', num: 1, cls: 'r', title: 'Persentase peserta yang kombinasi tiga pilihannya bertanda di DOC 03', v: r => r.flagged, f: r => r.flagged == null ? '–' : r.flagged + '%' },
            { k: 'top', h: 'Orientasi paling sering', v: r => r.options.slice().sort((a, b) => b.share - a.share)[0].orient, f: r => r.options.slice().sort((a, b) => b.share - a.share).slice(0, 2).map(o => '<span class="an-pill na">' + esc(o.orient) + ' ' + o.share + '%</span>').join(' ') },
        ], P4, ['id', 1], r => {
            $('q-p4detail').innerHTML = '<div class="an-note"><b>' + r.id + ' · ' + esc(r.title) + '</b> (' + r.n + ' peserta)<table class="mt-1" style="width:100%;font-size:.8rem"><tbody>' + r.options.map(o => '<tr><td style="width:24px"><b>' + o.l + '</b></td><td style="width:190px"><b>' + esc(o.orient) + '</b></td><td style="white-space:normal">' + esc(o.reason) + '</td><td style="width:140px"><div style="background:#e5e7eb;border-radius:4px;height:8px"><div style="width:' + o.share + '%;height:8px;border-radius:4px;background:#0891b2"></div></div></td><td class="r" style="width:44px"><b>' + o.share + '%</b></td></tr>').join('') + '</tbody></table><p class="text-xs text-gray-500 mt-1">Persentase = berapa banyak peserta yang memilih tindakan itu (tiap peserta memilih tiga). Bukan benar atau salah.</p></div>';
        });
    }
    $('q-part').onchange = e => { state.qi.part = e.target.value; renderItems(); };
    $('q-flag').onchange = e => { state.qi.flag = e.target.value; renderItems(); };

    // ================= PROFIL KESEHATAN ORGANISASI =================
    function renderOrgProfile() {
        const pf = D.ev.profiling; if (!pf || pf.n < 5) { $('o-prof-card').style.display = 'none'; return; }
        const list = (obj, n) => Object.entries(obj || {}).map(([k, v]) => '<div style="display:flex;gap:8px;align-items:center;font-size:.78rem;margin:3px 0"><span style="flex:1;min-width:0">' + esc(k) + '</span><span style="width:90px;background:#e5e7eb;border-radius:4px;height:7px"><span style="display:block;width:' + Math.round(v / n * 100) + '%;height:7px;border-radius:4px;background:#0f766e"></span></span><b style="width:40px;text-align:right">' + Math.round(v / n * 100) + '%</b></div>').join('') || '<span class="an-sub">Belum ada data.</span>';
        const dig = pf.digital.map(d => '<div style="display:flex;gap:8px;align-items:center;font-size:.78rem;margin:3px 0"><span style="flex:1">' + esc(d.app) + '</span><span style="width:90px;background:#e5e7eb;border-radius:4px;height:7px"><span style="display:block;width:' + (d.mandiri || 0) + '%;height:7px;border-radius:4px;background:#2563eb"></span></span><b style="width:40px;text-align:right">' + (d.mandiri == null ? '–' : d.mandiri + '%') + '</b></div>').join('');
        const mob = pf.mobility.map(m => '<div style="font-size:.78rem;margin:3px 0"><div>' + esc(m.row) + '</div><div style="display:flex;height:7px;border-radius:4px;overflow:hidden;background:#e5e7eb"><span style="width:' + (m.ready || 0) + '%;background:#0f766e"></span><span style="width:' + (m.conditional || 0) + '%;background:#d97706"></span></div><span class="text-xs text-gray-500">bersedia ' + (m.ready ?? '–') + '% · dengan pertimbangan ' + (m.conditional ?? '–') + '%</span></div>').join('');
        const fit = pf.fit ? Object.entries(pf.fit).map(([k, v]) => esc(k) + ' <b>' + v + '</b>').join(' · ') : '';
        $('o-prof').innerHTML = '<div class="an-grid an-g3"><div><h3 class="an-h" style="font-size:.86rem">Kesiapan digital <span class="text-xs font-normal text-gray-500">(% mandiri atau lebih)</span></h3>' + dig + '</div>' +
            '<div><h3 class="an-h" style="font-size:.86rem">Hambatan kerja yang sering disebut</h3>' + list(pf.obstacles, pf.n) + '<h3 class="an-h mt-3" style="font-size:.86rem">Kebutuhan belajar</h3>' + list(pf.learning, pf.n) + '</div>' +
            '<div><h3 class="an-h" style="font-size:.86rem">Kesediaan berpindah atau membantu</h3>' + mob + '<h3 class="an-h mt-3" style="font-size:.86rem">Harapan dari perusahaan</h3>' + list(pf.expect, pf.n) + '</div></div>' +
            '<p class="an-sub mt-2">Kecocokan dengan pekerjaan: ' + fit + '. <b>' + pf.preferOther + '</b> orang merasa lebih cocok di bagian lain dari yang sekarang. Dari ' + pf.n + ' form yang dikirim. Hambatan seperti instruksi kurang jelas, peralatan, dan menunggu keputusan adalah gap sistem atau arahan, bukan kelemahan individu: verifikasi lewat SOP, beban kerja, dan kejelasan arahan sebelum membuat pelatihan.</p>';
    }

    // ================= MATRIKS & BUKTI =================
    function renderMatrix() {
        const needle = state.mq.trim().toLowerCase();
        const rows = P.filter(p => !needle || (p.name + ' ' + (p.email || '')).toLowerCase().includes(needle));
        const cell = (k, h, get, ie) => ({ k, h, num: 1, cls: 'h', ie, v: r => get(r), f: r => get(r) == null ? 'IE' : f1(get(r)), st: r => 'background:' + heat(get(r))[0] + ';color:' + heat(get(r))[1] });
        table('t-matrix', [
            { k: 'name', h: 'Peserta', cls: 'sticky', v: r => r.name, f: r => '<b>' + esc(r.name) + '</b>', csv: 'Nama' },
            { k: 'parts', h: 'Bag.', num: 1, cls: 'c', v: r => r.parts },
            cell('final', 'Akhir', r => r.final),
            ...pillars.map(pl => cell(pl, pl.replace(' Human', ''), r => r.pillars[pl])),
            ...dims.map(d => cell(d.code, d.code, r => r.dims[d.code], !enough(d.code))),
        ], rows, [state.msort === 'name' ? 'name' : state.msort === 'parts' ? 'parts' : 'final', state.msort === 'name' ? 1 : -1], r => openPerson(r.id));
        $('m-legend').innerHTML = [0, 20, 40, 60, 80, 100].map(v => '<span><i style="background:' + heat(v)[0] + '"></i>' + v + '%</span>').join('') + '<span><i style="background:#e5e7eb"></i>IE / belum ada nilai</span><span>' + rows.length + ' baris</span>';

        const secs = D.coverage.sections, short = t => t.split(':')[0];
        $('t-evidence').innerHTML = '<thead><tr><th style="cursor:default">Dimensi</th>' + secs.map(s => '<th class="c" style="cursor:default" title="' + esc(s.title) + '">' + esc(short(s.title)) + (s.scored ? '' : '<br><span class="an-pill na">tanpa nilai</span>') + '</th>').join('') + '<th class="c" style="cursor:default">Soal bernilai</th><th style="cursor:default">Status</th></tr></thead><tbody>' +
            dims.map(d => { const r = cov[d.code] || { counts: {}, scored: 0, status: 'kosong' }, [c, t] = evInfo(d.code);
                return '<tr><td><b style="color:' + PILLAR_COLOR[d.pillar] + '">' + d.code + '</b> ' + esc(d.kata) + '</td>' + secs.map(s => { const n = r.counts[s.id] || 0; return '<td class="c"><span class="an-cnt ' + (n ? (s.scored ? '' : 'u') : 'z') + '">' + n + '</span></td>'; }).join('') + '<td class="c"><b>' + r.scored + '</b></td><td>' + pill(c, r.status === 'kandidat' ? 'Layak diskor' : t) + '</td></tr>'; }).join('') + '</tbody>';
        const okN = dims.filter(d => enough(d.code)).length;
        $('m-evnote').innerHTML = '<b>' + okN + ' dari 12 dimensi</b> punya minimal 2 soal bernilai.' + (okN < 12 ? ' Sisanya IE: tambah soal bernilai atau jadikan bagian tanpa nilai bernilai bila sesuai rancangan.' : '');
    }

    // ================= KAMUS =================
    function renderDict() {
        table('t-dict', [
            { k: 'code', h: 'Kode', v: r => r.code, f: r => '<b style="color:' + PILLAR_COLOR[r.pillar] + '">' + r.code + '</b>' },
            { k: 'pillar', h: 'Pilar', v: r => r.pillar, f: r => '<span style="color:' + PILLAR_COLOR[r.pillar] + ';font-weight:600">' + esc(r.pillar) + '</span>' },
            { k: 'kata', h: 'Dimensi', v: r => r.kata, f: r => '<b>' + esc(r.kata) + '</b><div class="text-xs text-gray-500">' + esc(r.name) + '</div>' },
            { k: 'arti', h: 'Artinya', v: r => r.arti, f: r => '<div style="white-space:normal;min-width:220px">' + esc(r.arti) + '</div>' },
            { k: 'tinggi', h: 'Jika tinggi', v: r => r.tinggi, f: r => '<div style="white-space:normal;min-width:200px">' + esc(r.tinggi) + '</div>' },
            { k: 'rendah', h: 'Jika rendah (dugaan)', v: r => r.rendah, f: r => '<div style="white-space:normal;min-width:220px">' + esc(r.rendah) + '</div>' },
            { k: 'ind', h: '4 indikator inti', v: r => r.indicators.join('; '), f: r => '<ul style="white-space:normal;min-width:220px;padding-left:14px;list-style:disc">' + r.indicators.map(i => '<li>' + esc(i) + '</li>').join('') + '</ul>' },
        ], dims, ['code', 1]);
        $('d-types').innerHTML = Object.entries(DICT.types).map(([k, t]) => '<div class="an-type" style="border-left-color:' + TYPE_COLOR[k] + '"><h3 style="color:' + TYPE_COLOR[k] + '">' + esc(t.nama) + '</h3><div class="tg">' + esc(t.kata) + '</div><p class="mt-1">' + esc(t.arti) + '</p><dl><dt>Kuat di</dt><dd>' + esc(t.kuat) + '</dd><dt>Waspadai</dt><dd>' + esc(t.waspada) + '</dd><dt>Cocok untuk</dt><dd>' + esc(t.cocok) + '</dd><dt>Fokus</dt><dd>' + esc(t.fokus) + '</dd></dl></div>').join('');
    }

    function render() {
        P = all.filter(p => p.parts >= state.min);
        ranked();
        renderOrg(); renderEngineOrg(); renderOrgProfile(); renderItems(); renderPeople(); renderPerson(); renderPersp(); renderMatrix();
    }
    $('p-search').oninput = e => { state.q = e.target.value; renderPeople(); };
    $('p-type').onchange = e => { state.type = e.target.value; renderPeople(); };
    $('p-flag').onchange = e => { state.flag = e.target.value; renderPeople(); };
    $('i-pick').onchange = e => { state.sel = +e.target.value; renderPerson(); };
    $('m-search').oninput = e => { state.mq = e.target.value; renderMatrix(); };
    $('m-sort').onchange = e => { state.msort = e.target.value; renderMatrix(); };
    renderDict();
    render();
    const start = (location.hash || '').slice(1);
    showTab(['org', 'people', 'person', 'persp', 'matrix', 'item', 'dict'].includes(start) ? start : 'org');
})();
</script>
@endif
@endsection
