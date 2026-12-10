{{-- Which school a category belongs to. Empty makes it a school itself. Expects $schools and $selected. --}}
<div>
    <label for="parent_id" class="block text-sm font-medium text-gray-700 mb-2">Di bawah sekolah</label>
    @if ($schools->isEmpty() && isset($category))
        <p class="px-4 py-2.5 border border-dashed border-gray-300 rounded-lg text-sm text-gray-600">Ini sekolah yang sudah punya program, jadi tetap menjadi sekolah.</p>
    @else
        <select name="parent_id" id="parent_id"
            class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
            <option value="">Tidak ada (jadikan sekolah baru)</option>
            @foreach ($schools as $school)
                <option value="{{ $school->id }}" @selected((string) old('parent_id', $selected) === (string) $school->id)>{{ $school->name }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Contoh: kategori "Formulasi" dipilih di bawah Sekolah Kosmetik Indonesia.</p>
    @endif
    @error('parent_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
