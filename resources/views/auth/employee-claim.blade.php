@extends('layouts.auth')

@section('title', 'Buat Password')

@section('side')
    @include('auth._employee-side')
@endsection

@section('form')
<a href="{{ route('employee.search') }}" class="au-back"><i class="fas fa-arrow-left" aria-hidden="true"></i> Bukan nama saya</a>

<h2 style="margin-top:.75rem;">{{ $employee->name }}</h2>
<p class="au-switch">{{ collect([$employee->division, $employee->company])->filter()->implode(' · ') }}</p>

@if($employee->user_id)
    <p class="au-alert" role="status" style="background:#f8fafc; border-color:var(--border); color:var(--ink);">
        Nama ini sudah didaftarkan. Silakan <a href="{{ route('login') }}" class="au-link">masuk</a> dengan ID karyawan dan password Anda.
        Kalau bukan Anda yang mendaftarkan, segera hubungi HR atau panitia.
    </p>
@else
    @if($errors->any())
        <div class="au-alert" role="alert"><ul style="margin:0; padding-left:1.1rem;">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('employee.claim', $employee) }}" class="au-fields" x-data="{ show: false }">
        @csrf
        <div>
            <label for="code" class="au-label">Nomor ID karyawan</label>
            <input type="text" id="code" name="code" value="{{ old('code') }}" required inputmode="numeric" autocomplete="off" spellcheck="false"
                placeholder="Contoh: 10234" class="au-input" style="font-size:1.05rem;">
            <p class="au-hint">Ada di kartu karyawan atau slip gaji. Lupa? Tanyakan ke HR atau panitia.</p>
        </div>
        <div>
            <label for="password" class="au-label">Buat password baru</label>
            <div class="au-pass">
                <input :type="show ? 'text' : 'password'" type="password" id="password" name="password" required minlength="8" autocomplete="new-password" class="au-input">
                <button type="button" class="au-eye" @click="show = !show" :aria-label="show ? 'Sembunyikan password' : 'Lihat password'"><i class="fas" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i></button>
            </div>
            <p class="au-hint">Minimal 8 huruf atau angka. Catat supaya tidak lupa.</p>
        </div>
        <div>
            <label for="password_confirmation" class="au-label">Ketik ulang password</label>
            <input :type="show ? 'text' : 'password'" type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password" class="au-input">
        </div>
        <button type="submit" class="au-btn">Daftar dan masuk</button>
    </form>
    <p class="au-legal">Setelah ini Anda masuk dengan ID karyawan sebagai nama pengguna.</p>
@endif
@endsection
