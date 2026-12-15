{{-- Shared by the profile pages, in both the learner and the site layout. --}}
<style>
.pf { max-width:820px; margin:0 auto; padding:0 0 3rem; }
.ln-content .pf { padding-top:0; }
body:not(:has(.ln)) .pf { padding:2.5rem 1.25rem 4rem; }
.pf-back { display:inline-flex; align-items:center; gap:.45rem; min-height:44px; margin-bottom:.5rem; font-size:.88rem; font-weight:600; color:var(--muted); text-decoration:none; }
.pf-back:hover { color:var(--blue); }
.pf-title { font-size:clamp(1.3rem,2.4vw,1.6rem); font-weight:700; letter-spacing:-.02em; margin:0; color:var(--ink); }
.pf-lead { color:#4b5b73; font-size:.92rem; margin:.3rem 0 1.5rem; }
.pf-card { background:#fff; border:1px solid var(--border); border-radius:16px; margin-bottom:1.25rem; }
.pf-card-h { padding:1rem 1.25rem; border-bottom:1px solid var(--border); }
.pf-card-h h2 { font-size:1rem; font-weight:700; margin:0; color:var(--ink); }
.pf-card-h p { font-size:.82rem; color:var(--muted); margin:.2rem 0 0; }
.pf-body { padding:1.25rem; display:grid; gap:1.1rem; }
.pf-two { display:grid; grid-template-columns:1fr 1fr; gap:1.1rem; }
.pf-foot { display:flex; justify-content:flex-end; gap:.6rem; flex-wrap:wrap; }
.pf-field label, .pf-label { display:block; font-size:.86rem; font-weight:600; color:var(--ink-2); margin-bottom:.4rem; }
.pf-field label small, .pf-label small { font-weight:400; color:var(--muted); }
.pf-input, .pf-field .form-input { width:100%; min-height:46px; padding:.65rem .9rem; font:inherit; font-size:.92rem; color:var(--ink); background:#fff; border:1px solid #d6dfea; border-radius:12px; outline:none; transition:border-color .15s, box-shadow .15s; }
.pf-input:focus, .pf-field .form-input:focus { border-color:var(--blue); box-shadow:0 0 0 3px rgba(20,116,188,.14); }
.pf-input.error, .pf-field .form-input.error { border-color:#f87171; }
.pf-hint { font-size:.78rem; color:var(--muted); margin:.35rem 0 0; }
.pf-err { font-size:.8rem; color:#dc2626; margin:.35rem 0 0; }
.pf-btn { display:inline-flex; align-items:center; justify-content:center; gap:.5rem; white-space:nowrap; min-height:44px; padding:.6rem 1.2rem; border-radius:12px; border:1px solid transparent; background:var(--blue); color:#fff; font:inherit; font-weight:700; font-size:.88rem; text-decoration:none; cursor:pointer; }
.pf-btn:hover { background:var(--blue-d); color:#fff; }
.pf-btn.ghost { background:#fff; color:var(--ink); border-color:var(--border); }
.pf-btn.ghost:hover { background:var(--surf); }
.pf-btn:focus-visible, .pf-input:focus-visible { outline:2px solid var(--blue); outline-offset:2px; }
.pf-alert { padding:.85rem 1.1rem; border-radius:12px; font-size:.88rem; margin-bottom:1.25rem; }
.pf-alert.ok { background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; font-weight:600; }
.pf-alert.bad { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; }
.pf-ava { width:72px; height:72px; flex-shrink:0; border-radius:50%; overflow:hidden; display:flex; align-items:center; justify-content:center; background:var(--blue); color:#fff; font-family:'Sora',sans-serif; font-weight:700; font-size:1.4rem; }
.pf-ava img { width:100%; height:100%; object-fit:cover; }
@media (max-width:640px) { .pf-two { grid-template-columns:1fr; } .pf-foot .pf-btn { flex:1; } }
</style>
