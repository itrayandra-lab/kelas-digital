{{-- Expects: $course, $progress, $score (latest handed-in attempt or null) --}}
@php
    $done = $progress->isCourseFinished();
    $state = $score?->isPending() ? 'wait' : ($done ? 'done' : ($progress->percent() > 0 ? 'going' : 'new'));
@endphp
<div class="lx-item">
    <div class="lx-thumb amber" aria-hidden="true"><i class="fas fa-clipboard-check"></i></div>
    <div style="min-width:0;">
        <a href="{{ route('course.show', $course->slug) }}" class="lx-item-t">{{ $course->title }}</a>
        <div class="lx-meta">
            @switch($state)
                @case('done')<span class="lx-pill done"><i class="fas fa-check" aria-hidden="true"></i> Selesai{{ $score ? ' · nilai '.$score->score : '' }}</span>@break
                @case('wait')<span class="lx-pill warn"><i class="fas fa-hourglass-half" aria-hidden="true"></i> Sedang dinilai</span>@break
                @case('going')<span class="lx-pill warn"><i class="fas fa-pen" aria-hidden="true"></i> Sedang dikerjakan</span>@break
                @default<span class="lx-pill"><i class="fas fa-circle-play" aria-hidden="true"></i> Siap dikerjakan</span>
            @endswitch
            @if(! $done)<span>{{ $progress->nextStepLabel() }}</span>@endif
        </div>
    </div>
    <a href="{{ route('course.learn', $course->slug) }}" class="lx-btn {{ $state === 'new' ? '' : 'ghost' }}">
        {{ ['done' => 'Lihat Hasil', 'wait' => 'Lihat Status', 'going' => 'Lanjutkan', 'new' => 'Mulai'][$state] }}
    </a>
</div>
