@extends('layouts.auth')

@section('title', 'Masuk Karyawan')

@section('own-points', '1')

@section('side')
    @include('auth._employee-side')
@endsection

@section('form')
<style>
.em-sso { display:flex; align-items:center; justify-content:center; gap:.6rem; min-height:56px; font-size:1.1rem; text-decoration:none; }
.em-note { margin-top:1.25rem; padding:1rem; border-radius:12px; background:#f8fafc; border:1px solid var(--border); font-size:.95rem; line-height:1.55; }
.em-err { margin-bottom:1.25rem; padding:1rem; border-radius:12px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; font-size:.95rem; line-height:1.5; }
</style>

<h2>Masuk Karyawan</h2>
<p class="au-switch">Pakai akun Raycorp yang sama dengan aplikasi kantor lain.</p>

@error('sso')<p class="em-err" role="alert">{{ $message }}</p>@enderror

@if($ready)
    <a href="{{ route('sso.redirect') }}" class="au-btn em-sso"><i class="fas fa-building-user" aria-hidden="true"></i> Masuk dengan akun Raycorp</a>
@else
    <p class="em-err" role="status">Masuk karyawan belum dibuka. Hubungi HR atau panitia.</p>
@endif

<p class="em-note">Belum punya akun Raycorp, atau muncul pesan email belum terdaftar? Hubungi HR. Email di akun Raycorp Anda harus sama dengan email di akun RayAcademy Anda atau di data karyawan yang terhubung ke akun tersebut.</p>
@endsection
