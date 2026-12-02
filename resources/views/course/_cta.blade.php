{{-- The one call-to-action for a course, shared by the sticky card and the mobile bottom bar. --}}
@php
    // A started checkout leaves the enrollment pending; "Mulai gratis" rows stay active until then.
    $isPending = $userEnrollment && $userEnrollment->payment_status === 'pending' && $userEnrollment->status === 'pending' && ! $course->isFreeClass();
    $partlyFree = $course->isPartlyFree();
    
    // Check if this is an internship assessment course (by user internship_position)
    $isInternshipAssessment = auth()->user() && auth()->user()->internship_position !== null;
    $startButtonText = $isInternshipAssessment ? 'Mulai Tes' : 'Mulai Belajar';
    
    // Check if assessment schedule has started (for internship assessment courses)
    $assessmentStarted = true;
    $assessmentMessage = '';
    if ($isInternshipAssessment && $course->assessment_start_datetime) {
        $now = now();
        if ($now < $course->assessment_start_datetime) {
            $assessmentStarted = false;
            $assessmentMessage = 'Assessment belum dimulai';
        } elseif ($course->assessment_end_datetime && $now > $course->assessment_end_datetime) {
            $assessmentStarted = false;
            $assessmentMessage = 'Assessment sudah berakhir';
        }
    }
@endphp

@guest
    <a href="{{ route('login') }}" class="cta-btn">{{ $course->isFreeClass() ? 'Login untuk Daftar Gratis' : ($partlyFree ? 'Login untuk Mulai Gratis' : 'Login untuk Membeli') }}</a>
@else
    @if($progress?->reviewer)
        <a href="{{ route('course.learn', $course->slug) }}" class="cta-btn"><i class="fas fa-eye"></i> Lihat Isi Kelas</a>
    @elseif($isInternshipAssessment && !$assessmentStarted)
        {{-- Assessment belum mulai atau sudah berakhir --}}
        <button type="button" class="cta-btn" disabled style="opacity:.6;cursor:not-allowed;">Belum Mulai</button>
        <p style="font-size:.8rem;color:#d97706;text-align:center;margin-top:.5rem;"><i class="fas fa-info-circle"></i> {{ $assessmentMessage }}</p>
    @elseif($userHasAccess)
        @if($progress?->isCourseFinished())
            <a href="{{ route('course.completed', $course->slug) }}" class="cta-btn cta-success"><i class="fas fa-trophy"></i> Lihat Hasil</a>
        @else
            <a href="{{ route('course.learn', $course->slug) }}" class="cta-btn"><i class="fas fa-play"></i> {{ ($progress?->percent() ?? 0) > 0 ? ($isInternshipAssessment ? 'Lanjut Tes' : 'Lanjut Belajar') : $startButtonText }}</a>
        @endif
    @elseif($course->isFreeClass())
        @if($isInternshipAssessment && !$assessmentStarted)
            <button type="button" class="cta-btn" disabled style="opacity:.6;cursor:not-allowed;">Belum Mulai</button>
            <p style="font-size:.8rem;color:#d97706;text-align:center;margin-top:.5rem;"><i class="fas fa-info-circle"></i> {{ $assessmentMessage }}</p>
        @else
            <form method="POST" action="{{ route('course.enroll', $course->slug) }}" style="margin:0;">
                @csrf
                <button type="submit" class="cta-btn">Daftar Gratis</button>
            </form>
        @endif
    @elseif($partlyFree)
        @if($progress?->isCourseFinished())
            <a href="{{ route('course.completed', $course->slug) }}" class="cta-btn cta-success"><i class="fas fa-trophy"></i> Lihat Hasil</a>
        @elseif($progress)
            <a href="{{ route('course.learn', $course->slug) }}" class="cta-btn"><i class="fas fa-play"></i> {{ $progress->percent() > 0 ? 'Lanjut Belajar' : $startButtonText }}</a>
        @else
            <form method="POST" action="{{ route('course.enroll', $course->slug) }}" style="margin:0;">
                @csrf
                <button type="submit" class="cta-btn">Mulai Gratis</button>
            </form>
        @endif
        {{-- Buying shows up once the free modules are done (or a payment was started), not on first visit. --}}
        @if($isPending || $progress?->needsPayment())
            <button type="button" class="cta-btn cta-outline btn-pay" data-slug="{{ $course->slug }}">{{ $isPending ? 'Selesaikan Pembayaran' : 'Lanjutkan ke Modul Berbayar' }}</button>
        @endif
    @elseif($isPending)
        <button type="button" class="cta-btn cta-warn btn-pay" data-slug="{{ $course->slug }}"><i class="fas fa-credit-card"></i> Selesaikan Pembayaran</button>
    @else
        <button type="button" class="cta-btn btn-pay" data-slug="{{ $course->slug }}">Beli Sekarang</button>
    @endif
@endguest
