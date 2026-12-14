@extends('layouts.admin')

@section('title', $voucher->exists ? 'Edit Voucher' : 'Buat Voucher')

@section('content')
@php $field = 'w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500'; @endphp

<form method="POST" action="{{ $voucher->exists ? route('admin.vouchers.update', $voucher) : route('admin.vouchers.store') }}"
      class="bg-white rounded-lg shadow-sm p-6 max-w-2xl space-y-5" x-data="{ type: '{{ old('discount_type', $voucher->discount_type) }}', period: '{{ old('berlaku', $voucher->starts_at || $voucher->expires_at ? 'tanggal' : 'selamanya') }}' }">
    @csrf
    @if($voucher->exists) @method('PUT') @endif

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-sm text-red-700 px-4 py-3 rounded-lg">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <div>
        <label for="code" class="block text-sm font-medium text-gray-700 mb-1">Kode voucher</label>
        <input type="text" name="code" id="code" value="{{ old('code', $voucher->code) }}" required maxlength="40" autocomplete="off" spellcheck="false" placeholder="mis. RAYHEMAT50" class="{{ $field }} uppercase font-mono">
        <p class="mt-1 text-xs text-gray-500">Huruf, angka, strip, dan garis bawah. Peserta mengetiknya di halaman pembayaran.</p>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <span class="block text-sm font-medium text-gray-700 mb-1">Jenis potongan</span>
            <div class="flex gap-2">
                @foreach(['percent' => 'Persen (%)', 'fixed' => 'Nominal (Rp)'] as $value => $label)
                    <label class="flex-1 flex items-center gap-2 px-3 py-2.5 border rounded-lg cursor-pointer text-sm" :class="type === '{{ $value }}' ? 'border-primary-500 bg-primary-50' : 'border-gray-300'">
                        <input type="radio" name="discount_type" value="{{ $value }}" x-model="type"> {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>
        <div>
            <label for="discount_value" class="block text-sm font-medium text-gray-700 mb-1">Besar potongan</label>
            <input type="number" name="discount_value" id="discount_value" min="1" :max="type === 'percent' ? 100 : null" value="{{ old('discount_value', $voucher->discount_value) }}" required class="{{ $field }}">
            <p class="mt-1 text-xs text-gray-500" x-text="type === 'percent' ? '100 berarti kelas gratis.' : 'Kalau melebihi harga kelas, kelas jadi gratis.'"></p>
        </div>
    </div>

    <div>
        <label for="course_id" class="block text-sm font-medium text-gray-700 mb-1">Berlaku untuk</label>
        <select name="course_id" id="course_id" @required(! $admin) class="{{ $field }}">
            @if($admin)
                <option value="">Semua kelas berbayar</option>
            @else
                <option value="" disabled @selected(! old('course_id', $voucher->course_id))>Pilih kelas</option>
            @endif
            @foreach($courses as $course)
                <option value="{{ $course->id }}" @selected(old('course_id', $voucher->course_id) == $course->id)>{{ $course->title }}{{ $course->course_type === 'free' ? ' (sekarang gratis)' : '' }}</option>
            @endforeach
        </select>
        @if($courses->isEmpty())
            <p class="mt-1 text-sm text-amber-800">Belum ada kelas berbayar yang kamu kelola. Voucher hanya berlaku untuk kelas berbayar.</p>
        @endif
    </div>

    <div class="max-w-xs">
        <label for="max_uses" class="block text-sm font-medium text-gray-700 mb-1">Kuota pemakaian</label>
        <input type="number" name="max_uses" id="max_uses" min="1" value="{{ old('max_uses', $voucher->max_uses) }}" placeholder="Tanpa batas" class="{{ $field }}">
    </div>

    <fieldset>
        <legend class="block text-sm font-medium text-gray-700 mb-1">Masa berlaku</legend>
        <div class="grid sm:grid-cols-2 gap-2">
            @foreach(['selamanya' => ['Selamanya', 'Berlaku terus selama kelasnya ada. Tidak perlu diperpanjang.'], 'tanggal' => ['Pakai tanggal', 'Untuk promo terbatas, misalnya diskon akhir tahun.']] as $value => [$label, $hint])
                <label class="flex items-start gap-2 px-3 py-2.5 border rounded-lg cursor-pointer text-sm" :class="period === '{{ $value }}' ? 'border-primary-500 bg-primary-50' : 'border-gray-300'">
                    <input type="radio" name="berlaku" value="{{ $value }}" x-model="period" class="mt-0.5">
                    <span><span class="block font-semibold text-gray-900">{{ $label }}</span><span class="text-gray-600">{{ $hint }}</span></span>
                </label>
            @endforeach
        </div>
        <div x-show="period === 'tanggal'" class="mt-3 grid sm:grid-cols-2 gap-4">
            <div>
                <label for="starts_at" class="block text-sm font-medium text-gray-700 mb-1">Mulai berlaku <span class="font-normal text-gray-500">(kosongkan untuk mulai sekarang)</span></label>
                <input type="date" name="starts_at" id="starts_at" value="{{ old('starts_at', $voucher->starts_at?->format('Y-m-d')) }}" :disabled="period !== 'tanggal'" class="{{ $field }}">
            </div>
            <div>
                <label for="expires_at" class="block text-sm font-medium text-gray-700 mb-1">Berakhir</label>
                <input type="date" name="expires_at" id="expires_at" value="{{ old('expires_at', $voucher->expires_at?->format('Y-m-d')) }}" :disabled="period !== 'tanggal'" :required="period === 'tanggal'" class="{{ $field }}">
                <p class="mt-1 text-xs text-gray-500">Masih berlaku sampai akhir hari itu.</p>
            </div>
        </div>
    </fieldset>

    <label class="flex items-center gap-2 text-sm text-gray-700">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $voucher->is_active)) class="h-4 w-4 rounded border-gray-300">
        Aktif (matikan untuk menghentikan voucher tanpa menghapusnya)
    </label>

    @if($voucher->exists)
        <p class="text-sm text-gray-600">Sudah dipakai <strong>{{ $voucher->used_count }}</strong> kali.</p>
    @endif

    @unless($trusted)
        <p class="text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">Setelah disimpan, voucher menunggu persetujuan admin. Kalau voucher yang sudah disetujui diubah, voucher itu perlu disetujui lagi.</p>
    @endunless

    <div class="flex gap-2">
        <button type="submit" class="px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700">Simpan</button>
        <a href="{{ route('admin.vouchers.index') }}" class="px-5 py-2.5 bg-white border border-gray-300 text-sm rounded-lg">Batal</a>
    </div>
</form>
@endsection
