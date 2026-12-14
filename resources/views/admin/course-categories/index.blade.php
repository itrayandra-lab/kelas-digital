@extends('layouts.admin')

@section('title', 'Kelola Sekolah')

@section('content')

<div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
    <div class="text-sm text-gray-600 max-w-2xl space-y-1">
        <p>Setiap sekolah punya halaman sendiri dan bisa tampil di homepage. Program di dalam tiap sekolah diatur di menu <a href="{{ route('admin.programs.index') }}" class="font-medium text-primary-600 hover:underline">Program</a>.</p>
        <p><strong>Urutan</strong> di daftar ini sama dengan urutan sekolah di homepage dan di halaman Kelas. Pakai tombol <i class="fas fa-arrow-up text-xs" aria-hidden="true"></i><span class="sr-only">naik</span> dan <i class="fas fa-arrow-down text-xs" aria-hidden="true"></i><span class="sr-only">turun</span> untuk memindahkan; nomornya menyesuaikan sendiri. Sekolah utama selalu di urutan 1 dan tampil sebagai kartu besar di homepage. Untuk memindahkannya, hilangkan dulu centang Sekolah utama di Edit sekolah.</p>
    </div>
    @can('create course categories')
        <a href="{{ route('admin.course-categories.create') }}" class="inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white font-semibold text-sm rounded-lg shadow-sm hover:bg-primary-700 transition-colors">
            <i class="fas fa-plus mr-2" aria-hidden="true"></i> Tambah Sekolah
        </a>
    @endcan
</div>

@if (session('error'))
    <div role="alert" class="bg-amber-50 border border-amber-200 text-sm text-amber-800 px-4 py-3 rounded-lg mb-6">{{ session('error') }}</div>
@endif
@if (session('success'))
    <div role="status" class="bg-green-50 border border-green-200 text-sm text-green-700 px-4 py-3 rounded-lg mb-6">{{ session('success') }}</div>
@endif

<div class="space-y-6">
    @forelse ($schools as $school)
        @php $classCount = $school->courses_count + $school->children->sum('courses_count'); @endphp
        <section class="bg-white rounded-lg shadow-sm overflow-hidden" aria-labelledby="school-{{ $school->id }}">
            <div class="flex flex-col md:flex-row gap-4 p-5 border-b border-gray-200">
                @if ($school->image_url)
                    <img src="{{ $school->image_url }}" alt="" width="160" height="56" loading="lazy" class="w-full md:w-40 h-24 md:h-20 rounded-lg object-cover bg-gray-100">
                @else
                    @can('edit course categories')
                        <a href="{{ route('admin.course-categories.edit', $school) }}#gambar" class="w-full md:w-40 h-24 md:h-20 rounded-lg border-2 border-dashed border-primary-200 bg-primary-50 flex flex-col items-center justify-center text-primary-600 text-sm hover:bg-primary-100">
                            <i class="fas fa-image" aria-hidden="true"></i> Tambah gambar
                        </a>
                    @else
                        <div class="w-full md:w-40 h-24 md:h-20 rounded-lg bg-primary-50 flex items-center justify-center text-primary-600 text-sm">Belum ada gambar</div>
                    @endcan
                @endif
                <div class="flex-1 min-w-0">
                    <h2 id="school-{{ $school->id }}" class="text-lg font-bold text-gray-900 flex items-center gap-3">
                        <span class="inline-flex w-8 h-8 shrink-0 items-center justify-center rounded-full bg-primary-600 text-white text-sm" title="Urutan ke-{{ $loop->iteration }}">{{ $loop->iteration }}</span>
                        {{ $school->name }}
                    </h2>
                    <div class="mt-1 flex flex-wrap gap-2 text-xs">
                        @if ($school->on_homepage)
                            <span class="px-2 py-0.5 rounded-full bg-green-50 text-green-700">Tampil di homepage</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">Tidak tampil di homepage</span>
                        @endif
                        @if ($school->featured)<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800">Sekolah utama</span>@endif
                        <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700">{{ $school->children_count }} program · {{ $classCount }} kelas</span>
                    </div>
                    <p class="mt-2 text-sm text-gray-600 line-clamp-2">{{ $school->description }}</p>
                </div>
                <div class="flex flex-wrap md:flex-col items-start gap-x-4 gap-y-2 text-sm font-medium shrink-0">
                    @can('edit course categories')
                        <div class="flex gap-2">
                            @php $locked = $school->featured; $belowLocked = $loop->index === 1 && $schools->first()->featured; @endphp
                            @foreach (['up' => ['fa-arrow-up', 'Naikkan', $loop->first || $locked || $belowLocked], 'down' => ['fa-arrow-down', 'Turunkan', $loop->last || $locked]] as $direction => [$icon, $text, $edge])
                                <form action="{{ route('admin.course-categories.move', [$school, $direction]) }}" method="POST">
                                    @csrf @method('PUT')
                                    <button type="submit" @disabled($edge) aria-label="{{ $text }} {{ $school->name }}"
                                        class="w-10 h-10 inline-flex items-center justify-center rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 disabled:opacity-30 disabled:cursor-not-allowed">
                                        <i class="fas {{ $icon }}" aria-hidden="true"></i>
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @endcan
                    <a href="{{ route('school.show', $school->slug) }}" target="_blank" class="text-gray-600 hover:text-gray-900">Lihat halaman <i class="fas fa-external-link-alt text-xs" aria-hidden="true"></i></a>
                    @can('edit course categories')
                        <a href="{{ route('admin.course-categories.edit', $school) }}" class="text-primary-600 hover:text-primary-800">Edit sekolah</a>
                    @endcan
                    @can('delete course categories')
                        <form action="{{ route('admin.course-categories.destroy', $school) }}" method="POST" onsubmit="return confirm('Hapus sekolah {{ e($school->name) }}?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                        </form>
                    @endcan
                </div>
            </div>

            <div class="px-5 py-3 text-sm">
                @if ($school->children_count)
                    <a href="{{ route('admin.programs.index', ['sekolah' => $school->id]) }}" class="font-medium text-primary-600 hover:text-primary-800">Lihat &amp; atur {{ $school->children_count }} program <span aria-hidden="true">→</span></a>
                @else
                    <span class="text-gray-600">Belum ada program; kelas tetap bisa dimasukkan sebagai "Umum".</span>
                    <a href="{{ route('admin.programs.index', ['sekolah' => $school->id]) }}" class="ml-2 font-medium text-primary-600 hover:text-primary-800">Tambah program <span aria-hidden="true">→</span></a>
                @endif
            </div>
        </section>
    @empty
        <p class="bg-white rounded-lg shadow-sm p-8 text-center text-sm text-gray-500">Belum ada sekolah. Klik Tambah Sekolah untuk membuat yang pertama.</p>
    @endforelse
</div>

@endsection
