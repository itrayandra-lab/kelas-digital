{{-- Expects: $course, $progress, $score (latest handed-in attempt or null) --}}
@php
    $done = $progress->isCourseFinished();
    $state = $score?->isPending() ? 'wait' : ($done ? 'done' : ($progress->percent() > 0 ? 'going' : 'new'));
@endphp
<div class="db-row">
    <a href="{{ route('course.show', $course->slug) }}" class="db-row-thumb" tabindex="-1" aria-hidden="true">
        @if($course->thumbnail_url)<img src="{{ $course->thumbnail_url }}" alt="" loading="lazy">@endif
    </a>
    <div class="db-row-info">
        @switch($state)
            @case('done')<span class="db-badge done"><i class="fas fa-check" aria-hidden="true"></i> Selesai{{ $score ? ' · nilai '.$score->score : '' }}</span>@break
            @case('wait')<span class="db-badge warn"><i class="fas fa-hourglass-half" aria-hidden="true"></i> Sedang dinilai</span>@break
            @case('going')<span class="db-badge warn"><i class="fas fa-pen" aria-hidden="true"></i> Sedang dikerjakan</span>@break
            @default<span class="db-badge" style="background:#e8f4fd;color:#0d5a96;"><i class="fas fa-clipboard-check" aria-hidden="true"></i> Siap dikerjakan</span>
        @endswitch
        <h3 class="db-row-title"><a href="{{ route('course.show', $course->slug) }}">{{ $course->title }}</a></h3>
        @if(! $done)<div class="db-row-next">{{ $progress->nextStepLabel() }}</div>@endif
    </div>
    <a href="{{ route('course.learn', $course->slug) }}" class="db-btn {{ $state === 'new' ? '' : 'ghost' }}">
        {{ ['done' => 'Lihat Hasil', 'wait' => 'Lihat Status', 'going' => 'Lanjutkan', 'new' => 'Mulai'][$state] }}
    </a>
</div>
