@extends('layouts.admin')

@section('title', 'Coba soal — '.$assessment->title)

{{-- Expects $assessment and $sections (scored/unscored parts with their questions and options). Nothing is saved. --}}
@section('content')
@include('admin.assessments._steps', ['active' => 'coba'])

<div x-data="preview()" class="space-y-6">
    <div class="flex flex-wrap items-center gap-3 bg-amber-50 border border-amber-200 text-sm text-amber-900 px-4 py-3 rounded-lg">
        <span><i class="fas fa-circle-info mr-1" aria-hidden="true"></i> Mode uji coba: jawaban tidak disimpan dan tidak masuk hasil. Skor dihitung dengan aturan yang sama seperti ujian nyata.</span>
        <label class="ml-auto inline-flex items-center gap-2 font-semibold"><input type="checkbox" x-model="showKey"> Tampilkan kunci</label>
    </div>

    @foreach ($sections as $section)
        <section class="bg-white rounded-lg shadow-sm" aria-labelledby="sec-{{ $section->id }}" x-data="{ open: false }">
            <button type="button" @click="open = !open" :aria-expanded="open" class="w-full flex items-center justify-between gap-3 p-5 text-left">
                <span>
                    <span id="sec-{{ $section->id }}" class="block text-lg font-bold text-gray-900">{{ $section->title }}</span>
                    <span class="block text-sm text-gray-600">{{ $section->is_profiling ? collect($form)->sum(fn ($step) => count($step['questions'])).' pertanyaan · form profil, tanpa nilai' : $section->questions->count().' soal' }} {!! $section->is_scored ? '' : '· <strong>tidak dinilai</strong> (tidak masuk skor)' !!}</span>
                </span>
                <i class="fas fa-chevron-down text-gray-400 transition-transform" :class="open && 'rotate-180'" aria-hidden="true"></i>
            </button>

            <div x-show="open" x-cloak class="px-5 pb-5">
            @if ($section->is_profiling)
                @include('admin.assessments._preview-profiling', ['form' => $form])
            @else
            <ol class="space-y-5">
                @foreach ($section->questions as $q)
                    @php $limit = $q->type === 'multiple' && $q->options->count() > \App\Models\QuizAttempt::ASSESSMENT_MULTIPLE_PICKS ? \App\Models\QuizAttempt::ASSESSMENT_MULTIPLE_PICKS : 0; @endphp
                    <li class="border border-gray-200 rounded-lg p-4" data-q="{{ $q->id }}" @if ($q->type === 'multiple') x-init="answers[{{ $q->id }}] = []" @endif>
                        <div class="flex flex-wrap gap-2 text-xs text-gray-500 mb-2">
                            <span>Soal {{ $loop->iteration }}</span>
                            <span>· {{ $q->type === 'scale' ? 'bobot per pilihan' : ($q->type === 'multiple' ? ($limit ? "pilih $limit" : 'pilih beberapa') : ($q->type === 'essay' ? 'essay' : 'pilih 1')) }}</span>
                            <span>· {{ \App\Models\QuizAttempt::secondsFor($q) }} detik</span>
                            @if ($q->dimension)<span>· {{ $q->dimension->name }}</span>@endif
                        </div>
                        <div class="text-gray-900 text-sm">{!! $q->html() !!}</div>

                        @if ($q->type === 'essay')
                            <textarea rows="5" x-model="answers[{{ $q->id }}]" class="mt-3 w-full border border-gray-300 rounded-lg p-3 text-sm" placeholder="Ketik jawaban uji coba…"></textarea>
                            <div x-show="showKey" x-cloak class="mt-2 text-xs text-gray-600 whitespace-pre-line bg-gray-50 rounded p-3">{{ $q->answer_key }}</div>
                        @else
                            <div class="mt-3 space-y-2">
                                @foreach ($q->options as $o)
                                    <label class="flex items-start gap-3 text-sm cursor-pointer">
                                        @if ($q->type === 'multiple')
                                            <input type="checkbox" class="mt-1" value="{{ $o->id }}" x-model.number="answers[{{ $q->id }}]"
                                                @if ($limit) :disabled="(answers[{{ $q->id }}] || []).length >= {{ $limit }} && !(answers[{{ $q->id }}] || []).includes({{ $o->id }})" @endif>
                                        @else
                                            <input type="radio" class="mt-1" name="q{{ $q->id }}" value="{{ $o->id }}" x-model.number="answers[{{ $q->id }}]">
                                        @endif
                                        <span>{{ chr(64 + $loop->iteration) }}. {{ $o->text }}
                                            <em x-show="showKey" x-cloak class="ml-1 text-xs {{ $o->is_correct ? 'text-green-700 font-semibold' : 'text-gray-500' }}">
                                                {{ $q->type === 'scale' ? '[bobot '.$o->score.']' : ($o->is_correct ? '✔ kunci' : '') }}
                                            </em>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif

                        <p x-show="result[{{ $q->id }}]" x-cloak class="mt-3 text-sm font-semibold" :class="result[{{ $q->id }}] && result[{{ $q->id }}].credit >= 1 ? 'text-green-700' : (result[{{ $q->id }}] && result[{{ $q->id }}].credit === 0 ? 'text-red-700' : 'text-gray-700')"
                            x-text="result[{{ $q->id }}] ? (result[{{ $q->id }}].credit === null ? '—' : 'Skor: ' + Math.round(result[{{ $q->id }}].credit * 100) + '%') + (result[{{ $q->id }}].note ? ' · ' + result[{{ $q->id }}].note : '') : ''"></p>
                        <template x-if="result[{{ $q->id }}] && result[{{ $q->id }}].criteria">
                            <ul class="mt-1 text-xs text-gray-600 list-disc pl-5">
                                <template x-for="c in result[{{ $q->id }}].criteria"><li x-text="c.name + ' (bobot ' + c.weight + '%): ' + c.score + '/100 — ' + c.reason"></li></template>
                            </ul>
                        </template>
                    </li>
                @endforeach
            </ol>
            @endif
            </div>
        </section>
    @endforeach

    <div x-show="summary.length" x-cloak class="bg-green-50 border border-green-200 rounded-lg p-4 text-sm">
        <p class="font-semibold text-green-900 mb-2">Hasil uji coba (tidak disimpan)</p>
        <template x-for="s in summary"><p class="text-green-900"><span x-text="s.title"></span>: <b x-text="s.answered + ' dari ' + s.total + ' soal dijawab'"></b> · skor rata-rata <b x-text="s.avg === null ? '—' : s.avg + '%'"></b></p></template>
    </div>

    <div class="sticky bottom-0 bg-white border-t border-gray-200 py-3 flex flex-wrap items-center gap-3">
        <button type="button" @click="score()" :disabled="busy" class="inline-flex items-center min-h-[44px] px-4 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700 disabled:opacity-50">
            <i class="fas fa-calculator mr-2" aria-hidden="true"></i> <span x-text="busy ? 'Menghitung…' : 'Hitung skor uji coba'"></span>
        </button>
        <button type="button" @click="answers = {}; result = {}" class="min-h-[44px] px-4 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg">Kosongkan</button>
        <span x-show="error" x-cloak class="text-sm text-red-700" x-text="error"></span>
    </div>
</div>

<script>
function preview() {
    return {
        answers: {}, result: {}, showKey: false, busy: false, error: '', summary: [],
        init() { this.$watch('answers', () => { this.result = {}; this.summary = []; }); },
        async score() {
            this.busy = true; this.error = '';
            const answers = Object.fromEntries(Object.entries(this.answers).filter(([, v]) => Array.isArray(v) ? v.length : String(v ?? '').trim() !== ''));
            try {
                const r = await fetch(@js(route('admin.assessments.preview.score', $assessment)), {
                    method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content},
                    body: JSON.stringify({answers}),
                });
                if (!r.ok) throw new Error('HTTP ' + r.status);
                this.result = await r.json();
                // Per part: how many answered and the average score of what was answered (an essay the AI could not mark is left out).
                this.summary = [...document.querySelectorAll('section[aria-labelledby]')].map(sec => {
                    const ids = [...sec.querySelectorAll('li[data-q]')].map(li => li.dataset.q).filter(id => this.result[id]);
                    const marked = ids.filter(id => this.result[id].credit !== null);
                    return {title: sec.querySelector('button span span').textContent.trim(), answered: ids.length, total: sec.querySelectorAll('li[data-q]').length,
                        avg: marked.length ? Math.round(marked.reduce((a, id) => a + this.result[id].credit, 0) / marked.length * 100) : null};
                }).filter(s => s.answered);
                if (!this.summary.length) this.error = 'Belum ada soal yang dijawab. Buka sebuah bagian, pilih jawaban, lalu hitung.';
            } catch (e) { this.error = 'Gagal menghitung: ' + e.message; }
            this.busy = false;
        },
    };
}
</script>
@endsection
