@extends('layouts.app')

@section('seo')
    <title>Event yang sudah lewat - Ray Academy</title>
    <meta name="description" content="Kelas dan workshop Ray Academy yang sudah berlangsung.">
@endsection

@include('partials.event-styles')

@push('styles')
<style>
.evx-body { background:#f6f9fe; padding-block:2.5rem 4rem; }
.evx-body .ev-wrap { max-width:1280px; }
.evx-back { display:inline-flex; align-items:center; gap:.4rem; min-height:44px; font-weight:700; font-size:.9rem; color:var(--blue); text-decoration:none; margin-bottom:1rem; }
.evx-back:hover { text-decoration:underline; }
</style>
@endpush

@section('content')
<x-page-hero pill="Events & Workshops">
    <x-slot:crumbs><a href="{{ route('home') }}">Beranda</a> › <a href="{{ route('events.index') }}">Event</a> › Sudah lewat</x-slot:crumbs>
    <x-slot:title>Event yang <span>sudah lewat.</span></x-slot:title>
    Kelas dan workshop yang sudah berlangsung. Pendaftarannya sudah ditutup.
</x-page-hero>

<div class="evx-body"><div class="ev-wrap">
    <a href="{{ route('events.index') }}" class="evx-back"><i class="fas fa-arrow-left" aria-hidden="true"></i> Lihat event mendatang</a>
    @if($events->isEmpty())
        <div class="ev-empty">
            <i class="far fa-calendar" aria-hidden="true"></i>
            <p style="margin:0;">Belum ada event yang sudah lewat.</p>
        </div>
    @else
        <div class="ev-grid">
            @foreach($events as $event)
                @include('events._card')
            @endforeach
        </div>
        <div style="margin-top:2rem;">{{ $events->links() }}</div>
    @endif
</div></div>
@endsection
