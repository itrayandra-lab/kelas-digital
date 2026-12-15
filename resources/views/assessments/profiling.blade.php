@extends('layouts.learner')
@section('title', $section->title)

@php
    $current = $sections[$step];
    $total = count($sections);
    $last = $step === $total - 1;
    $value = fn ($id) => old($id, $answers[$id] ?? null);
@endphp

@push('styles')
<style>
.pf { max-width:760px; }
.pf-top { margin-bottom:1.5rem; }
.pf-eyebrow { margin:0 0 .4rem; font-size:.8rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--blue); }
.pf-top h1 { margin:0; font-family:'Sora',sans-serif; font-size:clamp(1.35rem,3vw,1.7rem); line-height:1.25; }
.pf-top p { margin:.5rem 0 0; color:var(--ink-2); font-size:1rem; line-height:1.55; }
.pf-steps { display:flex; gap:.35rem; margin:1rem 0 .4rem; }
.pf-steps a, .pf-steps span { flex:1; height:8px; border-radius:99px; background:#e6edf5; }
.pf-steps .on { background:var(--blue); }
.pf-count { font-size:.9rem; color:var(--muted); }
.pf-note { margin:0 0 1.5rem; padding:1rem 1.15rem; border-radius:14px; background:var(--blue-xl); color:var(--ink); font-size:.98rem; line-height:1.55; }
.pf-q { margin:0 0 1.25rem; padding:1.25rem; background:#fff; border:1px solid var(--border); border-radius:16px; }
.pf-q.bad { border-color:#fca5a5; }
.pf-q legend, .pf-q > label { display:block; float:left; width:100%; margin:0 0 .35rem; padding:0; font-size:1.06rem; font-weight:700; line-height:1.45; color:var(--ink); }
.pf-q legend + *, .pf-q > label + * { clear:both; }
.pf-num { color:var(--blue); margin-right:.35rem; }
.pf-opt-tag { font-weight:500; font-size:.85rem; color:var(--muted); }
.pf-hint { clear:both; margin:0 0 .8rem; font-size:.9rem; color:var(--muted); }
.pf-err { margin:.6rem 0 0; color:#b91c1c; font-size:.92rem; font-weight:600; }
.pf-choices { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:.5rem; }
.pf-choice { display:flex; align-items:center; gap:.7rem; min-height:52px; padding:.7rem .9rem; border:1.5px solid var(--border); border-radius:12px; cursor:pointer; font-size:.98rem; line-height:1.35; background:#fff; }
.pf-choice:has(input:checked) { border-color:var(--blue); background:var(--blue-xl); font-weight:600; }
.pf-choice:has(input:focus-visible) { outline:3px solid rgba(20,116,188,.35); outline-offset:2px; }
.pf-choice input { width:22px; height:22px; flex-shrink:0; accent-color:var(--blue); }
.pf-input { width:100%; min-height:52px; padding:.75rem .95rem; border:1.5px solid var(--border); border-radius:12px; font:inherit; font-size:1rem; color:var(--ink); background:#fff; }
.pf-input:focus { outline:none; border-color:var(--blue); box-shadow:0 0 0 3px rgba(20,116,188,.18); }
textarea.pf-input { min-height:120px; line-height:1.5; resize:vertical; }
.pf-other { margin-top:.7rem; }
.pf-q:not(:has(option[value="Lainnya"]:checked, input[value="Lainnya"]:checked)) .pf-other { display:none; }
.pf-other label { display:block; margin-bottom:.3rem; font-size:.9rem; color:var(--ink-2); }
.pf-row { padding:.9rem 0; border-top:1px solid var(--border); }
.pf-row:first-of-type { border-top:0; padding-top:.2rem; }
.pf-row p { margin:0 0 .55rem; font-weight:600; font-size:.98rem; }
.pf-row .pf-choices { grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); }
.pf-row .pf-choice { min-height:46px; font-size:.92rem; }
.pf-legend { display:flex; flex-wrap:wrap; gap:.35rem 1rem; margin:0 0 .8rem; padding:.7rem .9rem; border-radius:10px; background:var(--surf); font-size:.86rem; color:var(--ink-2); }
.pf-nav { display:flex; flex-wrap:wrap; gap:.75rem; justify-content:space-between; align-items:center; margin-top:1.5rem; }
.pf-nav .lx-btn { min-height:54px; padding:.8rem 1.6rem; font-size:1rem; }
@media (max-width:600px) { .pf-nav .lx-btn { width:100%; justify-content:center; } .pf-nav { flex-direction:column-reverse; } }
</style>
@endpush

@section('content')
<div class="pf">
    <header class="pf-top">
        <p class="pf-eyebrow">{{ $section->title }}</p>
        <h1>{{ $current['title'] }}</h1>
        <p>{{ $current['intro'] }}</p>
        <div class="pf-steps" aria-hidden="true">
            @foreach($sections as $i => $s)<span class="{{ $i <= $step ? 'on' : '' }}"></span>@endforeach
        </div>
        <span class="pf-count">Langkah {{ $step + 1 }} dari {{ $total }}</span>
    </header>

    @if($step === 0)
        <p class="pf-note">
            @if($employee)<b>{{ $employee->name }}</b>{{ $employee->company ? ', '.$employee->company : '' }}.<br>@endif
            Ini bukan ujian. Tidak ada jawaban benar atau salah. Jawablah sesuai keadaan Anda yang sebenarnya, dengan bahasa sederhana.
            Jawaban tersimpan setiap kali Anda menekan <b>Lanjut</b>.
        </p>
    @endif

    @if($errors->any())
        <div class="lx-alert" role="alert">Ada {{ $errors->count() }} jawaban yang perlu dilengkapi. Lihat tanda merah di bawah.</div>
    @endif

    <form method="POST" action="{{ route('assessment.profile.save', [$course->slug, $section]) }}">
        @csrf
        <input type="hidden" name="step" value="{{ $step }}">

        @foreach($current['questions'] as $q)
            @php
                $id = $q['id'];
                $no = (int) substr($id, 1);
                $bad = $errors->has($id) || $errors->has($id.'.*') || collect($errors->keys())->contains(fn ($k) => str_starts_with($k, $id.'.'));
                $optional = ! empty($q['optional']);
            @endphp
            @if(in_array($q['type'], ['short', 'long', 'select']))
                <div class="pf-q {{ $bad ? 'bad' : '' }}">
                    <label for="{{ $id }}"><span class="pf-num">{{ $no }}.</span>{{ $q['text'] }} @if($optional)<span class="pf-opt-tag">(tidak wajib)</span>@endif</label>
                    @isset($q['hint'])<p class="pf-hint">{{ $q['hint'] }}</p>@endisset
                    @if($q['type'] === 'select')
                        <select id="{{ $id }}" name="{{ $id }}" class="pf-input" @unless($optional) required @endunless>
                            <option value="">Pilih bagian…</option>
                            @foreach($q['options'] as $o)<option value="{{ $o }}" @selected($value($id) === $o)>{{ $o }}</option>@endforeach
                        </select>
                    @elseif($q['type'] === 'short')
                        <input type="text" id="{{ $id }}" name="{{ $id }}" value="{{ $value($id) }}" maxlength="500" class="pf-input" @unless($optional) required @endunless>
                    @else
                        <textarea id="{{ $id }}" name="{{ $id }}" maxlength="3000" class="pf-input" @unless($optional) required @endunless>{{ $value($id) }}</textarea>
                    @endif
                    @include('assessments._profiling-other')
                    @error($id)<p class="pf-err">{{ $message }}</p>@enderror
                </div>
            @else
                <fieldset class="pf-q {{ $bad ? 'bad' : '' }}">
                    <legend><span class="pf-num">{{ $no }}.</span>{{ $q['text'] }} @if($optional)<span class="pf-opt-tag">(tidak wajib)</span>@endif</legend>
                    @isset($q['hint'])<p class="pf-hint">{{ $q['hint'] }}</p>@endisset

                    @if($q['type'] === 'matrix')
                        @if(count($q['cols']) > 3)
                            <div class="pf-legend">@foreach($q['cols'] as $k => $label)<span><b>{{ $k }}</b> = {{ $label }}</span>@endforeach</div>
                        @endif
                        @foreach($q['rows'] as $r => $row)
                            @php $picked = (string) ($value($id)[$r] ?? ''); @endphp
                            <div class="pf-row" role="radiogroup" aria-labelledby="{{ $id }}-r{{ $r }}">
                                <p id="{{ $id }}-r{{ $r }}">{{ $row }}</p>
                                <div class="pf-choices">
                                    @foreach($q['cols'] as $k => $label)
                                        <label class="pf-choice">
                                            <input type="radio" name="{{ $id }}[{{ $r }}]" value="{{ $k }}" @checked($picked === (string) $k) @unless($optional) required @endunless>
                                            {{ count($q['cols']) > 3 ? $k.' · '.$label : $label }}
                                        </label>
                                    @endforeach
                                </div>
                                @error($id.'.'.$r)<p class="pf-err">Pilih salah satu untuk baris ini.</p>@enderror
                            </div>
                        @endforeach
                    @else
                        @php $picked = (array) $value($id); @endphp
                        <div class="pf-choices">
                            @foreach($q['options'] as $o)
                                <label class="pf-choice">
                                    @if($q['type'] === 'checks')
                                        <input type="checkbox" name="{{ $id }}[]" value="{{ $o }}" @checked(in_array($o, $picked, true))>
                                    @else
                                        <input type="radio" name="{{ $id }}" value="{{ $o }}" @checked(in_array($o, $picked, true)) @unless($optional) required @endunless>
                                    @endif
                                    {{ $o }}
                                </label>
                            @endforeach
                        </div>
                        @include('assessments._profiling-other')
                    @endif
                    @error($id)<p class="pf-err">{{ $message }}</p>@enderror
                </fieldset>
            @endif
        @endforeach

        <div class="pf-nav">
            @if($step > 0)
                <a href="{{ route('assessment.profile', [$course->slug, $section, 'langkah' => $step - 1]) }}" class="lx-btn ghost"><i class="fas fa-arrow-left" aria-hidden="true"></i> Kembali</a>
            @else
                <a href="{{ route('assessment.room', $course->slug) }}" class="lx-btn ghost">Ke jadwal</a>
            @endif
            <button type="submit" class="lx-btn">
                @if($last)<i class="fas fa-paper-plane" aria-hidden="true"></i> Kirim form @else Simpan &amp; lanjut <i class="fas fa-arrow-right" aria-hidden="true"></i>@endif
            </button>
        </div>
        @if($last)<p class="pf-count" style="margin-top:.75rem;">Setelah dikirim, jawaban tidak bisa diubah lagi.</p>@endif
    </form>
</div>
@endsection
