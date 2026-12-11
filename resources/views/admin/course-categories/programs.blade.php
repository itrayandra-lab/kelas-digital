@extends('layouts.admin')

@section('title', 'Kelola Program')

{{-- Expects $schools (for the filter and the add form), $school (the filtered one, or null) and $programs (paginated). --}}
@section('content')
@php $input = 'w-full block px-4 py-2.5 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent'; @endphp

<p class="text-sm text-gray-600 max-w-2xl mb-6">
    Program adalah kelompok kelas di dalam sebuah sekolah, misalnya <em>Skin Science</em> di Sekolah Kosmetik Indonesia.
    Saat membuat kelas, kelas dimasukkan ke salah satu program ini.
</p>

@if (session('error'))
    <div role="alert" class="bg-amber-50 border border-amber-200 text-sm text-amber-800 px-4 py-3 rounded-lg mb-6">{{ session('error') }}</div>
@endif
@if (session('success'))
    <div role="status" class="bg-green-50 border border-green-200 text-sm text-green-700 px-4 py-3 rounded-lg mb-6">{{ session('success') }}</div>
@endif

@can('create course categories')
    <form action="{{ route('admin.course-categories.store') }}" method="POST" class="bg-white rounded-lg shadow-sm p-5 mb-6 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        @csrf
        <h2 class="md:col-span-12 text-base font-bold text-gray-900">Tambah program</h2>
        <div class="md:col-span-5">
            <label for="new-program" class="block text-sm font-medium text-gray-700 mb-1">Nama program</label>
            <input type="text" name="name" id="new-program" value="{{ old('name') }}" required maxlength="255" autocomplete="off" placeholder="mis. Formulasi" class="{{ $input }}">
        </div>
        <div class="md:col-span-4">
            <label for="new-program-school" class="block text-sm font-medium text-gray-700 mb-1">Masuk ke sekolah</label>
            <select name="parent_id" id="new-program-school" required class="{{ $input }}">
                <option value="" disabled @selected(! old('parent_id', $school?->id))>Pilih sekolah</option>
                @foreach ($schools as $option)
                    <option value="{{ $option->id }}" @selected((string) old('parent_id', $school?->id) === (string) $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="md:col-span-3 px-4 py-2.5 bg-primary-600 text-white font-semibold text-sm rounded-lg hover:bg-primary-700"><i class="fas fa-plus mr-1" aria-hidden="true"></i> Tambah program</button>
        @if ($errors->any())
            <div role="alert" class="md:col-span-12 text-sm text-red-600">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif
    </form>
@endcan

<section class="bg-white rounded-lg shadow-sm overflow-hidden" aria-labelledby="programs-title">
    <div class="p-5 border-b border-gray-200 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <h2 id="programs-title" class="text-base font-bold text-gray-900">{{ $school ? 'Program di '.$school->name : 'Semua program' }} <span class="font-normal text-gray-500">({{ $programs->total() }})</span></h2>
        <form method="GET" class="flex gap-2 items-center">
            <label for="filter-school" class="text-sm text-gray-600 shrink-0">Sekolah</label>
            <select name="sekolah" id="filter-school" onchange="this.form.submit()" class="px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                <option value="">Semua sekolah</option>
                @foreach ($schools as $option)
                    <option value="{{ $option->id }}" @selected($school?->id === $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="px-3 py-2 text-sm bg-gray-100 rounded-lg">Tampilkan</button></noscript>
        </form>
    </div>

    <ul class="divide-y divide-gray-100">
        @forelse ($programs as $program)
            <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-3">
                <div class="min-w-0">
                    <div class="font-medium text-gray-900">{{ $program->name }}</div>
                    <div class="text-sm text-gray-500">
                        @unless ($school){{ $program->parent->name }} · @endunless{{ $program->courses_count }} kelas
                        @if (! $program->description) · <span class="text-gray-400">belum ada deskripsi</span>@endif
                    </div>
                </div>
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
        @empty
            <li class="p-8 text-center text-sm text-gray-500">Belum ada program{{ $school ? ' di '.$school->name : '' }}.</li>
        @endforelse
    </ul>
    @if ($programs->hasPages())
        <div class="px-5 py-3 border-t border-gray-200">{{ $programs->links() }}</div>
    @endif
</section>
@endsection
