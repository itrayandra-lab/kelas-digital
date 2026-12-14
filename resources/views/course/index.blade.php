@extends('layouts.app')

@section('seo')
    <title>{{ $activeCategory ? 'Kelas '.$activeCategory->name : 'Katalog Kelas' }} - Ray Academy</title>
@endsection

@include('partials.catalog-styles')

@section('content')
@php
    $levels = ['Beginner' => 'Pemula', 'Intermediate' => 'Menengah', 'Advanced' => 'Mahir'];
    $types = ['free' => 'Gratis', 'partial' => 'Sebagian gratis', 'paid' => 'Berbayar'];
    // Link that keeps the other filters and sets (or clears, with null) one of them.
    $link = fn (string $key, ?string $value) => route('course.index', array_filter([$key => $value] + Arr::except($filters, $key)));
@endphp

<x-page-hero pill="{{ $activeCategory ? 'Katalog Kelas' : 'Curated Learning Experiences' }}">
    <x-slot:crumbs><a href="{{ route('home') }}">Beranda</a> › <a href="{{ route('course.index') }}">Kelas</a>@if($activeSchool) › @if($activeSchool->isNot($activeCategory))<a href="{{ route('course.index', ['category' => $activeSchool->slug]) }}">{{ $activeSchool->name }}</a> › {{ $activeCategory->name }}@else{{ $activeSchool->name }}@endif @endif</x-slot:crumbs>
    @if($activeCategory)
        <x-slot:title>Belajar <span>{{ $activeCategory->name }}</span></x-slot:title>
        {{ $activeCategory->description && $activeCategory->description !== $activeCategory->name ? $activeCategory->description : $courses->total().' kelas di '.$activeCategory->name.', dari dasar sampai siap praktik.' }}
    @elseif($search !== '')
        <x-slot:title>Kelas untuk <span>"{{ $search }}"</span></x-slot:title>
        Ditemukan {{ $courses->total() }} kelas.
    @else
        <x-slot:title>Discover your <span>next class.</span></x-slot:title>
        Pilih sekolah, lalu programnya. Setiap kelas berisi video, bacaan, serta pre-test dan post-test di tiap modul.
    @endif
    <x-slot:after>
        <form action="{{ route('course.index') }}" method="GET" class="ph-search" role="search">
            @foreach(Arr::except($filters, 'q') as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <i class="fas fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari kelas, topik, atau nama instruktur..." aria-label="Cari kelas" autocomplete="off">
            <button type="submit"><i class="fas fa-search" aria-hidden="true"></i><span class="ph-btn-text">Cari</span></button>
        </form>
    </x-slot:after>
</x-page-hero>

@if(! $filters)
{{-- The catalog opens on its schools; like on the homepage a school opens its page with the programs first,
     and a program (or a search) shows the classes. --}}
<section class="ct-body">
    <div class="ct-wrap">
        <div class="ct-head">
            <h2>Pilih sekolah</h2>
            <a href="{{ route('course.index', ['all' => 1]) }}" class="cg-all">Lihat semua kelas <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="cg-grid">
            @foreach($schools as $school)
                <a href="{{ route('school.show', $school->slug) }}" class="cg-card">
                    <span class="cg-icon"><i class="fas {{ $school->icon }}" aria-hidden="true"></i></span>
                    <span class="cg-name">{{ $school->name }}</span>
                    @if($school->description && $school->description !== $school->name)<span class="cg-desc">{{ $school->description }}</span>@endif
                    @if($school->programs->isNotEmpty())
                        <span class="cg-desc">{{ $school->programs->count() }} program: {{ $school->programs->take(3)->pluck('name')->implode(', ') }}{{ $school->programs->count() > 3 ? ', dan lainnya' : '' }}</span>
                    @endif
                    <span class="cg-meta">
                        {{ $school->total_count }} kelas{{ $school->total_free ? ' · '.$school->total_free.' bisa dicoba gratis' : '' }}
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@else
<section class="ct-body" x-data="{ showFilters: false }">
    <div class="ct-wrap ct-layout">
        <aside class="ct-side" :class="showFilters && 'open'">
            <div class="ct-box">
                <div class="ct-box-head">Sekolah &amp; Program @if($filters)<a href="{{ route('course.index') }}">Reset</a>@endif</div>
                <div class="ct-box-body">
                    <a href="{{ $link('category', null) }}" class="ct-chip {{ $activeSchool ? '' : 'on' }}"><i class="fas fa-th-large" aria-hidden="true"></i> Semua sekolah <em>{{ $schools->sum('total_count') }}</em></a>
                    @foreach($schools as $school)
                        @php $current = $school->is($activeCategory); @endphp
                        <a href="{{ $link('category', $school->slug) }}" class="ct-chip {{ $current ? 'on' : ($activeSchool?->is($school) ? 'parent' : '') }}" @if($current) aria-current="page" @endif><i class="fas {{ $school->icon }}" aria-hidden="true"></i> {{ $school->name }} <em>{{ $school->total_count }}</em></a>
                        {{-- Programs only under the picked school, so the list stays short as programs grow. --}}
                        @if($activeSchool?->is($school) && $school->programs->isNotEmpty())
                            <div class="ct-sub">
                                @foreach($school->programs as $program)
                                    <a href="{{ $link('category', $program->slug) }}" class="ct-chip {{ $program->is($activeCategory) ? 'on' : '' }}" @if($program->is($activeCategory)) aria-current="page" @endif>{{ $program->name }} <em>{{ $program->courses_count }}</em></a>
                                @endforeach
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
            <div class="ct-box">
                <div class="ct-box-head">Harga</div>
                <div class="ct-box-body">
                    <a href="{{ $link('type', null) }}" class="ct-chip {{ isset($types[$type]) ? '' : 'on' }}">Semua</a>
                    @foreach($types as $value => $label)
                        <a href="{{ $link('type', $value) }}" class="ct-chip {{ $type === $value ? 'on' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            <div class="ct-box">
                <div class="ct-box-head">Level</div>
                <div class="ct-box-body">
                    <a href="{{ $link('level', null) }}" class="ct-chip {{ isset($levels[$level]) ? '' : 'on' }}">Semua level</a>
                    @foreach($levels as $value => $label)
                        <a href="{{ $link('level', $value) }}" class="ct-chip {{ $level === $value ? 'on' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        </aside>

        <div>
            <div class="ct-head">
                <h2>{{ $courses->total() }} kelas ditemukan</h2>
                <div class="ct-head-right">
                    <button type="button" class="ct-filter-btn" @click="showFilters = !showFilters"><i class="fas fa-sliders-h"></i> Filter</button>
                    <form action="{{ route('course.index') }}" method="GET">
                        @foreach(Arr::except($filters, 'sort') as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <select name="sort" class="ct-sort" onchange="this.form.submit()" aria-label="Urutkan">
                            <option value="">Terbaru</option>
                            <option value="popular" @selected($sort === 'popular')>Terpopuler</option>
                            <option value="cheap" @selected($sort === 'cheap')>Harga terendah</option>
                        </select>
                    </form>
                </div>
            </div>


            {{-- Phones hide the filter box, so the picked school's programs sit here as a row to swipe. --}}
            @if($activeSchool && $activeSchool->programs->isNotEmpty())
                <nav class="ct-programs" aria-label="Program di {{ $activeSchool->name }}">
                    <a href="{{ $link('category', $activeSchool->slug) }}" class="ct-pill {{ $activeSchool->is($activeCategory) ? 'on' : '' }}" @if($activeSchool->is($activeCategory)) aria-current="page" @endif>Semua program <em>{{ $activeSchool->total_count }}</em></a>
                    @foreach($activeSchool->programs as $program)
                        <a href="{{ $link('category', $program->slug) }}" class="ct-pill {{ $program->is($activeCategory) ? 'on' : '' }}" @if($program->is($activeCategory)) aria-current="page" @endif>{{ $program->name }} <em>{{ $program->courses_count }}</em></a>
                    @endforeach
                </nav>
            @endif

            @if($search !== '' || isset($types[$type]) || isset($levels[$level]))
            <div class="ct-tags">
                @if($search !== '')<a href="{{ $link('q', null) }}" class="ct-tag">"{{ $search }}" <i class="fas fa-times"></i></a>@endif
                @if(isset($types[$type]))<a href="{{ $link('type', null) }}" class="ct-tag">{{ $types[$type] }} <i class="fas fa-times"></i></a>@endif
                @if(isset($levels[$level]))<a href="{{ $link('level', null) }}" class="ct-tag">{{ $levels[$level] }} <i class="fas fa-times"></i></a>@endif
            </div>
            @endif

            @if($courses->isNotEmpty())
                <div class="cc-grid">
                    @foreach($courses as $course)
                        @include('course._card')
                    @endforeach
                </div>
                @if($courses->hasPages())
                    <div style="margin-top:2.5rem;">{{ $courses->links() }}</div>
                @endif
            @else
                <div class="ct-empty">
                    <i class="fas fa-search"></i>
                    <h3>Kelas yang kamu cari belum ada</h3>
                    <p>Coba kata kunci lain atau <a href="{{ route('course.index') }}">lihat semua kelas</a>.</p>
                </div>
            @endif
        </div>
    </div>
</section>
@endif
@endsection
