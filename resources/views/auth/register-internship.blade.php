@extends('layouts.auth')

@section('title', 'Registrasi Assessment System')

@section('side')
    <div style="display: flex; gap: 0.5rem; align-items: center; margin-bottom: 1rem; font-size: 0.85rem; color: rgba(255,255,255,.85);">
        <span>RAY ACADEMY</span>
        <span>|</span>
        <span>Assessment System</span>
    </div>
    
    <div style="background: rgba(255,255,255,.12); padding: 0.5rem 0.75rem; border-radius: 8px; display: inline-block; margin-bottom: 1.5rem;">
        <span style="font-size: 0.75rem; font-weight: 600; color: rgba(255,255,255,.9);">Assessment System</span>
    </div>

    <h1>Seleksi Peserta Program Maganghub</h1>
    <p>Platform asesmen online yang disediakan oleh Ray Academy untuk mendukung proses seleksi peserta Program Maganghub Kemnaker pada perusahaan mitra.</p>
    
    <ul class="au-points">
        <li><i class="fas fa-user-check" aria-hidden="true"></i><span><b>Registrasi Akun</b>Buat akun untuk mengakses sistem asesmen dan mengikuti proses seleksi magang.</span></li>
        <li><i class="fas fa-clipboard-list" aria-hidden="true"></i><span><b>Online Assessment</b>Kerjakan tes seleksi secara online sesuai jadwal yang telah ditentukan oleh perusahaan.</span></li>
        <li><i class="fas fa-chart-line" aria-hidden="true"></i><span><b>Pantau Proses Seleksi</b>Lihat jadwal, status asesmen, dan informasi tahapan seleksi melalui dashboard peserta.</span></li>
    </ul>
    
    <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid rgba(255,255,255,.2);">
        <p style="font-size: 0.95rem; margin-bottom: 0.5rem;"><b>Maganghub oleh Kemnaker</b></p>
        <p style="font-size: 0.85rem; color: rgba(255,255,255,.8);">Program Pemagangan Nasional dari Kementerian Ketenagakerjaan Republik Indonesia.</p>
    </div>
@endsection

@section('form')
    <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 1.5rem;">
        <img src="{{ asset('logo.png') }}" alt="Ray Academy" style="height: 34px;">
        <span style="color: #dbe3ee;">×</span>
        <img src="{{ asset('maganghub-logo.png') }}" alt="MagangHub" style="height: 34px;">
    </div>

    <h2>Registrasi Assessment</h2>
    <p style="color: #5b6b82; font-size: 0.95rem; margin-bottom: 1.5rem;">Buat akun untuk mengikuti proses seleksi Program Maganghub pada perusahaan mitra melalui Assessment System Ray Academy.</p>

    <div id="form-errors" role="alert" aria-live="polite" @if (! $errors->any()) hidden @endif class="au-alert">
        @if ($errors->any())
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <form data-ajax class="au-fields" method="POST" action="{{ route('internship.register') }}" enctype="multipart/form-data" x-data="{ show: false }">
        @csrf
        
        <!-- Hidden field untuk company code -->
        <input type="hidden" name="company_code" value="{{ $companyCode }}">

        <!-- Informasi Perusahaan -->
        <fieldset class="au-group">
            <legend>Perusahaan Mitra</legend>
            <p style="font-size: 0.9rem; color: #5b6b82; margin-bottom: 1rem;">Pilih perusahaan tempat Anda telah mendaftar melalui Maganghub Kemnaker.</p>
            
            <div>
                <label for="company_display" class="au-label">Perusahaan Tujuan *</label>
                <div style="padding: 0.7rem 0.95rem; border: 1px solid #dbe3ee; border-radius: 12px; background: #f8fafc; color: #0a1628; font-weight: 500;">
                    {{ $companyName }}
                </div>
            </div>
        </fieldset>

        <!-- Data Pribadi -->
        <fieldset class="au-group">
            <legend>Data Pribadi</legend>

            <div>
                <label for="name" class="au-label">Nama Lengkap *</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="Masukkan nama lengkap sesuai identitas" class="au-input">
            </div>

            <div class="au-row">
                <div>
                    <label for="username" class="au-label">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required autocomplete="username" spellcheck="false"
                        minlength="3" maxlength="20" pattern="[A-Za-z0-9_\-]+" placeholder="mis. budi_santoso" class="au-input" aria-describedby="username-hint">
                    <p class="au-hint" id="username-hint">3–20 karakter: huruf, angka, _ atau -</p>
                </div>
                <div>
                    <label for="email" class="au-label">Email *</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" spellcheck="false" placeholder="Masukkan alamat email aktif" class="au-input">
                </div>
            </div>

            <div class="au-row">
                <div>
                    <label for="phone" class="au-label">Nomor Telepon *</label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="Contoh: 081234567890" class="au-input">
                </div>
                <div>
                    <label for="internship_position" class="au-label">Posisi Magang</label>
                    <select id="internship_position" name="internship_position" required class="au-input">
                        <option value="" disabled selected>Pilih posisi</option>
                        <option value="prodev" @if(old('internship_position') == 'prodev') selected @endif>Prodev</option>
                        <option value="production" @if(old('internship_position') == 'production') selected @endif>Production</option>
                        <option value="marketing" @if(old('internship_position') == 'marketing') selected @endif>Marketing</option>
                        <option value="content_creator" @if(old('internship_position') == 'content_creator') selected @endif>Content Creator</option>
                    </select>
                </div>
            </div>
        </fieldset>

        <!-- Keamanan Akun -->
        <fieldset class="au-group">
            <legend>Keamanan Akun</legend>

            <div class="au-row">
                <div>
                    <label for="password" class="au-label">Buat Password *</label>
                    <div class="au-pass">
                        <input :type="show ? 'text' : 'password'" type="password" id="password" name="password" required minlength="8" autocomplete="new-password" class="au-input" placeholder="Minimal 8 karakter">
                        <button type="button" class="au-eye" @click="show = !show" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'" aria-label="Tampilkan password">
                            <i class="fas" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="password_confirmation" class="au-label">Konfirmasi Password *</label>
                    <input :type="show ? 'text' : 'password'" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="au-input" placeholder="Masukkan ulang password">
                </div>
            </div>
        </fieldset>

        <button type="submit" class="au-btn">Buat Akun Assessment →</button>

        <p class="au-switch" style="margin-top: 1.5rem;">Sudah memiliki akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
    </form>
@endsection
