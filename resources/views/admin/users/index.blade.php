@extends('layouts.admin')

@php
    // Opened from a menu group (Kelas, Event, Konten, ...): only that group's accounts and tabs.
    $group = \App\Models\User::roleGroup($role);
    [$pageTitle, $tabs] = $group ? \App\Models\User::ROLE_GROUPS[$group]
        : ['Semua Pengguna', ['' => 'Semua', 'pakar' => 'Pakar', 'mentor' => 'Mentor', 'penulis,content-manager' => 'Penulis & Pengelola Artikel', 'event-staff' => 'Petugas Event', 'student' => 'Peserta', 'admin' => 'Admin']];
@endphp
@section('title', $pageTitle)

@section('content')

<div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-6 gap-4">
    <div class="flex-1">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
            <div class="flex-1">
                <input type="text" name="search" placeholder="Cari nama, email, atau username" aria-label="Cari pengguna"
                       value="{{ request('search') }}" 
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <button type="submit" class="inline-flex items-center justify-center px-4 py-2.5 bg-gray-100 text-gray-700 font-medium text-sm rounded-lg hover:bg-gray-200 transition-colors duration-300">
                <i class="fas fa-search mr-2"></i>
                Cari
            </button>
            @if($role)<input type="hidden" name="role" value="{{ $role }}">@endif
            @if($joined)<input type="hidden" name="ikut" value="{{ $joined }}">@endif
            @if($place)<input type="hidden" name="sekolah" value="{{ $place->id }}">@endif
            @if($institution)<input type="hidden" name="institusi" value="{{ $institution->id }}">@endif
            @if(request('search'))
                <a href="{{ route('admin.users.index', ['role' => $role]) }}" class="inline-flex items-center justify-center px-4 py-2.5 bg-gray-100 text-gray-700 font-medium text-sm rounded-lg hover:bg-gray-200 transition-colors duration-300">
                    <i class="fas fa-times mr-2"></i>
                    Hapus pencarian
                </a>
            @endif
        </form>
    </div>
    <a href="{{ route('admin.users.create', ['role' => $role]) }}" class="inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 text-white font-semibold text-sm rounded-lg shadow-sm hover:bg-primary-700 transition-colors duration-300">
        <i class="fas fa-user-plus mr-2 -ml-1 text-base"></i>
        {{ ['mentor' => 'Tambah Mentor', 'pakar' => 'Tambah Pakar', 'penulis,content-manager' => 'Tambah Penulis', 'penulis' => 'Tambah Penulis', 'content-manager' => 'Tambah Pengelola Artikel', 'event-staff' => 'Tambah Petugas Event', 'student' => 'Tambah Peserta', 'admin' => 'Tambah Admin'][$role] ?? 'Tambah Pengguna' }}
    </a>
</div>

@if($tabs)
<nav class="flex flex-wrap gap-2 mb-6 text-sm" aria-label="Filter peran">
    @foreach ($tabs as $value => $label)
        <a href="{{ route('admin.users.index', array_filter(['role' => $value])) }}"
            class="px-3 py-1.5 rounded-full border {{ $role === $value ? 'bg-primary-600 border-primary-600 text-white' : 'border-gray-300 text-gray-600 hover:bg-gray-100' }}">{{ $label }}</a>
    @endforeach
</nav>
@endif

@if(session('success'))
    <div role="status" class="bg-green-50 border border-green-200 text-sm text-green-700 px-4 py-3 rounded-lg mb-6">
        {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div role="alert" class="bg-red-50 border border-red-200 text-sm text-red-700 px-4 py-3 rounded-lg mb-6">
        {{ session('error') }}
    </div>
@endif

@if($role === 'student')
<div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-6">
    <nav class="flex flex-wrap gap-2 text-sm" aria-label="Filter peserta">
        @foreach (['' => 'Semua peserta', 'kelas' => 'Ikut kelas', 'assessment' => 'Ikut assessment'] as $value => $label)
            <a href="{{ route('admin.users.index', array_filter(['role' => 'student', 'ikut' => $value])) }}"
                class="px-3 py-1.5 rounded-full border {{ $joined === $value ? 'bg-primary-600 border-primary-600 text-white' : 'border-gray-300 text-gray-600 hover:bg-gray-100' }}">{{ $label }}</a>
        @endforeach
    </nav>
    <form method="GET" action="{{ route('admin.users.index') }}" class="sm:ml-auto flex flex-wrap gap-2">
        <input type="hidden" name="role" value="student">
        @if($joined)<input type="hidden" name="ikut" value="{{ $joined }}">@endif
        <label for="filter-institusi" class="sr-only">Kampus atau perusahaan</label>
        <select id="filter-institusi" name="institusi" onchange="this.form.submit()" class="min-h-[40px] px-3 border border-gray-300 rounded-lg text-sm bg-white">
            <option value="">Semua kampus &amp; perusahaan</option>
            @foreach($institutions->groupBy('type') as $type => $group)
                <optgroup label="{{ \App\Models\Institution::TYPES[$type] ?? $type }}">
                    @foreach($group as $option)<option value="{{ $option->id }}" @selected($institution?->is($option))>{{ $option->name }}</option>@endforeach
                </optgroup>
            @endforeach
        </select>
        <label for="filter-sekolah" class="sr-only">Sekolah atau program</label>
        <select id="filter-sekolah" name="sekolah" onchange="this.form.submit()" class="min-h-[40px] px-3 border border-gray-300 rounded-lg text-sm bg-white">
            <option value="">Semua sekolah &amp; program</option>
            @foreach($schools as $school)
                <option value="{{ $school->id }}" @selected($place?->is($school))>{{ $school->name }}</option>
                @foreach($school->children as $program)
                    <option value="{{ $program->id }}" @selected($place?->is($program))>&nbsp;&nbsp;&nbsp;{{ $school->name }} › {{ $program->name }}</option>
                @endforeach
            @endforeach
        </select>
        <noscript><button type="submit" class="ml-2 px-3 py-2 rounded-lg bg-gray-800 text-white text-sm">Saring</button></noscript>
    </form>
</div>
@endif

@if($pakar)
    <div class="flex flex-wrap items-center gap-3 mb-4 px-4 py-3 rounded-lg bg-primary-50 text-sm text-primary-800">
        <span>Menampilkan mentor dari <strong>{{ $pakar->name }}</strong>.</span>
        <a href="{{ route('admin.users.index', ['role' => 'mentor']) }}" class="font-semibold underline">Tampilkan semua mentor</a>
    </div>
@endif

@php
    // Pakar and mentor pages show who they work with instead of the role, which the page title already says.
    $columns = ['pakar' => ['Sekolah', 'Mentor'], 'mentor' => ['Pakar atasan', 'Sekolah'], 'student' => ['Kelas', 'Assessment']][$role] ?? ['Peran', 'Terdaftar'];
    $th = 'px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider';
@endphp
<div class="bg-white rounded-lg shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th scope="col" class="{{ $th }}">Nama</th>
                    @foreach($columns as $column)<th scope="col" class="{{ $th }}">{{ $column }}</th>@endforeach
                    <th scope="col" class="{{ $th }}">Aksi</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($users as $user)
                    <tr class="hover:bg-gray-50 transition-colors align-top">
                        <td class="px-6 py-4">
                            <div class="flex items-start gap-4">
                                <span class="flex-shrink-0 h-10 w-10 rounded-full bg-primary-600 text-white font-semibold flex items-center justify-center" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $user->name }}</div>
                                    <div class="text-sm text-gray-500">{{ $user->username ?? $user->email }}</div>
                                    @if($role === 'student' && $user->institution)
                                        <div class="text-xs text-gray-500"><i class="fas fa-building mr-1" aria-hidden="true"></i>{{ $user->institution->name }}</div>
                                    @endif
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @unless($user->canLogIn())
                                            <span class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-600" title="Isi email dan password lewat Ubah supaya bisa login">Belum bisa login</span>
                                        @endunless
                                        @if($user->expertProfile)
                                            <span class="px-2 py-0.5 text-xs rounded-full bg-blue-50 text-blue-700">Tampil di website</span>
                                        @endif
                                        @if($user->articles_count)
                                            <span class="px-2 py-0.5 text-xs rounded-full bg-amber-50 text-amber-800">Menulis {{ $user->articles_count }} artikel</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        @if($role === 'pakar')
                            <td class="px-6 py-4 text-sm text-gray-700">{{ $user->schools->pluck('name')->implode(', ') ?: 'Semua sekolah (pakar umum)' }}</td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap">
                                @if($user->mentors_count)
                                    <a href="{{ route('admin.users.index', ['role' => 'mentor', 'pakar' => $user->id]) }}" class="text-primary-600 hover:underline">{{ $user->mentors_count }} mentor</a>
                                @else
                                    <span class="text-gray-500">Belum ada</span>
                                @endif
                                <div class="mt-1"><a href="{{ route('admin.users.create', ['role' => 'mentor', 'supervisor' => $user->id]) }}" class="text-primary-600 hover:underline">+ Tambah mentor</a></div>
                            </td>
                        @elseif($role === 'mentor')
                            <td class="px-6 py-4 text-sm">
                                @if($user->supervisor)
                                    <a href="{{ route('admin.users.index', ['role' => 'mentor', 'pakar' => $user->supervisor->id]) }}" class="text-gray-800 hover:underline">{{ $user->supervisor->name }}</a>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 text-xs font-semibold">Belum punya pakar</span>
                                    <p class="mt-1 text-xs text-gray-500">Belum bisa dipilih di kelas. Klik Ubah lalu isi Pakar atasan.</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">{{ $user->supervisor?->schools->pluck('name')->implode(', ') ?: '-' }}</td>
                        @elseif($role === 'student')
                            @foreach([false, true] as $isAssessment)
                                @php $taken = $user->enrollments->filter(fn ($e) => $e->course && $e->course->is_assessment === $isAssessment); @endphp
                                <td class="px-6 py-4 text-sm text-gray-700">
                                    @forelse($taken->take(2) as $e)
                                        <div class="{{ $loop->last ? '' : 'mb-2' }}">
                                            <div>{{ $e->course->title }}</div>
                                            @if(! $isAssessment && $e->course->category)
                                                <div class="text-xs text-gray-500">{{ $e->course->category->parent ? $e->course->category->parent->name.' › '.$e->course->category->name : $e->course->category->name }}</div>
                                            @endif
                                        </div>
                                    @empty
                                        <span class="text-gray-400">-</span>
                                    @endforelse
                                    @if($taken->count() > 2)
                                        <a href="{{ route('admin.users.show', $user->id) }}" class="text-xs text-primary-600 hover:underline">dan {{ $taken->count() - 2 }} lainnya</a>
                                    @endif
                                </td>
                            @endforeach
                        @else
                            <td class="px-6 py-4">
                                @forelse($user->roles as $r)
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ ['admin' => 'bg-purple-100 text-purple-800', 'pakar' => 'bg-blue-100 text-blue-800', 'mentor' => 'bg-blue-100 text-blue-800', 'content-manager' => 'bg-yellow-100 text-yellow-800'][$r->name] ?? 'bg-green-100 text-green-800' }}">
                                        {{ \App\Models\User::ROLE_LABELS[$r->name] ?? $r->name }}
                                    </span>
                                @empty
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Belum ada peran</span>
                                @endforelse
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">{{ $user->created_at->translatedFormat('d M Y') }}</td>
                        @endif
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-4">
                            <a href="{{ route('admin.users.show', $user->id) }}" class="text-gray-500 hover:text-gray-800">Lihat</a>
                            <a href="{{ route('admin.users.edit', $user->id) }}" class="text-primary-600 hover:text-primary-800">Ubah</a>
                            <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" class="inline" onsubmit="return confirm(@js('Hapus akun '.$user->name.'? Akun yang dihapus tidak bisa dikembalikan.'));">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + 2 }}" class="px-6 py-12 text-center text-sm text-gray-500">
                            @if(request('search'))
                                Tidak ada pengguna yang cocok dengan "{{ request('search') }}".
                            @else
                                Belum ada {{ $role ? mb_strtolower($pageTitle) : 'pengguna' }}.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-6">
    {{ $users->links() }}
</div>

@endsection
