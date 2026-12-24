{{-- The account's roles (several may be ticked), then what some roles need: the schools a pakar looks after, the pakar a
     mentor works under, and how a teacher shows on the site. Expects $roles, $schools, $pakars and optionally $user. --}}
@php
    $pickedRoles = old('roles', isset($user) ? $user->getRoleNames()->all() : array_slice(explode(',', (string) request('role')), 0, 1));
    $roleHints = [
        'student' => 'Ikut kelas dan assessment lewat Area Peserta. Centang juga untuk karyawan yang punya peran lain.',
        'penulis' => 'Namanya tampil sebagai penulis artikel. Boleh tanpa email dan password.',
        'content-manager' => 'Menulis dan menerbitkan artikel, kategori, dan tag.',
        'mentor' => 'Membuat kelas di sekolah milik pakarnya.',
        'pakar' => 'Mengelola semua kelas di sekolah yang dipegangnya.',
        'event-staff' => 'Mengurus event dan peserta event.',
        'admin' => 'Semua menu admin.',
    ];
    $checkedSchools = array_map('strval', old('schools', isset($user) ? $user->schools->pluck('id')->all() : []));
    $profile = isset($user) ? $user->expertProfile : null;
    $onWebsite = old('_token') ? (bool) old('on_website') : ($profile !== null || (! isset($user) && array_intersect($pickedRoles, ['pakar', 'mentor']) !== []));
    $websiteSchools = array_map('strval', old('website_schools', $profile ? $profile->schools->pluck('id')->all() : []));
@endphp
<div class="md:col-span-2 space-y-4" x-data="{ roles: @js(array_values($pickedRoles)), onWebsite: @js($onWebsite) }">
    <fieldset>
        <legend class="block text-sm font-medium text-gray-700 mb-2">Peran <span class="font-normal text-gray-500">(boleh lebih dari satu)</span></legend>
        <div class="grid sm:grid-cols-2 gap-2">
            @foreach ($roles as $role)
                <label class="flex items-start gap-2 p-3 rounded-lg border border-gray-200 text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="roles[]" value="{{ $role->name }}" x-model="roles" @checked(in_array($role->name, $pickedRoles, true)) class="mt-0.5 rounded border-gray-300 text-primary-600">
                    <span>
                        <span class="font-medium">{{ \App\Models\User::ROLE_LABELS[$role->name] ?? $role->name }}</span>
                        @isset($roleHints[$role->name])<span class="block text-xs text-gray-500">{{ $roleHints[$role->name] }}</span>@endisset
                    </span>
                </label>
            @endforeach
        </div>
        @error('roles')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        @error('roles.*')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </fieldset>

    <p x-show="roles.length && roles.every(r => ['pakar', 'mentor', 'penulis'].includes(r))" x-cloak class="text-xs text-gray-500">
        Email dan password boleh dikosongkan dulu kalau orang ini belum perlu login. Isi kapan saja lewat Edit, dan akunnya langsung bisa dipakai.
    </p>

    <fieldset x-show="roles.includes('pakar')" x-cloak class="p-4 rounded-lg bg-blue-50/60 border border-blue-100">
        <legend class="text-sm font-medium text-gray-700 px-1">Sekolah yang dipegang pakar ini</legend>
        <div class="flex flex-wrap gap-x-6 gap-y-2 mt-1">
            @foreach ($schools as $school)
                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="schools[]" value="{{ $school->id }}" class="rounded border-gray-300 text-primary-600"
                        @checked(in_array((string) $school->id, $checkedSchools, true))>
                    {{ $school->name }}
                </label>
            @endforeach
        </div>
        <p class="mt-2 text-xs text-gray-500">Pakar melihat dan mengelola semua kelas di sekolah ini, termasuk buatan mentornya.</p>
        @error('schools')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </fieldset>

    <div x-show="roles.includes('mentor')" x-cloak class="p-4 rounded-lg bg-blue-50/60 border border-blue-100">
        <label for="supervisor_id" class="block text-sm font-medium text-gray-700 mb-2">Pakar atasan</label>
        <select name="supervisor_id" id="supervisor_id"
            class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
            <option value="">Pilih pakar…</option>
            @foreach ($pakars as $pakar)
                <option value="{{ $pakar->id }}" @selected((string) old('supervisor_id', $user->supervisor_id ?? request('supervisor', '')) === (string) $pakar->id)>{{ $pakar->name }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">
            Mentor membuat kelas di sekolah milik pakarnya dan hanya melihat kelas buatannya sendiri.
            @if ($pakars->isEmpty()) Belum ada akun pakar: buat akun dengan role Pakar dulu. @endif
        </p>
        @error('supervisor_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <fieldset x-show="roles.some(r => ! ['student', 'penulis'].includes(r))" x-cloak class="p-4 rounded-lg bg-gray-50 border border-gray-200">
        <legend class="text-sm font-medium text-gray-700 px-1">Tampil di website</legend>
        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="on_website" value="1" x-model="onWebsite" class="rounded border-gray-300 text-primary-600">
            Tampilkan sebagai pengajar di website
        </label>
        <div x-show="onWebsite" class="mt-3">
            <p class="text-sm text-gray-700 mb-1">Tampil di halaman sekolah</p>
            <div class="flex flex-wrap gap-x-6 gap-y-2">
                @foreach ($schools as $school)
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="website_schools[]" value="{{ $school->id }}" class="rounded border-gray-300 text-primary-600"
                            @checked(in_array((string) $school->id, $websiteSchools, true))>
                        {{ $school->name }}
                    </label>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-gray-500">Kosongkan kalau cukup tampil sebagai pengajar di kelasnya saja.</p>
        </div>
        <div x-show="onWebsite" class="mt-3 grid sm:grid-cols-2 gap-4">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="featured" value="1" class="rounded border-gray-300 text-primary-600" @checked(old('featured', $profile?->featured))>
                Tampil di foto pakar di beranda
            </label>
            <div>
                <label for="order" class="block text-sm text-gray-700 mb-1">Urutan tampil</label>
                <input type="number" name="order" id="order" min="0" max="9999" value="{{ old('order', $profile?->order ?? 0) }}"
                    class="w-32 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                <p class="mt-1 text-xs text-gray-500">Angka kecil tampil lebih dulu.</p>
                @error('order')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <p class="mt-2 text-xs text-gray-500">Namanya di website, di kelas yang ia ajar, dan di artikelnya mengikuti nama akun ini.</p>
    </fieldset>
</div>
