{{-- Expects $action, $method, $formId, $question (or null) and $steps. After a refused save the typed input comes back. --}}
@php
    $keep = old('_form') === $formId;
    $val = fn ($field, $current) => $keep ? old($field) : $current;
    $input = 'w-full px-3 py-2 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500';
    $label = 'block text-sm font-semibold text-gray-800 mb-1';
@endphp
<form method="POST" action="{{ $action }}" x-data="{ type: @js($val('type', $question?->type ?? 'radio')) }" class="space-y-4">
    @csrf @method($method)
    <input type="hidden" name="_form" value="{{ $formId }}">
    @if ($keep && $errors->any())
        <div role="alert" class="p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    <div>
        <label for="type-{{ $formId }}" class="{{ $label }}">Jenis jawaban</label>
        <select id="type-{{ $formId }}" name="type" x-model="type" class="{{ $input }} md:w-96">
            @foreach (\App\Models\ProfilingQuestion::TYPES as $key => $name)
                <option value="{{ $key }}">{{ $name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="text-{{ $formId }}" class="{{ $label }}">Pertanyaan</label>
        <textarea id="text-{{ $formId }}" name="text" rows="2" required maxlength="2000" class="{{ $input }}">{{ $val('text', $question?->text) }}</textarea>
    </div>

    <div>
        <label for="hint-{{ $formId }}" class="{{ $label }}">Petunjuk kecil di bawah pertanyaan <span class="font-normal text-gray-500">(boleh kosong)</span></label>
        <input id="hint-{{ $formId }}" type="text" name="hint" maxlength="300" value="{{ $val('hint', $question?->hint) }}" placeholder="Contoh: Pilih paling banyak tiga." class="{{ $input }}">
    </div>

    <div x-show="['radio', 'select', 'checks'].includes(type)">
        <label for="options-{{ $formId }}" class="{{ $label }}">Pilihan jawaban, satu per baris</label>
        <textarea id="options-{{ $formId }}" name="options" rows="5" class="{{ $input }}" placeholder="Produksi&#10;Gudang&#10;Marketing&#10;Lainnya">{{ $val('options', implode("\n", $question?->options ?? [])) }}</textarea>
        <p class="mt-1 text-xs text-gray-500">Pilihan bernama <strong>Lainnya</strong> otomatis membuka kotak isian supaya karyawan bisa menulis sendiri.</p>
    </div>

    <div x-show="type === 'checks'">
        <label for="max-{{ $formId }}" class="{{ $label }}">Maksimal dipilih <span class="font-normal text-gray-500">(kosongkan kalau bebas)</span></label>
        <input id="max-{{ $formId }}" type="number" name="max" min="1" max="50" value="{{ $val('max', $question?->max) }}" class="{{ $input }} w-32">
    </div>

    <div x-show="type === 'matrix'" class="grid md:grid-cols-2 gap-4">
        <div>
            <label for="rows-{{ $formId }}" class="{{ $label }}">Baris tabel (yang ditanyakan), satu per baris</label>
            <textarea id="rows-{{ $formId }}" name="rows" rows="5" class="{{ $input }}" placeholder="Microsoft Excel&#10;Email&#10;Canva">{{ $val('rows', implode("\n", $question?->rows ?? [])) }}</textarea>
        </div>
        <div>
            <label for="cols-{{ $formId }}" class="{{ $label }}">Kolom tabel (pilihan jawaban), satu per baris</label>
            <textarea id="cols-{{ $formId }}" name="cols" rows="5" class="{{ $input }}" placeholder="Belum pernah&#10;Bisa sedikit&#10;Mandiri">{{ $val('cols', implode("\n", $question?->columns() ?? [])) }}</textarea>
        </div>
    </div>

    <label class="flex items-center gap-3 min-h-[44px] text-sm text-gray-800">
        <input type="checkbox" name="optional" value="1" class="h-5 w-5" @checked($val('optional', $question?->optional))>
        Boleh dikosongkan (tidak wajib dijawab)
    </label>

    @if ($question && $steps->count() > 1)
        <div>
            <label for="step-{{ $formId }}" class="{{ $label }}">Ada di langkah</label>
            <select id="step-{{ $formId }}" name="profiling_step_id" class="{{ $input }} md:w-96">
                @foreach ($steps as $s)
                    <option value="{{ $s->id }}" @selected($s->id === $question->profiling_step_id)>{{ $loop->iteration }}. {{ $s->title }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="flex gap-2">
        <button type="submit" class="min-h-[44px] px-5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700">Simpan pertanyaan</button>
        <button type="button" @click="$dispatch('close-form')" class="min-h-[44px] px-5 bg-white border border-gray-300 text-sm font-semibold rounded-lg">Batal</button>
    </div>
</form>
