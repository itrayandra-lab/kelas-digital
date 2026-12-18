@extends('layouts.admin')

@section('title', $assessment ? 'Edit Assessment' : 'Tambah Assessment')

{{-- Expects $assessment (or null). Parts and questions are added on the curriculum page after saving. --}}
@section('content')
@php
    $input = 'w-full block px-4 py-3 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent';
    $label = 'block text-sm font-semibold text-gray-800 mb-2';
@endphp

@if ($assessment)
    @include('admin.assessments._steps', ['active' => 'jadwal'])
@else
<a href="{{ route('admin.assessments.index') }}" class="inline-flex items-center mb-4 text-sm font-medium text-gray-500 hover:text-gray-700">
    <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Kembali ke Kelola Assessment
</a>
@endif

@if ($errors->any())
    <div role="alert" tabindex="-1" x-data x-init="$el.focus()" class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 focus:outline-none">
        <p class="font-semibold">Ada {{ $errors->count() }} isian yang perlu dibenahi:</p>
        <ul class="mt-1 list-disc pl-5 text-sm">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ $assessment ? route('admin.assessments.update', $assessment) : route('admin.assessments.store') }}"
    class="bg-white rounded-lg shadow-sm p-6 md:p-8 space-y-6 max-w-3xl">
    @csrf
    @if ($assessment) @method('PUT') @endif

    <p class="text-sm text-gray-600">Kolom bertanda <span class="text-red-600 font-bold">*</span> wajib diisi.{{ $assessment ? '' : ' Setelah disimpan, kamu langsung diarahkan ke halaman untuk menambah bagian dan soal.' }}</p>

    <div>
        <label for="title" class="{{ $label }}">Nama assessment <span class="text-red-600">*</span></label>
        <input type="text" name="title" id="title" value="{{ old('title', $assessment?->title) }}" required maxlength="255" placeholder="Contoh: Assessment Magang Batch 2" class="{{ $input }}">
    </div>

    <div>
        <label for="description" class="{{ $label }}">Penjelasan untuk peserta <span class="text-red-600">*</span></label>
        <textarea name="description" id="description" rows="4" required maxlength="5000" class="{{ $input }}"
            placeholder="Untuk siapa assessment ini, apa yang dinilai, dan berapa lama kira-kira.">{{ old('description', $assessment?->description) }}</textarea>
        <p class="mt-1 text-xs text-gray-500">Tampil di halaman assessment sebelum peserta mulai.</p>
    </div>

    @php
        $first = $assessment?->sections->first()?->opens_at;
        $rows = old('parts', $assessment
            ? $assessment->sections->map(fn ($s) => ['id' => $s->id, 'title' => $s->title, 'start' => $s->opens_at?->format('H:i') ?? '', 'end' => $s->closes_at?->format('H:i') ?? '', 'kind' => $s->is_profiling ? 'profiling' : 'exam'])->values()->all()
            : [['id' => null, 'title' => 'Bagian 1', 'start' => '', 'end' => '', 'kind' => 'exam']]);
    @endphp
    <fieldset x-data="assessmentParts(@js($rows))" class="rounded-xl border border-gray-200 p-5 space-y-5">
        <legend class="px-2 text-base font-bold text-gray-900">Jadwal &amp; bagian</legend>

        <div class="flex flex-col sm:flex-row sm:items-end gap-4">
            <div class="sm:w-60">
                <label for="date" class="{{ $label }}">Tanggal pelaksanaan</label>
                <input type="date" name="date" id="date" x-model="date" class="{{ $input }}" value="{{ old('date', $first?->format('Y-m-d')) }}">
            </div>
            <div class="flex-1 rounded-lg bg-blue-50 border border-blue-100 p-3 text-sm text-blue-900">
                <p class="font-semibold"><i class="fas fa-wand-magic-sparkles mr-1" aria-hidden="true"></i> Ikuti format atasan?</p>
                <p class="text-blue-800">Isi otomatis form profil dan 5 part Jadwal Annual Human Assessment V1.6, pukul 14.30–17.10 WIB. Jeda antarbagian otomatis jadi waktu istirahat.</p>
                <button type="button" @click="useTemplate()" class="mt-2 inline-flex items-center gap-2 px-3 py-1.5 rounded-md bg-white border border-blue-200 font-semibold text-blue-700 hover:bg-blue-100">Pakai format V1.6</button>
            </div>
        </div>
        <p class="text-xs text-gray-500 -mt-2">Kosongkan tanggal kalau assessment boleh dikerjakan kapan saja. Jam mulai dan selesai tiap bagian juga boleh dikosongkan: bagian tanpa jam bisa dikerjakan kapan saja, dan kalau jam selesai diisi, sisa waktu peserta mengikuti jam selesai bagian itu.</p>

        <ol class="space-y-2">
            <template x-for="(row, i) in rows" :key="row.key">
                <li>
                    <div x-show="gap(i) > 0" class="flex items-center gap-2 my-2 pl-3 text-sm font-medium text-amber-700">
                        <i class="fas fa-mug-hot" aria-hidden="true"></i> <span x-text="'Istirahat ' + gap(i) + ' menit'"></span>
                    </div>
                    <div class="grid grid-cols-[auto_1fr] sm:grid-cols-[auto_1fr_8rem_8rem_auto] items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3">
                        <span class="w-8 h-8 rounded-full bg-primary-600 text-white text-sm font-bold flex items-center justify-center" x-text="i + 1"></span>
                        <div>
                            <label :for="'part-title-' + i" class="sr-only">Nama bagian</label>
                            <input type="hidden" :name="'parts[' + i + '][id]'" :value="row.id ?? ''">
                            <input type="text" :id="'part-title-' + i" :name="'parts[' + i + '][title]'" x-model="row.title" required maxlength="255" placeholder="Nama bagian, misal Single Choice" class="{{ $input }} !py-2">
                            <label :for="'part-kind-' + i" class="sr-only">Isi bagian</label>
                            <select :id="'part-kind-' + i" :name="'parts[' + i + '][kind]'" x-model="row.kind" class="mt-2 w-full sm:w-auto px-3 py-1.5 text-sm border border-gray-300 rounded-lg bg-white">
                                <option value="exam">Isi: soal ujian</option>
                                <option value="profiling">Isi: form profil karyawan (tanpa nilai)</option>
                            </select>
                            <p x-show="row.kind === 'profiling'" x-cloak class="mt-1 text-xs text-gray-600">
                                Pertanyaannya sama untuk semua assessment.
                                <a href="{{ route('admin.profiling.index') }}" target="_blank" rel="noopener" class="font-semibold text-primary-700 underline">Ubah pertanyaan form profil</a>
                            </p>
                        </div>
                        <div class="col-start-2 sm:col-start-auto">
                            <label :for="'part-start-' + i" class="block text-xs text-gray-600 mb-1">Mulai <span class="font-normal text-gray-400">(opsional)</span></label>
                            <input type="time" :id="'part-start-' + i" :name="'parts[' + i + '][start]'" x-model="row.start" class="{{ $input }} !py-2">
                        </div>
                        <div class="col-start-2 sm:col-start-auto">
                            <label :for="'part-end-' + i" class="block text-xs text-gray-600 mb-1">Selesai <span class="font-normal text-gray-400">(opsional)</span> <span class="text-gray-400" x-show="minutes(row)" x-text="'· ' + minutes(row) + ' menit'"></span></label>
                            <input type="time" :id="'part-end-' + i" :name="'parts[' + i + '][end]'" x-model="row.end" class="{{ $input }} !py-2">
                        </div>
                        <button type="button" @click="rows.splice(i, 1)" x-show="rows.length > 1" class="col-start-2 sm:col-start-auto justify-self-start sm:justify-self-auto w-10 h-10 rounded-lg text-red-600 hover:bg-red-50" :aria-label="'Hapus ' + row.title">
                            <i class="fas fa-trash" aria-hidden="true"></i>
                        </button>
                    </div>
                </li>
            </template>
        </ol>
        <button type="button" @click="add()" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-dashed border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            <i class="fas fa-plus" aria-hidden="true"></i> Tambah bagian
        </button>
        <p class="text-xs text-gray-500">Bagian yang sudah berisi soal tidak ikut terhapus walaupun dibuang dari daftar ini.</p>
    </fieldset>

    <div>
        <label for="access_code" class="{{ $label }}">Kode akses <span class="font-normal text-gray-500">(kosongkan untuk dibuatkan otomatis)</span></label>
        <input type="text" name="access_code" id="access_code" minlength="6" maxlength="32" autocomplete="off" spellcheck="false" class="{{ $input }} uppercase sm:max-w-xs"
            placeholder="Misalnya MAGANG-2026" value="{{ old('access_code', $assessment?->access_code) }}">
        @error('access_code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-gray-500">Peserta mengetik kode ini di <b>{{ route('assessment.join') }}</b>, atau membuka tautan undangan yang kodenya sudah terisi. Setiap assessment punya kode sendiri. Peserta yang sudah terdaftar tidak terpengaruh kalau kodenya diganti.</p>
    </div>

    <div class="rounded-lg border border-gray-200 p-4">
        <input type="hidden" name="for_employees" value="0">
        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" name="for_employees" value="1" @checked(old('for_employees', $assessment?->for_employees)) class="mt-1 w-5 h-5 rounded border-gray-300 text-primary-600">
            <span>
                <span class="block text-sm font-semibold text-gray-800">Untuk karyawan</span>
                <span class="block text-sm text-gray-600">Karyawan yang mendaftar lewat <b>{{ url('/karyawan') }}</b> otomatis ikut assessment ini, tanpa kode akses. Yang sudah mendaftar langsung ditambahkan saat disimpan.</span>
            </span>
        </label>
    </div>

    <div class="flex flex-wrap gap-3">
        <button type="submit" class="px-6 py-3 bg-primary-600 text-white font-semibold rounded-lg shadow-sm hover:bg-primary-700">{{ $assessment ? 'Simpan perubahan' : 'Simpan & isi soal' }}</button>
        <a href="{{ route('admin.assessments.index') }}" class="px-6 py-3 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200">Batal</a>
    </div>
</form>

<script>
function assessmentParts(rows) {
    let key = 0;
    const toMin = t => { if (!t) return null; const [h, m] = t.split(':').map(Number); return h * 60 + m; };
    return {
        date: document.getElementById('date')?.value || '',
        rows: rows.map(r => ({ ...r, start: r.start ?? '', end: r.end ?? '', key: key++ })),
        add() {
            const last = this.rows[this.rows.length - 1];
            this.rows.push({ id: null, title: 'Bagian ' + (this.rows.length + 1), start: last?.end || '', end: '', kind: 'exam', key: key++ });
        },
        useTemplate() {
            // Jadwal Master Blueprint V1.6; the gaps between parts are the breaks.
            const keep = this.rows.filter(r => r.id);
            this.rows = [
                ['Employee Profiling Form', '14:30', '14:45', 'profiling'],
                ['Part 1: Single Choice Objective', '14:45', '15:10', 'exam'],
                ['Part 2: Behavioral Judgment', '15:10', '15:35', 'exam'],
                ['Part 3: Multiple Choice Objective', '15:55', '16:10', 'exam'],
                ['Part 4: Multi-Dimensional Behavioral', '16:10', '16:25', 'exam'],
                ['Part 5: Structured Guided Essay', '16:30', '17:10', 'exam'],
            ].map(([title, start, end, kind], i) => ({ id: keep[i]?.id ?? null, title, start, end, kind, key: key++ }));
        },
        minutes(row) { const a = toMin(row.start), b = toMin(row.end); return a !== null && b > a ? b - a : 0; },
        gap(i) { if (!i) return 0; const a = toMin(this.rows[i - 1].end), b = toMin(this.rows[i].start); return a !== null && b > a ? b - a : 0; },
    };
}
</script>
@endsection
