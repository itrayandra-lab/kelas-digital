@extends('layouts.admin')

@section('title', 'Data Karyawan')

@section('content')
@php $input = 'px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500'; @endphp

<div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Data Karyawan</h1>
        <p class="mt-1 text-gray-600 max-w-2xl">
            Karyawan bisa masuk lewat <a href="{{ route('employee.sso') }}" target="_blank" class="font-semibold text-primary-700 underline">{{ url('/karyawan') }}</a>
            dengan akun Raycorp (SSO). Untuk pembuatan manual, pilih user peserta yang sudah ada di form bawah ini; sistem hanya menghubungkannya ke data karyawan, tidak membuat akun atau password baru.
        </p>
    </div>
    <div class="flex gap-3 text-center">
        <div class="bg-white rounded-lg shadow-sm px-5 py-3"><div class="text-2xl font-bold text-gray-900 tabular-nums">{{ $counts['all'] }}</div><div class="text-xs text-gray-500">Karyawan</div></div>
        <div class="bg-white rounded-lg shadow-sm px-5 py-3"><div class="text-2xl font-bold text-green-700 tabular-nums">{{ $counts['claimed'] }}</div><div class="text-xs text-gray-500">Sudah daftar</div></div>
        <div class="bg-white rounded-lg shadow-sm px-5 py-3"><div class="text-2xl font-bold text-amber-700 tabular-nums">{{ $counts['all'] - $counts['claimed'] }}</div><div class="text-xs text-gray-500">Belum daftar</div></div>
    </div>
</div>

@if (session('success'))
    <div role="status" class="bg-green-50 border border-green-200 text-sm text-green-700 px-4 py-3 rounded-lg mb-6">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div role="alert" class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif

<section class="bg-white rounded-lg shadow-sm p-5 mb-6" aria-labelledby="create-title">
    <h2 id="create-title" class="text-lg font-bold text-gray-900">Tambah karyawan manual</h2>
    <p class="mt-1 text-sm text-gray-600">Cari user yang sudah ada berdasarkan nama, username, atau email, lalu buat data karyawannya. Nama dan email mengikuti user tersebut. Setelah disimpan, user langsung terhubung dan terdaftar di assessment karyawan.</p>
    <form method="POST" action="{{ route('admin.employees.store') }}" class="mt-4 grid gap-4 md:grid-cols-2">
        @csrf
        <div>
            <label for="code" class="block text-sm font-semibold text-gray-800 mb-1">ID karyawan <span class="text-red-600">*</span></label>
            <input id="code" name="code" type="text" required maxlength="255" value="{{ old('code') }}" placeholder="Mis. 10234" class="{{ $input }} w-full">
        </div>
        <div x-data="employeeUserPicker(@js($selectedUser))" class="relative">
            <label for="user-search" class="block text-sm font-semibold text-gray-800 mb-1">User yang sudah ada <span class="text-red-600">*</span></label>
            <input type="hidden" name="user_id" x-model="userId" required>
            <input type="search" id="user-search" x-model="query" @input.debounce.250ms="search()" @focus="open = results.length > 0"
                placeholder="Ketik nama, username, atau email…" autocomplete="off" class="{{ $input }} w-full">
            <ul x-show="open && results.length" x-cloak class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                <template x-for="result in results" :key="result.id">
                    <li>
                        <button type="button" @click="choose(result)" :disabled="result.employee_exists"
                            class="w-full px-3 py-2 text-left text-sm disabled:cursor-not-allowed disabled:opacity-50 enabled:hover:bg-gray-50">
                            <span class="font-medium text-gray-900" x-text="result.name"></span>
                            <span class="text-gray-500">— <span x-text="result.username"></span> — <span x-text="result.email"></span></span>
                            <span x-show="result.employee_exists" class="ml-2 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800">Sudah terhubung</span>
                        </button>
                    </li>
                </template>
            </ul>
            <p x-show="user" x-cloak class="mt-1 text-xs text-gray-600">
                Terhubung ke: <span class="font-semibold" x-text="user?.name"></span>
                (<span x-text="user?.username"></span> · <span x-text="user?.email"></span>)
            </p>
            <p x-show="!user" class="mt-1 text-xs text-gray-500">Semua user dari semua role. User yang sudah terhubung ke karyawan lain ditandai dan tidak bisa dipilih.</p>
        </div>
        <div>
            <label for="company" class="block text-sm font-semibold text-gray-800 mb-1">Perusahaan</label>
            <input id="company" name="company" type="text" maxlength="255" value="{{ old('company') }}" placeholder="Mis. PT Lunaray" class="{{ $input }} w-full">
        </div>
        <div>
            <label for="division" class="block text-sm font-semibold text-gray-800 mb-1">Divisi / jabatan</label>
            <input id="division" name="division" type="text" maxlength="255" value="{{ old('division') }}" placeholder="Mis. Produksi" class="{{ $input }} w-full">
        </div>
        <div class="md:col-span-2">
            <button type="submit" class="px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700"><i class="fas fa-link mr-2" aria-hidden="true"></i>Buat karyawan & hubungkan ke user</button>
        </div>
    </form>
</section>

<section class="bg-white rounded-lg shadow-sm p-5 mb-6" aria-labelledby="upload-title">
    <h2 id="upload-title" class="text-lg font-bold text-gray-900">Unggah data dari HR</h2>
    <p class="mt-1 text-sm text-gray-600">File Excel (.xlsx) atau .csv dengan judul kolom: <b>ID karyawan, Nama, Email, Status, Perusahaan, Divisi</b>.
        Yang statusnya bukan Aktif dilewati. Unggah ulang kapan saja; data diperbarui berdasarkan ID karyawan dan tidak ada yang terhapus. Nomor HP tidak disimpan.</p>
    <form method="POST" action="{{ route('admin.employees.import') }}" enctype="multipart/form-data" class="mt-4 flex flex-col sm:flex-row sm:items-center gap-3">
        @csrf
        <label for="file" class="sr-only">File data karyawan</label>
        <input type="file" id="file" name="file" accept=".xlsx,.csv" required class="text-sm file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-gray-100 file:font-semibold">
        <button type="submit" class="px-5 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700"><i class="fas fa-upload mr-2" aria-hidden="true"></i>Unggah</button>
    </form>
</section>

<section class="bg-white rounded-lg shadow-sm overflow-hidden">
    <form method="GET" class="p-4 border-b border-gray-200 flex flex-col md:flex-row gap-3" role="search">
        <label for="q" class="sr-only">Cari nama atau ID</label>
        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau ID karyawan" class="{{ $input }} md:w-72">
        <label for="company" class="sr-only">Perusahaan</label>
        <select id="company" name="company" class="{{ $input }}">
            <option value="">Semua perusahaan</option>
            @foreach ($companies as $company)<option value="{{ $company }}" @selected(($filters['company'] ?? '') === $company)>{{ $company }}</option>@endforeach
        </select>
        <label for="status" class="sr-only">Status daftar</label>
        <select id="status" name="status" class="{{ $input }}">
            <option value="">Semua status</option>
            <option value="sudah" @selected(($filters['status'] ?? '') === 'sudah')>Sudah daftar</option>
            <option value="belum" @selected(($filters['status'] ?? '') === 'belum')>Belum daftar</option>
        </select>
        <button type="submit" class="px-4 py-2 bg-gray-800 text-white text-sm font-semibold rounded-lg">Tampilkan</button>
    </form>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">
                <tr>
                    <th scope="col" class="px-4 py-3">ID</th>
                    <th scope="col" class="px-4 py-3">Nama</th>
                    <th scope="col" class="px-4 py-3">Perusahaan · Divisi</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($employees as $employee)
                    <tr>
                        <td class="px-4 py-3 tabular-nums text-gray-700">{{ $employee->code }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 min-w-[200px]">{{ $employee->name }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ collect([$employee->company, $employee->division])->filter()->implode(' · ') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($employee->user_id)
                                <span class="px-2 py-1 rounded-full bg-green-50 text-green-700 text-xs font-semibold">Sudah daftar</span>
                                <div class="text-xs text-gray-500 mt-1">{{ $employee->claimed_at?->translatedFormat('j M Y, H.i') }}</div>
                            @else
                                <span class="px-2 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-semibold">Belum daftar</span>
                                @unless ($employee->email)<div class="text-xs text-red-700 mt-1">Email kosong, belum bisa masuk</div>@endunless
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if ($employee->user_id)
                                <form method="POST" action="{{ route('admin.employees.release', $employee) }}"
                                    onsubmit="return confirm(@js('Lepas pendaftaran '.$employee->name.'? Pakai ini hanya kalau nama ini didaftarkan orang yang salah. Akun lamanya tetap ada.'));">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-800">Lepas pendaftaran</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">Belum ada data. Unggah file dari HR di atas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $employees->links() }}</div>
</section>

<script>
function employeeUserPicker(selected) {
    return {
        user: selected,
        userId: selected?.id ?? '',
        query: selected ? `${selected.name} (@${selected.username})` : '',
        results: [],
        open: false,
        async search() {
            const term = this.query.trim();
            if (term.length < 2) { this.results = []; this.open = false; return; }
            const params = new URLSearchParams({ q: term });
            const response = await fetch(`{{ route('admin.employees.user-options') }}?${params}`, { headers: { Accept: 'application/json' } });
            this.results = (await response.json()).users ?? [];
            this.open = true;
        },
        choose(result) {
            this.user = result;
            this.userId = result.id;
            this.query = `${result.name} (@${result.username})`;
            this.results = [];
            this.open = false;
        },
    };
}
</script>
@endsection
