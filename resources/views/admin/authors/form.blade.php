@extends('layouts.admin')

@section('title', $author->exists ? 'Edit Penulis' : 'Tambah Penulis')

@section('content')

    <form action="{{ $author->exists ? route('admin.authors.update', $author) : route('admin.authors.store') }}" method="POST">
        @csrf
        @if($author->exists) @method('PUT') @endif

        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-8">
            <a href="{{ route('admin.authors.index') }}" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700">
                <i class="fas fa-arrow-left w-5 h-5 mr-2 text-sm"></i> Kembali ke Penulis
            </a>
            <button type="submit" class="mt-4 sm:mt-0 inline-flex items-center justify-center px-6 py-2.5 bg-primary-600 text-white font-semibold text-sm rounded-lg shadow-sm hover:bg-primary-700 transition-colors duration-300">
                Simpan Penulis
            </button>
        </div>

        <div class="bg-white rounded-lg shadow-sm">
            <div class="p-6 md:p-8">
                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Nama lengkap dengan gelar</label>
                <input type="text" name="name" id="name" value="{{ old('name', $author->name) }}" required maxlength="255"
                    placeholder="Contoh: dr. Frecillia Regina, Sp.A"
                    class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                <p class="mt-1 text-xs text-gray-500">Ditulis persis seperti yang ingin tampil di artikel.</p>
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </form>

@endsection
