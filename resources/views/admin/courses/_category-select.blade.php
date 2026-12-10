{{-- School first, then one of its programs (sub categories). Only the program list is sent; "Umum" files the class
     under the school itself. Expects $schools (top categories with children, already limited to what this user may
     use) and $selected (a category id or null). --}}
@php
    $current = (int) old('course_category_id', $selected);
    $startSchool = $schools->first(fn ($s) => $s->id === $current || $s->children->contains('id', $current))?->id
        ?? ($schools->count() === 1 ? $schools->first()->id : null);
    $tree = $schools->map(fn ($s) => ['id' => $s->id, 'programs' => $s->children->map->only(['id', 'name'])->values()])->values();
    $select = 'w-full block px-4 py-3 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition disabled:bg-gray-50 disabled:text-gray-400';
@endphp
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4"
    x-data="{ tree: @js($tree), school: @js($startSchool ?? ''), program: @js($current ?: ''),
              get programs() { return this.tree.find(s => s.id == this.school)?.programs ?? [] } }">
    <div>
        <label for="course_school" class="block text-sm font-semibold text-gray-800 mb-2">Sekolah <span class="text-red-600">*</span></label>
        <select id="course_school" x-model.number="school" @change="program = school" required class="{{ $select }}">
            <option value="" @selected(! $startSchool)>Pilih sekolah…</option>
            @foreach ($schools as $school)
                <option value="{{ $school->id }}" @selected($startSchool === $school->id)>{{ $school->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="course_category_id" class="block text-sm font-semibold text-gray-800 mb-2">Program <span class="text-red-600">*</span></label>
        <select name="course_category_id" id="course_category_id" x-model.number="program" required :disabled="! school" class="{{ $select }}">
            {{-- Built by Alpine: hiding <option>s with CSS does not work in Safari on iPhone. --}}
            <option :value="school || ''" :selected="program == school" x-text="school ? 'Umum (belum masuk program)' : 'Pilih sekolah dulu'"></option>
            <template x-for="p in programs" :key="p.id">
                <option :value="p.id" :selected="p.id == program" x-text="p.name"></option>
            </template>
        </select>
    </div>
    <div class="sm:col-span-2 -mt-2">
        @if ($schools->isEmpty())
            <p class="text-sm text-amber-700">Akunmu belum dipasangkan ke sekolah mana pun, jadi belum bisa membuat kelas. Minta admin mengaturnya di Kelola Pengguna.</p>
        @else
            <p class="text-xs text-gray-500">Tidak ada program yang cocok? Pilih "Umum", atau minta admin menambah program di Kategori Kelas.</p>
        @endif
        @error('course_category_id')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>
