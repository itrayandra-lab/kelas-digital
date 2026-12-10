{{-- Article author, picked from Admin > Penulis. Expects $authors and $selected (an author id or null). --}}
<div>
    <label for="author_id" class="block text-sm font-medium text-gray-700 mb-2">Penulis</label>
    <select name="author_id" id="author_id" required
        class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
        <option value="">Pilih penulis…</option>
        @foreach($authors as $author)
            <option value="{{ $author->id }}" @selected((string) old('author_id', $selected) === (string) $author->id)>{{ $author->name }}</option>
        @endforeach
    </select>
    <p class="mt-1 text-xs text-gray-500">Tidak ada di daftar? <a href="{{ route('admin.authors.create') }}" target="_blank" class="text-primary-600 hover:underline">Tambah penulis</a> lalu muat ulang halaman ini.</p>
    @error('author_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
