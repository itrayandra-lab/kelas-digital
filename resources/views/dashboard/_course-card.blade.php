{{-- Expects: $course, $progress --}}
@php 
    $percent = $progress->percent(); 
    $done = $progress->isCourseFinished();
    $isInternshipAssessment = auth()->user()->internship_position !== null;
    
    // For internship users, check if they have submitted the assessment
    $hasSubmittedAssessment = false;
    if ($isInternshipAssessment) {
        $hasSubmittedAssessment = \App\Models\QuizAttempt::where('user_id', auth()->id())
            ->where('course_id', $course->id)
            ->where('kind', 'post')
            ->where('status', '!=', 'in_progress')
            ->exists();
    }
@endphp
<div class="db-row">
    <a href="{{ route('course.show', $course->slug) }}" class="db-row-thumb" tabindex="-1" aria-hidden="true">
        @if($course->thumbnail_url)<img src="{{ $course->thumbnail_url }}" alt="" loading="lazy">@endif
    </a>
    <div class="db-row-info">
        @if($done)
            <span class="db-badge done"><i class="fas fa-check" aria-hidden="true"></i> Selesai</span>
        @elseif($course->category)
            <div class="db-cat">{{ $course->category->name }}</div>
        @endif
        <h3 class="db-row-title"><a href="{{ route('course.show', $course->slug) }}">{{ $course->title }}</a></h3>
        
        @if($isInternshipAssessment)
            {{-- For internship/magang users: show assessment status instead of percentage --}}
            <div class="db-row-next" title="">
                @if($hasSubmittedAssessment)
                    <i class="fas fa-hourglass-half" style="color:#d97706;margin-right:.3rem;"></i>Assessment sedang diproses
                @else
                    Assessment siap untuk dikerjakan
                @endif
            </div>
            <div class="db-prog-line" style="visibility:hidden;height:0;margin:0;">
                <div class="db-prog" style="width:0%"></div>
                <strong>-</strong>
            </div>
        @else
            {{-- For regular users: show percentage as before --}}
            <div class="db-row-next" title="{{ $done ? '' : $progress->nextStepLabel() }}">{{ $done ? 'Kelas sudah selesai. Selamat!' : 'Berikutnya: '.$progress->nextStepLabel() }}</div>
            <div class="db-prog-line">
                <div class="db-prog {{ $done ? 'done' : '' }}"><div style="width:{{ $percent }}%"></div></div>
                <strong>{{ $percent }}%</strong>
            </div>
        @endif
    </div>
    
    <a href="{{ route('course.learn', $course->slug) }}" class="db-btn {{ ($done || $percent > 0 || ($isInternshipAssessment && $hasSubmittedAssessment)) ? 'ghost' : '' }}" aria-label="{{ ($done ? 'Lihat hasil ' : ($percent > 0 || ($isInternshipAssessment && $hasSubmittedAssessment) ? 'Lanjut ' : 'Mulai ')).$course->title }}">
        @if($isInternshipAssessment)
            @if($hasSubmittedAssessment)
                Lihat Status
            @else
                Mulai
            @endif
        @else
            {{ $done ? 'Lihat Hasil' : ($percent > 0 ? 'Lanjut' : 'Mulai') }}
        @endif
    </a>
</div>
