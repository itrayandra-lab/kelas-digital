{{-- Extra fields under the role select: the schools a pakar looks after, or the pakar a mentor works under.
     Expects $schools (top course categories), $pakars and optionally $user. --}}
@php
    $currentRole = old('role', isset($user) ? $user->roles->first()?->name : request('role'));
    $checkedSchools = array_map('strval', old('schools', isset($user) ? $user->schools->pluck('id')->all() : []));
@endphp
<div class="md:col-span-2" x-data="{ role: @js($currentRole) }"
     x-init="document.getElementById('role').addEventListener('change', e => role = e.target.value)">
    <fieldset x-show="role === 'pakar'" x-cloak class="p-4 rounded-lg bg-blue-50/60 border border-blue-100">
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

    <div x-show="role === 'mentor'" x-cloak class="p-4 rounded-lg bg-blue-50/60 border border-blue-100">
        <label for="supervisor_id" class="block text-sm font-medium text-gray-700 mb-2">Pakar atasan</label>
        <select name="supervisor_id" id="supervisor_id"
            class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
            <option value="">Pilih pakar…</option>
            @foreach ($pakars as $pakar)
                <option value="{{ $pakar->id }}" @selected((string) old('supervisor_id', $user->supervisor_id ?? '') === (string) $pakar->id)>{{ $pakar->name }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Mentor membuat kelas di sekolah milik pakarnya dan hanya melihat kelas buatannya sendiri.</p>
        @error('supervisor_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
