{{-- Homepage hero: one slide per RayAcademy program, edited in Admin > Slide Beranda (starting set: config/homepage.php).
     image is a built-in picture number (public/img/hero/hero-N.webp) or an uploaded one (storage/hero/...); each has a -m.webp for phones. --}}
@php
    $slides = collect(\App\Models\Setting::heroSlides())->reject(fn ($slide) => ! empty($slide['hidden']))->values()
        ->map(fn ($slide) => $slide + ['img' => \App\Models\Setting::heroImage($slide)]);
    $firstImage = $slides->first()['img'] ?? null;
@endphp
@push('styles')
{{-- The first slide is the largest thing on screen; fetch it before anything else, in the size the screen needs. --}}
@if($firstImage)
<link rel="preload" as="image" imagesrcset="{{ asset($firstImage.'-m.webp') }} 1000w, {{ asset($firstImage.'.webp') }} 1920w" imagesizes="100vw" fetchpriority="high">
@endif
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600&display=swap" rel="stylesheet">
<style>
.rh { position:relative; background:#071c3f; }
.rh .splide__track { overflow:hidden; }
.rh .splide__slide > .rh-slide { height:100%; }
.rh-slide { position:relative; display:flex; align-items:center; width:100%; aspect-ratio:16 / 9; max-height:calc(100vh - 64px); min-height:480px; overflow:hidden; background:linear-gradient(135deg,#061634 0%,#0b2f66 60%,#123f86 100%); }
/* Desktop content is zoomed to .8, which shrinks vh too; 125vh - 86px = one screen minus the unzoomed header. */
@media (min-width:1024px) { .rh-slide { max-height:calc(125vh - 86px); } }
.rh-slide.light { background:linear-gradient(135deg,#f6f9fd 0%,#e7eef8 100%); }
.rh-bg { position:absolute; inset:0; }
.rh-bg img { width:100%; height:100%; object-fit:cover; object-position:center; display:block; }
.rh .splide__spinner { display:none; }
/* Text laid over a blank panel inside a photo. The box is cropped exactly like the picture (cover, centred),
   so the panel text stays on the panel at any slide size. */
.rh-bg { container-type:size; }
.rh-photo-box { position:absolute; pointer-events:none; container-type:inline-size;
    width:max(100cqw, 177.78cqh); aspect-ratio:16 / 9;
    left:calc((100cqw - max(100cqw, 177.78cqh)) / 2); top:calc((100cqh - max(100cqw, 177.78cqh) * .5625) / 2); }
.rh-panel { position:absolute; display:flex; flex-direction:column; justify-content:center; align-items:flex-start; gap:.45cqw; color:#fff; font-family:'DM Sans',sans-serif; white-space:nowrap; }
.rh-panel b { font-size:.74cqw; font-weight:700; letter-spacing:.18em; text-transform:uppercase; color:#f5b544; }
.rh-panel span { font-size:.98cqw; font-weight:600; line-height:1.3; }
.rh-panel i { font-style:normal; color:#38c8f5; margin:0 .35em; }
/* Keeps the text side readable whatever is in the photo. */
.rh-shade { position:absolute; inset:0; pointer-events:none; }
.rh-slide.dark.left .rh-shade { background:linear-gradient(90deg,rgba(5,20,48,.86) 0%,rgba(5,20,48,.62) 38%,rgba(5,20,48,0) 62%); }
.rh-slide.dark.right .rh-shade { background:linear-gradient(270deg,rgba(5,20,48,.86) 0%,rgba(5,20,48,.62) 38%,rgba(5,20,48,0) 62%); }
.rh-slide.light.left .rh-shade { background:linear-gradient(90deg,rgba(246,249,253,.94) 0%,rgba(246,249,253,.75) 36%,rgba(246,249,253,0) 58%); }
.rh-inner { position:relative; z-index:2; width:100%; max-width:1560px; margin:0 auto; padding:3rem clamp(2rem,4vw,3.5rem) 5rem; display:flex; }
.rh-slide.right .rh-inner { justify-content:flex-end; }
.rh-text { max-width:840px; color:#fff; }
.rh-slide.light .rh-text { color:#14294f; }
.rh-bar { display:block; width:58px; height:6px; border-radius:999px; background:var(--bar); margin-bottom:1.25rem; }
.rh-label { font-family:'DM Sans',sans-serif; font-weight:600; font-size:clamp(.78rem,1.1vw,.95rem); letter-spacing:.2em; text-transform:none; margin:0 0 1rem; opacity:.95; }
.rh-slide.light .rh-label { color:#1d3461; }
.rh-title { font-family:'Cinzel',Georgia,serif; font-weight:600; font-size:clamp(1.8rem,3.2vw,3.4rem); line-height:1.08; letter-spacing:.01em; margin:0; }
.rh-title span { display:block; }
.rh-title span + span { color:var(--accent); }
.rh-slide.slant .rh-title span + span { font-style:italic; }
.rh-slide.light .rh-title { color:#0f2a5c; }
.rh-desc { font-family:'DM Sans',sans-serif; font-size:clamp(.98rem,1.3vw,1.18rem); line-height:1.5; margin:1.25rem 0 0; max-width:600px; opacity:.94; }
.rh-slide.light .rh-desc { color:#24375a; opacity:1; }

.rh-cta { display:inline-flex; align-items:center; gap:.7rem; margin-top:1.8rem; min-height:56px; padding:.85rem 2rem; border-radius:999px; font-family:'DM Sans',sans-serif; font-weight:700; font-size:clamp(1rem,1.25vw,1.15rem); text-decoration:none; transition:transform .2s, box-shadow .2s, filter .2s; }
.rh-cta:hover { transform:translateY(-2px); filter:brightness(1.05); }
.rh-cta:focus-visible { outline:3px solid #fff; outline-offset:3px; }
.rh-cta.white { background:linear-gradient(180deg,rgba(255,255,255,.85),rgba(223,233,251,.7)); color:#0f2a5c; box-shadow:0 8px 28px rgba(56,200,245,.35); }
.rh-cta.navy { background:rgba(15,42,92,.85); color:#fff; border-radius:12px; box-shadow:0 10px 26px rgba(15,42,92,.28); }
.rh-cta.rose { background:linear-gradient(180deg,rgba(248,211,199,.88),rgba(234,167,151,.8)); color:#0f2a5c; box-shadow:0 8px 26px rgba(234,167,151,.4); }
.rh-cta.orange { background:linear-gradient(180deg,rgba(251,146,60,.88),rgba(234,88,12,.82)); color:#fff; box-shadow:0 8px 26px rgba(234,88,12,.45); }
.rh-cta.green { background:linear-gradient(180deg,rgba(127,160,74,.88),rgba(79,110,42,.82)); color:#fff; box-shadow:0 8px 26px rgba(79,110,42,.45); }
.rh-cta.navy:focus-visible, .rh-slide.light .rh-cta:focus-visible { outline-color:#0f2a5c; }

/* "A smarter way to learn": floating cards over the photo and the four-step strip */
.rh-cards { position:absolute; inset:0; z-index:2; pointer-events:none; max-width:1280px; margin:0 auto; }
.rh-card { position:absolute; display:flex; align-items:center; gap:.6rem; padding:.7rem 1rem; border-radius:16px; background:rgba(255,255,255,.62); -webkit-backdrop-filter:blur(12px); backdrop-filter:blur(12px); border:1px solid rgba(255,255,255,.85); box-shadow:0 14px 36px rgba(15,42,92,.16); font-family:'DM Sans',sans-serif; font-weight:700; font-size:.95rem; color:#14294f; animation:rh-bob 6s ease-in-out infinite; }
.rh-card i { width:34px; height:34px; border-radius:10px; background:#fff3e6; color:#c98a4b; display:flex; align-items:center; justify-content:center; }
.rh-card:nth-child(1) { left:51%; top:22%; }
.rh-card:nth-child(2) { left:46%; top:46%; animation-delay:-3s; }
@keyframes rh-bob { 0%,100% { transform:translateY(0); } 50% { transform:translateY(-8px); } }
.rh-steps { display:grid; grid-template-columns:repeat(4,1fr); margin-top:1.6rem; max-width:460px; border-radius:18px; background:rgba(255,255,255,.62); -webkit-backdrop-filter:blur(10px); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,.9); box-shadow:0 10px 30px rgba(15,42,92,.08); }
.rh-steps div { display:flex; flex-direction:column; align-items:center; gap:.45rem; padding:.9rem .4rem; font-family:'DM Sans',sans-serif; font-size:.78rem; font-weight:700; letter-spacing:.04em; color:#14294f; }
.rh-steps div + div { border-left:1px solid rgba(20,41,79,.12); }
.rh-steps i { font-size:1.35rem; color:#c98a4b; }

/* "From knowledge to expertise": learning journey card */
.rh-journey { margin-top:1.6rem; max-width:520px; padding:1rem 1.2rem; border-radius:18px; background:rgba(255,255,255,.7); -webkit-backdrop-filter:blur(10px); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,.95); box-shadow:0 12px 30px rgba(15,42,92,.1); }
.rh-journey small { display:block; font-family:'DM Sans',sans-serif; font-weight:700; font-size:.8rem; letter-spacing:.18em; color:#c98a4b; margin-bottom:.7rem; }
.rh-journey ol { list-style:none; margin:0; padding:0; display:flex; align-items:center; flex-wrap:wrap; gap:.4rem; }
.rh-journey li { display:flex; align-items:center; gap:.4rem; font-family:'DM Sans',sans-serif; font-weight:700; font-size:.9rem; color:#14294f; }
.rh-journey li b { width:24px; height:24px; border-radius:50%; background:#0f2a5c; color:#fff; font-size:.8rem; display:flex; align-items:center; justify-content:center; }
.rh-journey li + li::before { content:'\2192'; color:#4a86b8; font-weight:700; margin-right:.15rem; }

/* Slider controls */
.rh .splide__pagination { bottom:1.4rem; gap:.4rem; z-index:3; }
.rh .splide__pagination__page { width:10px; height:10px; margin:0; background:rgba(255,255,255,.6); box-shadow:0 0 0 1px rgba(15,42,92,.35); opacity:1; transition:width .25s, background .25s; }
.rh .splide__pagination__page.is-active { width:30px; border-radius:999px; background:#fff; transform:none; }
.rh .splide__arrow { width:40px; height:40px; background:rgba(255,255,255,.18); -webkit-backdrop-filter:blur(8px); backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,.35); opacity:1; z-index:3; }
.rh .splide__arrow svg { fill:#fff; width:1.1em; height:1.1em; }
.rh .splide__arrow:hover:not(:disabled) { background:rgba(255,255,255,.32); }
/* Arrows sit beside the dots at the bottom, so they never cover the text. */
.rh .splide__arrow { top:auto; bottom:calc(1.4rem - 15px); transform:none; }
.rh .splide__arrow--prev { left:auto; right:calc(50% + 82px); } .rh .splide__arrow--next { left:calc(50% + 82px); right:auto; }
.rh .splide__arrow:focus-visible, .rh .splide__pagination__page:focus-visible { outline:3px solid #38c8f5; outline-offset:2px; }

@media (prefers-reduced-motion: reduce) { .rh-card { animation:none; } .rh-cta { transition:none; } }

/* Phones and small tablets: the desktop slide shrunk to the screen width, text still on the photo (management
   request, small text accepted). --u is one pixel of the desktop slide as seen on a 1265px screen, so each size
   below is the desktop size times --u. */
@media (max-width: 899px) {
    .rh-slide { --u:calc(100vw / 1265); min-height:0; max-height:none; }
    .rh-inner { padding:calc(38 * var(--u)) calc(45 * var(--u)) calc(64 * var(--u)); }
    .rh-text { max-width:calc(672 * var(--u)); }
    .rh-bar { width:calc(46 * var(--u)); height:calc(5 * var(--u)); margin-bottom:calc(16 * var(--u)); }
    .rh-label { font-size:calc(12 * var(--u)); margin-bottom:calc(13 * var(--u)); }
    .rh-title { font-size:calc(40 * var(--u)); }
    .rh-desc { font-size:calc(15 * var(--u)); margin-top:calc(16 * var(--u)); max-width:calc(480 * var(--u)); }
    .rh-cta { margin-top:calc(23 * var(--u)); min-height:calc(45 * var(--u)); padding:calc(11 * var(--u)) calc(26 * var(--u)); gap:calc(9 * var(--u)); font-size:calc(15 * var(--u)); }
    .rh-cta.navy { border-radius:calc(10 * var(--u)); }
    /* The button looks tiny here; a wider invisible edge keeps it easy to tap. */
    .rh-cta { position:relative; }
    .rh-cta::after { content:''; position:absolute; inset:-12px -8px; }
    .rh-steps { margin-top:calc(20 * var(--u)); max-width:calc(368 * var(--u)); border-radius:calc(14 * var(--u)); }
    .rh-steps div { padding:calc(12 * var(--u)) calc(5 * var(--u)); gap:calc(6 * var(--u)); font-size:calc(10 * var(--u)); }
    .rh-steps i { font-size:calc(17 * var(--u)); }
    .rh-journey { margin-top:calc(20 * var(--u)); max-width:calc(460 * var(--u)); padding:calc(13 * var(--u)) calc(15 * var(--u)); border-radius:calc(14 * var(--u)); }
    .rh-journey small { font-size:calc(10 * var(--u)); margin-bottom:calc(9 * var(--u)); }
    .rh-journey ol, .rh-journey li { gap:calc(5 * var(--u)); }
    .rh-journey li { font-size:calc(11.5 * var(--u)); }
    .rh-journey li b { width:calc(19 * var(--u)); height:calc(19 * var(--u)); font-size:calc(10 * var(--u)); }
    .rh-card { padding:calc(9 * var(--u)) calc(13 * var(--u)); gap:calc(8 * var(--u)); border-radius:calc(13 * var(--u)); font-size:calc(12 * var(--u)); box-shadow:0 4px 12px rgba(15,42,92,.16); }
    .rh-card i { width:calc(27 * var(--u)); height:calc(27 * var(--u)); border-radius:calc(8 * var(--u)); }
    /* Blur is costly on phones and barely visible at this size. */
    .rh-card, .rh-steps, .rh-journey { -webkit-backdrop-filter:none; backdrop-filter:none; background:rgba(255,255,255,.82); }
    .rh .splide__arrow { display:none; }
    .rh .splide__pagination { bottom:.4rem; }
    .rh .splide__pagination__page { width:7px; height:7px; }
    .rh .splide__pagination__page.is-active { width:20px; }
}
</style>
@endpush

<section class="rh splide" id="hero-slider" aria-label="Program RayAcademy">
    <div class="splide__track">
        <ul class="splide__list">
            @foreach($slides as $i => $slide)
                @php
                    $img = $slide['img'];
                    $classes = implode(' ', [$slide['theme'], $slide['align'], $slide['italic'] ? 'slant' : '']);
                @endphp
                <li class="splide__slide">
                    <div class="rh-slide {{ $classes }}" style="--accent:{{ $slide['accent'] }};--bar:{{ $slide['bar'] }};">
                        @if($img)
                            {{-- hero-N-m.webp (1000px) for phones, hero-N.webp (1920px) for wide screens; the browser picks.
                                 Only the first slide loads up front; the slider fetches the others just before they show. --}}
                            @php $srcset = asset($img.'-m.webp').' 1000w, '.asset($img.'.webp').' 1920w'; @endphp
                            <div class="rh-bg">
                                @if($i === 0)
                                    <img src="{{ asset($img.'-m.webp') }}" srcset="{{ $srcset }}" sizes="100vw" alt="" width="1920" height="1080" fetchpriority="high">
                                @else
                                    <img data-splide-lazy="{{ asset($img.'-m.webp') }}" data-splide-lazy-srcset="{{ $srcset }}" sizes="100vw" alt="" width="1920" height="1080">
                                @endif
                                @if(! empty($slide['panel']))
                                    @php [$px, $py, $pw, $ph] = $slide['panel']['box']; @endphp
                                    <div class="rh-photo-box" aria-hidden="true">
                                        <div class="rh-panel" style="left:{{ $px }}%;top:{{ $py }}%;width:{{ $pw }}%;height:{{ $ph }}%;">
                                            <b>{{ $slide['panel']['title'] }}</b>
                                            <span>{!! collect($slide['panel']['items'])->map(fn ($item) => e($item))->implode('<i>·</i>') !!}</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="rh-shade"></div>
                        @endif

                        @if(! empty($slide['cards']))
                            <div class="rh-cards" aria-hidden="true">
                                @foreach($slide['cards'] as $card)
                                    <div class="rh-card"><i class="fas {{ $card['icon'] }}"></i>{{ $card['label'] }}</div>
                                @endforeach
                            </div>
                        @endif

                        <div class="rh-inner">
                            <div class="rh-text">
                                <span class="rh-bar" aria-hidden="true"></span>
                                <p class="rh-label">{{ $slide['label'] }}</p>
                                <{{ $i === 0 ? 'h1' : 'h2' }} class="rh-title">
                                    @foreach($slide['lines'] as $line)<span>{{ $line }}</span>@endforeach
                                </{{ $i === 0 ? 'h1' : 'h2' }}>
                                <p class="rh-desc">{{ $slide['text'] }}</p>
                                <a href="{{ str_starts_with($slide['href'], '#') ? $slide['href'] : url($slide['href']) }}" class="rh-cta {{ $slide['button'] }}">
                                    {{ $slide['cta'] }}@if(! empty($slide['arrow']))<i class="fas fa-arrow-right" aria-hidden="true"></i>@endif
                                </a>

                                @if(! empty($slide['steps']))
                                    <div class="rh-steps">
                                        @foreach($slide['steps'] as $step)
                                            <div><i class="fas {{ $step['icon'] }}" aria-hidden="true"></i>{{ $step['label'] }}</div>
                                        @endforeach
                                    </div>
                                @endif

                                @if(! empty($slide['journey']))
                                    <div class="rh-journey">
                                        <small>YOUR LEARNING JOURNEY</small>
                                        <ol>
                                            @foreach($slide['journey'] as $level)<li><b>{{ $loop->iteration }}</b>{{ $level }}</li>@endforeach
                                        </ol>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
