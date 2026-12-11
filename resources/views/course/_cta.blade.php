{{-- The one call-to-action for a course, shared by the sticky card and the mobile bottom bar. --}}
@php
    // A started checkout leaves the enrollment pending; "Mulai gratis" rows stay active until then.
    $isPending = $userEnrollment && $userEnrollment->payment_status === 'pending' && $userEnrollment->status === 'pending' && ! $course->isFreeClass();
    $partlyFree = $course->isPartlyFree();
    
    $isAssessment = $course->is_assessment;
    $startButtonText = $isAssessment ? 'Mulai Tes' : 'Mulai Belajar';
    
    $assessmentStarted = true;
    $assessmentMessage = '';
    if ($isAssessment && $course->assessment_start_datetime) {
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
    @elseif($isAssessment && !$assessmentStarted)
        {{-- Assessment belum mulai atau sudah berakhir --}}
        <button type="button" class="cta-btn" disabled style="opacity:.6;cursor:not-allowed;">Belum Mulai</button>
        <p style="font-size:.8rem;color:#d97706;text-align:center;margin-top:.5rem;"><i class="fas fa-info-circle"></i> {{ $assessmentMessage }}</p>
    @elseif($userHasAccess)
        @if($progress?->isCourseFinished())
            <a href="{{ route('course.completed', $course->slug) }}" class="cta-btn cta-success"><i class="fas fa-trophy"></i> Lihat Hasil</a>
        @else
            <a href="{{ route('course.learn', $course->slug) }}" class="cta-btn"><i class="fas fa-play"></i> {{ ($progress?->percent() ?? 0) > 0 ? ($isAssessment ? 'Lanjut Tes' : 'Lanjut Belajar') : $startButtonText }}</a>
        @endif
    @elseif($course->isFreeClass())
        @if($isAssessment && !$assessmentStarted)
            <button type="button" class="cta-btn" disabled style="opacity:.6;cursor:not-allowed;">Belum Mulai</button>
            <p style="font-size:.8rem;color:#d97706;text-align:center;margin-top:.5rem;"><i class="fas fa-info-circle"></i> {{ $assessmentMessage }}</p>
        @elseif(($compact ?? false) && $course->needsAccessCode(auth()->user()))
            {{-- The phone bar is too small for the code field: send people to the one in the card. --}}
            <a href="#kode-akses" class="cta-btn" onclick="setTimeout(() => document.getElementById('kode-akses')?.focus(), 400)">Ikut Assessment</a>
        @else
            <form method="POST" action="{{ route('course.enroll', $course->slug) }}" style="margin:0;">
                @csrf
                @if($course->needsAccessCode(auth()->user()))
                    <label style="display:block;font-size:.8rem;font-weight:600;color:var(--ink,#111);margin-bottom:.5rem;">
                        Kode akses dari penyelenggara
                        <input type="text" name="kode" id="kode-akses" required autocomplete="off" spellcheck="false" maxlength="32"
                            value="{{ old('kode', session("access_code.{$course->id}")) }}"
                            style="display:block;width:100%;margin-top:.3rem;padding:.65rem .8rem;border:1px solid #d1d5db;border-radius:10px;font-size:1rem;text-transform:uppercase;">
                    </label>
                    @error('kode')<p role="alert" style="font-size:.8rem;color:#dc2626;margin:-.2rem 0 .5rem;">{{ $message }}</p>@enderror
                @endif
                <button type="submit" class="cta-btn">{{ $isAssessment ? 'Ikut Assessment' : 'Daftar Gratis' }}</button>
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
