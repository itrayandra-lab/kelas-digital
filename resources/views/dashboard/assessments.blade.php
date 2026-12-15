@extends('layouts.learner')
@section('title', 'Assessment')

@section('content')
<h1 class="ln-title">Assessment</h1>
<p class="ln-lead">Tes yang diberikan untukmu. Kerjakan sampai selesai; nilai muncul di sini setelah dinilai.</p>

<div class="db-list">
    @if($maganghubCourse)
        @include('dashboard._maganghub', ['course' => $maganghubCourse])
    @endif
    @foreach($items as $item)
        @include('dashboard._assessment-row', $item + ['score' => $scores->get($item['course']->id)])
    @endforeach
</div>

@if($items->isEmpty() && ! $maganghubCourse)
    <div class="db-empty">
        <div class="db-empty-icon"><i class="fas fa-clipboard-check" aria-hidden="true"></i></div>
        <h2 class="db-h2" style="margin:0;">Belum ada assessment untukmu</h2>
        <p class="db-note" style="margin:.4rem 0 0;">Kalau kantormu mengadakan assessment, assessment itu akan muncul di sini. Punya kode akses dari panitia? Buka halaman assessment-nya lalu masukkan kodenya.</p>
    </div>
@endif
@endsection
