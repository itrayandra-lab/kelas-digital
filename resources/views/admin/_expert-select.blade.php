{{-- Expert shown as a class's instructor. Expects $experts, $label and $selected (an expert id or null). Admins must pick
     one; a pakar or mentor only sees their own profile, and without one the class shows their account name. --}}
@php $mustPick = auth()->user()->managesAllCourses(); @endphp
<div>
    <label for="expert_id" class="block text-sm font-semibold text-gray-800 mb-2">{{ $label }} @if($mustPick)<span class="text-red-600">*</span>@endif</label>
    @if ($experts->isEmpty() && ! $mustPick)
        <p class="px-4 py-2.5 border border-dashed border-gray-300 rounded-lg text-sm text-gray-600">{{ auth()->user()->name }}</p>
        <p class="mt-1 text-xs text-gray-500">Kelas ini memakai nama akunmu sebagai pengajar. Kalau ingin tampil dengan foto dan gelar, minta admin mencentang "Tampil di website" pada akunmu di Kelola Pengguna.</p>
    @else
        <select name="expert_id" id="expert_id" @required($mustPick)
            class="w-full block px-4 py-3 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
            <option value="">{{ $mustPick ? 'Pilih pakar…' : 'Pakai nama akunku' }}</option>
            @foreach($experts as $expert)
                <option value="{{ $expert->id }}" @selected((string) old('expert_id', $selected) === (string) $expert->id)>{{ $expert->name }}</option>
            @endforeach
        </select>
        @if ($mustPick)
            <p class="mt-1 text-xs text-gray-500">Tidak ada di daftar? <a href="{{ route('admin.users.create', ['role' => 'pakar']) }}" target="_blank" class="text-primary-600 hover:underline">Tambah pakar di Kelola Pengguna</a> (centang Tampil di website), lalu muat ulang halaman ini.</p>
        @endif
    @endif
    @error('expert_id')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
