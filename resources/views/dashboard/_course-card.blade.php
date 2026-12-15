{{-- Expects: $course, $progress --}}
@php
    $percent = $progress->percent();
    $done = $progress->isCourseFinished();
@endphp
<div class="lx-item">
    <a href="{{ route('course.show', $course->slug) }}" class="lx-thumb" tabindex="-1" aria-hidden="true">
        @if($course->thumbnail_url)<img src="{{ $course->thumbnail_url }}" alt="" loading="lazy">@else<i class="fas fa-book-open"></i>@endif
    </a>
    <div style="min-width:0;">
        <a href="{{ route('course.show', $course->slug) }}" class="lx-item-t">{{ $course->title }}</a>
        <div class="lx-meta">
            @if($done)<span class="lx-pill done"><i class="fas fa-check" aria-hidden="true"></i> Selesai</span>@else<span>Berikutnya: {{ $progress->nextStepLabel() }}</span>@endif
        </div>
        <div class="lx-bar {{ $done ? 'done' : '' }}"><div><div style="width:{{ $percent }}%"></div></div>{{ $percent }}%</div>
    </div>
    <a href="{{ route('course.learn', $course->slug) }}" class="lx-btn {{ $done || $percent > 0 ? 'ghost' : '' }}" aria-label="{{ ($done ? 'Lihat hasil ' : ($percent > 0 ? 'Lanjut ' : 'Mulai ')).$course->title }}">
        {{ $done ? 'Lihat Hasil' : ($percent > 0 ? 'Lanjut' : 'Mulai') }}
    </a>
</div>
