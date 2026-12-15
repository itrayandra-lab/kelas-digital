@extends('layouts.admin')

@section('title', 'Kampus & Perusahaan')

@section('content')
@php
    $input = 'px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary-500';
    $canEdit = auth()->user()->can('edit users');
@endphp

<p class="mb-4 text-sm text-gray-600 max-w-3xl">
    Asal peserta yang diketik saat mendaftar otomatis masuk ke sini dan bisa dipakai sebagai filter di daftar Peserta.
    Kalau satu tempat tertulis dengan dua nama, misalnya "Udayana" dan "Universitas Udayana", gabungkan keduanya.
</p>

@if(session('success'))
    <div class="mb-4 bg-green-50 border border-green-200 text-sm text-green-700 px-4 py-3 rounded-lg" role="status">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 bg-red-50 border border-red-200 text-sm text-red-700 px-4 py-3 rounded-lg" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif

@if($canEdit)
<div class="grid gap-4 lg:grid-cols-2 mb-6">
    <form method="POST" action="{{ route('admin.institutions.store') }}" class="bg-white rounded-lg shadow-sm p-4 space-y-3">
        @csrf
        <h2 class="text-sm font-semibold text-gray-900">Tambah kampus atau perusahaan</h2>
        <div class="flex flex-wrap gap-2">
            <label class="sr-only" for="new-name">Nama</label>
            <input id="new-name" name="name" required maxlength="150" placeholder="mis. PT Lunaray Cahya Abadi" class="{{ $input }} flex-1 min-w-[12rem]">
            <label class="sr-only" for="new-type">Jenis</label>
            <select id="new-type" name="type" class="{{ $input }}">
                @foreach(\App\Models\Institution::TYPES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </select>
            <button class="px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700">Tambah</button>
        </div>
        <p class="text-xs text-gray-500">Langsung muncul sebagai pilihan di form daftar, jadi peserta tidak perlu mengetik ulang.</p>
    </form>

    <form method="POST" action="{{ route('admin.institutions.merge') }}" class="bg-white rounded-lg shadow-sm p-4 space-y-3"
        onsubmit="return confirm('Gabungkan? Nama pertama akan dihapus dan pesertanya pindah ke nama kedua.')">
        @csrf
        <h2 class="text-sm font-semibold text-gray-900">Gabungkan dua nama yang sama</h2>
        <div class="flex flex-wrap items-center gap-2">
            <label class="sr-only" for="merge-from">Nama yang dihapus</label>
            <select id="merge-from" name="from" required class="{{ $input }} flex-1 min-w-[10rem]">
                <option value="">Nama yang salah…</option>
                @foreach($all as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach
            </select>
            <i class="fas fa-arrow-right text-gray-400" aria-hidden="true"></i>
            <label class="sr-only" for="merge-into">Nama yang dipakai</label>
            <select id="merge-into" name="into" required class="{{ $input }} flex-1 min-w-[10rem]">
                <option value="">Nama yang benar…</option>
                @foreach($all as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach
            </select>
            <button class="px-4 py-2 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50">Gabungkan</button>
        </div>
        <p class="text-xs text-gray-500">Semua peserta dari nama pertama dipindah ke nama kedua.</p>
    </form>
</div>
@endif

<form method="GET" class="flex flex-wrap gap-2 mb-4">
    <label class="sr-only" for="cari">Cari</label>
    <input id="cari" name="cari" value="{{ request('cari') }}" placeholder="Cari nama…" class="{{ $input }} flex-1 min-w-[12rem] max-w-sm">
    <label class="sr-only" for="jenis">Jenis</label>
    <select id="jenis" name="jenis" class="{{ $input }}" onchange="this.form.submit()">
        <option value="">Semua jenis</option>
        @foreach(\App\Models\Institution::TYPES as $value => $label)<option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>@endforeach
    </select>
    <button class="px-4 py-2 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50">Cari</button>
</form>

<div class="bg-white rounded-lg shadow-sm divide-y divide-gray-100">
    @forelse($institutions as $institution)
        <div x-data="{ edit: false }" class="px-4 py-3">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-[12rem]">
                    <div class="text-sm font-semibold text-gray-900">{{ $institution->name }}</div>
                    <div class="text-xs text-gray-500">
                        {{ \App\Models\Institution::TYPES[$institution->type] ?? $institution->type }}
                        @if($institution->is_listed) · muncul di form daftar @endif
                    </div>
                </div>
                <a href="{{ route('admin.users.index', ['role' => 'student', 'institusi' => $institution->id]) }}" class="text-sm text-primary-600 hover:underline">
                    {{ $institution->users_count }} peserta
                </a>
                @if($canEdit)
                    <button type="button" @click="edit = !edit" :aria-expanded="edit" class="text-sm text-gray-600 hover:text-gray-900">Ubah</button>
                @endif
            </div>
            @if($canEdit)
                <form x-show="edit" x-cloak method="POST" action="{{ route('admin.institutions.update', $institution) }}" class="mt-3 flex flex-wrap items-center gap-2">
                    @csrf @method('PUT')
                    <label class="sr-only" for="name-{{ $institution->id }}">Nama</label>
                    <input id="name-{{ $institution->id }}" name="name" value="{{ $institution->name }}" required maxlength="150" class="{{ $input }} flex-1 min-w-[12rem]">
                    <label class="sr-only" for="type-{{ $institution->id }}">Jenis</label>
                    <select id="type-{{ $institution->id }}" name="type" class="{{ $input }}">
                        @foreach(\App\Models\Institution::TYPES as $value => $label)<option value="{{ $value }}" @selected($institution->type === $value)>{{ $label }}</option>@endforeach
                    </select>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="is_listed" value="1" @checked($institution->is_listed)> Tampilkan di form daftar
                    </label>
                    <button class="px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700">Simpan</button>
                </form>
            @endif
        </div>
    @empty
        <p class="px-4 py-10 text-center text-sm text-gray-500">Belum ada kampus atau perusahaan. Nama akan muncul di sini begitu peserta mengisinya saat mendaftar.</p>
    @endforelse
</div>

<div class="mt-6">{{ $institutions->links() }}</div>
@endsection
