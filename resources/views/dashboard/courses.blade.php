@extends('layouts.learner')
@section('title', 'Kelas Saya')

@php
    // Grouped by school, then program: "Sekolah Kosmetik Indonesia › Formulasi".
    $place = fn ($course) => collect([$course->category?->parent?->name, $course->category?->name])->filter()->implode(' › ') ?: 'Kelas lainnya';
    $tab = $ongoing->isNotEmpty() ? 'ongoing' : ($unpaid->isNotEmpty() ? 'unpaid' : ($finished->isNotEmpty() ? 'finished' : 'ongoing'));
@endphp

@section('content')
<div class="lx-head">
    <div>
        <h1 class="lx-title">Kelas Saya</h1>
        <p class="lx-lead">Kelas yang kamu ikuti, dikelompokkan per sekolah dan program.</p>
    </div>
    <a href="{{ route('course.index') }}" class="lx-btn ghost"><i class="fas fa-compass" aria-hidden="true"></i> Cari kelas lain</a>
</div>

@if($ongoing->isEmpty() && $finished->isEmpty() && $unpaid->isEmpty())
    <div class="lx-card lx-empty">
        <div class="lx-empty-i"><i class="fas fa-book-open" aria-hidden="true"></i></div>
        <h2>Kamu belum mengikuti kelas apa pun</h2>
        <p class="lx-note" style="margin-bottom:1rem;">Pilih kelas pertamamu dari katalog. Ada juga kelas gratis.</p>
        <a href="{{ route('course.index') }}" class="lx-btn">Jelajahi kelas</a>
    </div>
@else
    <div x-data="{ tab: '{{ $tab }}' }">
        <div class="lx-tabs" role="group" aria-label="Saring kelas">
            <button type="button" class="lx-tab" :class="tab === 'ongoing' && 'on'" :aria-pressed="tab === 'ongoing'" @click="tab = 'ongoing'">Sedang dipelajari <b>{{ $ongoing->count() }}</b></button>
            <button type="button" class="lx-tab" :class="tab === 'finished' && 'on'" :aria-pressed="tab === 'finished'" @click="tab = 'finished'">Selesai <b>{{ $finished->count() }}</b></button>
            @if($unpaid->isNotEmpty())
                <button type="button" class="lx-tab" :class="tab === 'unpaid' && 'on'" :aria-pressed="tab === 'unpaid'" @click="tab = 'unpaid'">Belum dibayar <b>{{ $unpaid->count() }}</b></button>
            @endif
        </div>

        @foreach(['ongoing' => [$ongoing, 'Belum ada kelas yang sedang dipelajari.'], 'finished' => [$finished, 'Belum ada kelas yang selesai. Ayo lanjutkan belajarmu!']] as $key => [$list, $empty])
            <div x-show="tab === '{{ $key }}'" x-cloak>
                @forelse($list->groupBy(fn ($item) => $place($item['course'])) as $group => $rows)
                    <section class="lx-group">
                        <h2 class="lx-group-h"><i class="fas fa-school" aria-hidden="true"></i> {{ $group }}</h2>
                        <div class="lx-card lx-list">
                            @foreach($rows as $item)@include('dashboard._course-card', $item)@endforeach
                        </div>
                    </section>
                @empty
                    <div class="lx-card lx-empty"><p class="lx-note">{{ $empty }}</p></div>
                @endforelse
            </div>
        @endforeach

        <div x-show="tab === 'unpaid'" x-cloak>
            <div class="lx-card lx-list">
                @foreach($unpaid as $course)
                    <div class="lx-item">
                        <a href="{{ route('course.show', $course->slug) }}" class="lx-thumb" tabindex="-1" aria-hidden="true">
                            @if($course->thumbnail_url)<img src="{{ $course->thumbnail_url }}" alt="" loading="lazy">@else<i class="fas fa-book-open"></i>@endif
                        </a>
                        <div style="min-width:0;">
                            <a href="{{ route('course.show', $course->slug) }}" class="lx-item-t">{{ $course->title }}</a>
                            <div class="lx-meta"><span class="lx-pill warn"><i class="fas fa-clock" aria-hidden="true"></i> Belum dibayar</span><span>Rp{{ number_format($course->price, 0, ',', '.') }}</span></div>
                        </div>
                        <a href="{{ route('course.show', $course->slug) }}" class="lx-btn warn">Bayar</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
@endsection
