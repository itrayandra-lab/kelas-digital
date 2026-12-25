{{-- Expects: $action, $method, $question (nullable), $formId. After a failed save the typed input comes back. --}}
@php
    $isTf = $question?->type === 'true_false';
    $keep = old('_form') === $formId;
    $assess = $course->is_assessment;
    $essaySeconds = $assess ? \App\Models\QuizAttempt::rule('assessment_essay_seconds') : \App\Models\QuizAttempt::rule('essay_seconds');
    $state = [
        'type' => $question?->type ?? 'single',
        'options' => ($question && ! $isTf && $question->options->isNotEmpty())
            ? $question->options->map(fn ($o) => ['text' => $o->text, 'score' => $o->score ?? ''])->values()
            : array_fill(0, $assess ? 5 : 4, ['text' => '', 'score' => '']),
        'correct' => $question
            ? ($isTf
                ? [$question->options->firstWhere('is_correct', true)?->text === 'Salah' ? 'false' : 'true']
                : $question->options->values()->filter->is_correct->keys()->map(fn ($k) => (string) $k)->values())
            : [],
        'durationSeconds' => $question?->duration_seconds ?? '',
        'rubric' => $question?->rubric ?? [],
    ];
    if ($keep) {
        $state = [
            'type' => old('type', $state['type']),
            'options' => old('options') ? array_values(array_map(fn ($o) => ['text' => $o['text'] ?? '', 'score' => $o['score'] ?? ''], old('options'))) : $state['options'],
            'correct' => array_map('strval', (array) old('correct', [])),
            'durationSeconds' => old('duration_seconds', ''),
            'rubric' => array_values((array) old('rubric', [])),
        ];
    }
@endphp
<form action="{{ $action }}" method="POST" enctype="multipart/form-data" x-data="{{ json_encode($state) }}" class="space-y-4">
    @csrf
    @method($method)
    <input type="hidden" name="_form" value="{{ $formId }}">
    @if($keep && $errors->any())
        <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Jenis soal</label>
        {{-- V1.5: Single Choice has 5 options and Multiple Choice 6, so switching type tops the list up. --}}
        <select name="type" x-model="type" @change="correct = []; @if($assess) while ((type === 'multiple' ? 6 : 5) > options.length && type !== 'essay') options.push({ text: '', score: '' }) @endif"
            class="w-full md:w-80 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
            @foreach(\App\Models\CourseQuestion::TYPES as $value => $label)
                @continue($kind === 'pre' && ! in_array($value, \App\Models\CourseQuestion::PRE_TYPES))
                @continue($value === 'scale' && ! $assess)
                <option value="{{ $value }}">{{ $assess ? (['single' => 'Single Choice: 1 jawaban benar', 'multiple' => 'Multiple Choice: peserta memilih 3 jawaban benar', 'scale' => 'Tanpa jawaban salah: tiap pilihan punya skor', 'essay' => 'Essay: peserta menulis jawaban'][$value] ?? $label) : $label }}</option>
            @endforeach
        </select>
        @if($assess)
            <p class="mt-1 text-xs text-gray-500" x-text="{
                single: 'Tulis pilihan jawaban, lalu tekan Benar pada satu jawaban yang benar.',
                multiple: 'Tulis pilihan jawaban, lalu centang Benar pada tepat 3 jawaban yang benar.',
                scale: 'Untuk soal perilaku atau sikap. Tidak ada jawaban salah: setiap pilihan diberi skor, makin besar makin baik.',
                essay: 'Peserta menulis jawabannya. Isi kunci jawaban supaya AI bisa memberi saran nilai; keputusan akhir tetap di admin.',
            }[type]"></p>
        @endif
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Pertanyaan</label>
        <textarea name="question" rows="4" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">{{ $keep ? old('question') : $question?->question }}</textarea>
        <details class="mt-1 text-xs text-gray-600">
            <summary class="cursor-pointer font-semibold text-primary-700">Cara membuat tabel di soal</summary>
            <p class="mt-1">Tulis satu baris tabel per baris, diawali dan dipisah tanda <b>|</b>. Baris pertama jadi judul kolom.</p>
            <pre class="mt-1 p-2 bg-gray-50 border border-gray-200 rounded whitespace-pre-wrap">| Produk | Pesanan | Disiapkan |
| Serum | 30 ml x 180 | 30 ml x 108 |
| Toner | 60 ml x 150 | 60 ml x 150 |</pre>
        </details>
    </div>

    <div>
        <label for="image-{{ $formId }}" class="block text-sm font-medium text-gray-700 mb-1">Gambar soal <span class="font-normal text-gray-500">(boleh dikosongkan; JPG, PNG, atau WEBP, maks. 2 MB)</span></label>
        @if($question?->image)
            <img src="{{ asset('storage/'.$question->image) }}" alt="Gambar soal saat ini" class="mb-2 max-h-40 rounded-lg border border-gray-200">
            <label class="mb-2 flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="remove_image" value="1" class="h-4 w-4"> Hapus gambar ini</label>
        @endif
        <input type="file" name="image" id="image-{{ $formId }}" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-700 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-primary-50 file:text-primary-700 file:font-semibold">
        <p class="mt-1 text-xs text-gray-500">Gambar tampil di bawah teks soal. Memilih gambar baru mengganti gambar lama.</p>
    </div>

    {{-- Choice questions: option text + mark which one(s) are correct --}}
    <div x-show="type === 'single' || type === 'multiple'">
        <span class="block text-sm font-medium text-gray-700 mb-1">
            Opsi jawaban
            <span class="font-normal text-gray-500" x-text="type === 'multiple' ? '— centang kotak \'Benar\' pada semua jawaban yang benar' : '— klik \'Benar\' pada satu jawaban yang benar'"></span>
        </span>
        <template x-for="(opt, i) in options" :key="i">
            <div class="flex items-center gap-2 mb-2">
                <label class="flex items-center gap-1.5 shrink-0 px-2 py-1.5 rounded-lg border cursor-pointer text-xs font-semibold"
                    :class="correct.includes(String(i)) ? 'border-green-500 bg-green-50 text-green-700' : 'border-gray-300 text-gray-500'">
                    <input :type="type === 'multiple' ? 'checkbox' : 'radio'" name="correct[]" :value="String(i)" x-model="correct"
                        :disabled="!(type === 'single' || type === 'multiple')" class="h-4 w-4"> Benar
                </label>
                <span class="w-6 text-sm text-gray-500" x-text="String.fromCharCode(65 + i) + '.'"></span>
                <input type="text" :name="'options[' + i + '][text]'" x-model="opt.text" :required="type === 'single' || type === 'multiple'"
                    :disabled="!(type === 'single' || type === 'multiple')" placeholder="Teks opsi"
                    class="flex-1 min-w-0 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                <button type="button" x-show="options.length > 2" @click="options.splice(i, 1); correct = correct.filter(c => c !== String(i)).map(c => Number(c) > i ? String(Number(c) - 1) : c)"
                    class="shrink-0 text-red-500 hover:text-red-700 p-2" title="Hapus opsi" aria-label="Hapus opsi"><i class="fas fa-times"></i></button>
            </div>
        </template>
        <button type="button" @click="options.push({ text: '', score: '' })" class="text-sm text-primary-600 font-semibold"><i class="fas fa-plus mr-1"></i> Tambah opsi</button>
    </div>

    @if($assess)
        {{-- Skala sikap: no wrong answer, each option earns its own score --}}
        <div x-show="type === 'scale'">
            <span class="block text-sm font-medium text-gray-700 mb-1">Pilihan jawaban dan skornya</span>
            <p class="mb-2 text-xs text-gray-500">
                Skor bebas, makin besar makin sesuai dengan yang dicari. Contoh, pintu kantor masih terbuka saat pulang:
                <em>dibiarkan, bukan tugas saya</em> = 1 · <em>ditutup tapi tidak lapor</em> = 2 · <em>ditutup lalu lapor ke satpam</em> = 3.
            </p>
            <template x-for="(opt, i) in options" :key="i">
                <div class="flex items-center gap-2 mb-2">
                    <span class="w-6 text-sm text-gray-500" x-text="String.fromCharCode(65 + i) + '.'"></span>
                    <input type="text" :name="'options[' + i + '][text]'" x-model="opt.text" :required="type === 'scale'" :disabled="type !== 'scale'"
                        placeholder="Teks pilihan" aria-label="Teks pilihan"
                        class="flex-1 min-w-0 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <input type="number" :name="'options[' + i + '][score]'" x-model="opt.score" :required="type === 'scale'" :disabled="type !== 'scale'"
                        min="-100" max="100" step="1" placeholder="Skor" aria-label="Skor pilihan"
                        class="w-20 shrink-0 px-2 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <button type="button" x-show="options.length > 2" @click="options.splice(i, 1)" class="shrink-0 text-red-500 hover:text-red-700 p-2" title="Hapus pilihan" aria-label="Hapus pilihan"><i class="fas fa-times"></i></button>
                </div>
            </template>
            <button type="button" @click="options.push({ text: '', score: '' })" class="text-sm text-primary-600 font-semibold"><i class="fas fa-plus mr-1"></i> Tambah pilihan</button>
        </div>

        @if($course->dimensions->isNotEmpty())
            <div>
                <label for="dimension_{{ $formId }}" class="block text-sm font-medium text-gray-700 mb-1">Kompetensi yang diukur</label>
                <select name="dimension_id" id="dimension_{{ $formId }}" class="w-full md:w-80 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="">Tidak masuk kompetensi mana pun</option>
                    @foreach($course->dimensions as $dimension)
                        <option value="{{ $dimension->id }}" @selected((string) ($keep ? old('dimension_id') : $question?->dimension_id) === (string) $dimension->id)>{{ $dimension->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    @endif

    @php $targets = $question ? $course->sections->where('is_profiling', false) : collect(); @endphp
    @if($targets->count() > 1)
        <div>
            <label for="section_{{ $formId }}" class="block text-sm font-medium text-gray-700 mb-1">Bagian</label>
            <select name="section_id" id="section_{{ $formId }}" class="w-full md:w-80 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                @foreach($targets as $target)
                    <option value="{{ $target->id }}" @selected($target->id === $question->section_id)>{{ $target->title }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-500">Ganti untuk memindahkan soal ini ke bagian lain. Soal ditaruh di urutan paling akhir bagian itu.</p>
        </div>
    @endif

    <div x-show="type === 'true_false'">
        <span class="block text-sm font-medium text-gray-700 mb-1">Jawaban yang benar</span>
        <div class="flex gap-3">
            <label class="flex items-center gap-2 px-3 py-2 border border-gray-300 rounded-lg cursor-pointer">
                <input type="radio" name="correct[]" value="true" x-model="correct" :disabled="type !== 'true_false'"> Benar
            </label>
            <label class="flex items-center gap-2 px-3 py-2 border border-gray-300 rounded-lg cursor-pointer">
                <input type="radio" name="correct[]" value="false" x-model="correct" :disabled="type !== 'true_false'"> Salah
            </label>
        </div>
    </div>

    <div x-show="type === 'essay'">
        <label class="block text-sm font-medium text-gray-700 mb-1">Kunci jawaban</label>
        <textarea name="answer_key" rows="3" :required="type === 'essay'" :disabled="type !== 'essay'"
            placeholder="Tulis jawaban yang benar. AI menilai jawaban peserta benar kalau maknanya mendekati kunci ini."
            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">{{ $keep ? old('answer_key') : $question?->answer_key }}</textarea>
        <p class="mt-1 text-xs text-gray-500">Gaya bahasa peserta boleh berbeda; yang dinilai adalah kesamaan maknanya.</p>

        <div class="mt-4">
            <span class="block text-sm font-medium text-gray-700">Rubrik penilaian <span class="font-normal text-gray-500">(boleh dikosongkan)</span></span>
            <p class="mb-2 text-xs text-gray-500">Kalau diisi, AI memberi nilai 0–100 untuk setiap kriteria, lalu nilai essay dihitung dari bobotnya. Total bobot harus 100%.</p>
            <template x-for="(row, i) in rubric" :key="i">
                <div class="flex flex-wrap md:flex-nowrap items-start gap-2 mb-2">
                    <input type="text" :name="'rubric[' + i + '][name]'" x-model="row.name" :disabled="type !== 'essay'" required maxlength="100"
                        placeholder="Kriteria, mis. Pemahaman Konsep" aria-label="Nama kriteria"
                        class="flex-1 min-w-[12rem] px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <div class="flex items-center gap-1">
                        <input type="number" :name="'rubric[' + i + '][weight]'" x-model.number="row.weight" :disabled="type !== 'essay'" required min="1" max="100"
                            aria-label="Bobot kriteria (persen)" class="w-20 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <span class="text-sm text-gray-500">%</span>
                    </div>
                    <input type="text" :name="'rubric[' + i + '][description]'" x-model="row.description" :disabled="type !== 'essay'" maxlength="500"
                        placeholder="Apa yang dinilai (opsional)" aria-label="Deskripsi kriteria"
                        class="flex-[2] min-w-[12rem] px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <button type="button" @click="rubric.splice(i, 1)" class="text-red-500 hover:text-red-700 px-2 py-2" aria-label="Hapus kriteria"><i class="fas fa-times" aria-hidden="true"></i></button>
                </div>
            </template>
            <div class="flex flex-wrap items-center gap-4">
                <button type="button" @click="rubric.push({ name: '', weight: '', description: '' })" class="text-sm text-primary-600 font-semibold"><i class="fas fa-plus mr-1" aria-hidden="true"></i> Tambah kriteria</button>
                <span x-show="rubric.length" class="text-sm" aria-live="polite"
                    :class="rubric.reduce((t, r) => t + (Number(r.weight) || 0), 0) === 100 ? 'text-green-700' : 'text-red-600'"
                    x-text="'Total bobot: ' + rubric.reduce((t, r) => t + (Number(r.weight) || 0), 0) + '%'"></span>
            </div>
        </div>
    </div>

    {{-- Durasi menjawab soal --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Durasi menjawab (detik)</label>
        <input type="number" name="duration_seconds" x-model="durationSeconds" :value="durationSeconds"
            min="5" max="600" :placeholder="type === 'essay' ? 'otomatis {{ $essaySeconds }}' : 'otomatis {{ \App\Models\QuizAttempt::rule('choice_seconds') }}'"
            class="w-full md:w-64 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
        <p class="mt-1 text-xs text-gray-500">Kosongkan untuk otomatis: {{ \App\Models\QuizAttempt::rule('choice_seconds') }} detik untuk pilihan ganda dan benar/salah, {{ $essaySeconds / 60 }} menit untuk essay.</p>
    </div>

    @unless($assess)
        <div>
            <label for="points_{{ $formId }}" class="block text-sm font-medium text-gray-700 mb-1">Poin soal</label>
            <input type="number" id="points_{{ $formId }}" name="points" value="{{ $keep ? old('points') : $question?->points }}" min="1" max="100" placeholder="kosong = bobot biasa"
                class="w-full md:w-64 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
            <p class="mt-1 text-xs text-gray-500">Kalau ada soal yang diisi poin, nilai tes ini dihitung dari jumlah poin, bukan bobot essay kelas. Soal pilihan ganda lebih dari 1 jawaban: tiap jawaban benar dapat bagian poin, dan peserta hanya bisa memilih sebanyak jumlah jawaban benar.</p>
        </div>
    @endunless

    <div class="flex gap-2">
        <button type="submit" class="px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700">Simpan soal</button>
        <button type="button" @click="$dispatch('close-form')" class="px-4 py-2 bg-white border border-gray-300 text-sm rounded-lg">Batal</button>
    </div>
</form>
