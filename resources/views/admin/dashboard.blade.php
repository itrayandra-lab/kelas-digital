@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')

    @if(auth()->user()->hasAnyRole(['pakar', 'mentor']))
        @php $canCreate = auth()->user()->courseCategoryIds() !== []; @endphp
        <div class="bg-white p-6 md:p-8 rounded-lg shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">Halo, {{ auth()->user()->name }}</h2>
            <p class="mt-1 text-gray-600">Kamu mengelola <strong>{{ $totalCourses }}</strong> kelas. Membuat kelas baru cukup tiga langkah:</p>
            <ol class="mt-5 grid gap-4 md:grid-cols-3">
                <li class="p-4 rounded-lg bg-gray-50 border border-gray-200"><span class="inline-flex w-7 h-7 mr-1 items-center justify-center rounded-full bg-primary-600 text-white text-sm font-bold">1</span> <strong>Isi data kelas</strong><p class="mt-1 text-sm text-gray-600">Judul, sekolah, harga, dan deskripsi singkat.</p></li>
                <li class="p-4 rounded-lg bg-gray-50 border border-gray-200"><span class="inline-flex w-7 h-7 mr-1 items-center justify-center rounded-full bg-primary-600 text-white text-sm font-bold">2</span> <strong>Susun materi</strong><p class="mt-1 text-sm text-gray-600">Buat modul, lalu isi video, PDF, atau tulisan.</p></li>
                <li class="p-4 rounded-lg bg-gray-50 border border-gray-200"><span class="inline-flex w-7 h-7 mr-1 items-center justify-center rounded-full bg-primary-600 text-white text-sm font-bold">3</span> <strong>Buat soal tes</strong><p class="mt-1 text-sm text-gray-600">Ketik soal satu per satu, atau unggah dari file Word.</p></li>
            </ol>
            <div class="mt-6 flex flex-wrap gap-3">
                @if ($canCreate)
                    <a href="{{ route('admin.courses.create') }}" class="inline-flex items-center px-5 py-3 bg-primary-600 text-white font-semibold rounded-lg hover:bg-primary-700"><i class="fas fa-plus mr-2"></i> Tambah Kelas</a>
                @endif
                <a href="{{ route('admin.courses.index') }}" class="inline-flex items-center px-5 py-3 bg-white border border-gray-300 text-gray-800 font-semibold rounded-lg hover:bg-gray-50"><i class="fas fa-book-open mr-2"></i> Lihat kelasku</a>
            </div>
            @unless ($canCreate)
                <p class="mt-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm">Akunmu belum dipasangkan ke sekolah mana pun, jadi belum bisa membuat kelas. Minta admin mengaturnya di menu Kelas, bagian {{ auth()->user()->isPakar() ? 'Pakar' : 'Mentor' }}.</p>
            @endunless
        </div>

        @php $me = auth()->user(); @endphp
        <div class="mt-6 bg-white p-6 rounded-lg shadow-sm">
            <h2 class="text-lg font-bold text-gray-900">Tim kamu</h2>
            <dl class="mt-3 grid gap-4 sm:grid-cols-2 text-sm">
                @if($me->isPakar())
                    <div>
                        <dt class="text-gray-500">Sekolah</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $me->schools->pluck('name')->implode(', ') ?: 'Semua sekolah (pakar umum)' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Mentor yang membantumu</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $me->mentors->pluck('name')->implode(', ') ?: 'Belum ada. Admin bisa menambahkannya.' }}</dd>
                    </div>
                @else
                    <div>
                        <dt class="text-gray-500">Pakar atasanmu</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $me->supervisor?->name ?? 'Belum ada. Minta admin mengisinya.' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Sekolah</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $me->supervisor?->schools->pluck('name')->implode(', ') ?: '-' }}</dd>
                    </div>
                @endif
            </dl>
        </div>
    @elseif(auth()->user()->hasRole('content-manager'))
        <!-- Dashboard khusus untuk Content Manager -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Total artikel</p>
                    <p class="text-3xl font-bold text-gray-900">{{ $totalArticles }}</p>
                </div>
                <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-primary-100 rounded-full">
                    <i class="fas fa-file-alt text-primary-600 text-2xl"></i>
                </div>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Terjadwal</p>
                    <p class="text-3xl font-bold text-yellow-600">{{ $scheduledArticles ?? 0 }}</p>
                </div>
                <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-yellow-100 rounded-full">
                    <i class="fas fa-clock text-yellow-600 text-2xl"></i>
                </div>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Terbit hari ini</p>
                    <p class="text-3xl font-bold text-green-600">{{ $publishedToday ?? 0 }}</p>
                </div>
                <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-green-100 rounded-full">
                    <i class="fas fa-calendar-check text-green-600 text-2xl"></i>
                </div>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Siap terbit</p>
                    <p class="text-3xl font-bold text-blue-600">{{ $readyToPublish ?? 0 }}</p>
                </div>
                <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-blue-100 rounded-full">
                    <i class="fas fa-rocket text-blue-600 text-2xl"></i>
                </div>
            </div>
        </div>
    @else
        <!-- Dashboard untuk Admin dan Super Admin -->
        @if($waiting)
            <div role="status" class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 bg-amber-50 border border-amber-200 text-sm text-amber-800 px-4 py-3 rounded-lg">
                <span class="font-semibold"><i class="fas fa-clock mr-1" aria-hidden="true"></i> Menunggu persetujuanmu:</span>
                @foreach($waiting as $what => [$count, $url])
                    <a href="{{ $url }}" class="underline">{{ $count }} {{ $what }}</a>
                @endforeach
            </div>
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Kelas</p>
                    <p class="text-3xl font-bold text-gray-900">{{ $totalCourses }}</p>
                    <p class="text-xs text-gray-500">{{ $draftCourses }} draf · {{ $totalAssessments }} assessment terpisah</p>
                </div>
                <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-primary-100 rounded-full">
                    <i class="fas fa-book-open text-primary-600 text-2xl"></i>
                </div>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Pengguna</p>
                    <p class="text-3xl font-bold text-gray-900">{{ $totalUsers }}</p>
                </div>
                <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-primary-100 rounded-full">
                    <i class="fas fa-users text-primary-600 text-2xl"></i>
                </div>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Pendaftaran kelas</p>
                    <p class="text-3xl font-bold text-gray-900">{{ $totalEnrollments }}</p>
                </div>
                <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-primary-100 rounded-full">
                    <i class="fas fa-clipboard-list text-primary-600 text-2xl"></i>
                </div>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Menunggu pembayaran</p>
                    <p class="text-3xl font-bold text-gray-900">{{ $pendingPayments }}</p>
                </div>
                <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-yellow-100 rounded-full">
                    <i class="fas fa-coins text-yellow-600 text-2xl"></i>
                </div>
            </div>
        </div>
        
        <!-- Article Statistics Section for Admin -->
        @if($totalArticles !== null)
        <div class="mt-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Artikel</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Total artikel</p>
                        <p class="text-3xl font-bold text-gray-900">{{ $totalArticles }}</p>
                    </div>
                    <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-primary-100 rounded-full">
                        <i class="fas fa-file-alt text-primary-600 text-2xl"></i>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Terjadwal</p>
                        <p class="text-3xl font-bold text-yellow-600">{{ $scheduledArticles ?? 0 }}</p>
                    </div>
                    <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-yellow-100 rounded-full">
                        <i class="fas fa-clock text-yellow-600 text-2xl"></i>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Terbit hari ini</p>
                        <p class="text-3xl font-bold text-green-600">{{ $publishedToday ?? 0 }}</p>
                    </div>
                    <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-green-100 rounded-full">
                        <i class="fas fa-calendar-check text-green-600 text-2xl"></i>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Siap terbit</p>
                        <p class="text-3xl font-bold text-blue-600">{{ $readyToPublish ?? 0 }}</p>
                    </div>
                    <div class="flex-shrink-0 h-14 w-14 flex items-center justify-center bg-blue-100 rounded-full">
                        <i class="fas fa-rocket text-blue-600 text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>
        @endif
    @endif

    {{-- Enrollments carry learners' payment status, which instructors don't handle. --}}
    @unless(auth()->user()->hasAnyRole(['pakar', 'mentor']))
    <div class="mt-8 bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-xl font-bold text-gray-800">
                {{ auth()->user()->hasRole('content-manager') ? 'Artikel terbaru' : 'Pendaftaran terbaru' }}
            </h2>
        </div>
        <div class="overflow-x-auto">
            @if(auth()->user()->hasRole('content-manager'))
                <!-- Articles table for content manager -->
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Judul</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Penulis</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Terbit</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Jadwal</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($recentArticles as $article)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $article->title }}</div>
                                    <div class="text-sm text-gray-500">{{ Str::limit($article->excerpt ?? '', 50) }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">{{ $article->author ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $article->published_at ? $article->published_at->translatedFormat('d M Y') : '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($article->isPublished())
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                            Terbit
                                        </span>
                                    @elseif($article->isScheduled())
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                            Terjadwal
                                        </span>
                                    @else
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                            Draf
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    @if($article->isScheduled() && $article->scheduled_at)
                                        {{ $article->scheduled_at->translatedFormat('d M Y H:i') }}
                                    @elseif($article->isPublished() && $article->published_at)
                                        {{ $article->published_at->translatedFormat('d M Y H:i') }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">
                                    Belum ada artikel.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <!-- Enrollments table for instructor and admin -->
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Peserta</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Kelas</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Tanggal</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($recentEnrollments as $enrollment)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10">
                                            <span class="h-10 w-10 rounded-full bg-primary-600 text-white font-semibold flex items-center justify-center" aria-hidden="true">{{ mb_strtoupper(mb_substr($enrollment->user?->name ?? '?', 0, 1)) }}</span>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">{{ $enrollment->user?->name ?? 'Akun sudah dihapus' }}</div>
                                            <div class="text-sm text-gray-500">{{ $enrollment->user?->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $enrollment->course?->title ?? 'Kelas sudah dihapus' }}</div>
                                    <div class="text-sm text-gray-500">{{ $enrollment->course?->instructor }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ ($enrollment->enrolled_at ?? $enrollment->created_at)->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($enrollment->payment_status === 'completed')
                                        <span
                                            class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                            Lunas
                                        </span>
                                    @else
                                        <span
                                            class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                            Menunggu
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-sm text-gray-500">
                                    Belum ada pendaftaran.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>
    @endunless

@endsection
