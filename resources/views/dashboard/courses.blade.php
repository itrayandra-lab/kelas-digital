@extends('layouts.learner')
@section('title', 'Kelas Saya')

@php
    // Grouped by school, then program: "Sekolah Kosmetik Indonesia › Formulasi".
    $place = fn ($course) => collect([$course->category?->parent?->name, $course->category?->name])->filter()->implode(' › ') ?: 'Kelas lainnya';
    $tab = $ongoing->isNotEmpty() ? 'ongoing' : ($unpaid->isNotEmpty() ? 'unpaid' : ($finished->isNotEmpty() ? 'finished' : 'ongoing'));
@endphp

@section('content')
<div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;margin-bottom:1.25rem;">
    <div>
        <h1 class="ln-title">Kelas Saya</h1>
        <p class="ln-lead" style="margin:0;">Semua kelas yang kamu ikuti, dikelompokkan per sekolah dan program.</p>
    </div>
    <a href="{{ route('course.index') }}" class="db-btn ghost"><i class="fas fa-compass" aria-hidden="true"></i> Cari kelas lain</a>
</div>

@if($ongoing->isEmpty() && $finished->isEmpty() && $unpaid->isEmpty())
    <div class="db-empty">
        <div class="db-empty-icon"><i class="fas fa-book-open" aria-hidden="true"></i></div>
        <h2 class="db-h2" style="margin:0;">Kamu belum mengikuti kelas apa pun</h2>
        <p class="db-note" style="margin:.4rem 0 1.1rem;">Pilih kelas pertamamu dari katalog. Ada juga kelas gratis.</p>
        <a href="{{ route('course.index') }}" class="db-btn">Jelajahi Kelas</a>
    </div>
@else
    <div x-data="{ tab: '{{ $tab }}' }">
        <div class="db-tabs" role="tablist">
            <button type="button" class="db-tab" :class="tab === 'ongoing' && 'on'" :aria-pressed="tab === 'ongoing'" @click="tab = 'ongoing'">Sedang dipelajari<b>{{ $ongoing->count() }}</b></button>
            <button type="button" class="db-tab" :class="tab === 'finished' && 'on'" :aria-pressed="tab === 'finished'" @click="tab = 'finished'">Selesai<b>{{ $finished->count() }}</b></button>
            @if($unpaid->isNotEmpty())
                <button type="button" class="db-tab warn" :class="tab === 'unpaid' && 'on'" :aria-pressed="tab === 'unpaid'" @click="tab = 'unpaid'">Menunggu pembayaran<b>{{ $unpaid->count() }}</b></button>
            @endif
        </div>

        @foreach(['ongoing' => [$ongoing, 'Belum ada kelas yang sedang dipelajari.'], 'finished' => [$finished, 'Belum ada kelas yang selesai. Ayo lanjutkan belajarmu!']] as $key => [$list, $empty])
            <div x-show="tab === '{{ $key }}'" x-cloak>
                @forelse($list->groupBy(fn ($item) => $place($item['course'])) as $group => $rows)
                    <section class="db-group">
                        <h2 class="db-group-h"><i class="fas fa-school" aria-hidden="true"></i> <b>{{ $group }}</b></h2>
                        <div class="db-list">
                            @foreach($rows as $item)@include('dashboard._course-card', $item)@endforeach
                        </div>
                    </section>
                @empty
                    <p class="db-note">{{ $empty }}</p>
                @endforelse
            </div>
        @endforeach

        <div class="db-list" x-show="tab === 'unpaid'" x-cloak>
            @foreach($unpaid as $course)
                <div class="db-row">
                    <a href="{{ route('course.show', $course->slug) }}" class="db-row-thumb" tabindex="-1" aria-hidden="true">
                        @if($course->thumbnail_url)<img src="{{ $course->thumbnail_url }}" alt="" loading="lazy">@endif
                    </a>
                    <div class="db-row-info">
                        <span class="db-badge warn"><i class="fas fa-clock" aria-hidden="true"></i> Belum dibayar</span>
                        <h3 class="db-row-title"><a href="{{ route('course.show', $course->slug) }}">{{ $course->title }}</a></h3>
                        <div class="db-row-next">{{ $place($course) }} · Rp{{ number_format($course->price, 0, ',', '.') }}</div>
                    </div>
                    <a href="{{ route('course.show', $course->slug) }}" class="db-btn warn">Selesaikan Pembayaran</a>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection
