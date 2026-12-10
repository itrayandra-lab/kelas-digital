{{-- School and program of a class in one dropdown: each school is a group, its programs (sub categories) the
     choices under it. Expects $schools (top categories with children, already limited to what this user may use)
     and $selected (a category id or null). --}}
<div>
    <label for="course_category_id" class="block text-sm font-semibold text-gray-800 mb-2">Sekolah &amp; program <span class="text-red-600">*</span></label>
    <select name="course_category_id" id="course_category_id" required
        class="w-full block px-4 py-3 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
        <option value="" disabled @selected(! old('course_category_id', $selected))>Pilih sekolah dan programnya…</option>
        @foreach ($schools as $school)
            <optgroup label="{{ $school->name }}">
                <option value="{{ $school->id }}" @selected((string) old('course_category_id', $selected) === (string) $school->id)>{{ $school->name }} (umum)</option>
                @foreach ($school->children as $program)
                    <option value="{{ $program->id }}" @selected((string) old('course_category_id', $selected) === (string) $program->id)>{{ $program->name }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    @if ($schools->isEmpty())
        <p class="mt-1 text-sm text-amber-700">Akunmu belum dipasangkan ke sekolah mana pun, jadi belum bisa membuat kelas. Minta admin mengaturnya di Kelola Pengguna.</p>
    @else
        <p class="mt-1 text-xs text-gray-500">Tidak ada program yang cocok? Pilih "(umum)" di sekolahnya, atau minta admin menambah program di Kategori Kelas.</p>
    @endif
    @error('course_category_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
