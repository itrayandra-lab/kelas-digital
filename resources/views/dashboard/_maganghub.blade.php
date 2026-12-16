{{-- Expects: $course, the MagangHub assessment an intern hasn't joined yet --}}
<div class="lx-item">
    <div class="lx-thumb amber" aria-hidden="true"><i class="fas fa-bell"></i></div>
    <div style="min-width:0;">
        <a href="{{ route('assessment.join', ['kode' => $course->access_code]) }}" class="lx-item-t">{{ $course->title }}</a>
        <div class="lx-meta"><span class="lx-pill warn">Belum didaftarkan</span><span>Daftarkan dirimu untuk mengikuti assessment program magang.</span></div>
    </div>
    <a href="{{ route('assessment.join', ['kode' => $course->access_code]) }}" class="lx-btn">Daftar</a>
</div>
