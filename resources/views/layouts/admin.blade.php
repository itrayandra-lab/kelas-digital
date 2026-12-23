<!DOCTYPE html>
<html lang="id" class="h-full bg-gray-100">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin - Ray Academy')</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-rich-text::styles theme="richtextlaravel" />
    <style>
        /* Phones: admin tables turn into one card per row (labels filled in by the script at the bottom). */
        @media (max-width: 767px) {
            table.ra-stack { min-width: 0 !important; width: 100%; }
            table.ra-stack thead { display: none; }
            table.ra-stack tbody, table.ra-stack tr { display: block; }
            table.ra-stack tr { padding: .8rem 1rem; border-bottom: 1px solid #eef2f7; }
            table.ra-stack td { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .3rem 0 !important; border: 0 !important; white-space: normal !important; text-align: right; min-width: 0; max-width: none !important; }
            table.ra-stack td::before { content: attr(data-label); flex-shrink: 0; font-size: .68rem; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: #6b7280; text-align: left; }
            table.ra-stack td:first-child { display: block; text-align: left; padding-bottom: .45rem !important; }
            table.ra-stack td:first-child::before, table.ra-stack td[data-label=""]::before, table.ra-stack td[colspan]::before { display: none; }
            table.ra-stack td[data-label=""] { justify-content: flex-start; flex-wrap: wrap; padding-top: .55rem !important; }
            table.ra-stack td[colspan] { display: block; text-align: center; }
            table.ra-stack td > * { min-width: 0; }
        }
    </style>
</head>

<body class="h-full font-sans">
    <div x-data="{ nav: false }" @keydown.escape.window="nav = false" class="flex min-h-screen">
        {{-- On phones the menu is a drawer opened from the header; on large screens it is always visible. --}}
        <div x-show="nav" x-cloak @click="nav = false" class="fixed inset-0 z-30 bg-gray-900/50 lg:hidden" aria-hidden="true"></div>
        <aside :class="nav ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full transition-transform duration-200 lg:static lg:z-auto lg:w-64 lg:translate-x-0 flex-shrink-0 bg-white border-r border-gray-200 flex flex-col">
            <div class="h-16 lg:h-20 flex items-center justify-between lg:justify-center px-6 border-b border-gray-200">
                <a href="{{ route('admin.dashboard') }}">
                    <img src="{{ asset('logo.png') }}" alt="Ray Academy" class="h-11 lg:h-14">
                </a>
                <button type="button" @click="nav = false" class="lg:hidden w-11 h-11 -mr-2 rounded-lg text-gray-500 hover:bg-gray-100" aria-label="Tutup menu">
                    <i class="fas fa-xmark text-xl"></i>
                </button>
            </div>
            <nav class="flex-1 px-4 py-4 space-y-6 overflow-y-auto">
                @can('view dashboard')
                <div>
                    <a href="{{ route('admin.dashboard') }}"
                        class="flex items-center px-4 py-2.5 text-sm font-medium rounded-lg transition-colors duration-200 {{ request()->routeIs('admin.dashboard') ? 'bg-primary-100 text-primary-600' : 'text-gray-600 hover:bg-gray-100' }}">
                        <i class="fas fa-tachometer-alt mr-3 text-base"></i>
                        Dashboard
                    </a>
                </div>
                @endcan

                <!-- Profil Saya -->
                <div>
                    <a href="{{ route('profile.index') }}"
                        class="flex items-center px-4 py-2.5 text-sm font-medium rounded-lg transition-colors duration-200 {{ request()->routeIs('profile.*') ? 'bg-primary-100 text-primary-600' : 'text-gray-600 hover:bg-gray-100' }}">
                        <i class="fas fa-user mr-3 text-base"></i>
                        Profil Saya
                    </a>
                </div>
                @if(auth()->user()->hasRole('student'))
                <div>
                    <a href="{{ route('dashboard') }}" class="flex items-center px-4 py-2.5 text-sm font-medium rounded-lg transition-colors duration-200 text-gray-600 hover:bg-gray-100">
                        <i class="fas fa-clipboard-check mr-3 text-base" aria-hidden="true"></i>
                        Area Peserta
                    </a>
                </div>
                @endif

                @php
                    $link = fn (bool $on) => 'flex items-center px-4 py-2.5 text-sm font-medium rounded-lg transition-colors duration-200 '.($on ? 'bg-primary-100 text-primary-600' : 'text-gray-600 hover:bg-gray-100');
                    $heading = 'px-4 pb-1 text-xs font-semibold text-gray-500 uppercase tracking-wider';
                    $me = auth()->user();
                    // Each kind of account is listed inside the group it works in, so find which group the open user page belongs to.
                    $onUsers = request()->routeIs('admin.users.*');
                    $userGroup = $onUsers ? \App\Models\User::roleGroup(request('role') ?: \App\Models\User::find(request()->route('user'))?->getRoleNames()->first()) : null;
                    $people = fn (?string $group) => $onUsers && $userGroup === $group;
                    $curriculumOf = request()->routeIs('admin.curriculum.*') ? request()->route('course') : null;
                @endphp

                @can('view courses')
                <div class="space-y-1">
                    <p class="{{ $heading }}">Kelas</p>
                    @can('view course categories')
                    <a href="{{ route('admin.course-categories.index') }}" class="{{ $link(request()->routeIs('admin.course-categories.*') && ! request()->route('course_category')?->parent_id) }}">
                        <i class="fas fa-school mr-3 text-base" aria-hidden="true"></i> Sekolah
                    </a>
                    @endcan
                    @can('manage programs')
                    <a href="{{ route('admin.programs.index') }}" class="{{ $link(request()->routeIs('admin.programs.*') || (bool) request()->route('course_category')?->parent_id) }}">
                        <i class="fas fa-layer-group mr-3 text-base" aria-hidden="true"></i> Program
                    </a>
                    @endcan
                    <a href="{{ route('admin.courses.index') }}" class="{{ $link(request()->routeIs('admin.courses.*') || ($curriculumOf && ! $curriculumOf->is_assessment)) }}">
                        <i class="fas fa-book-open mr-3 text-base" aria-hidden="true"></i> Kelas
                    </a>
                    {{-- Admins find vouchers under Pembayaran; a pakar or mentor next to their classes. --}}
                    @if($me->can('manage vouchers') && ! $me->can('manage enrollments'))
                    <a href="{{ route('admin.vouchers.index') }}" class="{{ $link(request()->routeIs('admin.vouchers.*')) }}">
                        <i class="fas fa-ticket-alt mr-3 text-base" aria-hidden="true"></i> Voucher
                    </a>
                    @endif
                    @can('view users')
                    <a href="{{ route('admin.users.index', ['role' => 'pakar']) }}" class="{{ $link($people('pakar')) }}">
                        <i class="fas fa-chalkboard-user mr-3 text-base" aria-hidden="true"></i> Pakar
                    </a>
                    <a href="{{ route('admin.users.index', ['role' => 'mentor']) }}" class="{{ $link($people('mentor')) }}">
                        <i class="fas fa-user-group mr-3 text-base" aria-hidden="true"></i> Mentor
                    </a>
                    @endcan
                </div>
                @endcan

                @can('manage assessments')
                <div class="space-y-1">
                    <p class="{{ $heading }}">Assessment</p>
                    <a href="{{ route('admin.assessments.index') }}" class="{{ $link(request()->routeIs('admin.assessments.*') || ($curriculumOf && $curriculumOf->is_assessment)) }}">
                        <i class="fas fa-clipboard-check mr-3 text-base" aria-hidden="true"></i> Kelola Assessment
                    </a>
                    <a href="{{ route('admin.employees.index') }}" class="{{ $link(request()->routeIs('admin.employees.*')) }}">
                        <i class="fas fa-id-badge mr-3 text-base" aria-hidden="true"></i> Data Karyawan
                    </a>
                    <a href="{{ route('admin.profiling.index') }}" class="{{ $link(request()->routeIs('admin.profiling.*')) }}">
                        <i class="fas fa-clipboard-user mr-3 text-base" aria-hidden="true"></i> Form Profil Karyawan
                    </a>
                </div>
                @endcan

                @can('manage events')
                <div class="space-y-1">
                    <p class="{{ $heading }}">Event</p>
                    <a href="{{ route('admin.events.index') }}" class="{{ $link(request()->routeIs('admin.events.*') && ! request()->routeIs('admin.events.scan-picker')) }}">
                        <i class="fas fa-calendar-days mr-3 text-base" aria-hidden="true"></i> Kelola Event
                    </a>
                    <a href="{{ route('admin.events.scan-picker') }}" class="{{ $link(request()->routeIs('admin.events.scan-picker')) }}">
                        <i class="fas fa-qrcode mr-3 text-base" aria-hidden="true"></i> Scan Tiket
                    </a>
                    @can('view users')
                    <a href="{{ route('admin.users.index', ['role' => 'event-staff']) }}" class="{{ $link($people('event-staff')) }}">
                        <i class="fas fa-id-badge mr-3 text-base" aria-hidden="true"></i> Petugas Event
                    </a>
                    @endcan
                </div>
                @endcan

                @can('view articles')
                <div class="space-y-1">
                    <p class="{{ $heading }}">Konten</p>
                    <a href="{{ route('admin.articles.index') }}" class="{{ $link(request()->routeIs('admin.articles.*')) }}">
                        <i class="fas fa-file-alt mr-3 text-base" aria-hidden="true"></i> Artikel
                    </a>
                    @can('view article categories')
                    <a href="{{ route('admin.article-categories.index') }}" class="{{ $link(request()->routeIs('admin.article-categories.*')) }}">
                        <i class="fas fa-folder-open mr-3 text-base" aria-hidden="true"></i> Kategori Artikel
                    </a>
                    @endcan
                    @can('view tags')
                    <a href="{{ route('admin.tags.index') }}" class="{{ $link(request()->routeIs('admin.tags.*')) }}">
                        <i class="fas fa-tags mr-3 text-base" aria-hidden="true"></i> Tag
                    </a>
                    @endcan
                    @can('manage site settings')
                    <a href="{{ route('admin.homepage.index') }}" class="{{ $link(request()->routeIs('admin.homepage.*')) }}">
                        <i class="fas fa-images mr-3 text-base" aria-hidden="true"></i> Slide &amp; FAQ Beranda
                    </a>
                    @endcan
                    @can('view users')
                    <a href="{{ route('admin.users.index', ['role' => 'penulis,content-manager']) }}" class="{{ $link($people('penulis,content-manager')) }}">
                        <i class="fas fa-pen-nib mr-3 text-base" aria-hidden="true"></i> Penulis &amp; Pengelola
                    </a>
                    @endcan
                </div>
                @endcan

                @if($me->can('view users') || $me->can('manage enrollments'))
                <div class="space-y-1">
                    <p class="{{ $heading }}">Peserta &amp; Pembayaran</p>
                    @can('view users')
                    <a href="{{ route('admin.users.index', ['role' => 'student']) }}" class="{{ $link($people('student')) }}">
                        <i class="fas fa-user-graduate mr-3 text-base" aria-hidden="true"></i> Peserta
                    </a>
                    <a href="{{ route('admin.institutions.index') }}" class="{{ $link(request()->routeIs('admin.institutions.*')) }}">
                        <i class="fas fa-building mr-3 text-base" aria-hidden="true"></i> Kampus &amp; Perusahaan
                    </a>
                    @endcan
                    @can('manage enrollments')
                    <a href="{{ route('admin.payments.index') }}" class="{{ $link(request()->routeIs('admin.payments.*')) }}">
                        <i class="fas fa-credit-card mr-3 text-base" aria-hidden="true"></i> Pembayaran
                    </a>
                    <a href="{{ route('admin.vouchers.index') }}" class="{{ $link(request()->routeIs('admin.vouchers.*')) }}">
                        <i class="fas fa-ticket-alt mr-3 text-base" aria-hidden="true"></i> Voucher
                    </a>
                    @endcan
                </div>
                @endif

                @if($me->can('view users') || $me->can('manage roles and permissions') || $me->can('manage site settings') || $me->can('view share domains'))
                <div class="space-y-1">
                    <p class="{{ $heading }}">Sistem</p>
                    @can('view users')
                    <a href="{{ route('admin.users.index', ['role' => 'admin']) }}" class="{{ $link($people('admin')) }}">
                        <i class="fas fa-user-tie mr-3 text-base" aria-hidden="true"></i> Akun Admin
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="{{ $link($people(null)) }}">
                        <i class="fas fa-users mr-3 text-base" aria-hidden="true"></i> Semua Pengguna
                    </a>
                    @endcan
                    @can('manage roles and permissions')
                    <a href="{{ route('admin.roles.index') }}" class="{{ $link(request()->routeIs('admin.roles.*') || request()->routeIs('admin.activity-log.*')) }}">
                        <i class="fas fa-user-shield mr-3 text-base" aria-hidden="true"></i> Peran &amp; Izin
                    </a>
                    @endcan
                    @can('manage site settings')
                    <a href="{{ route('admin.site-settings.index') }}" class="{{ $link(request()->routeIs('admin.site-settings.*')) }}">
                        <i class="fas fa-cog mr-3 text-base" aria-hidden="true"></i> Pengaturan Situs
                    </a>
                    <a href="{{ route('admin.exam-settings.index') }}" class="{{ $link(request()->routeIs('admin.exam-settings.*')) }}">
                        <i class="fas fa-stopwatch mr-3 text-base" aria-hidden="true"></i> Pengaturan Ujian
                    </a>
                    @endcan
                    @can('view share domains')
                    <a href="{{ route('admin.share-domains.index') }}" class="{{ $link(request()->routeIs('admin.share-domains.*')) }}">
                        <i class="fas fa-network-wired mr-3 text-base" aria-hidden="true"></i> Domain Berbagi
                    </a>
                    @endcan
                </div>
                @endif
            </nav>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
            <header class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-20 lg:static">
                <div class="flex justify-between items-center gap-3 h-16 lg:h-20 px-4 sm:px-6 lg:px-8">
                    <button type="button" @click="nav = true" class="lg:hidden w-11 h-11 -ml-2 rounded-lg text-gray-700 hover:bg-gray-100 flex-shrink-0" aria-label="Buka menu">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <h1 class="flex-1 min-w-0 truncate text-lg sm:text-xl lg:text-2xl font-bold text-gray-900">
                        @yield('title')
                    </h1>
                    <div class="relative" x-data="{ open: false }" @click.away="open = false">
                        <button @click="open = !open" class="flex items-center space-x-2 text-left" aria-label="Menu akun">
                            <span class="h-10 w-10 rounded-full bg-primary-600 text-white font-semibold flex items-center justify-center" aria-hidden="true">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                            <div class="hidden md:block">
                                <span class="font-semibold text-gray-800 text-sm">{{ Auth::user()->name }}</span>
                                <p class="text-xs text-gray-500">{{ Auth::user()->email }}</p>
                            </div>
                            <i class="hidden sm:inline fas fa-chevron-down text-gray-500 text-sm transition-transform duration-200" 
                               :class="{ 'rotate-180': open }"></i>
                        </button>
                        <div x-show="open" 
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 transform scale-95"
                             x-transition:enter-end="opacity-100 transform scale-100"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 transform scale-100"
                             x-transition:leave-end="opacity-0 transform scale-95"
                             class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl py-1 z-50">
                            <a href="{{ route('home') }}"
                                class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 hover:text-gray-900 transition-colors duration-150">
                                <div class="flex items-center">
                                    Lihat Situs
                                </div>
                            </a>
                            <a href="#"
                                @click.prevent="document.getElementById('logout-form').submit()"
                                class="block px-4 py-2 text-sm text-gray-700 hover:bg-red-50 hover:text-red-600 transition-colors duration-150">
                                <div class="flex items-center">
                                    Keluar
                                </div>
                            </a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                                @csrf
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>
        </div>
    </div>

    <script>
    document.querySelectorAll('main table:not(.no-stack)').forEach(function (table) {
        var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
            var text = th.textContent.trim();
            return /^(aksi|actions?|#)$/i.test(text) ? '' : text;
        });
        if (!heads.length) return;
        table.classList.add('ra-stack');
        table.querySelectorAll('tbody tr').forEach(function (tr) {
            Array.prototype.forEach.call(tr.children, function (td, i) {
                if (td.colSpan === 1) td.setAttribute('data-label', heads[i] || '');
            });
        });
    });
    </script>
    @stack('scripts')
</body>

</html>