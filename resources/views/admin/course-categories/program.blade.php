@extends('layouts.admin')

@section('title', $program ? 'Edit Program' : 'Tambah Program')

{{-- A program (sub category) of a school. Expects $program (or null), $school (its school) and $schools. --}}
@section('content')
@php $input = 'w-full block px-4 py-3 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent'; @endphp

<a href="{{ route('admin.programs.index', ['sekolah' => $school->id]) }}" class="inline-flex items-center mb-4 text-sm font-medium text-gray-500 hover:text-gray-700">
    <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Kembali ke Kelola Program
</a>

<form method="POST" action="{{ $program ? route('admin.course-categories.update', $program) : route('admin.course-categories.store') }}"
    class="bg-white rounded-lg shadow-sm p-6 md:p-8 space-y-6 max-w-3xl">
    @csrf
    @if ($program) @method('PUT') @endif

    <div>
        <label for="name" class="block text-sm font-semibold text-gray-800 mb-2">Nama program <span class="text-red-600">*</span></label>
        <input type="text" name="name" id="name" value="{{ old('name', $program?->name) }}" required maxlength="255" placeholder="Contoh: Formulasi" class="{{ $input }}">
        @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="parent_id" class="block text-sm font-semibold text-gray-800 mb-2">Sekolah <span class="text-red-600">*</span></label>
        <select name="parent_id" id="parent_id" required class="{{ $input }}">
            @foreach ($schools as $option)
                <option value="{{ $option->id }}" @selected((string) old('parent_id', $school->id) === (string) $option->id)>{{ $option->name }}</option>
            @endforeach
        </select>
        @error('parent_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-semibold text-gray-800 mb-2">Deskripsi singkat <span class="font-normal text-gray-500">(boleh dilewati)</span></label>
        <textarea name="description" id="description" rows="3" maxlength="1000" class="{{ $input }}"
            placeholder="Satu kalimat tentang isi program ini.">{{ old('description', $program?->description) }}</textarea>
        <p class="mt-1 text-xs text-gray-500">Tampil di kartu program pada halaman sekolah.</p>
        @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="flex flex-wrap gap-3">
        <button type="submit" class="px-6 py-3 bg-primary-600 text-white font-semibold rounded-lg shadow-sm hover:bg-primary-700">{{ $program ? 'Simpan perubahan' : 'Simpan program' }}</button>
        <a href="{{ route('admin.programs.index', ['sekolah' => $school->id]) }}" class="px-6 py-3 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200">Batal</a>
    </div>
</form>
@endsection
