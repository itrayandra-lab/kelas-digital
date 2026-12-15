@extends('layouts.app')
@section('focus', '1')

@section('seo')
    <title>{{ 'Selamat! — ' . $course->title }} - Ray Academy</title>
    <meta name="robots" content="noindex">
@endsection

@section('content')

<div style="background:linear-gradient(135deg,#e8f4fd 0%,#f0fdf4 100%);min-height:80vh;display:flex;align-items:center;">
    <div style="max-width:640px;margin:0 auto;padding:3rem 1.5rem;text-align:center;">
        <div style="width:88px;height:88px;border-radius:50%;background:#dcfce7;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;">
            <i class="fas fa-trophy" style="font-size:2.4rem;color:#16a34a;"></i>
        </div>
        <h1 style="font-family:'Sora',sans-serif;font-size:clamp(1.6rem,4vw,2.2rem);font-weight:800;color:var(--ink);">Selamat, {{ auth()->user()->name }}!</h1>
        @php $isAssessment = $course->is_assessment; @endphp
        @if($moreComing)
            <p style="font-size:1rem;color:var(--muted);margin-top:.75rem;">Semua modul <strong style="color:var(--ink);">{{ $course->title }}</strong> yang tersedia saat ini sudah kamu selesaikan. Modul berikutnya dibuka bertahap, jadi cek lagi kelas ini nanti.</p>
        @else
            @if($isAssessment)
                <p style="font-size:1rem;color:var(--muted);margin-top:.75rem;">Kamu telah menyelesaikan <strong style="color:var(--ink);">{{ $course->title }}</strong>.</p>
            @else
                <p style="font-size:1rem;color:var(--muted);margin-top:.75rem;">Kamu telah menyelesaikan kelas <strong style="color:var(--ink);">{{ $course->title }}</strong>.</p>
            @endif
        @endif

        @if($isAssessment)
            <p style="font-size:.92rem;color:var(--ink-2);margin-top:.75rem;line-height:1.7;background:#f0f9ff;border:1px solid #bfdbfe;border-radius:10px;padding:.85rem 1rem;">
                <i class="fas fa-envelope" style="color:#0284c7;margin-right:.4rem;"></i>
                Informasi lebih lanjut akan disampaikan melalui email.
            </p>
        @endif

        @if($progress->hasTests() && ! $isAssessment)
            <div style="background:#fff;border:1.5px solid var(--border);border-radius:14px;margin-top:2rem;overflow:hidden;text-align:left;">
                <div style="display:grid;grid-template-columns:1fr 90px 90px;padding:.7rem 1rem;background:var(--surf);font-size:.72rem;font-weight:700;color:var(--muted);text-transform:uppercase;">
                    <span>Modul</span><span style="text-align:center;">Pre-test</span><span style="text-align:center;">Post-test</span>
                </div>
                @foreach($progress->sections as $section)
                    @continue(! $progress->sectionHasTest($section, 'pre') && ! $progress->sectionHasTest($section, 'post'))
                    @php
                        $pre = $progress->firstScore($section, 'pre');
                        $post = $progress->postScore($section);
                    @endphp
                    <div style="display:grid;grid-template-columns:1fr 90px 90px;padding:.75rem 1rem;border-top:1px solid var(--border);font-size:.9rem;align-items:center;">
                        <span style="color:var(--ink);">{{ $section->title }}</span>
                        <span style="text-align:center;font-family:'Sora',sans-serif;font-weight:700;color:var(--ink);">{{ $pre ?? '-' }}</span>
                        <span style="text-align:center;font-family:'Sora',sans-serif;font-weight:700;color:#16a34a;">
                            {{ $post ?? '-' }}
                            @if($progress->sectionHasTest($section, 'post') && ! $isAssessment)
                                <a href="{{ route('course.test', [$course->slug, $section, 'post']) }}" style="display:block;font-family:'DM Sans',sans-serif;font-size:.72rem;font-weight:600;color:var(--blue);text-decoration:none;">Ulangi</a>
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        @endif

        <div style="display:flex;gap:.75rem;justify-content:center;margin-top:2rem;flex-wrap:wrap;">
            @if($firstLesson && ! $isAssessment)
                <a href="{{ route('course.lesson', [$course->slug, $firstLesson]) }}" style="padding:.8rem 1.5rem;background:var(--blue);color:#fff;font-weight:700;border-radius:10px;text-decoration:none;"><i class="fas fa-book-open" style="margin-right:.4rem;"></i>Ulas Materi</a>
            @endif
            <a href="{{ route('dashboard') }}" style="padding:.8rem 1.5rem;background:#fff;border:1.5px solid var(--border);color:var(--ink);font-weight:700;border-radius:10px;text-decoration:none;">Kursus Saya</a>
            <a href="{{ route('course.index') }}" style="padding:.8rem 1.5rem;background:#fff;border:1.5px solid var(--border);color:var(--ink);font-weight:700;border-radius:10px;text-decoration:none;">Jelajahi Kelas Lain</a>
        </div>
    </div>
</div>

@endsection
