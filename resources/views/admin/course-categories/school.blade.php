@extends('layouts.admin')

@section('title', $school ? 'Edit Sekolah' : 'Tambah Sekolah')

{{-- One form for a new and an existing school, in numbered steps like the class form. Expects $school (or null). --}}
@section('content')
@php
    $input = 'w-full block px-4 py-3 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent';
    $label = 'block text-sm font-semibold text-gray-800 mb-2';
    $swatches = ['navy' => 'linear-gradient(160deg,#16367a,#0b1f4d)', 'blue' => 'linear-gradient(160deg,#2f86e0,#1554b8)', 'teal' => 'linear-gradient(160deg,#3aa596,#1f7b73)', 'peach' => 'linear-gradient(160deg,#fde9d6,#f6d0ad)'];
@endphp

<a href="{{ route('admin.course-categories.index') }}" class="inline-flex items-center mb-4 text-sm font-medium text-gray-500 hover:text-gray-700">
    <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i> Kembali ke Kelola Sekolah
</a>

@if ($errors->any())
    <div role="alert" tabindex="-1" x-data x-init="$el.focus()" class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 focus:outline-none">
        <p class="font-semibold">Ada {{ $errors->count() }} isian yang perlu dibenahi:</p>
        <ul class="mt-1 list-disc pl-5 text-sm">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" enctype="multipart/form-data"
    action="{{ $school ? route('admin.course-categories.update', $school) : route('admin.course-categories.store') }}"
    x-data="{ onHome: @js((bool) old('on_homepage', $school?->on_homepage ?? true)) }">
    @csrf
    @if ($school) @method('PUT') @endif

    <p class="mb-4 text-sm text-gray-600">Kolom bertanda <span class="text-red-600 font-bold">*</span> wajib diisi.</p>

    <div class="space-y-6">
        <section class="bg-white rounded-lg shadow-sm p-6 md:p-8">
            <h2 class="text-lg font-bold text-gray-900 mb-5"><span class="inline-flex w-8 h-8 mr-2 items-center justify-center rounded-full bg-primary-600 text-white text-sm">1</span> Tentang sekolah</h2>
            <div class="space-y-6">
                <div>
                    <label for="name" class="{{ $label }}">Nama sekolah <span class="text-red-600">*</span></label>
                    <input type="text" name="name" id="name" value="{{ old('name', $school?->name) }}" required maxlength="255" placeholder="Contoh: Sekolah Kuliner Indonesia" class="{{ $input }}">
                    @if ($school)<p class="mt-1 text-xs text-gray-500">Alamat halamannya tetap {{ url($school->href) }} walaupun namanya diubah.</p>@endif
                </div>
                <div>
                    <label for="description" class="{{ $label }}">Deskripsi singkat <span class="text-red-600">*</span></label>
                    <textarea name="description" id="description" rows="4" required maxlength="1000" class="{{ $input }}"
                        placeholder="Dua atau tiga kalimat: apa yang dipelajari di sekolah ini dan untuk siapa.">{{ old('description', $school?->description) }}</textarea>
                    <p class="mt-1 text-xs text-gray-500">Tampil di kartu sekolah di homepage dan di bagian atas halaman sekolah.</p>
                </div>
            </div>
        </section>

        <section class="bg-white rounded-lg shadow-sm p-6 md:p-8">
            <h2 class="text-lg font-bold text-gray-900 mb-5"><span class="inline-flex w-8 h-8 mr-2 items-center justify-center rounded-full bg-primary-600 text-white text-sm">2</span> Tampilan</h2>
            <div class="space-y-6">
                <div>
                    <label for="image" class="{{ $label }}">Gambar sampul <span class="font-normal text-gray-500">(boleh dilewati)</span></label>
                    @if ($school?->image_url)
                        <img src="{{ $school->image_url }}" alt="Gambar sampul sekarang" width="430" height="150" class="mb-3 w-full max-w-md rounded-lg object-cover">
                    @endif
                    <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp" class="block text-sm">
                    <p class="mt-1 text-xs text-gray-500">JPG, PNG, atau WebP, paling besar 2 MB. Ukuran ideal 1290 × 450 (melebar).{{ $school?->image ? ' Kosongkan kalau tidak ingin mengganti.' : '' }}</p>
                </div>

                <fieldset>
                    <legend class="{{ $label }}">Warna kartu <span class="text-red-600">*</span></legend>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach (\App\Models\CourseCategory::THEMES as $value => $name)
                            <label class="flex items-center gap-3 p-3 border border-gray-300 rounded-lg cursor-pointer has-[:checked]:border-primary-600 has-[:checked]:ring-2 has-[:checked]:ring-primary-200 has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-primary-600">
                                <input type="radio" name="theme" value="{{ $value }}" class="sr-only" @checked(old('theme', $school?->theme ?? 'navy') === $value)>
                                <span class="w-8 h-8 rounded-md shrink-0" style="background: {{ $swatches[$value] }}" aria-hidden="true"></span>
                                <span class="text-sm text-gray-800">{{ $name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="space-y-3">
                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="on_homepage" value="1" x-model="onHome" class="mt-1 w-5 h-5 rounded border-gray-300 text-primary-600">
                        <span><span class="font-semibold text-gray-800">Tampilkan di homepage</span><br><span class="text-sm text-gray-500">Kartunya muncul di bagian "Explore what you can learn". Halaman sekolahnya tetap bisa dibuka walau tidak dicentang.</span></span>
                    </label>
                    <label class="flex items-start gap-3" x-show="onHome">
                        <input type="checkbox" name="featured" value="1" @checked(old('featured', $school?->featured)) class="mt-1 w-5 h-5 rounded border-gray-300 text-primary-600">
                        <span><span class="font-semibold text-gray-800">Jadikan sekolah utama</span><br><span class="text-sm text-gray-500">Tampil sebagai kartu besar paling atas. Hanya satu sekolah yang bisa jadi sekolah utama.</span></span>
                    </label>
                </div>

                <div class="max-w-xs">
                    <label for="sort_order" class="{{ $label }}">Urutan</label>
                    <input type="number" name="sort_order" id="sort_order" min="0" max="999" value="{{ old('sort_order', $school?->sort_order ?? 0) }}" class="{{ $input }}">
                    <p class="mt-1 text-xs text-gray-500">Angka kecil tampil lebih dulu.</p>
                </div>
            </div>
        </section>

        @unless ($school)
            <section class="bg-white rounded-lg shadow-sm p-6 md:p-8">
                <h2 class="text-lg font-bold text-gray-900 mb-2"><span class="inline-flex w-8 h-8 mr-2 items-center justify-center rounded-full bg-primary-600 text-white text-sm">3</span> Program awal <span class="text-sm font-normal text-gray-500">(boleh dilewati)</span></h2>
                <p class="mb-3 text-sm text-gray-600">Program adalah kelompok kelas di sekolah ini. Tulis satu nama program per baris. Program bisa ditambah atau diubah nanti dari menu Kelola Program.</p>
                <label for="programs" class="sr-only">Program awal</label>
                <textarea name="programs" id="programs" rows="5" class="{{ $input }}" placeholder="Dasar Memasak&#10;Pastry & Bakery&#10;Bisnis Kuliner">{{ old('programs') }}</textarea>
            </section>
        @endunless
    </div>

    <div class="mt-6 flex flex-wrap gap-3">
        <button type="submit" class="px-6 py-3 bg-primary-600 text-white font-semibold rounded-lg shadow-sm hover:bg-primary-700">{{ $school ? 'Simpan perubahan' : 'Simpan sekolah' }}</button>
        <a href="{{ route('admin.course-categories.index') }}" class="px-6 py-3 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200">Batal</a>
    </div>
</form>
@endsection
