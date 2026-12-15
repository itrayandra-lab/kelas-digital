@extends('layouts.learner')
@section('title', 'Assessment')

@section('content')
<div class="lx-head">
    <div>
        <h1 class="lx-title">Assessment</h1>
        <p class="lx-lead">Tes yang diberikan untukmu. Nilai muncul di sini setelah dinilai.</p>
    </div>
</div>

@if($items->isEmpty() && ! $maganghubCourse)
    <div class="lx-card lx-empty">
        <div class="lx-empty-i"><i class="fas fa-clipboard-check" aria-hidden="true"></i></div>
        <h2>Belum ada assessment untukmu</h2>
        <p class="lx-note">Kalau kantor atau kampusmu mengadakan assessment, tesnya akan muncul di sini.<br>Punya kode akses dari panitia? Buka halaman assessment-nya, lalu masukkan kodenya.</p>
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
