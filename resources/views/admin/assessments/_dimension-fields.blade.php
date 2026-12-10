{{-- Expects $dimension (or null for the add form) and $input. Labels are visible on phones; on wider screens the column headings above stand in. --}}
@php $tag = fn ($text) => '<span class="block mb-1 text-xs font-medium text-gray-600 md:sr-only">'.$text.'</span>'; @endphp
<label class="col-span-2 md:col-span-4">{!! $tag('Nama kompetensi') !!}
    <input type="text" name="name" value="{{ $dimension?->name }}" required maxlength="100" placeholder="mis. Problem solving" class="{{ $input }}"></label>
<label class="col-span-2 md:col-span-2">{!! $tag('Bobot (%)') !!}
    <input type="number" name="weight" value="{{ $dimension?->weight }}" required min="0" max="100" inputmode="numeric" placeholder="mis. 30" class="{{ $input }}"></label>
<label class="md:col-span-2">{!! $tag('Skor rendah berarti') !!}
    <input type="text" name="low_label" value="{{ $dimension?->low_label }}" maxlength="60" placeholder="mis. Introvert" class="{{ $input }}"></label>
<label class="md:col-span-2">{!! $tag('Skor tinggi berarti') !!}
    <input type="text" name="high_label" value="{{ $dimension?->high_label }}" maxlength="60" placeholder="mis. Ekstrovert" class="{{ $input }}"></label>
