@extends('layouts.admin')

@section('title', 'Kelola Sekolah')

@section('content')

<div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
    <p class="text-sm text-gray-600 max-w-2xl">Setiap sekolah punya halaman sendiri dan bisa tampil di homepage. Di dalam sekolah ada program, dan kelas dimasukkan ke salah satu program itu.</p>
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
                    <div class="w-full md:w-40 h-24 md:h-20 rounded-lg bg-primary-50 flex items-center justify-center text-primary-600 text-sm">Belum ada gambar</div>
                @endif
                <div class="flex-1 min-w-0">
                    <h2 id="school-{{ $school->id }}" class="text-lg font-bold text-gray-900">{{ $school->name }}</h2>
                    <div class="mt-1 flex flex-wrap gap-2 text-xs">
                        @if ($school->on_homepage)
                            <span class="px-2 py-0.5 rounded-full bg-green-50 text-green-700">Tampil di homepage</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">Tidak tampil di homepage</span>
                        @endif
                        @if ($school->featured)<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800">Sekolah utama</span>@endif
                        <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700">{{ $school->children->count() }} program · {{ $classCount }} kelas</span>
                    </div>
                    <p class="mt-2 text-sm text-gray-600 line-clamp-2">{{ $school->description }}</p>
                </div>
                <div class="flex md:flex-col items-start gap-x-4 gap-y-2 text-sm font-medium shrink-0">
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

            <div class="p-5">
                <h3 class="text-sm font-semibold text-gray-800 mb-2">Program di {{ $school->name }}</h3>
                @if ($school->children->isEmpty())
                    <p class="text-sm text-gray-500">Belum ada program. Kelas tetap bisa dimasukkan ke sekolah ini sebagai "Umum".</p>
                @else
                    <ul class="divide-y divide-gray-100">
                        @foreach ($school->children as $program)
                            <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2">
                                <span class="font-medium text-gray-900">{{ $program->name }}</span>
                                <span class="text-sm text-gray-500">{{ $program->courses_count }} kelas</span>
                                @if (! $program->description)<span class="text-xs text-gray-400">belum ada deskripsi</span>@endif
                                <span class="ml-auto flex gap-4 text-sm font-medium">
                                    @can('edit course categories')
                                        <a href="{{ route('admin.course-categories.edit', $program) }}" class="text-primary-600 hover:text-primary-800">Edit</a>
                                    @endcan
                                    @can('delete course categories')
                                        <form action="{{ route('admin.course-categories.destroy', $program) }}" method="POST" onsubmit="return confirm('Hapus program {{ e($program->name) }}?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                                        </form>
                                    @endcan
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @can('create course categories')
                    <form action="{{ route('admin.course-categories.store') }}" method="POST" class="mt-3 flex flex-col sm:flex-row gap-2">
                        @csrf
                        <input type="hidden" name="parent_id" value="{{ $school->id }}">
                        <label for="new-program-{{ $school->id }}" class="sr-only">Nama program baru di {{ $school->name }}</label>
                        <input type="text" name="name" id="new-program-{{ $school->id }}" required maxlength="255" autocomplete="off"
                            value="{{ (string) old('parent_id') === (string) $school->id ? old('name') : '' }}"
                            placeholder="Nama program baru, misalnya Formulasi"
                            class="flex-1 px-4 py-2.5 text-base border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <button type="submit" class="px-4 py-2.5 bg-gray-100 text-gray-800 font-medium text-sm rounded-lg hover:bg-gray-200">+ Tambah program</button>
                    </form>
                    @if ((string) old('parent_id') === (string) $school->id)
                        @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    @endif
                @endcan
            </div>
        </section>
    @empty
        <p class="bg-white rounded-lg shadow-sm p-8 text-center text-sm text-gray-500">Belum ada sekolah. Klik Tambah Sekolah untuk membuat yang pertama.</p>
    @endforelse
</div>

@endsection
