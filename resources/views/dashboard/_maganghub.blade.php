{{-- Expects: $course, the MagangHub assessment an intern hasn't joined yet --}}
<div class="db-row">
    <div class="db-row-thumb" aria-hidden="true" style="display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.6rem;"><i class="fas fa-clipboard-check"></i></div>
    <div class="db-row-info">
        <span class="db-badge warn"><i class="fas fa-bell" aria-hidden="true"></i> Belum didaftarkan</span>
        <h3 class="db-row-title"><a href="{{ route('course.show', $course->slug) }}">{{ $course->title }}</a></h3>
        <div class="db-row-next">Daftarkan dirimu untuk mengikuti assessment program magang.</div>
    </div>
    <a href="{{ route('course.show', $course->slug) }}" class="db-btn">Daftar</a>
</div>
