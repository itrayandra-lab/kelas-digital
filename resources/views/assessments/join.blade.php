@extends('layouts.auth')

@section('title', $assessment ? $assessment->title : 'Masuk Assessment')

@section('own-points', '1')

@section('side')
    <h1>Masuk Assessment</h1>
    <p>Halaman khusus peserta assessment. Siapkan kode akses yang dibagikan panitia.</p>
    <ul class="au-points">
        <li><i class="fas fa-key" aria-hidden="true"></i><span><b>1. Ketik kode akses</b>Contohnya RAYA-7KQ2M. Huruf besar atau kecil sama saja.</span></li>
        <li><i class="fas fa-user" aria-hidden="true"></i><span><b>2. Masuk atau daftar</b>Kalau belum masuk akun, Anda diminta masuk dulu. Kodenya tidak hilang.</span></li>
        <li><i class="fas fa-door-open" aria-hidden="true"></i><span><b>3. Ruang assessment terbuka</b>Jadwal tiap bagian tampil di sana. Kerjakan sesuai jamnya.</span></li>
    </ul>
@endsection

@section('form')
<style>
.aj-card { margin-top:1.5rem; padding:1.25rem; border:1px solid var(--border); border-radius:16px; background:#f8fbff; }
.aj-eyebrow { margin:0 0 .35rem; font-size:.75rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--blue); }
.aj-card h3 { margin:0; font-family:'Sora',sans-serif; font-size:1.2rem; line-height:1.3; }
.aj-desc { margin:.5rem 0 0; color:var(--muted); font-size:.92rem; line-height:1.55; }
.aj-parts { list-style:none; margin:1rem 0 0; padding:0; display:flex; flex-direction:column; gap:.4rem; font-size:.9rem; }
.aj-parts li { display:flex; justify-content:space-between; gap:1rem; padding:.55rem .75rem; border-radius:10px; background:#fff; border:1px solid var(--border); }
.aj-parts span:last-child { color:var(--muted); white-space:nowrap; font-variant-numeric:tabular-nums; }
.aj-code { font-family:ui-monospace,monospace; font-size:1.15rem; letter-spacing:.08em; text-transform:uppercase; }
.aj-other { margin-top:1.5rem; font-size:.88rem; color:var(--muted); line-height:1.55; }
</style>

<h2>{{ $assessment ? 'Kode ditemukan' : 'Masukkan kode akses' }}</h2>
<p class="au-switch">
    @auth Masuk sebagai <b>{{ auth()->user()->name }}</b>.
    @elseif ($assessment) Tekan tombol di bawah, lalu masuk dengan akun Anda atau daftar kalau belum punya.
    @else Belum punya akun? Setelah kode diisi, Anda diminta <a href="{{ route('login') }}">masuk</a> atau <a href="{{ route('register') }}">daftar</a>.
    @endauth
</p>

@if ($assessment)
    <div class="aj-card">
        <p class="aj-eyebrow"><i class="fas fa-clipboard-check" aria-hidden="true"></i> Assessment</p>
        <h3>{{ $assessment->title }}</h3>
        @if ($assessment->description)<p class="aj-desc">{{ \Illuminate\Support\Str::limit(strip_tags($assessment->description), 220) }}</p>@endif
        @php $parts = $assessment->sections()->get(['id', 'title', 'opens_at', 'closes_at']); @endphp
        @if ($parts->isNotEmpty())
            <ul class="aj-parts">
                @foreach ($parts as $part)
                    <li><span>{{ $part->title }}</span><span>{{ $part->opens_at ? $part->opens_at->translatedFormat('d M, H.i').($part->closes_at ? '–'.$part->closes_at->format('H.i') : '') : 'Kapan saja' }}</span></li>
                @endforeach
            </ul>
        @endif
    </div>
@endif

@if ($errors->any())<div class="au-alert" role="alert">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ route('assessment.join.submit') }}" class="au-fields" onsubmit="this.querySelector('button').disabled = true">
    @csrf
    @if ($assessment)
        <input type="hidden" name="kode" value="{{ $code }}">
        <button type="submit" class="au-btn">@auth Masuk ke ruang assessment @else Lanjut masuk atau daftar @endauth</button>
        <a href="{{ route('assessment.join', ['kode' => '']) }}" class="au-link" style="text-align:center;font-size:.9rem">Bukan assessment ini? Ketik kode lain</a>
    @else
        <div>
            <label for="kode" class="au-label">Kode akses dari panitia</label>
            <input type="text" name="kode" id="kode" class="au-input aj-code" required maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false"
                placeholder="RAYA-7KQ2M" value="{{ old('kode', $code) }}" autofocus>
        </div>
        <button type="submit" class="au-btn">Cari assessment</button>
    @endif
</form>

<p class="aj-other">Karyawan RayCorp tidak perlu kode: masuk lewat <a href="{{ route('employee.sso') }}" class="au-link">halaman karyawan</a>, assessment-nya langsung muncul di dashboard.</p>
@endsection
