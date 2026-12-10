{{-- Expects: $action, $method, $lesson (nullable), $formId. After a failed save the typed input comes back (files must be picked again). --}}
@php $keep = old('_form') === $formId; @endphp
<form action="{{ $action }}" method="POST" enctype="multipart/form-data" x-data="{ type: @js($keep ? old('type', 'video') : ($lesson?->type ?? 'video')) }" class="space-y-4">
    @csrf
    @method($method)
    <input type="hidden" name="_form" value="{{ $formId }}">
    @if($keep && $errors->any())
        <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            <div class="mt-1 text-xs">File yang tadi dipilih perlu dipilih ulang.</div>
        </div>
    @endif

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Judul materi</label>
        <input type="text" name="title" value="{{ $keep ? old('title') : $lesson?->title }}" required placeholder="mis. Pengenalan Personal Branding"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
    </div>

    <div>
        <span class="block text-sm font-medium text-gray-700 mb-1">Jenis materi</span>
        <div class="flex gap-3">
            <label class="flex items-center gap-2 px-3 py-2 border rounded-lg cursor-pointer" :class="type === 'video' ? 'border-primary-500 bg-primary-50' : 'border-gray-300'">
                <input type="radio" name="type" value="video" x-model="type"> <i class="fas fa-play-circle text-primary-600"></i> Video
            </label>
            <label class="flex items-center gap-2 px-3 py-2 border rounded-lg cursor-pointer" :class="type === 'text' ? 'border-primary-500 bg-primary-50' : 'border-gray-300'">
                <input type="radio" name="type" value="text" x-model="type"> <i class="fas fa-file-alt text-primary-600"></i> Tulisan
            </label>
            <label class="flex items-center gap-2 px-3 py-2 border rounded-lg cursor-pointer" :class="type === 'pdf' ? 'border-primary-500 bg-primary-50' : 'border-gray-300'">
                <input type="radio" name="type" value="pdf" x-model="type"> <i class="fas fa-file-pdf text-red-500"></i> PDF
            </label>
        </div>
    </div>

    <div x-show="type === 'pdf'" x-cloak>
        <label class="block text-sm font-medium text-gray-700 mb-1">File PDF</label>
        @if($lesson?->pdf_path)
            <p class="text-xs text-gray-600 mb-1"><i class="fas fa-file-pdf text-red-500 mr-1"></i> Sudah ada file PDF. Pilih file baru hanya kalau mau menggantinya.</p>
        @endif
        <input type="file" name="pdf" accept="application/pdf" :required="type === 'pdf' && {{ $lesson?->pdf_path ? 'false' : 'true' }}"
            class="block w-full text-sm text-gray-700 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-primary-50 file:text-primary-700">
        <p class="mt-1 text-xs text-gray-500">Maksimal 50 MB. Peserta membaca PDF langsung di halaman materi, tanpa tombol unduh, dan harus menggulir sampai halaman terakhir untuk lanjut.</p>
    </div>

    <div x-show="type === 'video'">
        <label class="block text-sm font-medium text-gray-700 mb-1">Link video YouTube</label>
        <input type="text" name="youtube_video_id" value="{{ $keep ? old('youtube_video_id') : ($lesson?->youtube_video_id ? 'https://youtu.be/'.$lesson->youtube_video_id : '') }}"
            :required="type === 'video'" placeholder="Tempel link YouTube, mis. https://youtu.be/xxxx"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
        <p class="mt-1 text-xs text-gray-500">Peserta wajib menonton minimal 90% video dan tidak bisa melompati bagian yang belum ditonton.</p>
        <p class="mt-1 text-xs text-amber-700"><i class="fas fa-eye-slash mr-1"></i> Upload video materi sebagai <strong>Unlisted</strong> (Tidak publik) di YouTube supaya tidak bisa dicari, dan pastikan "Izinkan penyematan" aktif. Video Private tidak bisa diputar di sini.</p>
    </div>

    <div x-show="type === 'text'" class="space-y-3">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Upload file Word (.docx)</label>
            <input type="file" name="docx" accept=".docx"
                class="block w-full text-sm text-gray-700 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-primary-50 file:text-primary-700">
            <p class="mt-1 text-xs text-gray-500">Cara paling mudah untuk materi bacaan. Judul (style Heading 1–3), bullet, huruf tebal/miring, dan tabel ikut terbawa. Gambar di dalam Word belum ikut. Maksimal 10 MB.</p>
        </div>

        @if($lesson?->hasRichLayout())
            <p class="text-xs text-gray-700 bg-blue-50 border border-blue-100 rounded-lg px-3 py-2">
                <i class="fas fa-file-word text-blue-600 mr-1"></i> Isi materi ini berasal dari file Word (ada judul bertingkat atau tabel), jadi tidak dibuka di editor supaya formatnya tidak rusak.
                Untuk mengubah isinya, perbaiki file Word-nya lalu upload ulang di atas. Kalau tidak upload apa-apa, isi lama tetap dipakai.
            </p>
        @else
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Atau tulis langsung di editor</label>
                <x-trix-input :id="$formId.'_content'" name="content" :value="$keep ? old('content', '') : ($lesson?->content ?? '')" class="min-h-[220px]" />
                <p class="mt-1 text-xs text-gray-500">Untuk tulisan pendek. Kalau file Word di atas diisi, isi editor ini diganti dengan isi file tersebut.</p>
            </div>
        @endif
        <p class="text-xs text-gray-500">Peserta harus membaca sampai bawah untuk lanjut.</p>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Durasi (menit, opsional)</label>
        <p class="text-xs text-gray-500 mb-1">Hanya keterangan untuk peserta. Panjang video asli diambil otomatis dari YouTube.</p>
        <input type="number" name="duration" min="0" value="{{ $keep ? old('duration') : $lesson?->duration }}"
            class="w-32 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
    </div>

    <div class="flex gap-2">
        <button type="submit" class="px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700">Simpan materi</button>
        <button type="button" @click="$dispatch('close-form')" class="px-4 py-2 bg-white border border-gray-300 text-sm rounded-lg">Batal</button>
    </div>
</form>
