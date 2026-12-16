@extends('layouts.app')

@section('seo')
    <title>Semua Sekolah - Ray Academy</title>
    <meta name="description" content="{{ Str::limit(\App\Models\Setting::get('families_intro', config('homepage.families_intro')), 155) }}">
@endsection

@include('schools._styles')

{{-- Every school shown on the homepage, in the admin order; each card opens the school's programs. --}}
@section('content')

<x-page-hero pill="RayAcademy School">
    <x-slot:crumbs><a href="{{ route('home') }}">Beranda</a> › Semua Sekolah</x-slot:crumbs>
    <x-slot:title>Semua <span>Sekolah</span></x-slot:title>
    {{ \App\Models\Setting::get('families_intro', config('homepage.families_intro')) }}
</x-page-hero>

<section class="sc-sec">
    <div class="sc-wrap">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:clamp(1rem,2vw,1.5rem);">
            @foreach($schools as $family)
                @include('home._family-card')
            @endforeach
        </div>
    </div>
</section>

@endsection
