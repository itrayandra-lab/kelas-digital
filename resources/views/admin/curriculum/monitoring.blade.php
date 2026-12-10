@extends('layouts.admin')

@section('title', 'Monitor Realtime — ' . $course->title)

@section('content')

<div x-data="monitor()" x-init="init()">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6">
        <div>
            <a href="{{ route('admin.curriculum.show', $course) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Kurikulum & Tes
            </a>
            <h1 class="text-2xl font-bold text-gray-900 mt-2 flex items-center gap-2">
                <i class="fas fa-wave-square text-primary-600"></i> Monitor Realtime
            </h1>
            <p class="text-sm text-gray-500">{{ $course->title }}</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-green-700">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-green-500"></span>
                </span>
                LIVE
            </span>
            <span class="text-xs text-gray-500" x-text="'Diperbarui: ' + lastUpdate"></span>
            <button @click="refresh()" class="px-3 py-1.5 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50">
                <i class="fas fa-sync-alt"></i>
            </button>
        </div>
    </div>

    {{-- Server-safe note --}}
    <div class="mb-4 p-3 bg-blue-50 border border-blue-100 rounded-lg text-xs text-blue-900">
        <i class="fas fa-shield-alt mr-1"></i>
        Data diperbarui otomatis setiap <strong>30 detik</strong> lewat permintaan JSON ringan (polling), bukan koneksi permanen, agar server tetap aman dan tidak down.
        Semua informasi diambil dari data yang sudah ada di database (daftar, percobaan tes, progres soal).
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 text-center">
            <div class="text-2xl font-bold text-gray-900" x-text="counts.total">0</div><div class="text-xs text-gray-500">Total peserta</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 text-center">
            <div class="text-2xl font-bold text-blue-600" x-text="counts.registered">0</div><div class="text-xs text-gray-500">Sudah daftar</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 text-center">
            <div class="text-2xl font-bold text-amber-600" x-text="counts.started">0</div><div class="text-xs text-gray-500">Baru mulai</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 text-center">
            <div class="text-2xl font-bold text-primary-600" x-text="counts.in_progress">0</div><div class="text-xs text-gray-500">Sedang mengerjakan</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 text-center">
            <div class="text-2xl font-bold text-green-600" x-text="counts.finished">0</div><div class="text-xs text-gray-500">Selesai</div>
        </div>
    </div>

    {{-- Search + filter --}}
    <div class="flex flex-wrap items-center gap-2 mb-4">
        <input type="text" x-model="q" placeholder="Cari nama / email..."
               class="px-3 py-2 border border-gray-300 rounded-lg text-sm w-56">
        <select x-model="statusFilter" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <option value="">Semua status</option>
            <option value="registered">Sudah daftar</option>
            <option value="started">Baru mulai</option>
            <option value="in_progress">Sedang mengerjakan</option>
            <option value="finished">Selesai</option>
        </select>
        <span class="text-xs text-gray-500" x-text="filteredUsers.length + ' peserta'"></span>
    </div>

    {{-- User list --}}
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Peserta</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Sedang di</th>
                    <th class="px-4 py-3 text-left">Soal</th>
                    <th class="px-4 py-3 text-left">Percobaan</th>
                    <th class="px-4 py-3 text-left">Aktivitas terakhir</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <template x-for="u in filteredUsers" :key="u.id">
                    <tr class="hover:bg-gray-50 cursor-pointer" @click="location.href = u.detail_url">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-full bg-primary-50 text-primary-700 font-bold flex items-center justify-center text-xs" x-text="u.initials"></span>
                                <div>
                                    <div class="font-medium text-gray-900" x-text="u.name"></div>
                                    <div class="text-xs text-gray-500" x-text="u.email"></div>
                                    <span x-show="u.intern" class="text-[10px] font-semibold text-purple-700 bg-purple-100 px-1.5 py-0.5 rounded">Magang</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full"
                                  :class="{
                                      'bg-green-100 text-green-800': u.status==='finished',
                                      'bg-primary-100 text-primary-700': u.status==='in_progress',
                                      'bg-amber-100 text-amber-800': u.status==='started',
                                      'bg-gray-100 text-gray-700': u.status==='registered'
                                  }"
                                  x-text="statusLabel(u.status)"></span>
                        </td>
                        <td class="px-4 py-3 text-gray-700" x-text="u.current_section || '-'"></td>
                        <td class="px-4 py-3 text-gray-700"
                            x-text="u.current_question_index ? (u.current_question_index + '/' + u.current_question_total + ' ' + (u.current_kind==='pre'?'pre':'post')) : '-'"></td>
                        <td class="px-4 py-3 text-gray-700" x-text="u.attempts"></td>
                        <td class="px-4 py-3 text-xs text-gray-500" x-text="timeAgo(u.last_active)"></td>
                    </tr>
                </template>
                <tr x-show="filteredUsers.length === 0">
                    <td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada peserta.</td>
                </tr>
            </tbody>
        </table>
    </div>

</div>

@endsection

@push('scripts')
<script>
function monitor() {
    return {
        users: [], counts: { total:0, registered:0, started:0, in_progress:0, finished:0 },
        q: '', statusFilter: '', lastUpdate: '-', timer: null,
        dataUrl: {{ \Illuminate\Support\Js::from(route('admin.curriculum.monitoring.data', $course)) }},
        init() {
            this.refresh();
            this.timer = setInterval(() => document.hidden || this.refresh(), 30000);
            document.addEventListener('visibilitychange', () => document.hidden || this.refresh());
        },
        async refresh() {
            try {
                const res = await fetch(this.dataUrl, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.users = data.users || [];
                this.counts = data.counts || this.counts;
                this.lastUpdate = new Date().toLocaleTimeString('id-ID');
            } catch (e) { /* jangan crash; server tetap aman */ }
        },
        get filteredUsers() {
            const q = this.q.trim().toLowerCase();
            return this.users.filter(u => {
                const matchQ = !q || (u.name||'').toLowerCase().includes(q) || (u.email||'').toLowerCase().includes(q) || (u.username||'').toLowerCase().includes(q);
                const matchS = !this.statusFilter || u.status === this.statusFilter;
                return matchQ && matchS;
            });
        },
        statusLabel(s) {
            return { registered:'Sudah daftar', started:'Baru mulai', in_progress:'Sedang mengerjakan', finished:'Selesai' }[s] || s;
        },
        timeAgo(iso) {
            if (!iso) return '-';
            const diff = Math.floor((Date.now() - new Date(iso).getTime())/1000);
            if (diff < 60) return diff + 'd lalu';
            if (diff < 3600) return Math.floor(diff/60) + 'm lalu';
            if (diff < 86400) return Math.floor(diff/3600) + 'j lalu';
            return new Date(iso).toLocaleString('id-ID');
        }
    };
}
</script>
@endpush
