@extends('layouts.admin')

@section('title', 'Kelola Kelas')

@section('content')

    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-6">
        <div class="flex-1">
            @if(request()->boolean('harga'))
                <p class="text-sm text-amber-800">Menampilkan kelas yang harga barunya menunggu persetujuan. <a href="{{ route('admin.courses.index') }}" class="font-semibold underline">Tampilkan semua kelas</a></p>
            @endif
        </div>
        @can('create courses')
        <a href="{{ route('admin.courses.create') }}" data-tour="add-course"
            class="inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white font-semibold text-sm rounded-lg shadow-sm hover:bg-primary-700 transition-colors duration-300">
            <i class="fas fa-plus mr-2 -ml-1 text-base"></i>
            Tambah Kelas
        </a>
        @endcan
    </div>

    @if (session('success'))
        <div class="bg-green-50 border border-green-200 text-sm text-green-700 px-4 py-3 rounded-lg mb-6">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="bg-red-50 border border-red-200 text-sm text-red-700 px-4 py-3 rounded-lg mb-6">
            {{ session('error') }}
        </div>
    @endif

    @if($schools->count() > 1 || $search !== '' || $courses->total() > 10)
        <form method="GET" action="{{ route('admin.courses.index') }}" class="flex flex-col sm:flex-row gap-2 mb-4" role="search">
            @if($schools->count() > 1)
                <label for="filter-school" class="sr-only">Sekolah</label>
                <select id="filter-school" name="sekolah" onchange="this.form.submit()" class="min-h-[44px] px-3 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="">Semua sekolah</option>
                    @foreach($schools as $s)
                        <option value="{{ $s->id }}" @selected($school?->is($s))>{{ $s->name }}</option>
                    @endforeach
                </select>
            @endif
            <label for="filter-q" class="sr-only">Cari judul kelas</label>
            <input id="filter-q" type="search" name="q" value="{{ $search }}" placeholder="Cari judul kelas…" class="flex-1 min-h-[44px] px-3 border border-gray-300 rounded-lg text-sm">
            <button type="submit" class="min-h-[44px] px-4 rounded-lg bg-gray-800 text-white text-sm font-semibold">Cari</button>
            @if($school || $search !== '')
                <a href="{{ route('admin.courses.index') }}" class="min-h-[44px] inline-flex items-center justify-center px-4 rounded-lg border border-gray-300 text-sm text-gray-700">Reset</a>
            @endif
        </form>
    @endif

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th scope="col"
                            class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Judul</th>
                        <th scope="col"
                            class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Pakar / Mentor</th>
                        <th scope="col"
                            class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Harga</th>
                        <th scope="col"
                            class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Sekolah / Program</th>
                        <th scope="col"
                            class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Level</th>
                        <th scope="col"
                            class="px-4 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($courses as $course)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-4">
                                <div class="text-sm font-medium text-gray-900 mb-1">{{ $course->title }}</div>
                                @include('admin.courses._publish')
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-700">{{ $course->instructor }}</div>
                                @if($course->mentor)<div class="text-xs text-gray-500">Mentor: {{ $course->mentor->name }}</div>@endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-700">{{ $course->price > 0 ? 'Rp '.number_format($course->price, 0, ',', '.') : 'Gratis' }}</div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @php $cat = $course->category; @endphp
                                <div class="text-xs text-gray-500">{{ $cat?->parent?->name ?? $cat?->name ?? '-' }}</div>
                                <div class="text-sm text-gray-700">{{ $cat ? ($cat->parent ? $cat->name : 'Umum') : '' }}</div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <span
                                    class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-primary-100 text-primary-800">
                                    {{ \App\Models\Course::LEVELS[$course->level] ?? $course->level }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-sm font-medium">
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                                <a href="{{ route('admin.courses.show', $course->id) }}" data-tour="learners-btn"
                                    class="inline-flex items-center whitespace-nowrap px-2.5 py-1 bg-white border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50"><i class="fas fa-users mr-1"></i> Peserta ({{ $course->enrollments_count }})</a>
                                @can('edit courses')
                                <a href="{{ route('admin.curriculum.show', $course) }}" data-tour="curriculum-btn"
                                    class="inline-flex items-center whitespace-nowrap px-2.5 py-1 bg-primary-600 text-white rounded-md hover:bg-primary-700"><i class="fas fa-list-ol mr-1"></i> Kurikulum &amp; Tes</a>
                                <a href="{{ route('admin.courses.edit', $course->id) }}" data-tour="edit-course"
                                    class="text-primary-600 hover:text-primary-800">Edit</a>
                                @endcan
                                @can('delete courses')
                                <form action="{{ route('admin.courses.destroy', $course->id) }}" method="POST"
                                    class="inline"
                                    onsubmit="return confirm(@js('Hapus kelas '.$course->title.' beserta semua modul, materi, dan soal tesnya? Tidak bisa dibatalkan.'));">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                                </form>
                                @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500">
                                Belum ada kelas. Klik "Tambah Kelas" untuk mulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $courses->links() }}
    </div>

@endsection

@push('scripts')
@include('partials.tour-assets')
<script>
KATour.page('admin-courses', [
  { popover: { title: 'Kelola Kelas', description: 'Di sini semua kelas dibuat dan diatur. Alurnya cuma 2 langkah: isi detail kelas, lalu susun kurikulum & soal tesnya.' } },
  { element: '[data-tour="add-course"]', popover: { title: '1. Buat kelas baru', description: 'Isi judul, deskripsi, harga (atau gratis), trailer YouTube, dan thumbnail. Ini yang dilihat calon peserta di halaman kelas.', side: 'bottom' } },
  { element: '[data-tour="curriculum-btn"]', popover: { title: '2. Kurikulum & Tes', description: 'Setelah kelas dibuat, klik ini untuk menyusun modul, materi video/tulisan, dan soal pre-test & post-test.', side: 'left' } },
  { element: '[data-tour="learners-btn"]', popover: { title: 'Peserta kelas', description: 'Lihat siapa saja yang mendaftar, progres belajar masing-masing, nilai tes per modul, dan ekspor datanya ke CSV.', side: 'left' } },
  { element: '[data-tour="edit-course"]', popover: { title: 'Ubah detail kelas', description: 'Klik Edit kalau mau mengganti judul, harga, thumbnail, atau deskripsi.', side: 'left' } },
  { popover: { title: 'Sekolah dan program', description: 'Menu "Kelola Sekolah" di samping berisi sekolah (mis. doBetter Class), dan menu "Kelola Program" berisi program di dalamnya (mis. Digital Marketing). Di halaman Kelas, pengunjung memilih sekolah dulu, lalu programnya.' } }
]);
</script>
@endpush
