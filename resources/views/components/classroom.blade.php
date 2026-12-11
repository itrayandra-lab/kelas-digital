{{--
    Classroom shell (Dicoding-style): module list on the left, full content in the middle,
    previous/next navigation at the bottom.
    Props: $course, $progress (CourseProgress or null for previews), $current (item key, e.g. "intro",
    "pre-12", "lesson-40", "post-12").
--}}
@props(['course', 'progress' => null, 'current' => 'intro'])

@php
    $sections = $progress?->sections ?? $course->sections()->with('lessons')->get();

    // An assessment (e.g. the MagangHub test): tests are called "Assessment", need no pass and show no score.
    $isAssessment = $course->is_assessment;

    // Every module in study order, with where it links and whether the learner may open it.
    $items = collect([[
        'key' => 'intro', 'group' => null, 'label' => $isAssessment ? 'Pengenalan Assessment' : 'Pengenalan Kelas', 'icon' => 'fa-flag', 'sub' => 'Mulai di sini',
        'url' => route('course.intro', $course->slug), 'open' => (bool) $progress, 'done' => $progress && $progress->percent() > 0,
    ]]);

    foreach ($sections as $sIndex => $section) {
        $no = $sIndex + 1;
        $test = function (string $kind) use ($progress, $section, $course, $no, $isAssessment) {
            $done = $kind === 'pre' ? $progress?->preTestDone($section) : $progress?->postTestPassed($section);
            $score = $done ? ($kind === 'pre' ? $progress->firstScore($section, 'pre') : $progress->postScore($section)) : null;

            // Internship / magang: tanpa pre-test; post-test disebut "Assessment", progres tidak butuh lulus.
            $label = $kind === 'pre'
                ? 'Pre-test'
                : ($isAssessment ? 'Assessment' : 'Post-test');
            $sub = ($kind === 'pre'
                    ? 'Ukur pemahaman awal'
                    : ($isAssessment ? 'Selesai untuk lanjut' : 'Lulus untuk lanjut'));
            // Intern: skor tidak ditampilkan (hide scores) sesuai ketentuan asesmen
            if (! $isAssessment) {
                $sub .= $score !== null ? " · Skor {$score}" : '';
            }

            return [
                'key' => "{$kind}-{$section->id}", 'group' => $section, 'no' => $no,
                'label' => $label,
                'sub' => $sub,
                'icon' => $kind === 'pre' ? 'fa-clipboard-list' : 'fa-clipboard-check',
                'url' => route('course.test', [$course->slug, $section, $kind]),
                'open' => (bool) $progress?->testUnlocked($section, $kind), 'done' => (bool) $done,
            ];
        };

        foreach ($section->lessons->values() as $lIndex => $lesson) {
            if ($lIndex === $section->pretest_after && $progress?->sectionHasTest($section, 'pre')) {
                $items->push($test('pre'));
            }
            $items->push([
                'key' => "lesson-{$lesson->id}", 'group' => $section, 'no' => $no,
                'label' => $lesson->title,
                'sub' => $lesson->isVideo() ? 'Video' : ($lesson->isPdf() ? 'Bacaan PDF' : 'Bacaan'),
                'icon' => $lesson->isVideo() ? 'fa-play-circle' : ($lesson->isPdf() ? 'fa-file-pdf' : 'fa-file-alt'),
                'url' => route('course.lesson', [$course->slug, $lesson]),
                'open' => (bool) $progress?->isUnlocked($lesson),
                'done' => (bool) $progress?->isCompleted($lesson),
                'meta' => $lesson->duration ? $lesson->duration.' mnt' : null,
            ]);
        }

        if ($section->pretest_after >= $section->lessons->count() && $progress?->sectionHasTest($section, 'pre')) {
            $items->push($test('pre'));
        }
        if ($progress?->sectionHasTest($section, 'post')) {
            $items->push($test('post'));
        }
    }

    // Number every step within its module (1.1, 1.2, ...), tests included.
    $items = $items->map(function ($item) use ($items) {
        $siblings = $items->filter(fn ($i) => $i['group'] === $item['group'])->values();
        $item['num'] = $item['group'] ? $item['no'].'.'.($siblings->search(fn ($i) => $i['key'] === $item['key']) + 1) : null;

        return $item;
    });
    // The intro page isn't a study step, so it stays out of the count the same way it stays out of percent().
    $steps = $items->whereNotNull('group');
    $doneCount = $steps->where('done', true)->count();

    $position = $items->search(fn ($i) => $i['key'] === $current);
    $prev = $position > 0 ? $items->get($position - 1) : null;
    $next = $position !== false ? $items->get($position + 1) : null;
    $percent = $progress?->percent() ?? 0;
@endphp

@once
@push('styles')
<style>
.cr { display:grid; grid-template-columns:320px minmax(0,1fr); min-height:calc(100vh - 72px); background:var(--surf); }
.cr-side { background:#fff; border-right:1px solid var(--border); position:sticky; top:72px; height:calc(100vh - 72px); height:calc(100dvh - 72px); overflow-y:auto; overscroll-behavior:contain; padding-bottom:5rem; scroll-padding:5rem 0; }
.cr-side-head { padding:1rem .9rem .9rem; border-bottom:1px solid var(--border); }
.cr-side-head > a { font-size:.78rem; color:var(--muted); text-decoration:none; }
.cr-side-head > a:hover { color:var(--blue); }
.cr-active { margin-top:.7rem; padding:.9rem 1rem; border-radius:14px; background:linear-gradient(135deg,#eef5ff,#e8f4fd); border:1px solid #d6e6fb; }
.cr-active-label { font-size:.66rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--blue); }
.cr-side-title { font-family:'Sora',sans-serif; font-weight:700; color:var(--ink); font-size:.95rem; line-height:1.35; margin:.3rem 0 .7rem; }
.cr-bar { height:6px; background:rgba(255,255,255,.9); border-radius:999px; overflow:hidden; }
.cr-bar div { height:100%; background:var(--blue); border-radius:999px; }
.cr-bar.is-done div { background:#16a34a; }
.cr-active-meta { display:flex; justify-content:space-between; margin-top:.5rem; font-size:.75rem; color:var(--muted); }
.cr-active-meta strong { color:var(--ink); }
.cr-group { padding:1rem 1.1rem .4rem; display:flex; justify-content:space-between; align-items:center; gap:.5rem; font-size:.7rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; }
.cr-group .fa-check-circle { color:#16a34a; font-size:.9rem; }
.cr-item { display:flex; align-items:flex-start; gap:.7rem; margin:.1rem .55rem; padding:.6rem .6rem; border-radius:10px; font-size:.84rem; color:var(--ink-2); text-decoration:none; line-height:1.4; transition:background .15s; }
.cr-item:hover { background:var(--surf); }
.cr-item.is-current { background:var(--blue-xl); color:var(--ink); box-shadow:inset 0 0 0 1px #d6e6fb; }
.cr-item.is-current .cr-item-title { font-weight:700; }
.cr-item.is-locked { color:#a0aec0; cursor:not-allowed; }
.cr-item i.st { width:18px; text-align:center; margin-top:.15rem; color:var(--blue); font-size:.95rem; }
.cr-item.is-done i.st { color:#16a34a; }
.cr-item.is-locked i.st { color:#cbd5e1; }
.cr-item-body { min-width:0; flex:1; }
.cr-item-title { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.cr-item-sub { display:block; margin-top:.15rem; font-size:.72rem; color:var(--muted); font-weight:400; }
.cr-item.is-locked .cr-item-sub { color:#c0cad6; }
.cr-main { min-width:0; padding:1.75rem 2rem 3rem; }
.cr-inner { max-width:820px; margin:0 auto; }
.cr-nav { display:flex; justify-content:space-between; gap:1rem; margin-top:2rem; padding-top:1.25rem; border-top:1px solid var(--border); }
.cr-nav a, .cr-nav .cr-dis { display:inline-flex; align-items:center; gap:.5rem; padding:.7rem 1.1rem; border-radius:10px; font-size:.85rem; font-weight:600; text-decoration:none; max-width:48%; }
.cr-nav a { background:#fff; border:1px solid var(--border); color:var(--ink); }
.cr-nav a:hover { border-color:var(--blue); color:var(--blue); }
.cr-nav .cr-dis { color:#a0aec0; border:1px dashed var(--border); }
.cr-nav .lbl { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.cr-toggle { display:none; }
.cr-flash { border:1px solid; border-radius:10px; padding:.75rem 1rem; font-size:.875rem; margin-bottom:1rem; }
@media (max-width: 1024px) {
    .cr { grid-template-columns:1fr; }
    .cr-side { position:fixed; inset:0 auto 0 0; width:min(320px, 88vw); z-index:1000; height:100vh; transform:translateX(-100%); transition:transform .2s; box-shadow:0 0 40px rgba(10,22,40,.25); }
    .cr-side.open { transform:none; }
    .cr-toggle { display:inline-flex; align-items:center; gap:.5rem; margin-bottom:1rem; padding:.55rem .9rem; background:#fff; border:1px solid var(--border); border-radius:10px; font-size:.85rem; font-weight:600; color:var(--ink); cursor:pointer; }
    .cr-main { padding:1.25rem 1rem 3rem; }
}
</style>
@endpush
@endonce

<div class="cr" x-data="{ menu: false }" @keydown.escape.window="menu = false">
    <aside class="cr-side" :class="menu && 'open'" aria-label="Daftar modul">
        <div class="cr-side-head">
            <a href="{{ route('course.show', $course->slug) }}"><i class="fas fa-arrow-left mr-1"></i> Halaman kelas</a>
            <div class="cr-active">
                <div class="cr-active-label">{{ $progress && $percent === 100 ? 'Kelas selesai' : 'Kelas aktif' }}</div>
                <div class="cr-side-title">{{ $course->title }}</div>
                @if($progress)
                    <div class="cr-bar {{ $percent === 100 ? 'is-done' : '' }}" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres belajar"><div style="width:{{ $percent }}%"></div></div>
                    <div class="cr-active-meta"><span>{{ $doneCount }} / {{ $steps->count() }} langkah</span><strong>{{ $percent }}%</strong></div>
                @endif
            </div>
        </div>

        @php $lastGroup = false; @endphp
        @foreach($items as $item)
            @if($item['group'] !== $lastGroup)
                @php
                    $lastGroup = $item['group'];
                    $groupItems = $items->filter(fn ($i) => $i['group'] === $item['group']);
                @endphp
                <div class="cr-group">
                    <span>{{ $item['group'] ? $item['group']->title : 'Persiapan Belajar' }}</span>
                    @if($item['group'] && $progress)
                        @if($groupItems->every('done'))
                            <i class="fas fa-check-circle" aria-label="Modul selesai"></i>
                        @else
                            <span>{{ $groupItems->where('done', true)->count() }}/{{ $groupItems->count() }}</span>
                        @endif
                    @endif
                </div>
            @endif

            @php
                $state = $item['key'] === $current ? 'is-current' : ($item['done'] ? 'is-done' : ($item['open'] ? '' : 'is-locked'));
                $icon = $item['done'] ? 'fa-check-circle' : ($item['open'] || $item['key'] === $current ? $item['icon'] : 'fa-lock');
            @endphp
            @if($item['open'] || $item['done'])
                <a href="{{ $item['url'] }}" class="cr-item {{ $state }}">
            @else
                <div class="cr-item {{ $state }}">
            @endif
                <i class="fas {{ $icon }} st" aria-hidden="true"></i>
                <span class="cr-item-body">
                    <span class="cr-item-title">{{ $item['label'] }}</span>
                    <span class="cr-item-sub">{{ $item['num'] ? $item['num'].' · ' : '' }}{{ $item['sub'] }}{{ ! empty($item['meta']) ? ' · '.$item['meta'] : '' }}</span>
                </span>
            @if($item['open'] || $item['done'])</a>@else</div>@endif
        @endforeach
    </aside>
    <script>
        // Open the list at the current step, like Dicoding, instead of at the top.
        (function () {
            const side = document.querySelector('.cr-side'), cur = side && side.querySelector('.is-current');
            if (cur) side.scrollTop = cur.offsetTop - side.clientHeight / 2 + cur.offsetHeight / 2;
        })();
    </script>
    <div x-show="menu" x-cloak @click="menu = false" style="position:fixed;inset:0;background:rgba(10,22,40,.4);z-index:999;"></div>

    <main class="cr-main">
        <div class="cr-inner">
            <button type="button" class="cr-toggle" @click="menu = true"><i class="fas fa-list"></i> Daftar Modul</button>

            @foreach (['error' => 'background:#fef2f2;color:#b91c1c;border-color:#fecaca', 'message' => 'background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe'] as $key => $style)
                @if(session($key))<div class="cr-flash" style="{{ $style }}">{{ session($key) }}</div>@endif
            @endforeach

            {{ $slot }}

            @if($progress)
                <nav class="cr-nav" aria-label="Navigasi modul">
                    @if($prev && ($prev['open'] || $prev['done']))
                        <a href="{{ $prev['url'] }}"><i class="fas fa-arrow-left"></i> <span class="lbl">{{ $prev['label'] }}</span></a>
                    @else
                        <div></div>
                    @endif
                    @if($next && ($next['open'] || $next['done']))
                        <a href="{{ $next['url'] }}" style="margin-left:auto;"><span class="lbl">{{ $next['label'] }}</span> <i class="fas fa-arrow-right"></i></a>
                    @elseif($next)
                        <span class="cr-dis" style="margin-left:auto;" title="Selesaikan modul ini dulu"><i class="fas fa-lock"></i> <span class="lbl">{{ $next['label'] }}</span></span>
                    @endif
                </nav>
            @endif
        </div>
    </main>
</div>
