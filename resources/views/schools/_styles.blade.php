{{-- Section layout shared by the school and experts pages. --}}
@push('styles')
<style>
.sc-sec{padding:clamp(2.5rem,5vw,4rem) 0;}
.sc-sec.alt{background:#f6f9fe;}
.sc-wrap{max-width:1280px;margin:0 auto;padding:0 1.5rem;}
@media (max-width:640px){ .sc-wrap{padding:0 1.25rem;} }
.sc-head{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1.25rem;}
.sc-eyebrow{font-size:.78rem;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:#1f6fd1;margin:0 0 .35rem;}
.sc-title{font-family:'Cinzel',Georgia,serif;font-weight:600;text-transform:uppercase;font-size:clamp(1.45rem,2.6vw,2.1rem);line-height:1.15;color:#0b1f4d;margin:0;}
.sc-title span{color:#1f6fd1;}
.sc-title.keep-case{text-transform:none;}
.sc-link{font-size:.9rem;font-weight:700;color:#0b2a63;text-decoration:none;white-space:nowrap;}
.sc-link:hover{color:#1f6fd1;}
.sc-progs{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1.25rem;}
.sc-prog{display:flex;flex-direction:column;gap:.6rem;padding:1.4rem;background:#fff;border:1px solid #dbe6f5;border-radius:20px;color:inherit;text-decoration:none;
    transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease;}
a.sc-prog:hover{transform:translateY(-3px);box-shadow:0 14px 30px rgba(31,77,140,.12);border-color:#b9d0ef;}
a.sc-prog:focus-visible{outline:3px solid #1f6fd1;outline-offset:3px;}
.sc-prog > i{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;background:#e6effb;color:#1f6fd1;}
.sc-prog h3{font-family:'Sora',sans-serif;font-size:1.08rem;font-weight:700;line-height:1.3;color:#0b1f4d;margin:0;}
.sc-prog p{font-size:.92rem;line-height:1.5;color:#33415c;margin:0;flex:1;}
.sc-prog-meta{display:flex;align-items:center;gap:.4rem;margin-top:auto;font-size:.88rem;font-weight:700;color:#1f6fd1;}
.sc-prog.is-soon{background:#f8fafd;border-style:dashed;}
.sc-prog.is-soon .sc-prog-meta{color:#5b6b8a;}
@media (prefers-reduced-motion:reduce){ .sc-prog{transition:none;} a.sc-prog:hover{transform:none;} }
.sc-empty{display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap;padding:1.5rem;background:#fff;border:1px dashed #c9d9f0;border-radius:20px;}
.sc-empty i{font-size:1.6rem;color:#1f6fd1;}
.sc-empty div{flex:1;min-width:220px;}
.sc-empty h3{font-family:'Sora',sans-serif;font-size:1.05rem;font-weight:700;color:#0b1f4d;margin:0 0 .3rem;}
.sc-empty p{font-size:.92rem;line-height:1.5;color:#33415c;margin:0;}
.sc-actions{display:flex;flex-wrap:wrap;gap:.75rem;}
.sc-families{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1.25rem;}
@media (max-width:900px){ .sc-families{grid-template-columns:1fr;} }
</style>
@endpush
