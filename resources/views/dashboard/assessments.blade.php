@extends('layouts.learner')
@section('title', 'Assessment')

@section('content')
<div class="lx-head">
    <div>
        <h1 class="lx-title">Assessment</h1>
        <p class="lx-lead">Tes yang diberikan untukmu. Hasil tidak ditampilkan di layar; penyelenggara yang menyampaikan tindak lanjutnya.</p>
    </div>
</div>

<form method="POST" action="{{ route('assessment.join.submit') }}" onsubmit="this.querySelector('button').disabled = true" class="lx-card" style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:.75rem 1rem;padding:1.1rem 1.25rem;margin-bottom:1.5rem">
    @csrf
    <div style="flex:1 1 16rem">
        <label for="kode-akses" style="display:block;font-weight:700;margin-bottom:.15rem"><i class="fas fa-key" aria-hidden="true" style="color:var(--blue);margin-right:.35rem"></i>Punya kode akses dari panitia?</label>
        <p class="lx-note" style="margin:0 0 .5rem">Ketik di sini, assessment-nya langsung terbuka.</p>
        <input type="text" name="kode" id="kode-akses" required maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="RAYA-7KQ2M"
            value="{{ old('kode') }}" style="width:100%;min-height:46px;padding:.6rem .9rem;border:1px solid var(--border);border-radius:12px;font:inherit;font-family:ui-monospace,monospace;letter-spacing:.06em;text-transform:uppercase">
        @error('kode')<p role="alert" style="margin:.4rem 0 0;color:#dc2626;font-size:.85rem">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="lx-btn" style="min-height:46px">Masuk assessment</button>
</form>

@if($items->isEmpty() && ! $maganghubCourse)
    <div class="lx-card lx-empty">
        <div class="lx-empty-i"><i class="fas fa-clipboard-check" aria-hidden="true"></i></div>
        <h2>Belum ada assessment untukmu</h2>
        <p class="lx-note">Kalau kantor atau kampusmu mengadakan assessment, tesnya akan muncul di sini.<br>Punya kode akses? Ketik di kotak di atas.</p>
    </div>
@else
    @php [$done, $open] = $items->partition(fn ($item) => $item['progress']->isCourseFinished()); @endphp
    @if($open->isNotEmpty() || $maganghubCourse)
        <section class="lx-sec">
            <h2 class="lx-h2">Belum selesai</h2>
            <div class="lx-card lx-list">
                @if($maganghubCourse)@include('dashboard._maganghub', ['course' => $maganghubCourse])@endif
                @foreach($open as $item)@include('dashboard._assessment-row', $item + ['score' => $scores->get($item['course']->id)])@endforeach
            </div>
        </section>
    @endif
    @if($done->isNotEmpty())
        <section class="lx-sec">
            <h2 class="lx-h2">Sudah selesai</h2>
            <div class="lx-card lx-list">
                @foreach($done as $item)@include('dashboard._assessment-row', $item + ['score' => $scores->get($item['course']->id)])@endforeach
            </div>
        </section>
    @endif
@endif
@endsection
