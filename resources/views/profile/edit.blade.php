@extends(auth()->user()->hasRole('student') ? 'layouts.learner' : 'layouts.app')
@section('title', 'Ubah Profil')

@push('styles')
@include('profile._styles')
@endpush

@section('content')
<div class="pf">
    <a href="{{ route('profile.index') }}" class="pf-back"><i class="fas fa-arrow-left" aria-hidden="true"></i> Profil</a>
    <h1 class="pf-title">Ubah profil</h1>
    <p class="pf-lead">Yang bertanda "boleh dikosongkan" tidak wajib diisi.</p>

    @if($errors->any())
        <div class="pf-alert bad" role="alert">Ada isian yang perlu dibetulkan. Lihat tulisan merah di bawah.</div>
    @endif

    <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf @method('PUT')

        <div class="pf-card">
            <div class="pf-card-h"><h2>Akun</h2></div>
            <div class="pf-body">
                <div class="pf-field">
                    <label for="name">Nama lengkap</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name" class="pf-input {{ $errors->has('name') ? 'error' : '' }}">
                    @error('name')<p class="pf-err">{{ $message }}</p>@enderror
                </div>
                <div class="pf-two">
                    <div class="pf-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username', $user->username) }}" required autocomplete="username" spellcheck="false" class="pf-input {{ $errors->has('username') ? 'error' : '' }}">
                        <p class="pf-hint">3–20 karakter: huruf, angka, _ atau -</p>
                        @error('username')<p class="pf-err">{{ $message }}</p>@enderror
                    </div>
                    <div class="pf-field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="email" spellcheck="false" class="pf-input {{ $errors->has('email') ? 'error' : '' }}">
                        @error('email')<p class="pf-err">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="pf-card" x-data="{ type: @js(old('origin_type', $user->origin_type) ?? '') }">
            <div class="pf-card-h"><h2>Asal</h2><p>Tempat kamu kuliah, sekolah, atau bekerja.</p></div>
            <div class="pf-body">
                <div class="pf-field">
                    <label for="origin_type">Kamu saat ini</label>
                    <select id="origin_type" name="origin_type" x-model="type" class="pf-input {{ $errors->has('origin_type') ? 'error' : '' }}">
                        <option value="">Belum diisi</option>
                        @foreach(\App\Models\User::ORIGINS as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pf-field">
                    @include('partials.institution-picker', ['id' => 'institution', 'value' => old('institution', $user->institution?->name), 'inputClass' => 'pf-input'.($errors->has('institution') ? ' error' : ''), 'labelClass' => 'pf-label'])
                    @error('institution')<p class="pf-err">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div class="pf-card">
            <div class="pf-card-h"><h2>Biodata</h2><p>Boleh dikosongkan.</p></div>
            <div class="pf-body">
                <div class="pf-field" x-data="{ preview: @js($user->avatarUrl()), removed: false }">
                    <span class="pf-label">Foto profil</span>
                    <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                        <div class="pf-ava">
                            <img x-show="preview && !removed" :src="preview" alt="" @if(! $user->avatarUrl()) style="display:none" @endif>
                            <span x-show="!preview || removed">{{ $user->initials() }}</span>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:.4rem;">
                            <label for="avatar" class="pf-btn ghost" style="margin:0;"><i class="fas fa-camera" aria-hidden="true"></i> Pilih foto</label>
                            <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only"
                                   @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); removed = false; }">
                            @if($user->avatar)
                                <label style="display:flex;align-items:center;gap:.4rem;font-size:.84rem;color:var(--ink-2);">
                                    <input type="checkbox" name="remove_avatar" value="1" x-model="removed"> Hapus foto
                                </label>
                            @endif
                        </div>
                    </div>
                    <p class="pf-hint">JPG, PNG, atau WEBP, maksimal 2 MB.</p>
                    @error('avatar')<p class="pf-err">{{ $message }}</p>@enderror
                </div>
                <div class="pf-two">
                    <div class="pf-field">
                        <label for="phone">Nomor HP</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="mis. 0812 3456 7890" class="pf-input {{ $errors->has('phone') ? 'error' : '' }}">
                        @error('phone')<p class="pf-err">{{ $message }}</p>@enderror
                    </div>
                    <div class="pf-field">
                        <label for="job_title">Jabatan atau posisi</label>
                        <input type="text" id="job_title" name="job_title" value="{{ old('job_title', $user->job_title) }}" maxlength="100" autocomplete="organization-title" placeholder="mis. Staf Marketing" class="pf-input {{ $errors->has('job_title') ? 'error' : '' }}">
                        @error('job_title')<p class="pf-err">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="pf-foot">
            <a href="{{ route('profile.index') }}" class="pf-btn ghost">Batal</a>
            <button type="submit" class="pf-btn"><i class="fas fa-check" aria-hidden="true"></i> Simpan perubahan</button>
        </div>
    </form>
</div>
@endsection
