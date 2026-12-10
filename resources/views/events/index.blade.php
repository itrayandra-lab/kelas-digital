@extends('layouts.app')

@section('seo')
    <title>Event - Ray Academy</title>
    <meta name="description" content="Kelas dan workshop gratis dari Ray Academy, offline maupun online. Pilih sesi dan daftar dengan akunmu.">
@endsection

@include('partials.event-styles')

@push('styles')
<style>
.evx-body { background:#f6f9fe; padding-block:2.5rem 4rem; }
.evx-body .ev-wrap { max-width:1280px; }
.evx-h2 { font-family:'Sora',sans-serif; font-size:1.25rem; font-weight:700; color:#0b1f4d; margin:0 0 1.1rem; }
.evx-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:baseline; gap:.5rem 1rem; margin:3rem 0 1.1rem; }
.evx-head .evx-h2 { margin:0; }
.evx-note { font-size:.9rem; color:var(--muted); margin:-.6rem 0 1.1rem; }
.evx-more { font-weight:700; font-size:.9rem; color:var(--blue); text-decoration:none; min-height:44px; display:inline-flex; align-items:center; gap:.4rem; }
.evx-more:hover { text-decoration:underline; }
</style>
@endpush

@section('content')
<x-page-hero pill="Events & Workshops">
    <x-slot:crumbs><a href="{{ route('home') }}">Beranda</a> › Event</x-slot:crumbs>
    <x-slot:title>Join our <span>next event.</span></x-slot:title>
    Kelas praktik dan workshop, offline maupun online. Pilih sesi yang cocok, lalu daftar dengan akun Ray Academy-mu.
</x-page-hero>

<div class="evx-body"><div class="ev-wrap">
    <h2 class="evx-h2">Event mendatang</h2>
    @if($upcoming->isEmpty())
        <div class="ev-empty">
            <i class="far fa-calendar" aria-hidden="true"></i>
            <p style="margin:0;">Belum ada event yang dijadwalkan. Cek lagi nanti, ya.</p>
        </div>
    @else
        <div class="ev-grid">
            @foreach($upcoming as $event)
                @include('events._card')
            @endforeach
        </div>
    @endif

    @if($past->isNotEmpty())
        <div class="evx-head">
            <h2 class="evx-h2">Event yang sudah lewat</h2>
            @if($morePast)<a href="{{ route('events.past') }}" class="evx-more">Lihat semua <i class="fas fa-arrow-right" aria-hidden="true"></i></a>@endif
        </div>
        <p class="evx-note">Pendaftaran untuk event ini sudah ditutup. Ikuti event mendatang di atas, ya.</p>
        <div class="ev-grid">
            @foreach($past as $event)
                @include('events._card')
            @endforeach
        </div>
    @endif
</div></div>
@endsection
