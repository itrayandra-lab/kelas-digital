@extends('layouts.admin')

@section('title', 'Tambah Kelas')

@section('content')
    <a href="{{ route('admin.courses.index') }}" class="inline-flex items-center text-sm font-medium text-gray-600 hover:text-gray-900 mb-4">
        <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Kembali ke daftar kelas
    </a>

    <ol class="mb-6 flex flex-wrap gap-x-6 gap-y-2 text-sm">
        <li class="font-semibold text-primary-700"><span class="inline-flex w-6 h-6 mr-1 items-center justify-center rounded-full bg-primary-600 text-white text-xs">1</span> Isi data kelas</li>
        <li class="text-gray-500"><span class="inline-flex w-6 h-6 mr-1 items-center justify-center rounded-full bg-gray-200 text-gray-600 text-xs">2</span> Susun modul, materi, dan soal tes</li>
    </ol>

    <form action="{{ route('admin.courses.store') }}" method="POST" enctype="multipart/form-data" x-data="{ saving: false, dirty: false }" @input="dirty = true" @submit="saving = true"
        x-init="window.addEventListener('beforeunload', e => { if (dirty && ! saving) { e.preventDefault(); e.returnValue = '' } })">
        @csrf
        @include('admin.courses._form')

        <div class="mt-6 mb-20 flex flex-col sm:flex-row sm:items-center sm:justify-end gap-3">
            <p class="text-sm text-gray-600 sm:mr-auto">Setelah disimpan, kamu langsung diarahkan ke langkah 2.</p>
            <button type="submit" :disabled="saving"
                class="inline-flex items-center justify-center px-6 py-3 bg-primary-600 text-white font-semibold text-base rounded-lg shadow-sm hover:bg-primary-700 disabled:opacity-60">
                <span x-show="! saving">Simpan &amp; lanjut isi materi <i class="fas fa-arrow-right ml-2" aria-hidden="true"></i></span>
                <span x-show="saving" x-cloak><i class="fas fa-spinner fa-spin mr-2" aria-hidden="true"></i> Menyimpan…</span>
            </button>
        </div>
    </form>
@endsection

@push('scripts')
@include('partials.tour-assets')
<script>
KATour.page('admin-course-form', [
  { element: '#title', popover: { title: 'Judul kelas', description: 'Nama kelas yang tampil di katalog dan halaman kelas.', side: 'bottom' } },
  { element: '#price', popover: { title: 'Harga', description: 'Pilih Gratis, Sebagian gratis, atau Berbayar penuh. Untuk kelas berbayar, tulis harganya, boleh pakai titik seperti 150.000.', side: 'bottom' } },
  { element: '#trailer_video_id', popover: { title: 'Video perkenalan', description: 'Tempel link YouTube. Gambarnya otomatis jadi sampul kalau gambar sampul tidak diisi.', side: 'top' } },
  { popover: { title: 'Langkah berikutnya', description: 'Tekan "Simpan & lanjut isi materi". Kamu langsung dibawa ke halaman untuk mengisi modul, materi, dan soal.' } }
]);
</script>
@endpush
