@extends('layouts.app')
@section('focus', '1')

@php $isAssessment = $course->is_assessment; @endphp

@section('seo')
    <title>{{ ($kind === 'pre' ? 'Pre-test' : ($isAssessment ? 'Assessment' : 'Post-test')).' '.$section->title.' — '.$course->title }} - Ray Academy</title>
    <meta name="robots" content="noindex">
@endsection

@section('content')
@php
    $choiceSeconds = \App\Models\QuizAttempt::rule('choice_seconds');
    $essayMinutes = \App\Models\QuizAttempt::rule('essay_seconds') / 60;
    $hasEssay = $questions->contains('type', 'essay');
    $totalMinutes = \App\Models\QuizAttempt::minutesFor($questions);

    $passedBefore = $kind === 'post' && $progress->postTestPassed($section);
    $attemptedBefore = $kind === 'post' && $history->isNotEmpty();
    // For internship assessment, cannot retake after any attempt (passed or not)
    $canRetake = !($isAssessment && $attemptedBefore);
@endphp
<x-classroom :course="$course" :progress="$progress" :current="$kind.'-'.$section->id">
        @include('tests._header')

        @if($pending)
            @if($isAssessment)
                {{-- For internship assessment: simple completion message without scores --}}
                <div style="background:#fff;border:1.5px solid var(--border);border-radius:16px;padding:2.5rem 1.5rem;text-align:center;">
                    <div style="width:72px;height:72px;border-radius:50%;background:#dbeafe;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
                        <i class="fas fa-check" style="font-size:1.8rem;color:#0284c7;"></i>
                    </div>
                    <h2 style="font-family:'Sora',sans-serif;font-size:1.25rem;font-weight:800;color:var(--ink);">Assessment Selesai</h2>
                    <p style="font-size:.9rem;color:var(--muted);margin:.5rem auto 1.5rem;max-width:500px;line-height:1.7;">
                        Terima kasih, jawaban Anda untuk bagian ini sudah tersimpan.
                        <br><br>
                        <strong>Lanjut ke bagian berikutnya</strong>
                    </p>
                    <a href="{{ route('course.learn', $course->slug) }}" style="display:inline-block;padding:.75rem 1.5rem;background:var(--blue);color:#fff;font-weight:700;border-radius:10px;text-decoration:none;margin-right:.5rem;"><i class="fas fa-arrow-right"></i> Lanjut ke bagian berikutnya</a>
                    <a href="{{ route('dashboard') }}" style="display:inline-block;padding:.75rem 1.5rem;background:var(--surf);color:var(--ink);font-weight:700;border-radius:10px;text-decoration:none;border:1px solid var(--border);">Ke Dashboard</a>
                </div>
            @else
                {{-- For regular courses: show verification message --}}
                <div style="background:#fff;border:1.5px solid var(--border);border-radius:16px;padding:2.5rem 1.5rem;text-align:center;">
                    <div style="width:72px;height:72px;border-radius:50%;background:#fef3c7;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
                        <i class="fas fa-hourglass-half" style="font-size:1.8rem;color:#d97706;"></i>
                    </div>
                    <h2 style="font-family:'Sora',sans-serif;font-size:1.25rem;font-weight:800;color:var(--ink);">Hasilmu sedang diverifikasi</h2>
                    <p style="font-size:.9rem;color:var(--muted);margin:.5rem auto 0;max-width:460px;">
                        Jawabanmu sudah terkirim. Jawaban essay sedang diperiksa, jadi nilainya belum bisa ditampilkan.
                        Cek lagi halaman ini atau <strong>Kursus Saya</strong> nanti.
                    </p>
                    <a href="{{ route('dashboard') }}" style="display:inline-block;margin-top:1.25rem;padding:.75rem 1.5rem;background:var(--blue);color:#fff;font-weight:700;border-radius:10px;text-decoration:none;">Ke Kursus Saya</a>
                </div>
            @endif
        @else
            <div style="background:#fff;border:1.5px solid var(--border);border-radius:16px;padding:1.75rem;">
                @if(!$isAssessment)
                    <p style="font-size:.95rem;color:var(--ink-2);line-height:1.7;">
                        @if($kind === 'pre')
                            Pre-test mengukur pemahaman awalmu sebelum mempelajari modul ini. Nilainya tidak menentukan kelulusan.
                        @else
                            Post-test menguji pemahamanmu setelah mempelajari modul ini. Kamu perlu nilai minimal
                            <strong>{{ $course->post_test_pass_score }}</strong> untuk membuka modul berikutnya.
                        @endif
                    </p>

                    <div style="background:var(--surf);border-radius:12px;padding:1rem 1.1rem;margin-top:1.1rem;">
                        <div style="font-size:.8rem;font-weight:700;color:var(--ink);margin-bottom:.4rem;">
                            {{ $kind === 'pre' ? 'Materi yang akan dibahas di modul ini' : 'Materi yang diuji' }}
                        </div>
                        <ol style="font-size:.85rem;color:var(--ink-2);line-height:1.8;padding-left:1.2rem;list-style:decimal;">
                            @foreach($section->lessons as $lesson)
                                <li>{{ $lesson->title }} <span style="color:var(--muted);">({{ $lesson->isVideo() ? 'video' : ($lesson->isPdf() ? 'PDF' : 'bacaan') }})</span></li>
                            @endforeach
                        </ol>
                    </div>
                    <div data-tour="test-stats" style="display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem;margin:1.25rem 0;">
                        <div style="background:var(--surf);border-radius:12px;padding:.9rem;text-align:center;">
                            <div style="font-family:'Sora',sans-serif;font-size:1.4rem;font-weight:800;color:var(--ink);">{{ $questions->count() }}</div>
                            <div style="font-size:.75rem;color:var(--muted);">soal</div>
                        </div>
                        <div style="background:var(--surf);border-radius:12px;padding:.9rem;text-align:center;">
                            <div style="font-family:'Sora',sans-serif;font-size:1.4rem;font-weight:800;color:var(--ink);">{{ $totalMinutes }}</div>
                            <div style="font-size:.75rem;color:var(--muted);">menit total</div>
                        </div>
                        <div style="background:var(--surf);border-radius:12px;padding:.9rem;text-align:center;">
                            <div style="font-family:'Sora',sans-serif;font-size:1.4rem;font-weight:800;color:var(--ink);">{{ $kind === 'pre' ? '-' : $course->post_test_pass_score }}</div>
                            <div style="font-size:.75rem;color:var(--muted);">nilai lulus</div>
                        </div>
                    </div>

                    <div style="font-size:.8rem;font-weight:700;color:var(--ink);margin-bottom:.3rem;">Tata cara</div>
                    <ul data-tour="test-rules" style="font-size:.85rem;color:var(--ink-2);line-height:1.9;padding-left:1.1rem;list-style:disc;">
                        <li>Soal muncul satu per satu. Kamu tidak bisa kembali ke soal sebelumnya.</li>
                        <li>Setiap soal pilihan punya waktu {{ $choiceSeconds }} detik{{ $hasEssay ? ', dan setiap soal essay '.$essayMinutes.' menit' : '' }}. Kalau waktunya habis, soal itu dianggap kosong dan langsung lanjut.</li>
                        <li>Sudah yakin dengan jawabanmu? Klik <strong>Lanjut</strong> tanpa menunggu waktu habis.</li>
                        <li>Me-refresh atau menutup halaman tidak menghentikan waktu.</li>
                        <li>Tes bisa diulang {{ \App\Models\QuizAttempt::rule('retake_minutes') }} menit setelah percobaan terakhir selesai.{{ $kind === 'post' ? ' Nilai resminya diambil dari percobaan pertama yang lulus.' : ' Nilai awalnya tetap dari pre-test pertama.' }}</li>
                        @php $usesPoints = \App\Models\QuizAttempt::usesPoints($questions, $course); @endphp
                        @if($usesPoints)<li>Nilai dihitung dari jumlah poin: {{ $questions->groupBy('type')->map(fn ($qs, $type) => $qs->count().' soal '.['single' => 'pilih 1 jawaban', 'multiple' => 'pilih beberapa jawaban', 'true_false' => 'benar/salah', 'essay' => 'essay'][$type].' ('.$qs->sum(fn ($q) => $q->points ?? 1).' poin)')->implode(', ') }}. Jawaban yang benar sebagian tetap dapat poin, dan salah pilih tidak mengurangi poin.</li>@endif
                        @if($hasEssay)
                            <li>Jawaban essay dibandingkan dengan kunci jawaban pengajar, bukan dinilai dari panjang tulisan atau tata bahasa. Nilainya muncul beberapa menit setelah tes selesai.</li>
                            @if($kind === 'post' && ! $usesPoints && ! $course->is_assessment && $questions->contains(fn ($q) => $q->type !== 'essay'))<li>Nilai akhir post-test: soal pilihan {{ 100 - $course->essay_weight }}% dan essay {{ $course->essay_weight }}%.</li>@endif
                        @endif
                    </ul>
                @else
                    {{-- For internship assessment: show waiting for approval only if already attempted --}}
                    @if($history->isNotEmpty())
                        <div style="background:#fff;border:1.5px solid var(--border);border-radius:16px;padding:2.5rem 1.5rem;text-align:center;">
                            <div style="width:72px;height:72px;border-radius:50%;background:#dbeafe;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
                                <i class="fas fa-check" style="font-size:1.8rem;color:#0284c7;"></i>
                            </div>
                            <h2 style="font-family:'Sora',sans-serif;font-size:1.5rem;font-weight:800;color:var(--ink);margin-bottom:0.5rem;">Assessment Selesai</h2>
                            <p style="font-size:.95rem;color:var(--ink-2);margin:0;line-height:1.7;">
                                Jawaban Anda sudah tersimpan. Silakan lanjut ke bagian berikutnya.
                            </p>
                        </div>
                    @else
                        {{-- For internship assessment before first attempt: show intro message --}}
                        <div style="background:#f0f9ff;border:1.5px solid #bfdbfe;border-radius:16px;padding:2rem 1.5rem;text-align:center;margin-bottom:1.5rem;">
                            <h3 style="font-family:'Sora',sans-serif;font-size:1.25rem;font-weight:800;color:var(--ink);margin-bottom:0.75rem;">Siap Mengerjakan Assessment?</h3>
                            <p style="font-size:1rem;color:var(--ink-2);line-height:1.8;margin:0;">
                                Silakan selesaikan assessment ini dengan sebaik-baiknya. Jawaban Anda akan dievaluasi oleh tim penyelenggara.
                            </p>
                        </div>
                    @endif
                @endif

                @if($history->isNotEmpty())
                    @if($kind === 'pre')
                        <div style="background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;border-radius:10px;padding:.75rem 1rem;font-size:.875rem;margin-top:1rem;">
                            Nilai pre-test pertamamu, <strong>{{ $progress->firstScore($section, 'pre') ?? '-' }}</strong>, tetap tercatat sebagai nilai awal. Mengulang pre-test hanya untuk latihan.
                        </div>
                    @elseif($passedBefore)
                        @if($isAssessment)
                            {{-- For internship assessment, show completion without scores --}}
                            <div style="background:#dbeafe;color:#0284c7;border:1px solid #0284c7;border-radius:10px;padding:1.25rem 1rem;font-size:.875rem;margin-top:1rem;line-height:1.6;">
                                <div style="display:flex;align-items:flex-start;gap:.75rem;">
                                    <i class="fas fa-check-circle" style="margin-top:.2rem;flex-shrink:0;font-size:1.3rem;"></i>
                                    <div>
                                        <strong style="display:block;margin-bottom:.4rem;">Assessment Selesai</strong>
                                        <p style="margin:0;">Jawaban Anda sudah tersimpan. Silakan lanjut ke bagian berikutnya.</p>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div style="background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;border-radius:10px;padding:.75rem 1rem;font-size:.875rem;margin-top:1rem;">
                                Kamu sudah lulus post-test ini. Nilai resmimu <strong>{{ $progress->postScore($section) }}</strong>, dari percobaan pertama yang lulus.
                                Percobaan berikutnya dihitung sebagai latihan, jadi tidak mengubah nilai resmi maupun progresmu.
                            </div>
                        @endif
                    @elseif(! $lastAttempt->isPending())
                        @if($isAssessment)
                            {{-- For internship assessment, show simple message without scores --}}
                            <div style="background:#f0f9ff;color:#1e40af;border:1px solid #bfdbfe;border-radius:10px;padding:1.25rem 1rem;font-size:.875rem;margin-top:1rem;line-height:1.6;">
                                <div style="display:flex;align-items:flex-start;gap:.75rem;">
                                    <i class="fas fa-info-circle" style="margin-top:.2rem;flex-shrink:0;"></i>
                                    <div>
                                        <strong style="display:block;margin-bottom:.4rem;">Assessment Selesai</strong>
                                        <p style="margin:0;">Jawaban Anda sudah tersimpan. Silakan lanjut ke bagian berikutnya.</p>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div style="background:#fff7ed;color:#9a3412;border:1px solid #fed7aa;border-radius:10px;padding:.75rem 1rem;font-size:.875rem;margin-top:1rem;">
                                Skor percobaan terakhirmu: <strong>{{ $lastAttempt->score }}</strong>. Kamu bisa mencoba lagi.
                            </div>
                        @endif
                    @endif

                    {{-- Scores only: the AI's reasons quote the answer key, and the test can be retaken. --}}
                    @if(! $isAssessment && ! $lastAttempt->isPending() && $lastAttempt->essay_rubric)
                        <div style="margin-top:1rem;border:1px solid var(--border);border-radius:12px;overflow:hidden;">
                            <div style="padding:.6rem 1rem;background:var(--surf);font-size:.8rem;font-weight:700;color:var(--ink);">Rincian nilai essay, percobaan terakhir</div>
                            @foreach(array_values($lastAttempt->essay_rubric) as $criteria)
                                <div style="padding:.6rem 1rem;border-top:1px solid var(--border);font-size:.85rem;">
                                    <div style="font-weight:700;color:var(--ink);margin-bottom:.3rem;">Essay {{ $loop->iteration }} · {{ round(\App\Support\EssayGrader::total($criteria) * 100) }}/100</div>
                                    @foreach($criteria as $c)
                                        <div style="display:flex;gap:.75rem;color:var(--ink-2);padding:.1rem 0;">
                                            <span style="flex:1;">{{ $c['name'] }} <span style="color:var(--muted);">({{ $c['weight'] }}%)</span></span>
                                            <strong style="font-variant-numeric:tabular-nums;">{{ $c['score'] }}</strong>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if(!$isAssessment && $history->isNotEmpty())
                        <div style="margin-top:1rem;border:1px solid var(--border);border-radius:12px;overflow:hidden;">
                            <div style="padding:.6rem 1rem;background:var(--surf);font-size:.8rem;font-weight:700;color:var(--ink);">Riwayat percobaan</div>
                            @foreach($history as $past)
                                <div style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;border-top:1px solid var(--border);font-size:.85rem;">
                                    <span style="color:var(--muted);width:1.5rem;">#{{ $history->count() - $loop->index }}</span>
                                    <span style="flex:1;color:var(--ink-2);">{{ $past->created_at->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                                    @if($past->isPending())
                                        <span style="color:#b45309;font-weight:600;">Menunggu penilaian</span>
                                    @else
                                        <strong style="font-family:'Sora',sans-serif;color:var(--ink);">{{ $past->score }}</strong>
                                        @if($kind === 'post')
                                            <span style="font-size:.75rem;font-weight:700;padding:.15rem .55rem;border-radius:999px;{{ $past->passed ? 'background:#dcfce7;color:#166534' : 'background:#fee2e2;color:#991b1b' }}">{{ $past->passed ? 'Lulus' : 'Belum lulus' }}</span>
                                        @endif
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif

                @if($waitSeconds && $canRetake)
                    <p id="retake-wait" style="font-size:.85rem;color:var(--muted);text-align:center;margin-top:1.25rem;">
                        <i class="fas fa-hourglass-half"></i> Kamu bisa mengulang dalam <strong id="retake-clock">{{ intdiv($waitSeconds, 60) }}:{{ str_pad($waitSeconds % 60, 2, '0', STR_PAD_LEFT) }}</strong>
                    </p>
                @endif
                @if($canRetake)
                    <form method="POST" action="{{ route('course.test.start', [$course->slug, $section, $kind]) }}" style="margin-top:{{ $waitSeconds ? '.6rem' : '1.5rem' }};"
                          onsubmit="const b = this.querySelector('button'); if (b.disabled) return false; b.disabled = true; b.textContent = 'Memulai...';">
                        @csrf
                        <button type="submit" data-tour="test-start" @disabled($waitSeconds) style="width:100%;padding:.9rem;background:var(--blue);color:#fff;font-weight:700;font-size:.95rem;border:none;border-radius:12px;cursor:pointer;{{ $waitSeconds ? 'opacity:.5;cursor:not-allowed;' : '' }}">
                            {{ $history->isNotEmpty() ? 'Ulangi' : 'Mulai' }} {{ $kind === 'pre' ? 'Pre-test' : ($isAssessment ? 'Assessment' : 'Post-test') }}
                        </button>
                    </form>
                @elseif($isAssessment && $attemptedBefore)
                    <div style="margin-top:1.5rem;padding:1rem;background:#f0f9ff;border:1px solid #bfdbfe;border-radius:12px;text-align:center;font-size:.9rem;color:#1e40af;">
                        <i class="fas fa-lock" style="margin-right:.5rem;"></i>
                        <strong>Assessment selesai</strong> dan tidak dapat diulang. Silakan lanjut ke bagian berikutnya.
                    </div>
                    <a href="{{ route('course.learn', $course->slug) }}" style="display:block;margin-top:.75rem;padding:.9rem;background:var(--blue);color:#fff;font-weight:700;font-size:.95rem;border-radius:12px;text-decoration:none;text-align:center;">
                        <i class="fas fa-arrow-right" style="margin-right:.5rem;"></i> Lanjut ke bagian berikutnya
                    </a>
                @endif
            </div>
        @endif
</x-classroom>
@endsection

@if($waitSeconds && $canRetake)
@push('scripts')
<script>
// Counts down the pause between attempts and enables the button when it ends (the server checks it again).
(function () {
    let left = {{ $waitSeconds }};
    const clock = document.getElementById('retake-clock'), btn = document.querySelector('[data-tour="test-start"]');
    const timer = setInterval(() => {
        left--;
        if (left > 0) { clock.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0'); return; }
        clearInterval(timer);
        document.getElementById('retake-wait').remove();
        btn.disabled = false; btn.style.opacity = ''; btn.style.cursor = 'pointer';
    }, 1000);
})();
</script>
@endpush
@endif

@unless($pending)
@push('scripts')
@include('partials.tour-assets')
@php
    $choiceSeconds = \App\Models\QuizAttempt::rule('choice_seconds');
    $essayMinutes = \App\Models\QuizAttempt::rule('essay_seconds') / 60;
    $hasEssay = $questions->contains('type', 'essay');
    $totalMinutes = \App\Models\QuizAttempt::minutesFor($questions);
@endphp
<script>
{{-- Shown before the first test of each kind, because the timer only starts after "Mulai". --}}
KATour.page({{ Js::from('test-'.$kind) }}, [
  { element: '[data-tour="test-stats"]', popover: { title: {{ Js::from("Waktunya {$totalMinutes} menit") }}, description: {{ Js::from("Setiap soal pilihan punya waktu {$choiceSeconds} detik".($hasEssay ? " dan setiap essay {$essayMinutes} menit" : '').". Di atas soal ada hitungan mundur. Kalau waktunya habis, soal itu dianggap kosong dan otomatis pindah ke soal berikutnya.".($kind === 'post' ? " Nilai minimal untuk lulus: {$course->post_test_pass_score}." : '')) }}, side: 'bottom' } },
  { element: '[data-tour="test-rules"]', popover: { title: 'Baca tata caranya', description: {{ Js::from('Soal muncul satu per satu dan tidak bisa kembali ke soal sebelumnya. Kalau sudah yakin, klik Lanjut tanpa menunggu waktu habis.'.($hasEssay ? ' Untuk soal essay, tulis jawaban dengan kata-katamu sendiri. Tidak perlu sama persis dengan materi; yang dinilai adalah maksudnya.' : '')) }}, side: 'top' } },
  { element: '[data-tour="test-start"]', popover: { title: 'Siap? Klik di sini', description: {{ Js::from('Waktu mulai berjalan begitu tombol ini diklik. Pastikan internet stabil dan kamu tidak sedang terburu-buru.'.($kind === 'pre' ? ' Pre-test tidak menentukan lulus atau tidak, jadi kerjakan dengan santai.' : ' Kalau belum lulus, kamu bisa mencoba lagi.')) }}, side: 'top' } }
]);
</script>
@endpush
@endunless
