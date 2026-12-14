@extends('layouts.app')

@section('seo')
    <title>{{ $school['name'] }} - Ray Academy</title>
    <meta name="description" content="{{ Str::limit($school['description'], 155) }}">
@endsection

@include('schools._styles')

@section('content')

<x-page-hero pill="RayAcademy School" keep-case :image="$school['image_url']">
    <x-slot:crumbs><a href="{{ route('home') }}">Beranda</a> › <a href="{{ route('home') }}#learning-families">Bidang Belajar</a> › {{ $school['name'] }}</x-slot:crumbs>
    <x-slot:title>{{ $school['name'] }}</x-slot:title>
    {{ $school['description'] }}
    <x-slot:after>
        <div class="sc-actions">
            <a href="#kelas" class="hb hb-navy">Lihat Program <i class="fas fa-arrow-down" aria-hidden="true"></i></a>
            <a href="#tanya-raya" class="hb hb-outline">Tanya RAYA <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </div>
    </x-slot:after>
</x-page-hero>

<section class="sc-sec" id="kelas">
    <div class="sc-wrap">
        <div class="sc-head">
            <div>
                <p class="sc-eyebrow">Programs</p>
                <h2 class="sc-title keep-case">Program di <span>{{ $school['name'] }}</span></h2>
            </div>
            @if($classCount)
                <a href="{{ route('course.index', ['category' => $school['slug']]) }}" class="sc-link">Lihat semua {{ $classCount }} kelas <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            @endif
        </div>

        @if($programs->isNotEmpty())
            <div class="sc-progs">
                @foreach($programs as $program)
                    @if($program->courses_count)
                        <a href="{{ route('course.index', ['category' => $program->slug]) }}" class="sc-prog">
                    @else
                        <div class="sc-prog is-soon">
                    @endif
                        <i class="fas {{ $program->icon }}" aria-hidden="true"></i>
                        <h3>{{ $program->name }}</h3>
                        @if($program->description)<p>{{ $program->description }}</p>@endif
                        <span class="sc-prog-meta">
                            @if($program->courses_count)
                                {{ $program->courses_count }} kelas <i class="fas fa-arrow-right" aria-hidden="true"></i>
                            @elseif($program->drafts_count && auth()->user()?->can('create courses'))
                                {{ $program->drafts_count }} kelas masih draf, belum tampil untuk pengunjung
                            @else
                                Kelas segera hadir
                            @endif
                        </span>
                    @if($program->courses_count)</a>@else</div>@endif
                @endforeach
            </div>
        @elseif(! $classCount)
            <div class="sc-empty">
                <i class="fas fa-flask" aria-hidden="true"></i>
                <div>
                    <h3>Kelas {{ $school['name'] }} sedang disiapkan</h3>
                    <p>Sambil menunggu, ikuti event dan workshop kami atau tanyakan program yang cocok untuk Anda kepada RAYA.</p>
                </div>
                <div class="sc-actions">
                    <a href="{{ route('events.index') }}" class="hb hb-navy">Lihat Event</a>
                    <a href="#tanya-raya" class="hb hb-outline">Tanya RAYA</a>
                </div>
            </div>
        @endif
    </div>
</section>

@if($experts->isNotEmpty())
<section class="sc-sec alt" id="expert">
    <div class="sc-wrap">
        <div class="sc-head">
            <div>
                <p class="sc-eyebrow">Meet the experts</p>
                <h2 class="sc-title">Belajar bersama <span>para pakar</span></h2>
            </div>
            <a href="{{ route('experts.index') }}" class="sc-link">Semua expert RayAcademy <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="ex-grid">
            @foreach($experts as $expert)
                @include('schools._expert')
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="sc-sec">
    <div class="sc-wrap">
        <div class="sc-head">
            <div>
                <p class="sc-eyebrow">Explore more</p>
                <h2 class="sc-title">Bidang belajar <span>lainnya</span></h2>
            </div>
        </div>
        <div class="sc-families">
            @foreach($otherSchools as $family)
                @include('home._family-card')
            @endforeach
        </div>
    </div>
</section>
@endsection
