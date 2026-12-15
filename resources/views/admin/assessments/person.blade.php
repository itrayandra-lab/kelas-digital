@extends('layouts.admin')

@section('title', $user->name.' — '.$assessment->title)

{{-- Expects $assessment (with sections), $user (with employee), $forms and $attempts keyed by section id, $questions grouped by section id, $formSteps. --}}
@section('content')
@php $employee = $user->employee; @endphp

<a href="{{ route('admin.assessments.answers', $assessment) }}" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700">
    <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Kembali ke daftar peserta
</a>

<header class="mt-2 mb-6 bg-white rounded-lg shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">{{ $user->name }}</h1>
        <p class="mt-1 text-gray-600">
            {{ collect([$employee ? 'ID '.$employee->code : null, $employee?->division, $employee?->company])->filter()->implode(' · ') ?: $user->email }}
        </p>
    </div>
    <nav aria-label="Lompat ke bagian" class="flex flex-wrap gap-2">
        @foreach ($assessment->sections as $section)
            <a href="#bagian-{{ $section->id }}" class="px-3 py-1.5 rounded-full bg-gray-100 text-sm font-medium text-gray-700 hover:bg-gray-200">{{ $section->title }}</a>
        @endforeach
    </nav>
</header>

@foreach ($assessment->sections as $section)
    <section id="bagian-{{ $section->id }}" class="mb-8 scroll-mt-6" aria-labelledby="judul-{{ $section->id }}">
        @if ($section->is_profiling)
            @php $form = $forms->get($section->id); @endphp
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                <h2 id="judul-{{ $section->id }}" class="text-xl font-bold text-gray-900">{{ $section->title }}</h2>
                <span class="text-sm {{ $form?->submitted_at ? 'text-green-700' : 'text-gray-500' }}">
                    @if ($form?->submitted_at) <i class="fas fa-check mr-1" aria-hidden="true"></i>Terkirim {{ $form->submitted_at->translatedFormat('j M Y, H.i') }}
                    @elseif ($form) Belum dikirim, baru sampai langkah {{ $form->step + 1 }} dari {{ count($formSteps) }}
                    @else Belum diisi @endif
                </span>
            </div>
            @if ($form)
                <p class="mb-4 text-sm text-gray-600">Tidak ada jawaban benar atau salah. Ini pengakuan karyawan sendiri; kemampuan perlu dicek dengan bukti kerja, dan harapan bukan janji perusahaan.</p>
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($formSteps as $step)
                        <article class="bg-white rounded-lg shadow-sm p-5 {{ collect($step['questions'])->contains('type', 'matrix') ? 'lg:col-span-2' : '' }}">
                            <h3 class="text-base font-bold text-primary-700 mb-3">{{ $step['title'] }}</h3>
                            <dl class="space-y-4">
                                @foreach ($step['questions'] as $q)
                                    @php $answer = $form->answerFor($q); @endphp
                                    <div>
                                        <dt class="text-sm font-semibold text-gray-600">{{ (int) substr($q['id'], 1) }}. {{ $q['text'] }}</dt>
                                        <dd class="mt-1 text-base text-gray-900">
                                            @if ($q['type'] === 'matrix')
                                                <table class="w-full text-sm mt-1">
                                                    @foreach ($answer as $row => $level)
                                                        <tr class="border-t border-gray-100"><th scope="row" class="py-1.5 pr-4 text-left font-normal text-gray-700">{{ $row }}</th><td class="py-1.5 font-semibold">{{ $level ?? '–' }}</td></tr>
                                                    @endforeach
                                                </table>
                                            @elseif (is_array($answer))
                                                @forelse ($answer as $item)
                                                    <span class="inline-block mr-1 mb-1 px-2.5 py-1 rounded-full bg-blue-50 text-blue-800 text-sm">{{ $item }}</span>
                                                @empty
                                                    <span class="text-gray-400">Tidak dijawab</span>
                                                @endforelse
                                            @elseif (filled($answer))
                                                <p class="whitespace-pre-line leading-relaxed">{{ $answer }}</p>
                                            @else
                                                <span class="text-gray-400">Tidak dijawab</span>
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </article>
                    @endforeach
                </div>
            @endif
        @else
            @php
                $attempt = $attempts->get($section->id);
                $list = $questions->get($section->id, collect());
                $given = $attempt?->answers ?? [];
                $marks = (array) ($attempt?->essay_marks ?? []);
                $choice = $list->where('type', '!=', 'essay');
            @endphp
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                <h2 id="judul-{{ $section->id }}" class="text-xl font-bold text-gray-900">{{ $section->title }}</h2>
                <span class="text-sm text-gray-600">
                    @if (! $attempt) Belum dikerjakan
                    @elseif ($attempt->isInProgress()) Sedang dikerjakan, soal {{ $attempt->current_index + 1 }} dari {{ $list->count() }}
                    @else
                        @if ($choice->isNotEmpty())<b class="text-gray-900">Nilai pilihan {{ round($choice->sum(fn ($q) => $q->scoreFor($given[$q->id] ?? null)) / $choice->count() * 100) }}%</b> · @endif
                        {{ count(array_filter($given, fn ($a) => filled($a))) }} dari {{ $list->count() }} dijawab
                    @endif
                    @if ($attempt?->violations) · <span class="text-amber-700">{{ $attempt->violations }} peringatan keluar layar</span>@endif
                    @if ($attempt?->restarts) · <span class="text-red-700">diulang {{ $attempt->restarts }}×</span>@endif
                </span>
            </div>
            @if ($attempt)
                <ol class="space-y-3">
                    @foreach ($list as $q)
                        @php
                            $answer = $given[$q->id] ?? null;
                            $picked = collect((array) $answer)->map(fn ($id) => (int) $id);
                        @endphp
                        <li class="bg-white rounded-lg shadow-sm p-4">
                            <p class="text-sm text-gray-500 font-semibold">Soal {{ $loop->iteration }}</p>
                            <div class="mt-1 text-gray-900 leading-relaxed">{!! nl2br(e(strip_tags($q->question))) !!}</div>
                            @if ($q->type === 'essay')
                                <div class="mt-3 p-3 rounded-lg bg-gray-50 border border-gray-200 whitespace-pre-line">{{ filled($answer) ? $answer : 'Tidak dijawab' }}</div>
                                <p class="mt-2 text-sm {{ array_key_exists($q->id, $marks) ? 'text-gray-700' : 'text-purple-700' }}">
                                    {{ array_key_exists($q->id, $marks) ? 'Nilai essay: '.round($marks[$q->id] * 100).'%' : 'Belum dinilai.' }}
                                    <a href="{{ route('admin.curriculum.show', $assessment) }}?tab=jawaban" class="font-semibold text-primary-700 hover:underline">Nilai essay</a>
                                </p>
                            @else
                                <ul class="mt-3 space-y-1.5">
                                    @foreach ($q->options as $option)
                                        @php $mine = $picked->contains($option->id); @endphp
                                        <li class="flex items-start gap-2 px-3 py-2 rounded-lg text-sm {{ $mine ? ($option->is_correct || $q->type === 'scale' ? 'bg-green-50 ring-1 ring-green-300' : 'bg-red-50 ring-1 ring-red-300') : '' }}">
                                            <span class="w-5 shrink-0 text-center" aria-hidden="true">
                                                @if ($mine)<i class="fas fa-circle-dot {{ $option->is_correct || $q->type === 'scale' ? 'text-green-600' : 'text-red-600' }}"></i>@elseif ($option->is_correct)<i class="fas fa-check text-green-600"></i>@endif
                                            </span>
                                            <span class="flex-1">{{ $option->text }}
                                                @if ($mine)<b class="ml-1">(dipilih)</b>@endif
                                                @if ($option->is_correct && $q->type !== 'scale')<span class="ml-1 text-green-700">(kunci)</span>@endif
                                                @if ($q->type === 'scale')<span class="ml-1 text-gray-500">skor {{ $option->score }}</span>@endif
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($picked->isEmpty())<p class="mt-2 text-sm text-gray-500">Tidak dijawab (waktu habis).</p>@endif
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        @endif
    </section>
@endforeach
@endsection
