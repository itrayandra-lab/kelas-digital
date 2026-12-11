@extends('layouts.admin')

@section('title', 'Detail Monitoring — ' . $user->name)

@section('content')

<div x-data="detailMonitor()" x-init="init()">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6">
        <div>
            <a href="{{ route('admin.curriculum.monitoring', $course) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Monitor Realtime
            </a>
            <h1 class="text-2xl font-bold text-gray-900 mt-2 flex items-center gap-2">
                <span class="w-9 h-9 rounded-full bg-primary-50 text-primary-700 font-bold flex items-center justify-center text-sm">{{ strtoupper(substr($user->name ?? '?',0,1)) }}</span>
                {{ $user->name }}
            </h1>
            <p class="text-sm text-gray-500">{{ $user->email }} · {{ $course->title }}</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-green-700">
                <span class="relative flex h-2 w-2"><span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span><span class="relative inline-flex rounded-full h-2 w-2 bg-green-500"></span></span> LIVE
            </span>
            <span class="text-xs text-gray-500" x-text="'Diperbarui: ' + lastUpdate"></span>
            <button @click="refresh()" class="px-3 py-1.5 bg-white border border-gray-300 text-sm font-semibold rounded-lg hover:bg-gray-50"><i class="fas fa-sync-alt"></i></button>
        </div>
    </div>

    {{-- Status ringkas --}}
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6 flex items-center justify-between">
        <div>
            <div class="text-xs text-gray-500 uppercase font-semibold">Status saat ini</div>
            <span class="inline-block mt-1 px-3 py-1 text-sm font-semibold rounded-full"
                  :class="{
                      'bg-green-100 text-green-800': status==='finished',
                      'bg-primary-100 text-primary-700': status==='in_progress',
                      'bg-amber-100 text-amber-800': status==='started',
                      'bg-gray-100 text-gray-700': status==='registered'
                  }" x-text="statusLabel(status)">-</span>
        </div>
        <div class="flex gap-2 flex-wrap text-xs">
            <span class="px-2 py-1 rounded bg-blue-50 text-blue-700" x-show="user.registered">Sudah daftar</span>
            <span class="px-2 py-1 rounded bg-purple-100 text-purple-700" x-show="user.intern">Magang / internship</span>
        </div>
    </div>

    {{-- Sedang mengerjakan bagian mana --}}
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
        <h2 class="text-sm font-semibold text-gray-900 mb-3"><i class="fas fa-location-arrow text-primary-600 mr-1"></i> Sedang mengerjakan</h2>
        <template x-if="current">
            <div>
                <div class="text-sm text-gray-900 font-medium" x-text="current.section"></div>
                <div class="text-xs text-gray-500 mt-0.5" x-text="(current.kind==='pre'?'Pre-test':'{{ $course->is_assessment ? 'Soal' : 'Post-test' }}') + ' · ' + current.question_type"></div>
                <div class="mt-2 text-sm bg-gray-50 rounded p-3" x-text="current.question"></div>
                <div class="mt-2 flex items-center gap-3 text-xs text-gray-600">
                    <span>Soal <strong x-text="current.question_index"></strong> / <span x-text="current.question_total"></span></span>
                    <span>Terjawab <strong x-text="current.answered"></strong></span>
                    <span>Durasi <strong x-text="current.duration_seconds"></strong> detik</span>
                </div>
            </div>
        </template>
        <template x-if="!current">
            <div class="text-sm text-gray-400">Tidak sedang mengerjakan soal saat ini.</div>
        </template>
    </div>

    {{-- Riwayat percobaan --}}
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100"><h2 class="text-sm font-semibold text-gray-900">Riwayat percobaan tes</h2></div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Modul</th>
                    <th class="px-4 py-3 text-left">Jenis</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Progres</th>
                    <th class="px-4 py-3 text-left">Nilai</th>
                    <th class="px-4 py-3 text-left">Waktu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <template x-for="a in attempts" :key="a.id">
                    <tr>
                        <td class="px-4 py-3 text-gray-900" x-text="a.section || '-'"></td>
                        <td class="px-4 py-3 text-gray-700" x-text="a.kind==='pre'?'Pre-test':'{{ $course->is_assessment ? 'Soal' : 'Post-test' }}'"></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full"
                                  :class="{
                                      'bg-green-100 text-green-800': a.status==='graded',
                                      'bg-amber-100 text-amber-800': a.status==='pending',
                                      'bg-primary-100 text-primary-700': a.status==='in_progress'
                                  }"
                                  x-text="a.finished ? (a.status==='pending' ? 'Selesai (menunggu nilai)' : 'Selesai') : 'Baru mulai / sedang berjalan'"></span>
                        </td>
                        <td class="px-4 py-3 text-gray-700" x-text="(a.finished ? a.question_total : a.current_index) + '/' + a.question_total + ' · ' + a.answered + ' terjawab'"></td>
                        <td class="px-4 py-3 text-gray-700" x-text="a.score !== null ? a.score : '-'"></td>
                        <td class="px-4 py-3 text-xs text-gray-500" x-text="a.updated_at ? new Date(a.updated_at).toLocaleString('id-ID') : '-'"></td>
                    </tr>
                </template>
                <tr x-show="attempts.length === 0"><td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada percobaan tes.</td></tr>
            </tbody>
        </table>
    </div>

</div>

@endsection

@push('scripts')
<script>
function detailMonitor() {
    return {
        status: 'registered', current: null, attempts: [], user: { registered:false, intern:false },
        lastUpdate: '-', timer: null,
        dataUrl: {{ \Illuminate\Support\Js::from(route('admin.curriculum.monitoring.detail.data', [$course, $user])) }},
        init() {
            this.refresh();
            this.timer = setInterval(() => document.hidden || this.refresh(), 30000);
            document.addEventListener('visibilitychange', () => document.hidden || this.refresh());
        },
        async refresh() {
            try {
                const res = await fetch(this.dataUrl, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.status = data.status || 'registered';
                this.current = data.current || null;
                this.attempts = data.attempts || [];
                this.user = data.user || this.user;
                this.lastUpdate = new Date().toLocaleTimeString('id-ID');
            } catch (e) { /* tetap aman */ }
        },
        statusLabel(s) {
            return { registered:'Sudah daftar', started:'Baru mulai', in_progress:'Sedang mengerjakan', finished:'Selesai' }[s] || s;
        }
    };
}
</script>
@endpush
