{{-- Expects: $section, $kind. The question list and "add question" form of one section's pre-test or post-test. --}}
@php
    $questions = $section->questions->where('kind', $kind)->values();
    $other = $kind === 'pre' ? 'post' : 'pre';
    $otherCount = $section->questions->where('kind', $other)->when($kind === 'pre', fn ($qs) => $qs->whereIn('type', \App\Models\CourseQuestion::PRE_TYPES))->count();
    $label = fn ($k) => $k === 'pre' ? 'pre-test' : 'post-test';
    $assess = $course->is_assessment;
@endphp
<div class="border border-gray-200 rounded-lg" data-tour="{{ $kind }}-block">
    <div class="flex items-center justify-between px-3 py-2 bg-gray-50 border-b border-gray-200 rounded-t-lg">
        <div class="text-sm font-semibold text-gray-900">
            <i class="fas {{ $kind === 'pre' ? 'fa-clipboard-list text-blue-600' : 'fa-clipboard-check text-purple-600' }} mr-1"></i>
            {{ $kind === 'pre' ? 'Pre-test' : ($assess ? 'Soal' : 'Post-test') }}
            <span class="font-normal text-gray-500">· {{ $questions->count() }} soal</span>
        </div>
        @unless($assess)<span class="text-xs text-gray-500">{{ $kind === 'pre' ? 'Pilihan ganda & benar/salah' : 'Boleh essay (dinilai AI)' }}</span>@endunless
    </div>

    <div class="divide-y divide-gray-100">
        @forelse($questions as $question)
            <div x-data="{ editing: {{ old('_form') === 'question_'.$question->id ? 'true' : 'false' }} }" @close-form="editing = false">
                <div class="flex items-start gap-2 p-3">
                    <div class="flex flex-col pt-0.5">
                        <form method="POST" action="{{ route('admin.questions.move', [$question, 'up']) }}">@csrf
                            <button class="p-1.5 text-gray-400 hover:text-gray-700 disabled:opacity-30" @disabled($loop->first) aria-label="Naikkan soal"><i class="fas fa-chevron-up text-xs" aria-hidden="true"></i></button>
                        </form>
                        <form method="POST" action="{{ route('admin.questions.move', [$question, 'down']) }}">@csrf
                            <button class="p-1.5 text-gray-400 hover:text-gray-700 disabled:opacity-30" @disabled($loop->last) aria-label="Turunkan soal"><i class="fas fa-chevron-down text-xs" aria-hidden="true"></i></button>
                        </form>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs text-gray-500 mb-0.5">{{ $loop->iteration }}. {{ \App\Models\CourseQuestion::TYPES[$question->type] ?? $question->type }} · {{ \App\Models\QuizAttempt::secondsFor($question) }} detik{{ $question->points ? ' · '.$question->points.' poin' : '' }}
                            @if($question->dimension)<span class="ml-1 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700">{{ $question->dimension->name }}</span>@endif
                        </div>
                        <div class="text-sm text-gray-900">{{ $question->html() }}</div>
                        @if($question->type === 'essay')
                            <div class="mt-1 text-xs text-gray-600"><span class="font-semibold text-green-700">Kunci:</span> {{ Str::limit($question->answer_key, 140) }}</div>
                        @elseif($question->type === 'scale')
                            <div class="mt-1 text-xs text-gray-600">{{ $question->options->map(fn ($o) => $o->text.' = '.$o->score)->implode(' · ') }}</div>
                        @elseif($question->options->isNotEmpty())
                            <div class="mt-1 text-xs text-green-700"><i class="fas fa-check-circle"></i> {{ $question->options->where('is_correct', true)->pluck('text')->implode(', ') }}</div>
                        @endif
                    </div>
                    <button type="button" @click="editing = !editing" class="p-2.5 -m-1 text-sm text-gray-500 hover:text-primary-600" aria-label="Ubah soal"><i class="fas fa-pen" aria-hidden="true"></i></button>
                    <form method="POST" action="{{ route('admin.questions.destroy', $question) }}" onsubmit="return confirm('Hapus soal ini?')">
                        @csrf @method('DELETE')
                        <button class="p-2.5 -m-1 text-sm text-gray-500 hover:text-red-600" aria-label="Hapus soal"><i class="fas fa-trash" aria-hidden="true"></i></button>
                    </form>
                </div>
                <div x-show="editing" x-cloak class="px-3 pb-3 pt-2 bg-gray-50">
                    @include('admin.curriculum._question-form', [
                        'action' => route('admin.questions.update', $question),
                        'method' => 'PUT',
                        'question' => $question,
                        'formId' => 'question_'.$question->id,
                    ])
                </div>
            </div>
        @empty
            <p class="p-3 text-sm text-gray-500">Belum ada soal. Tanpa soal, {{ $assess ? 'bagian ini tidak tampil ke peserta' : $label($kind).' modul ini dilewati' }}.</p>
        @endforelse
    </div>

    <div class="p-3 border-t border-gray-100" x-data="{ adding: {{ old('_form') === 'new_question_'.$section->id.'_'.$kind ? 'true' : 'false' }} }" @close-form="adding = false">
        <button type="button" x-show="!adding" @click="adding = true" class="inline-flex items-center min-h-[44px] px-4 rounded-lg border border-primary-300 bg-primary-50 text-sm font-semibold text-primary-700 hover:bg-primary-100" data-tour="add-question">
            <i class="fas fa-plus mr-1"></i> Tambah soal{{ $assess ? '' : ' '.$label($kind) }}
        </button>
        <div x-show="adding" x-cloak>
            @include('admin.curriculum._question-form', [
                'action' => route('admin.questions.store', [$section, $kind]),
                'method' => 'POST',
                'question' => null,
                'formId' => 'new_question_'.$section->id.'_'.$kind,
            ])
        </div>

        <div x-show="!adding" class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm">
            @if($questions->isEmpty() && $otherCount)
                <form method="POST" action="{{ route('admin.questions.copy', [$section, $other]) }}">
                    @csrf
                    <button class="font-semibold text-primary-600 hover:text-primary-700"><i class="fas fa-copy mr-1"></i> Salin {{ $otherCount }} soal dari {{ $label($other) }}</button>
                </form>
            @endif
            @if($questions->isNotEmpty())
                <form method="POST" action="{{ route('admin.questions.destroy-all', [$section, $kind]) }}"
                    onsubmit="return confirm('Hapus semua {{ $questions->count() }} soal {{ $assess ? 'di bagian ini' : $label($kind).' modul ini' }}? Jawaban peserta yang sudah masuk tetap tersimpan.')">
                    @csrf @method('DELETE')
                    <button class="text-red-600 hover:text-red-700"><i class="fas fa-trash mr-1"></i> Hapus semua soal{{ $assess ? '' : ' '.$label($kind) }}</button>
                </form>
            @endif
        </div>

        @if($questions->isEmpty())
            <details x-show="!adding" class="mt-3 pt-3 border-t border-dashed border-gray-200" @if(old('_form') === 'import' || $errors->has('file')) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-gray-700 min-h-[44px] flex items-center"><i class="fas fa-file-import text-primary-600 mr-2" aria-hidden="true"></i> Impor banyak soal dari file (Excel atau Word)</summary>
            <form method="POST" action="{{ route('admin.questions.import', [$section, $kind]) }}" enctype="multipart/form-data" onsubmit="this.querySelector('button').disabled = true" class="mt-2">
                @csrf
                <label for="import-{{ $section->id }}-{{ $kind }}" class="sr-only">File soal</label>
                <ol class="mb-2 text-xs text-gray-600 list-decimal list-inside space-y-0.5">
                    <li>Unduh template:
                        <a href="{{ asset('templates/template-soal.xlsx') }}" download class="font-semibold text-green-700 underline"><i class="fas fa-file-excel" aria-hidden="true"></i> Excel</a> (paling mudah, satu baris satu soal) atau
                        <a href="{{ asset('templates/template-soal.docx') }}" download class="font-semibold text-blue-700 underline"><i class="fas fa-file-word" aria-hidden="true"></i> Word</a>.
                    </li>
                    <li>Ganti contoh soal di dalamnya dengan soal Anda. Petunjuk tiap kolom ada di sheet "Petunjuk".</li>
                    <li>Unggah file di sini. PDF juga bisa kalau ditulis dengan format yang sama seperti template Word.</li>
                </ol>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="file" id="import-{{ $section->id }}-{{ $kind }}" name="file" accept=".xlsx,.csv,.docx,.pdf" required
                        class="text-sm text-gray-700 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-primary-50 file:text-primary-700">
                    <button class="px-3 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 disabled:opacity-60 disabled:cursor-wait">Impor soal</button>
                </div>
                <p class="mt-1 text-xs text-gray-500">Kalau ada yang salah, tidak ada soal yang tersimpan dan baris yang perlu diperbaiki ditampilkan. File paket assessment lama (SOAL Q01, opsi [ A ]) juga masih bisa diunggah.</p>
            </form>
            </details>
        @endif
    </div>
</div>
