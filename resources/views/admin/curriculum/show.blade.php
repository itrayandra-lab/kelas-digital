@extends('layouts.admin')

@section('title', 'Kurikulum — ' . $course->title)

@section('content')
@php
    // An assessment uses the same builder: parts ("Bagian") with optional instruction pages, then one test each.
    $assess = $course->is_assessment;
    $unit = $assess ? 'Bagian' : 'Modul';
@endphp

<div x-data="{ tab: '{{ in_array(request('tab'), ['tes', 'jawaban']) ? request('tab') : 'kurikulum' }}' }">

    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6">
        <div>
            <a href="{{ $assess ? route('admin.assessments.index') : route('admin.courses.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke daftar {{ $assess ? 'assessment' : 'kelas' }}
            </a>
            <h1 class="text-2xl font-bold text-gray-900 mt-2">{{ $course->title }}</h1>
            <p class="text-sm text-gray-500">
                @if($assess)
                    {{ $course->sections->count() }} bagian · {{ $course->questions->count() }} soal
                @else
                    {{ $course->sections->count() }} modul · {{ $course->sections->sum(fn ($s) => $s->lessons->count()) }} materi · {{ $course->questions->count() }} soal tes
                @endif
            </p>
            @unless($assess)<div class="mt-2">@include('admin.courses._publish')</div>@endunless
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
            <a href="{{ $assess ? route('admin.assessments.live', $course) : route('admin.curriculum.monitoring', $course) }}" class="inline-flex items-center px-4 py-2 bg-primary-600 text-white border border-primary-600 text-sm font-semibold rounded-lg hover:bg-primary-700">
                <i class="fas {{ $assess ? 'fa-tower-broadcast' : 'fa-wave-square' }} mr-2"></i> {{ $assess ? 'Pantau langsung' : 'Monitor Realtime' }}
            </a>
            @if($assess)
                <a href="{{ route('admin.assessments.results', $course) }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50">
                    <i class="fas fa-ranking-star mr-2"></i> Hasil &amp; Peringkat
                </a>
            @endif
            <a href="{{ route('course.show', $course->slug) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50">
                <i class="fas fa-external-link-alt mr-2"></i> Lihat halaman {{ $assess ? 'assessment' : 'kelas' }}
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-50 border border-green-200 text-green-800 text-sm rounded-lg">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg">
            @foreach($errors->all() as $error)<div class="whitespace-pre-line">{{ $error }}</div>@endforeach
        </div>
    @endif

    {{-- Alur yang dilihat peserta --}}
    <div data-tour="flow" class="mb-6 p-4 bg-blue-50 border border-blue-100 rounded-lg text-sm text-blue-900">
        @if($assess)
            <strong>Cara menyiapkan assessment ini, berurutan:</strong>
            <ol class="mt-2 space-y-1 list-decimal list-inside">
                <li><strong>Jadwal bagian</strong> sudah diatur di form assessment (tombol Edit di daftar assessment).</li>
                <li><strong>Petunjuk</strong> (boleh dilewati): di tab <em>Bagian &amp; Instruksi</em>, tekan "Tambah petunjuk" pada bagian yang perlu. Isinya bisa tulisan dengan gambar, video YouTube, atau PDF. Peserta membacanya sebelum menekan Mulai.</li>
                <li><strong>Kompetensi</strong>: di <a href="{{ route('admin.assessments.results', $course) }}" class="underline font-semibold">Hasil &amp; Peringkat</a>, pasang daftar 12 dimensi Human Framework dengan satu tombol, lalu isi bobotnya.</li>
                <li><strong>Soal</strong>: di tab <em>Soal</em>, ketik satu per satu, atau unduh template Excel lalu impor sekaligus.</li>
                <li><strong>Terbitkan</strong>, lalu pantau di <em>Pantau langsung</em> saat hari pelaksanaan.</li>
            </ol>
            <p class="mt-2 text-blue-800">Peserta mengerjakan per bagian sesuai jam: petunjuk, lalu soal. Tiap bagian dikerjakan sekali dan nilainya tidak ditampilkan ke peserta.</p>
        @else
        <strong>Alur peserta:</strong>
        untuk setiap modul: pre-test → materi berurutan → post-test (lulus minimal {{ $course->post_test_pass_score }}) → modul berikutnya terbuka.
        Setelah semua modul selesai, muncul halaman Selamat.
        @endif
        @if($course->questions->isEmpty() && ! $assess)
            <span class="text-blue-700">Tambahkan soal di tab "Soal Tes" untuk mengaktifkan pre-test dan post-test tiap modul.</span>
        @endif
    </div>

    <div class="flex gap-1 border-b border-gray-200 mb-6">
        <button type="button" data-tour="tab-kurikulum" @click="tab = 'kurikulum'" class="px-4 py-2 text-sm font-semibold border-b-2 -mb-px"
            :class="tab === 'kurikulum' ? 'border-primary-600 text-primary-700' : 'border-transparent text-gray-500'">
            <i class="fas fa-list-ol mr-1"></i> {{ $assess ? 'Bagian & Instruksi' : 'Kurikulum' }}
        </button>
        <button type="button" data-tour="tab-tes" @click="tab = 'tes'" class="px-4 py-2 text-sm font-semibold border-b-2 -mb-px"
            :class="tab === 'tes' ? 'border-primary-600 text-primary-700' : 'border-transparent text-gray-500'">
            <i class="fas fa-clipboard-list mr-1"></i> {{ $assess ? 'Soal' : 'Soal Tes' }} ({{ $course->questions->count() }})
        </button>
        @php $pendingCount = $attempts->where('status', 'pending')->count(); @endphp
        <button type="button" data-tour="tab-jawaban" @click="tab = 'jawaban'" class="px-4 py-2 text-sm font-semibold border-b-2 -mb-px"
            :class="tab === 'jawaban' ? 'border-primary-600 text-primary-700' : 'border-transparent text-gray-500'">
            <i class="fas fa-user-check mr-1"></i> Jawaban Peserta
            @if($pendingCount)<span class="ml-1 px-2 py-0.5 text-xs rounded-full bg-amber-100 text-amber-800">{{ $pendingCount }} perlu dinilai</span>@endif
        </button>
    </div>

    {{-- ===================== TAB: KURIKULUM ===================== --}}
    <div x-show="tab === 'kurikulum'" class="space-y-4">
        @forelse($course->sections as $section)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200" x-data="{ renaming: false, adding: {{ old('_form') === 'new_lesson_'.$section->id ? 'true' : 'false' }} }">
                <div class="flex items-center gap-3 px-4 py-3 bg-gray-50 border-b border-gray-200 rounded-t-lg">
                    <div class="flex flex-col">
                        <form method="POST" action="{{ route('admin.sections.move', [$section, 'up']) }}">@csrf
                            <button class="text-gray-400 hover:text-gray-700 disabled:opacity-30" @disabled($loop->first) title="Naikkan"><i class="fas fa-chevron-up text-xs"></i></button>
                        </form>
                        <form method="POST" action="{{ route('admin.sections.move', [$section, 'down']) }}">@csrf
                            <button class="text-gray-400 hover:text-gray-700 disabled:opacity-30" @disabled($loop->last) title="Turunkan"><i class="fas fa-chevron-down text-xs"></i></button>
                        </form>
                    </div>
                    <div class="flex-1">
                        <div x-show="!renaming" class="font-semibold text-gray-900">
                            @unless(Str::startsWith(Str::lower($section->title), Str::lower($unit)))<span class="text-gray-500 font-normal">{{ $unit }} {{ $loop->iteration }}:</span> @endunless{{ $section->title }}
                        </div>
                        <form x-show="renaming" x-cloak method="POST" action="{{ route('admin.sections.update', $section) }}" class="flex gap-2">
                            @csrf @method('PUT')
                            <input type="text" name="title" value="{{ $section->title }}" required class="flex-1 px-3 py-1.5 border border-gray-300 rounded-lg text-sm">
                            <button class="px-3 py-1.5 bg-primary-600 text-white text-sm rounded-lg">Simpan</button>
                            <button type="button" @click="renaming = false" class="px-3 py-1.5 border border-gray-300 text-sm rounded-lg">Batal</button>
                        </form>
                    </div>
                    <div x-show="!renaming" class="flex items-center gap-3 text-sm">
                        @if($course->isPaidCourse())
                            <form method="POST" action="{{ route('admin.sections.free', $section) }}">@csrf
                                <button data-tour="section-free" class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $section->is_free ? 'bg-green-50 text-green-700 border-green-200' : 'bg-white text-gray-500 border-gray-300 hover:border-gray-400' }}"
                                    title="{{ $section->is_free ? 'Klik untuk jadikan berbayar' : 'Klik untuk jadikan gratis' }}">
                                    <i class="fas {{ $section->is_free ? 'fa-gift' : 'fa-lock' }} mr-1"></i>{{ $section->is_free ? 'Modul gratis' : 'Berbayar' }}
                                </button>
                            </form>
                        @endif
                        <button type="button" @click="renaming = true" class="text-gray-500 hover:text-primary-600" title="Ganti nama"><i class="fas fa-pen"></i></button>
                        <form method="POST" action="{{ route('admin.sections.destroy', $section) }}" onsubmit="return confirm('Hapus {{ Str::lower($unit) }} ini beserta semua {{ $assess ? 'instruksi' : 'materi' }} dan soal tesnya? Tidak bisa dibatalkan.')">
                            @csrf @method('DELETE')
                            <button class="text-gray-500 hover:text-red-600" title="Hapus modul"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </div>

                @php $preCount = $section->questions->where('kind', 'pre')->count(); @endphp
                <div class="divide-y divide-gray-100">
                    @foreach($section->lessons as $lesson)
                        @if($preCount && $loop->index === $section->pretest_after)@include('admin.curriculum._pretest-marker')@endif
                        <div x-data="{ editing: {{ old('_form') === 'lesson_'.$lesson->id ? 'true' : 'false' }} }" @close-form="editing = false">
                            <div class="flex items-center gap-3 px-4 py-3">
                                <div class="flex flex-col">
                                    <form method="POST" action="{{ route('admin.curriculum.lessons.move', [$lesson, 'up']) }}">@csrf
                                        <button class="text-gray-300 hover:text-gray-700 disabled:opacity-30" @disabled($loop->first)><i class="fas fa-chevron-up text-xs"></i></button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.curriculum.lessons.move', [$lesson, 'down']) }}">@csrf
                                        <button class="text-gray-300 hover:text-gray-700 disabled:opacity-30" @disabled($loop->last)><i class="fas fa-chevron-down text-xs"></i></button>
                                    </form>
                                </div>
                                <i class="fas {{ $lesson->isVideo() ? 'fa-play-circle text-red-500' : ($lesson->isPdf() ? 'fa-file-pdf text-red-500' : 'fa-file-alt text-blue-500') }}"></i>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm text-gray-900">{{ $loop->parent->iteration }}.{{ $loop->iteration }} {{ $lesson->title }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $lesson->isVideo() ? 'Video' : ($lesson->isPdf() ? 'PDF' : 'Tulisan') }}
                                        @if($lesson->duration) · {{ $lesson->duration }} menit @endif
                                    </div>
                                </div>
                                <button type="button" @click="editing = !editing" class="text-sm text-gray-500 hover:text-primary-600"><i class="fas fa-pen"></i></button>
                                <form method="POST" action="{{ route('admin.curriculum.lessons.destroy', $lesson) }}" onsubmit="return confirm('Hapus materi ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-sm text-gray-500 hover:text-red-600"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                            <div x-show="editing" x-cloak class="px-4 pb-4 pt-1 bg-gray-50">
                                @include('admin.curriculum._lesson-form', [
                                    'action' => route('admin.curriculum.lessons.update', $lesson),
                                    'method' => 'PUT',
                                    'lesson' => $lesson,
                                    'formId' => 'lesson_'.$lesson->id,
                                ])
                            </div>
                        </div>
                    @endforeach
                    @if($preCount && $section->pretest_after >= $section->lessons->count())@include('admin.curriculum._pretest-marker')@endif
                    {{-- The post-test always closes the module, after every lesson. --}}
                    @php $postCount = $section->questions->where('kind', 'post')->count(); @endphp
                    <div class="flex items-center gap-3 px-4 py-2 text-xs font-semibold {{ $postCount ? 'bg-purple-50 text-purple-700' : 'bg-gray-50 text-gray-500' }}">
                        <i class="fas fa-flag-checkered" aria-hidden="true"></i>
                        @if($assess)
                            {{ $section->opens_at ? 'Dikerjakan pukul '.$section->opens_at->format('H.i').'–'.$section->closes_at->format('H.i').' WIB' : 'Bisa dikerjakan kapan saja' }} · {{ $section->is_profiling ? 'form profil karyawan, 30 pertanyaan tanpa nilai (tidak perlu soal)' : ($postCount ? $postCount.' soal' : 'belum ada soal, isi lewat tab Soal') }}
                        @else
                            Post-test dikerjakan di sini, setelah semua materi · {{ $postCount ? $postCount.' soal' : 'belum ada soal' }}
                        @endif
                    </div>
                </div>

                @if($preCount && $section->lessons->isNotEmpty())
                    <form method="POST" action="{{ route('admin.sections.update', $section) }}" class="flex flex-wrap items-center gap-2 px-4 py-3 border-t border-gray-100 text-sm">
                        @csrf @method('PUT')
                        <label for="pretest_after_{{ $section->id }}" class="text-gray-700"><i class="fas fa-clipboard-list text-blue-600 mr-1"></i> Urutan pre-test:</label>
                        <select id="pretest_after_{{ $section->id }}" name="pretest_after" onchange="this.form.submit()" class="px-2 py-1.5 border border-gray-300 rounded-lg text-sm max-w-full">
                            <option value="0" @selected($section->pretest_after === 0)>Di awal modul, sebelum semua materi</option>
                            @foreach($section->lessons as $lesson)
                                <option value="{{ $loop->iteration }}" @selected(min($section->pretest_after, $section->lessons->count()) === $loop->iteration)>Setelah materi {{ $loop->parent->iteration }}.{{ $loop->iteration }}: {{ Str::limit($lesson->title, 50) }}</option>
                            @endforeach
                        </select>
                        <noscript><button class="px-3 py-1.5 bg-primary-600 text-white rounded-lg">Simpan</button></noscript>
                        <span class="w-full text-xs text-gray-500">Misalnya pilih "setelah materi 1" kalau materi pertama adalah video overview. Post-test selalu di akhir modul.</span>
                    </form>
                @endif

                <div class="px-4 py-3 border-t border-gray-100" @close-form="adding = false">
                    <button type="button" data-tour="add-lesson" x-show="!adding" @click="adding = true" class="text-sm font-semibold text-primary-600 hover:text-primary-700">
                        <i class="fas fa-plus mr-1"></i> {{ $assess ? 'Tambah petunjuk (tulisan, gambar, video, atau PDF)' : 'Tambah materi di modul ini' }}
                    </button>
                    <div x-show="adding" x-cloak>
                        @include('admin.curriculum._lesson-form', [
                            'action' => route('admin.curriculum.lessons.store', $section),
                            'method' => 'POST',
                            'lesson' => null,
                            'formId' => 'new_lesson_'.$section->id,
                        ])
                    </div>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-gray-500 bg-white rounded-lg border-2 border-dashed border-gray-200">
                Belum ada {{ Str::lower($unit) }}. Mulai dengan membuat {{ Str::lower($unit) }} pertama di bawah.
            </div>
        @endforelse

        <form data-tour="add-section" method="POST" action="{{ route('admin.sections.store', $course) }}" class="flex gap-2 bg-white p-4 rounded-lg shadow-sm border border-gray-200">
            @csrf
            <input type="text" name="title" required placeholder="{{ $assess ? 'Nama bagian baru, mis. Bagian 1: Logika' : 'Nama modul baru, mis. Modul 1: Dasar-dasar' }}"
                class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
            <button class="px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700"><i class="fas fa-plus mr-1"></i> Tambah {{ $unit }}</button>
        </form>
    </div>

    {{-- ===================== TAB: SOAL TES ===================== --}}
    <div x-show="tab === 'tes'" x-cloak class="space-y-4">
        @if($assess)
            <p class="p-4 bg-white rounded-lg shadow-sm border border-gray-200 text-sm text-gray-600">
                Jenis soal <strong>Skala sikap</strong> untuk soal tanpa jawaban salah: tiap pilihan diberi skor, misalnya pintu kantor masih terbuka saat pulang:
                dibiarkan = 1, ditutup tapi tidak lapor = 2, ditutup lalu lapor = 3. Pilih <strong>kompetensi</strong> di setiap soal supaya hasilnya terhitung per kompetensi.
                Daftar kompetensi dan bobotnya diatur di <a href="{{ route('admin.assessments.results', $course) }}" class="text-primary-600 font-semibold underline">Hasil &amp; Peringkat</a>.
            </p>
        @else
        <div class="p-4 bg-white rounded-lg shadow-sm border border-gray-200 flex flex-col lg:flex-row lg:items-center gap-4 justify-between">
            <div class="text-sm text-gray-600 space-y-2">
                <p>
                    Setiap modul punya <strong>pre-test</strong> (pilihan ganda &amp; benar/salah, cukup dikerjakan) dan <strong>post-test</strong>
                    (boleh essay, harus lulus sebelum modul berikutnya terbuka). Soal muncul satu per satu: {{ \App\Models\QuizAttempt::SECONDS_PER_CHOICE }} detik per soal pilihan
                    dan {{ \App\Models\QuizAttempt::SECONDS_PER_ESSAY / 60 }} menit per essay. Essay dinilai AI berdasarkan kunci jawaban, atau kamu nilai sendiri di tab Jawaban.
                </p>
                <p>
                    Nilai post-test yang berisi essay: soal pilihan dan essay dinilai terpisah lalu digabung, seperti ujian sekolah.
                    Dengan bobot essay {{ $course->essay_weight }}%, peserta yang benar semua di soal pilihan tetapi salah semua di essay mendapat {{ 100 - $course->essay_weight }}.
                </p>
            </div>
            <form data-tour="pass-score" method="POST" action="{{ route('admin.curriculum.settings', $course) }}" class="flex flex-wrap items-center gap-2 flex-shrink-0">
                @csrf @method('PUT')
                <label for="pass-score" class="text-sm text-gray-700">Nilai lulus post-test</label>
                <input type="number" id="pass-score" name="post_test_pass_score" min="1" max="100" inputmode="numeric" value="{{ old('post_test_pass_score', $course->post_test_pass_score) }}" class="w-20 px-2 py-1.5 border border-gray-300 rounded-lg text-sm">
                <label for="essay-weight" class="text-sm text-gray-700">Bobot essay (%)</label>
                <input type="number" id="essay-weight" name="essay_weight" min="0" max="100" inputmode="numeric" value="{{ old('essay_weight', $course->essay_weight) }}" class="w-20 px-2 py-1.5 border border-gray-300 rounded-lg text-sm">
                <button class="px-3 py-1.5 bg-primary-600 text-white text-sm rounded-lg">Simpan</button>
                @error('essay_weight')<p role="alert" class="w-full text-sm text-red-600">{{ $message }}</p>@enderror
            </form>
        </div>
        @endif

        @forelse($course->sections as $section)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
                <h3 class="font-semibold text-gray-900 mb-3">@unless(Str::startsWith(Str::lower($section->title), Str::lower($unit)))<span class="text-gray-500 font-normal">{{ $unit }} {{ $loop->iteration }}:</span> @endunless{{ $section->title }}</h3>
                @if($assess)
                    @include('admin.curriculum._test-block', ['kind' => 'post'])
                @else
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @include('admin.curriculum._test-block', ['kind' => 'pre'])
                    @include('admin.curriculum._test-block', ['kind' => 'post'])
                </div>
                @endif
            </div>
        @empty
            <div class="p-8 text-center text-gray-500 bg-white rounded-lg border-2 border-dashed border-gray-200">{{ $assess ? 'Buat bagian dulu di tab Bagian & Instruksi, lalu tambahkan soalnya di sini.' : 'Buat modul dulu di tab Kurikulum, lalu tambahkan soal pre-test dan post-test per modul di sini.' }}</div>
        @endforelse
    </div>

    {{-- ===================== TAB: JAWABAN PESERTA ===================== --}}
    <div x-show="tab === 'jawaban'" x-cloak class="space-y-3">
        <p class="text-sm text-gray-600">
            Pilihan ganda dan benar/salah dinilai otomatis. <strong>Essay dinilai AI</strong> dengan membandingkan jawaban peserta ke kunci jawaban, dan alasannya tampil di bawah jawaban.
            Kalau AI sedang tidak bisa dihubungi, nilai berstatus <em>perlu dinilai</em> sampai kamu menandai essay-nya di sini. Penilaian AI juga bisa kamu ubah.
        </p>

        @php $questionsById = $course->questions->keyBy('id'); @endphp
        @forelse($attempts as $attempt)
            <div class="bg-white rounded-lg shadow-sm border {{ $attempt->isPending() ? 'border-amber-300' : 'border-gray-200' }}" x-data="{ open: {{ $attempt->isPending() && $loop->first ? 'true' : 'false' }} }">
                <button type="button" @click="open = !open" class="w-full flex flex-wrap items-center gap-3 px-4 py-3 text-left">
                    <div class="w-9 h-9 rounded-full bg-primary-50 text-primary-700 font-bold flex items-center justify-center">{{ strtoupper(substr($attempt->user?->name ?? '?', 0, 1)) }}</div>
                    <div class="flex-1 min-w-[180px]">
                        <div class="text-sm font-semibold text-gray-900">{{ $attempt->user?->name ?? 'Pengguna dihapus' }}</div>
                        <div class="text-xs text-gray-500">{{ $attempt->user?->email }} · {{ $attempt->created_at->translatedFormat('d M Y H:i') }}</div>
                    </div>
                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $attempt->kind === 'pre' ? 'bg-blue-50 text-blue-700' : 'bg-purple-50 text-purple-700' }}">{{ $attempt->kind === 'pre' ? 'Pre-test' : ($assess ? 'Soal' : 'Post-test') }}{{ $attempt->section ? ' · '.$attempt->section->title : '' }}</span>
                    @if($attempt->isPending())
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800"><i class="fas fa-hourglass-half mr-1"></i> Perlu dinilai</span>
                    @else
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $attempt->kind === 'pre' ? 'bg-gray-100 text-gray-700' : ($attempt->passed ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700') }}">
                            Nilai {{ $attempt->score }}{{ $attempt->kind === 'post' && ! $assess ? ($attempt->passed ? ' · Lulus' : ' · Belum lulus') : '' }}
                        </span>
                    @endif
                    <i class="fas fa-chevron-down text-gray-400 text-xs transition-transform" :class="open && 'rotate-180'"></i>
                </button>

                <div x-show="open" x-cloak class="border-t border-gray-100 px-4 py-4">
                    <form method="POST" action="{{ route('admin.attempts.review', $attempt) }}" class="space-y-4">
                        @csrf @method('PUT')
                        @foreach($attempt->answers as $questionId => $answer)
                            @php $q = $questionsById->get($questionId); @endphp
                            @continue(! $q)
                            <div class="text-sm">
                                <div class="font-medium text-gray-900">{{ $loop->iteration }}. {{ $q->question }}</div>
                                @if($q->type === 'essay')
                                    <div class="mt-1 p-3 bg-gray-50 rounded-lg text-gray-800 whitespace-pre-line">{{ $answer ?? '(tidak dijawab)' }}</div>
                                    <div class="mt-1 text-xs text-gray-500"><span class="font-semibold">Kunci jawaban:</span> {{ $q->answer_key }}</div>
                                    @if($feedback = $attempt->ai_feedback[$q->id] ?? null)
                                        <div class="mt-1 text-xs text-purple-700"><i class="fas fa-robot"></i> {{ $feedback }}</div>
                                    @endif
                                    @if($q->rubric)
                                        @php $given = collect($attempt->essay_rubric[$q->id] ?? [])->keyBy('name'); @endphp
                                        <input type="hidden" name="marks[{{ $q->id }}]" value="rubric">
                                        <div class="mt-2 border border-gray-200 rounded-lg divide-y divide-gray-100">
                                            @foreach($q->rubric as $i => $criterion)
                                                @php $row = $given->get($criterion['name']); @endphp
                                                <div class="flex flex-wrap items-center gap-3 px-3 py-2">
                                                    <label for="criteria-{{ $attempt->id }}-{{ $q->id }}-{{ $i }}" class="flex-1 min-w-[12rem]">
                                                        <span class="font-medium text-gray-800">{{ $criterion['name'] }}</span>
                                                        <span class="text-xs text-gray-500">· bobot {{ $criterion['weight'] }}%</span>
                                                        @if($row['reason'] ?? null)
                                                            <span class="block text-xs text-purple-700"><i class="fas fa-robot" aria-hidden="true"></i> {{ $row['reason'] }}</span>
                                                        @endif
                                                    </label>
                                                    <input type="number" id="criteria-{{ $attempt->id }}-{{ $q->id }}-{{ $i }}" name="criteria[{{ $q->id }}][{{ $i }}]"
                                                        value="{{ $row['score'] ?? '' }}" min="0" max="100" step="1" required inputmode="numeric"
                                                        class="w-20 px-2 py-1.5 border border-gray-300 rounded-lg text-right focus:outline-none focus:ring-2 focus:ring-primary-500">
                                                    <span class="text-xs text-gray-500">/100</span>
                                                </div>
                                            @endforeach
                                        </div>
                                        @if(isset($attempt->essay_marks[$q->id]))
                                            <div class="mt-1 text-xs text-gray-600">Nilai essay setelah dibobot: <strong>{{ round($attempt->essay_marks[$q->id] * 100) }}</strong>/100</div>
                                        @endif
                                    @else
                                    @php
                                        $mark = isset($attempt->essay_marks[$q->id]) ? (float) $attempt->essay_marks[$q->id] : null;
                                        // An AI score between the three levels stays selectable, so saving the form doesn't round it.
                                        $levels = ['1' => ['Benar', 'border-green-500 bg-green-50'], '0.5' => ['Sebagian', 'border-amber-500 bg-amber-50'], '0' => ['Salah', 'border-red-500 bg-red-50']];
                                        $fine = $mark !== null && ! in_array($mark, [0.0, 0.5, 1.0], true);
                                        if ($fine) {
                                            $levels = ['keep' => ['Pakai nilai AI ('.round($mark * 100).')', 'border-purple-500 bg-purple-50']] + $levels;
                                        }
                                        $level = $mark === null ? null : ($fine ? 'keep' : (string) $mark);
                                    @endphp
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach($levels as $value => [$text, $on])
                                            <label class="flex items-center gap-2 px-3 py-1.5 border rounded-lg cursor-pointer {{ $level === (string) $value ? $on : 'border-gray-300' }}">
                                                <input type="radio" name="marks[{{ $q->id }}]" value="{{ $value }}" required @checked($level === (string) $value)> {{ $text }}
                                            </label>
                                        @endforeach
                                    </div>
                                    @endif
                                @elseif($q->type === 'scale')
                                    @php $picked = $q->options->firstWhere('id', (int) collect((array) $answer)->first()); @endphp
                                    <div class="mt-1 text-gray-700"><i class="fas fa-sliders-h mr-1 text-primary-600"></i>
                                        {{ $picked ? $picked->text.' · skor '.$picked->score.' dari '.$q->options->max('score') : '(tidak dijawab)' }}
                                    </div>
                                @else
                                    @php
                                        $picked = $q->options->whereIn('id', collect((array) $answer)->map(fn ($id) => (int) $id))->pluck('text');
                                        $credit = $q->scoreFor($answer);
                                        $right = $credit === 1.0;
                                        $tone = $right ? 'text-green-700' : ($credit > 0 ? 'text-amber-700' : 'text-red-600');
                                    @endphp
                                    <div class="mt-1 flex items-start gap-2 {{ $tone }}">
                                        <i class="fas {{ $right ? 'fa-check-circle' : ($credit > 0 ? 'fa-adjust' : 'fa-times-circle') }} mt-0.5"></i>
                                        <span>{{ $picked->implode(', ') ?: '(tidak dijawab)' }}@if($credit > 0 && ! $right) · sebagian benar ({{ round($credit * 100) }}%)@endif</span>
                                    </div>
                                    @unless($right)
                                        <div class="text-xs text-gray-500 ml-6">Jawaban benar: {{ $q->options->where('is_correct', true)->pluck('text')->implode(', ') }}</div>
                                    @endunless
                                @endif
                            </div>
                        @endforeach

                        @if(collect($attempt->answers)->keys()->contains(fn ($id) => $questionsById->get($id)?->type === 'essay'))
                            <button class="px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700">
                                {{ $attempt->isPending() ? 'Simpan Penilaian' : 'Ubah Penilaian' }}
                            </button>
                        @endif
                    </form>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-gray-500 bg-white rounded-lg border-2 border-dashed border-gray-200">Belum ada peserta yang mengerjakan tes.</div>
        @endforelse
    </div>
</div>

@endsection

@unless($course->is_assessment)
@push('scripts')
@include('partials.tour-assets')
<script>
KATour.page('admin-curriculum-v3', [
  { element: '[data-tour="flow"]', popover: { title: 'Alur yang dilihat peserta', description: 'Di setiap modul, peserta mengerjakan pre-test, lalu membuka materi satu per satu sesuai urutan di sini, lalu post-test. Modul berikutnya terbuka setelah post-test lulus. Setelah semua modul selesai muncul halaman Selamat.', side: 'bottom' } },
  { element: '[data-tour="add-section"]', popover: { title: 'Buat modul', description: 'Modul mengelompokkan materi (mis. "Modul 1: Dasar-dasar"). Urutan modul bisa diubah dengan panah naik/turun.', side: 'top' } },
  { element: '[data-tour="add-lesson"]', popover: { title: 'Tambah materi', description: 'Pilih Video (tempel link YouTube) atau Tulisan (editor teks, bisa gambar).', side: 'top' } },
  { element: '[data-tour="section-free"]', popover: { title: 'Modul gratis atau berbayar', description: 'Klik untuk mengubah status modul. Kalau ada modul gratis, kelas berbayar menjadi "Sebagian Gratis": peserta bisa mempelajari modul itu tanpa bayar, lengkap dengan pre-test dan post-test, lalu diminta membeli kelas saat sampai di modul berbayar.', side: 'left' } },
  { element: '[data-tour="tab-tes"]', popover: { title: 'Soal tes per modul', description: 'Di tab ini atur pre-test dan post-test untuk tiap modul, serta nilai minimal lulus. Pre-test hanya pilihan ganda dan benar/salah. Post-test boleh berisi essay; isi kunci jawabannya supaya AI bisa menilai.', side: 'bottom' } },
  { element: '[data-tour="tab-jawaban"]', popover: { title: 'Periksa jawaban peserta', description: 'Semua hasil tes peserta ada di sini. Kalau AI gagal menilai essay, statusnya "Perlu dinilai" dan kamu tinggal memilih Benar, Sebagian, atau Salah. Nilai peserta langsung dihitung ulang.', side: 'bottom' } },
  { popover: { title: 'Cek hasilnya', description: 'Klik "Lihat halaman kelas" di kanan atas untuk melihat tampilan dari sisi peserta. Tombol Panduan di pojok kanan bawah bisa diklik kapan saja untuk mengulang tur ini.' } }
]);
</script>
@endpush
@endunless
