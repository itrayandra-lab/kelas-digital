{{--
    One numbered menu on every admin page of an assessment, so the admin always sees where they are and what comes next.
    Expects $assessment and $active (jadwal, bagian, kompetensi, soal, pantau, jawaban, hasil).
    On the curriculum page ($tabs = true) the bagian/kompetensi/soal steps switch the page's Alpine tab instead of reloading.
--}}
@php
    $tabs ??= false;
    $curriculum = fn ($tab) => route('admin.curriculum.show', [$assessment, 'tab' => $tab]);
    $groups = [
        'Siapkan' => [
            'jadwal' => ['1', 'Jadwal', route('admin.assessments.edit', $assessment), null, 'Nama, tanggal, dan jam tiap bagian.'],
            'bagian' => ['2', 'Petunjuk', $curriculum('kurikulum'), 'kurikulum', 'Boleh dilewati. Tambah petunjuk (tulisan, gambar, video, PDF) yang dibaca peserta sebelum mulai.'],
            'kompetensi' => ['3', 'Kompetensi', $curriculum('kompetensi'), 'kompetensi', 'Boleh dilewati. Isi kalau nilai mau dipisah per kompetensi, misalnya Ketelitian dan Problem Solving.'],
            'soal' => ['4', 'Soal', $curriculum('tes'), 'tes', 'Tekan "Tambah soal" di bagian yang dituju dan isi satu per satu. Punya banyak soal di Excel? Pakai "Impor dari file".'],
        ],
        'Uji coba' => [
            'coba' => ['fa-vial', 'Coba soal', route('admin.assessments.preview', $assessment), null, 'Kerjakan soal seperti peserta dan lihat skornya. Tidak ada yang disimpan, jadi aman untuk menguji kunci dan bobot.'],
            'simulasi' => ['fa-mobile-screen', 'Simulasi peserta', route('admin.assessments.simulation', $assessment), null, 'Jalani ujian persis seperti peserta, dari jadwal sampai soal terakhir, di HP atau komputer. Tidak ada yang disimpan.'],
        ],
        'Hari pelaksanaan' => [
            'pantau' => ['fa-tower-broadcast', 'Pantau', route('admin.assessments.live', $assessment), null, 'Siapa yang sedang mengerjakan, diperbarui otomatis.'],
            'jawaban' => ['fa-file-lines', 'Jawaban', route('admin.assessments.answers', $assessment), null, 'Jawaban tiap peserta, termasuk form profil. Essay yang belum dinilai juga ada di sini.'],
            'hasil' => ['fa-ranking-star', 'Hasil', route('admin.assessments.results', $assessment), null, 'Nilai akhir dan peringkat. Bisa diunduh sebagai file CSV.'],
            'analisis' => ['fa-chart-pie', 'Analisis', route('admin.assessments.analysis', $assessment), null, 'Gambaran visual hasil: empat pilar, 12 dimensi, matriks peserta, profil individu, dan kecukupan bukti.'],
        ],
    ];
    $hints = collect($groups)->collapse();
@endphp

<div class="mb-6">
    <a href="{{ route('admin.assessments.index') }}" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700">
        <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Semua assessment
    </a>
    <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $assessment->title }}</h1>

    <nav aria-label="Langkah assessment" x-data x-init="$nextTick(() => { const on = $el.querySelector('[aria-current=page]'); if (on) $el.scrollLeft += on.getBoundingClientRect().left - $el.getBoundingClientRect().left - ($el.clientWidth - on.offsetWidth) / 2 })" class="mt-3 -mx-4 px-4 sm:mx-0 sm:px-0 overflow-x-auto">
        <div class="flex items-stretch gap-4 min-w-max">
            @foreach ($groups as $group => $steps)
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">{{ $group }}</p>
                    <ul class="flex gap-1.5">
                        @foreach ($steps as $key => [$mark, $label, $url, $tab])
                            @php $on = 'bg-primary-600 text-white border-primary-600'; $off = 'bg-white text-gray-700 border-gray-300 hover:border-primary-400'; @endphp
                            <li>
                                <a href="{{ $url }}"
                                    @if ($tabs && $tab) @click.prevent="tab = '{{ $tab }}'; history.replaceState(null, '', @js($url))"
                                        :class="tab === '{{ $tab }}' ? @js($on) : @js($off)" :aria-current="tab === '{{ $tab }}' ? 'page' : null"
                                    @endif
                                    @if ($active === $key) aria-current="page" @endif
                                    class="inline-flex items-center gap-2 min-h-[44px] px-3.5 rounded-lg border text-sm font-semibold whitespace-nowrap {{ $tabs && $tab ? '' : ($active === $key ? $on : $off) }}">
                                    @if (is_numeric($mark))
                                        <span class="w-5 h-5 rounded-full bg-black/10 text-xs inline-flex items-center justify-center" aria-hidden="true">{{ $mark }}</span>
                                    @else
                                        <i class="fas {{ $mark }}" aria-hidden="true"></i>
                                    @endif
                                    {{ $label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </nav>

    @if ($tabs)
        @foreach ($hints as $key => $step)
            @if ($step[3])<p x-show="tab === '{{ $step[3] }}'" x-cloak class="mt-3 text-sm text-gray-600">{{ $step[4] }}</p>@endif
        @endforeach
    @else
        <p class="mt-3 text-sm text-gray-600">{{ $hints[$active][4] }}</p>
    @endif
</div>
