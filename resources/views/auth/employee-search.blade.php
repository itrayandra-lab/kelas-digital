@extends('layouts.auth')

@section('title', 'Pendaftaran Karyawan')

@section('side')
    @include('auth._employee-side')
@endsection

@section('form')
<style>
.em-list { list-style:none; margin:1.25rem 0 0; padding:0; display:flex; flex-direction:column; gap:.6rem; }
.em-item { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:1rem; border:1px solid var(--border); border-radius:14px; background:#fff; }
.em-item b { display:block; font-size:1.05rem; }
.em-item small { color:var(--muted); font-size:.88rem; }
.em-pick { flex-shrink:0; display:inline-flex; align-items:center; min-height:48px; padding:.6rem 1.1rem; border-radius:12px; background:var(--blue); color:#fff; font-weight:700; text-decoration:none; }
.em-done { flex-shrink:0; font-size:.85rem; color:var(--muted); text-align:right; }
.em-empty { margin-top:1.25rem; padding:1rem; border-radius:12px; background:#f8fafc; border:1px solid var(--border); font-size:.95rem; line-height:1.5; }
</style>

<h2>Pendaftaran Karyawan</h2>
<p class="au-switch">Ketik nama Anda untuk mulai. Sudah pernah daftar? <a href="{{ route('login') }}">Masuk di sini</a></p>

<form method="GET" action="{{ route('employee.search') }}" class="au-fields" role="search">
    <div>
        <label for="nama" class="au-label">Nama Anda</label>
        <input type="search" id="nama" name="nama" value="{{ $q }}" required minlength="3" autocomplete="name" autofocus
            placeholder="Contoh: Siti" class="au-input" style="font-size:1.05rem;">
        <p class="au-hint">Cukup sebagian nama, minimal 3 huruf.</p>
    </div>
    <button type="submit" class="au-btn"><i class="fas fa-magnifying-glass" aria-hidden="true"></i> Cari nama saya</button>
</form>

@if(mb_strlen($q) >= 3)
    @if($matches->isEmpty())
        <p class="em-empty" role="status">Nama "<b>{{ $q }}</b>" tidak ditemukan. Coba ketik sebagian nama saja, misalnya nama depan. Kalau tetap tidak ada, hubungi HR atau panitia.</p>
    @else
        <p class="au-hint" style="margin-top:1.5rem;" role="status">Ditemukan {{ $matches->count() }} nama. Pilih nama Anda:</p>
        <ul class="em-list">
            @foreach($matches as $employee)
                <li class="em-item">
                    <span>
                        <b>{{ $employee->name }}</b>
                        <small>{{ collect([$employee->division, $employee->company])->filter()->implode(' · ') }}</small>
                    </span>
                    @if($employee->user_id)
                        <span class="em-done">Sudah daftar<br><a href="{{ route('login') }}" class="au-link">Masuk</a></span>
                    @else
                        <a href="{{ route('employee.show', $employee) }}" class="em-pick">Ini saya</a>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endif
@endsection
