@extends('layouts.admin')

@section('title', 'Pantau: '.$assessment->title)

@section('content')
<div x-data="assessmentLive(@js(route('admin.assessments.live.data', $assessment)))" x-init="load()" class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <a href="{{ route('admin.assessments.index') }}" class="text-sm text-gray-500 hover:text-gray-700"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Kelola Assessment</a>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $assessment->title }}</h1>
        </div>
        <p class="text-sm text-gray-500 flex items-center gap-2" aria-live="polite">
            <span class="inline-block w-2.5 h-2.5 rounded-full" :class="error ? 'bg-red-500' : 'bg-green-500 animate-pulse'"></span>
            <span x-text="error ? 'Gagal memuat, mencoba lagi…' : 'Diperbarui otomatis tiap 10 detik · ' + updated"></span>
        </p>
    </div>

    {{-- What is running now --}}
    <section class="rounded-2xl p-6 text-white bg-gradient-to-br from-slate-900 via-slate-800 to-primary-700 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-sky-300" x-text="data.now ? 'Sedang berlangsung' : (data.next ? 'Berikutnya' : 'Status')"></p>
            <p class="mt-1 text-2xl font-bold" x-text="data.now?.title ?? data.next?.title ?? 'Tidak ada bagian yang berjalan'"></p>
        </div>
        <div class="text-left md:text-right" x-show="data.now || data.next">
            <p class="text-sm text-slate-300" x-text="data.now ? 'Ditutup dalam' : 'Dimulai dalam'"></p>
            <p class="text-4xl font-bold tabular-nums" x-text="clock(left)"></p>
        </div>
    </section>

    {{-- Totals --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <template x-for="card in [
            ['Peserta terdaftar', data.counts.enrolled, 'fa-users', 'text-primary-600 bg-primary-50'],
            ['Sedang mengerjakan', data.counts.working, 'fa-pen-to-square', 'text-sky-600 bg-sky-50'],
            ['Selesai semua bagian', data.counts.finished, 'fa-circle-check', 'text-green-600 bg-green-50'],
            ['Keluar layar (total)', data.counts.leaves, 'fa-triangle-exclamation', 'text-amber-600 bg-amber-50'],
        ]" :key="card[0]">
            <div class="bg-white rounded-xl shadow-sm p-5 flex items-center gap-4">
                <span class="w-12 h-12 rounded-xl flex items-center justify-center text-lg" :class="card[3]"><i class="fas" :class="card[2]" aria-hidden="true"></i></span>
                <div><p class="text-2xl font-bold text-gray-900 tabular-nums" x-text="card[1] ?? 0"></p><p class="text-sm text-gray-500" x-text="card[0]"></p></div>
            </div>
        </template>
    </div>

    {{-- Parts --}}
    <section class="bg-white rounded-xl shadow-sm p-5">
        <h2 class="font-bold text-gray-900 mb-3">Bagian</h2>
        <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-3">
            <template x-for="s in data.sections" :key="s.title">
                <div class="rounded-lg border p-4" :class="s.state === 'open' && s.time ? 'border-primary-500 bg-primary-50' : 'border-gray-200'">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-semibold text-gray-900" x-text="s.title"></p>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full"
                            :class="{ 'bg-green-100 text-green-700': s.state === 'open', 'bg-gray-100 text-gray-600': s.state === 'soon', 'bg-slate-200 text-slate-700': s.state === 'closed' }"
                            x-text="{ open: 'Dibuka', soon: 'Belum', closed: 'Ditutup' }[s.state]"></span>
                    </div>
                    <p class="text-sm text-gray-500 mt-1" x-text="(s.time ? s.time + ' WIB · ' : '') + s.questions + ' soal'"></p>
                    <p class="text-sm mt-2"><b x-text="s.working"></b> mengerjakan · <b x-text="s.done"></b> selesai</p>
                </div>
            </template>
        </div>
    </section>

    <div class="grid xl:grid-cols-[minmax(0,1fr)_340px] gap-6 items-start">
        {{-- Participants --}}
        <section class="bg-white rounded-xl shadow-sm min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-5 border-b border-gray-100">
                <h2 class="font-bold text-gray-900">Peserta</h2>
                <label class="relative sm:w-64">
                    <span class="sr-only">Cari peserta</span>
                    <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm" aria-hidden="true"></i>
                    <input type="search" x-model="q" placeholder="Cari nama…" class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500">
                </label>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Posisi sekarang</th><th class="px-5 py-3">Keluar layar</th><th class="px-5 py-3">Terakhir aktif</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="p in people()" :key="p.id">
                            <tr :class="p.warnings >= 3 ? 'bg-red-50' : (p.warnings ? 'bg-amber-50/60' : '')">
                                <td class="px-5 py-3 min-w-[180px]">
                                    <p class="font-semibold text-gray-900" x-text="p.name"></p>
                                    <p class="text-xs text-gray-500" x-text="p.done + ' bagian selesai' + (p.company ? ' · ' + p.company : '')"></p>
                                </td>
                                <td class="px-5 py-3">
                                    <template x-if="p.state === 'working'">
                                        <div>
                                            <p class="font-medium text-gray-900" x-text="p.part"></p>
                                            <div class="flex items-center gap-2 mt-1">
                                                <div class="w-28 h-1.5 rounded-full bg-gray-200 overflow-hidden"><div class="h-full bg-primary-600" :style="'width:' + (p.total ? p.question / p.total * 100 : 0) + '%'"></div></div>
                                                <span class="text-xs text-gray-500 tabular-nums" x-text="'Soal ' + p.question + '/' + p.total"></span>
                                            </div>
                                        </div>
                                    </template>
                                    <span x-show="p.state !== 'working'" class="text-xs font-semibold px-2 py-1 rounded-full whitespace-nowrap"
                                        :class="p.state === 'idle' ? 'bg-gray-100 text-gray-600' : 'bg-green-100 text-green-700'"
                                        x-text="p.state === 'idle' ? 'Belum mulai' : 'Istirahat'"></span>
                                </td>
                                <td class="px-5 py-3">
                                    <p>
                                        <span class="font-semibold tabular-nums" :class="p.leaves ? 'text-amber-700' : 'text-gray-400'" x-text="p.leaves + '×'"></span>
                                        <span x-show="p.state === 'working' && p.warnings" class="ml-1 text-xs text-amber-700" x-text="'(peringatan ' + p.warnings + '/3)'"></span>
                                        <span x-show="p.restarts" class="ml-1 text-xs font-semibold text-red-700" x-text="'· diulang ' + p.restarts + '×'"></span>
                                    </p>
                                    <p x-show="p.last" class="text-xs text-gray-500" x-text="p.last ? p.last.at + ' · ' + p.last.reason : ''"></p>
                                </td>
                                <td class="px-5 py-3 text-gray-500 whitespace-nowrap" x-text="p.active ?? '—'"></td>
                            </tr>
                        </template>
                        <tr x-show="!people().length"><td colspan="4" class="px-5 py-10 text-center text-gray-500">Belum ada peserta.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Leaderboard --}}
        <section class="bg-white rounded-xl shadow-sm p-5">
            <div class="flex items-center justify-between mb-1">
                <h2 class="font-bold text-gray-900 whitespace-nowrap"><i class="fas fa-trophy text-amber-500 mr-1" aria-hidden="true"></i> Papan peringkat</h2>
                <a href="{{ route('admin.assessments.results', $assessment) }}" class="text-sm text-primary-600 hover:underline whitespace-nowrap">Hasil lengkap</a>
            </div>
            <p class="text-xs text-gray-500 mb-4">Nilai pilihan ganda langsung masuk. Esai menyusul setelah dinilai.</p>
            <ol class="space-y-2">
                <template x-for="r in data.board" :key="r.rank + r.name">
                    <li class="flex items-center gap-3 rounded-lg p-3" :class="r.rank <= 3 ? 'bg-amber-50' : 'bg-gray-50'">
                        <span class="w-9 h-9 shrink-0 rounded-full flex items-center justify-center font-bold text-sm"
                            :class="{ 1: 'bg-amber-400 text-white', 2: 'bg-slate-400 text-white', 3: 'bg-orange-400 text-white' }[r.rank] ?? 'bg-white text-gray-600 border border-gray-200'"
                            x-text="r.rank"></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-gray-900 truncate" x-text="r.name"></p>
                            <p class="text-xs text-gray-500" x-text="r.parts + ' bagian' + (r.unmarked ? ' · ' + r.unmarked + ' esai menunggu' : '')"></p>
                        </div>
                        <span class="text-lg font-bold tabular-nums text-gray-900" x-text="r.final ?? '—'"></span>
                    </li>
                </template>
                <li x-show="!data.board.length" class="py-8 text-center text-sm text-gray-500">Peringkat muncul setelah ada yang menyelesaikan bagian.</li>
            </ol>
        </section>
    </div>
</div>

<script>
function assessmentLive(url) {
    return {
        data: { counts: {}, sections: [], people: [], board: [], now: null, next: null },
        q: '', updated: '', error: false, left: 0, end: 0,
        load() {
            const run = () => {
                if (document.hidden) return;
                fetch(url, { headers: { Accept: 'application/json' } }).then(r => r.ok ? r.json() : Promise.reject())
                    .then(d => {
                        this.data = d; this.error = false;
                        this.updated = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                        const secs = d.now?.closesIn ?? d.next?.opensIn ?? 0;
                        this.end = Date.now() + secs * 1000;
                    })
                    .catch(() => { this.error = true; });
            };
            run();
            setInterval(run, 10000);
            setInterval(() => { this.left = Math.max(0, Math.round((this.end - Date.now()) / 1000)); }, 1000);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) run(); });
        },
        people() {
            const q = this.q.trim().toLowerCase();
            return q ? this.data.people.filter(p => p.name.toLowerCase().includes(q)) : this.data.people;
        },
        clock(s) {
            const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), r = s % 60;
            return (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(r).padStart(2, '0');
        },
    };
}
</script>
@endsection
