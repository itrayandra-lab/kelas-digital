@extends(auth()->user()->hasRole('student') ? 'layouts.learner' : 'layouts.app')
@section('title', 'Ubah Password')

@push('styles')
@include('profile._styles')
<style>
.pf-pass { position:relative; }
.pf-pass .pf-input { padding-right:3rem; }
.pf-eye { position:absolute; right:.25rem; top:50%; transform:translateY(-50%); width:44px; height:44px; border:0; background:none; color:var(--muted); cursor:pointer; border-radius:10px; }
.pf-eye:hover { color:var(--ink); }
</style>
@endpush

@section('content')
<div class="pf" style="max-width:560px;">
    <a href="{{ route('profile.index') }}" class="pf-back"><i class="fas fa-arrow-left" aria-hidden="true"></i> Profil</a>
    <h1 class="pf-title">Ubah password</h1>
    <p class="pf-lead">Gunakan minimal 8 karakter, dan jangan sama dengan password akun lain.</p>

    <form action="{{ route('profile.update-password') }}" method="POST" x-data="{ show: false }">
        @csrf @method('PUT')
        <div class="pf-card">
            <div class="pf-body">
                @foreach(['current_password' => ['Password saat ini', 'current-password'], 'password' => ['Password baru', 'new-password'], 'password_confirmation' => ['Ulangi password baru', 'new-password']] as $field => [$label, $auto])
                    <div class="pf-field">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <div class="pf-pass">
                            <input :type="show ? 'text' : 'password'" type="password" id="{{ $field }}" name="{{ $field }}" required autocomplete="{{ $auto }}" @if($field !== 'current_password') minlength="8" @endif
                                   class="pf-input {{ $errors->has($field) ? 'error' : '' }}">
                            <button type="button" class="pf-eye" @click="show = !show" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'" aria-label="Tampilkan password">
                                <i class="fas" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error($field)<p class="pf-err">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
        </div>
        <div class="pf-foot">
            <a href="{{ route('profile.index') }}" class="pf-btn ghost">Batal</a>
            <button type="submit" class="pf-btn"><i class="fas fa-lock" aria-hidden="true"></i> Simpan password</button>
        </div>
    </form>
</div>
@endsection
