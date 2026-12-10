@extends('layouts.admin')

@section('title', 'Edit Kelas')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <a href="{{ route('admin.courses.index') }}" class="inline-flex items-center text-sm font-medium text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Kembali ke daftar kelas
        </a>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('course.show', $course->slug) }}" target="_blank"
                class="inline-flex items-center px-4 py-2.5 bg-white border border-gray-300 text-gray-700 font-semibold text-sm rounded-lg hover:bg-gray-50">
                <i class="fas fa-external-link-alt mr-2" aria-hidden="true"></i> Lihat halaman kelas
            </a>
            <a href="{{ route('admin.curriculum.show', $course) }}"
                class="inline-flex items-center px-4 py-2.5 bg-white border border-gray-300 text-gray-700 font-semibold text-sm rounded-lg hover:bg-gray-50">
                <i class="fas fa-list-ol mr-2" aria-hidden="true"></i> Kurikulum &amp; Tes
            </a>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="mb-6 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">
            <i class="fas fa-check-circle mr-1" aria-hidden="true"></i> {{ session('success') }}
        </div>
    @endif

    <form action="{{ route('admin.courses.update', $course->id) }}" method="POST" enctype="multipart/form-data" x-data="{ saving: false, dirty: false }" @input="dirty = true" @submit="saving = true"
        x-init="window.addEventListener('beforeunload', e => { if (dirty && ! saving) { e.preventDefault(); e.returnValue = '' } })">
        @csrf
        @method('PUT')
        @include('admin.courses._form')

        <div class="mt-6 mb-20 flex justify-end">
            <button type="submit" :disabled="saving"
                class="inline-flex items-center justify-center px-6 py-3 bg-primary-600 text-white font-semibold text-base rounded-lg shadow-sm hover:bg-primary-700 disabled:opacity-60">
                <span x-show="! saving">Simpan perubahan</span>
                <span x-show="saving" x-cloak><i class="fas fa-spinner fa-spin mr-2" aria-hidden="true"></i> Menyimpan…</span>
            </button>
        </div>
    </form>
@endsection
