@extends('layouts.admin')

@section('title', 'Profil Pengguna')

@section('content')

<div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-8">
    <div>
        <a href="{{ route('admin.users.index', array_filter(['role' => \App\Models\User::roleGroup($user->getRoleNames()->first())])) }}" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700">
            <i class="fas fa-arrow-left w-5 h-5 mr-2 text-sm" aria-hidden="true"></i>
            Kembali ke daftar pengguna
        </a>
    </div>
    <div class="mt-4 sm:mt-0">
        <a href="{{ route('admin.users.edit', $user->id) }}" class="inline-flex items-center justify-center px-6 py-2.5 bg-primary-600 text-white font-semibold text-sm rounded-lg shadow-sm hover:bg-primary-700 transition-colors duration-300">
            Ubah pengguna
        </a>
    </div>
</div>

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

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-1">
        <div class="bg-white rounded-lg shadow-sm">
            <div class="p-6 text-center">
                <span class="h-24 w-24 rounded-full mx-auto mb-4 bg-primary-600 text-white text-4xl font-semibold flex items-center justify-center" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <h2 class="text-xl font-bold text-gray-900">{{ $user->name }}</h2>
                <p class="text-sm text-gray-500">{{ $user->email ?? $user->username }}</p>
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    @forelse($user->roles as $role)
                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $role->name === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-green-100 text-green-800' }}">
                            {{ \App\Models\User::ROLE_LABELS[$role->name] ?? $role->name }}
                        </span>
                    @empty
                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Belum ada peran</span>
                    @endforelse
                </div>
            </div>
            <div class="border-t border-gray-200 px-6 py-4 text-sm text-gray-600">
                <p><strong>Terdaftar sejak:</strong> {{ $user->created_at->translatedFormat('d M Y') }}</p>
                @if($user->last_login)
                    <p class="mt-1"><strong>Terakhir login:</strong> {{ $user->last_login->translatedFormat('d M Y H:i') }}</p>
                @endif
            </div>
        </div>
    </div>

    <div class="lg:col-span-2 space-y-6">
        @php [$assessmentEnrollments, $classEnrollments] = $user->enrollments->partition(fn ($e) => $e->course?->is_assessment); @endphp
        <div class="bg-white rounded-lg shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-800">Kelas yang diikuti ({{ $classEnrollments->count() }})</h3>
            </div>
            <div class="p-6">
                {{-- Grouped as on the site: school, then program, then the classes in it. --}}
                @php
                    $place = fn ($e) => $e->course?->category ? ($e->course->category->parent ? $e->course->category->parent->name.' › '.$e->course->category->name : $e->course->category->name) : 'Tanpa sekolah';
                @endphp
                @forelse($classEnrollments->sortBy($place)->groupBy($place) as $where => $group)
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 {{ $loop->first ? '' : 'mt-6' }} mb-3">{{ $where }}</h4>
                @foreach($group as $enrollment)
                    <div class="flex items-start justify-between gap-4 {{ $loop->last ? '' : 'mb-4' }}">
                        <div>
                            <p class="font-semibold text-gray-800">{{ $enrollment->course?->title ?? 'Kelas sudah dihapus' }}</p>
                            <p class="text-xs text-gray-500">Mendaftar {{ ($enrollment->enrolled_at ?? $enrollment->created_at)->translatedFormat('d M Y') }}</p>
                        </div>
                        @php [$label, $tone] = ['completed' => ['Lunas', 'bg-green-100 text-green-800'], 'rejected' => ['Ditolak', 'bg-red-100 text-red-800']][$enrollment->payment_status] ?? ['Menunggu pembayaran', 'bg-yellow-100 text-yellow-800']; @endphp
                        <span class="shrink-0 inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $tone }}">{{ $label }}</span>
                    </div>
                @endforeach
                @empty
                    <p class="text-center text-gray-500 text-sm">Belum mengikuti kelas apa pun.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-800">Assessment yang diikuti ({{ $assessmentEnrollments->count() }})</h3>
            </div>
            <div class="p-6">
                @forelse($assessmentEnrollments as $enrollment)
                    <div class="flex items-start justify-between gap-4 {{ $loop->last ? '' : 'mb-4' }}">
                        <div>
                            <p class="font-semibold text-gray-800">{{ $enrollment->course->title }}</p>
                            <p class="text-xs text-gray-500">Mendaftar {{ ($enrollment->enrolled_at ?? $enrollment->created_at)->translatedFormat('d M Y') }}</p>
                        </div>
                        @can('manage assessments')
                            <a href="{{ route('admin.assessments.results', $enrollment->course) }}" class="shrink-0 text-sm font-medium text-primary-600 hover:underline">Lihat hasil</a>
                        @endcan
                    </div>
                @empty
                    <p class="text-center text-gray-500 text-sm">Belum mengikuti assessment apa pun.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection
