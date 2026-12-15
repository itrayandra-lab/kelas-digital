@extends(auth()->user()->hasRole('student') ? 'layouts.learner' : 'layouts.app')
@section('title', 'Profil Saya')

@push('styles')
@include('profile._styles')
<style>
.pf-hero { display:flex; flex-wrap:wrap; align-items:center; gap:1.1rem; padding:1.4rem 1.25rem; }
.pf-hero h1 { font-size:1.3rem; font-weight:700; margin:0; color:var(--ink); }
.pf-hero p { margin:.2rem 0 0; font-size:.88rem; color:var(--muted); }
.pf-hero .pf-foot { margin-left:auto; }
.pf-dl { margin:0; }
.pf-dl > div { display:grid; grid-template-columns:180px minmax(0,1fr); gap:1rem; padding:.85rem 1.25rem; font-size:.9rem; }
.pf-dl > div + div { border-top:1px solid var(--border); }
.pf-dl dt { color:var(--muted); }
.pf-dl dd { margin:0; font-weight:600; color:var(--ink); overflow-wrap:anywhere; }
.pf-dl dd.empty { font-weight:400; color:#9aa8bb; }
@media (max-width:640px) { .pf-dl > div { grid-template-columns:1fr; gap:.15rem; } .pf-hero .pf-foot { margin-left:0; width:100%; } }
</style>
@endpush

@section('content')
@php
    $rows = [
        'Nama lengkap' => $user->name,
        'Username' => $user->username,
        'Email' => $user->email,
        'Asal' => $user->origin(),
        'Jabatan atau posisi' => $user->job_title,
        'Nomor HP' => $user->phone,
        'Bergabung sejak' => $user->created_at?->locale('id')->isoFormat('D MMMM YYYY'),
    ];
@endphp
<div class="pf">
    @if(session('success'))<div class="pf-alert ok" role="status">{{ session('success') }}</div>@endif

    <div class="pf-card pf-hero">
        <div class="pf-ava" aria-hidden="true">@if($user->avatarUrl())<img src="{{ $user->avatarUrl() }}" alt="">@else{{ $user->initials() }}@endif</div>
        <div style="min-width:0;">
            <h1>{{ $user->name }}</h1>
            <p>{{ collect([$user->job_title, $user->origin()])->filter()->implode(' · ') ?: '@'.$user->username }}</p>
        </div>
        <div class="pf-foot">
            <a href="{{ route('profile.edit') }}" class="pf-btn"><i class="fas fa-pen" aria-hidden="true"></i> Ubah profil</a>
            <a href="{{ route('profile.change-password') }}" class="pf-btn ghost"><i class="fas fa-lock" aria-hidden="true"></i> Ubah password</a>
        </div>
    </div>

    <div class="pf-card">
        <div class="pf-card-h"><h2>Data diri</h2></div>
        <dl class="pf-dl">
            @foreach($rows as $label => $value)
                <div><dt>{{ $label }}</dt><dd @class(['empty' => blank($value)])>{{ filled($value) ? $value : 'Belum diisi' }}</dd></div>
            @endforeach
        </dl>
    </div>

    @if(blank($user->phone) || blank($user->job_title) || ! $user->avatar)
        <p class="pf-hint" style="text-align:center;">Nomor HP, jabatan, dan foto boleh dikosongkan. <a href="{{ route('profile.edit') }}" style="color:var(--blue);font-weight:600;">Lengkapi sekarang</a></p>
    @endif
</div>
@endsection
