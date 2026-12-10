{{-- Expert shown as a class's instructor. Expects $experts, $label and $selected (an expert id or null). Admins must pick
     one; a pakar or mentor only sees their own profile, and without one the class shows their account name. --}}
@php $mustPick = auth()->user()->managesAllCourses(); @endphp
<div>
    <label for="expert_id" class="block text-sm font-medium text-gray-700 mb-2">{{ $label }}</label>
    @if ($experts->isEmpty() && ! $mustPick)
        <p class="px-4 py-2.5 border border-dashed border-gray-300 rounded-lg text-sm text-gray-600">{{ auth()->user()->name }}</p>
        <p class="mt-1 text-xs text-gray-500">Profil pakarmu belum dihubungkan ke akun ini, jadi kelas memakai nama akunmu. Admin bisa menghubungkannya di menu Pakar.</p>
    @else
        <select name="expert_id" id="expert_id" @required($mustPick)
            class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
            <option value="">{{ $mustPick ? 'Pilih pakar…' : 'Pakai nama akunku' }}</option>
            @foreach($experts as $expert)
                <option value="{{ $expert->id }}" @selected((string) old('expert_id', $selected) === (string) $expert->id)>{{ $expert->name }}</option>
            @endforeach
        </select>
        @if ($mustPick)
            <p class="mt-1 text-xs text-gray-500">Tidak ada di daftar? <a href="{{ route('admin.users.create', ['role' => 'pakar']) }}" target="_blank" class="text-primary-600 hover:underline">Tambah pakar di Manage Users</a> (centang Tampil di website), lalu muat ulang halaman ini.</p>
        @endif
    @endif
    @error('expert_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
