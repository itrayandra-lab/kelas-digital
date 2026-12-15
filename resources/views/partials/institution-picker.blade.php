{{--
    Name of the learner's campus, school or workplace. Needs a parent x-data with `type` (the origin select).
    The learner picks the form first (Universitas, PT, SMA...), then types or picks the rest; the full name is sent as `institution`.
    Params: $id, $value, $inputClass, $labelClass
--}}
@once
<style>
    .ip { position: relative; }
    .ip-row { display: grid; grid-template-columns: minmax(7.5rem, 38%) 1fr; gap: .5rem; }
    .ip-row > * { min-width: 0; width: 100%; }
    .ip-list { position: absolute; z-index: 30; left: 0; right: 0; top: calc(100% + 4px); max-height: 15rem; overflow-y: auto;
        margin: 0; padding: .25rem; list-style: none; background: #fff; border: 1px solid #e5e7eb; border-radius: .6rem;
        box-shadow: 0 10px 25px -5px rgba(0,0,0,.15); text-align: left; }
    .ip-list li { padding: .6rem .75rem; border-radius: .4rem; font-size: .92rem; color: #1f2937; cursor: pointer; line-height: 1.35; }
    .ip-list li.is-active, .ip-list li:hover { background: #eef2ff; }
    .ip-list .ip-new { color: #4338ca; font-weight: 600; }
    .ip-list .ip-note { color: #6b7280; font-size: .82rem; cursor: default; background: none; }
    .ip-hint { margin: .35rem 0 0; font-size: .8rem; color: #6b7280; }
    @media (max-width: 420px) { .ip-row { grid-template-columns: 1fr; } }
</style>
@endonce
<div class="ip" x-data="{
        names: @js(\App\Models\Institution::suggestions()), map: @js(\App\Models\Institution::FOR_ORIGIN), forms: @js(\App\Models\Institution::FORMS),
        form: '', rest: '', open: false, active: -1,
        init() { this.split(@js($value ?? '')); this.$watch('type', () => { if (!this.kindForms.includes(this.form)) { this.form = ''; this.rest = ''; } }); },
        get kind() { return this.map[type]; },
        get kindForms() { return this.forms[this.kind] || []; },
        starts(name, f) { return (name + ' ').toLowerCase().startsWith(f.toLowerCase() + ' '); },
        split(name) {
            name = (name || '').trim();
            const f = [...this.kindForms].sort((a, b) => b.length - a.length).find(f => this.starts(name, f));
            this.form = f || (name ? 'Lainnya' : this.form);
            this.rest = f ? name.slice(f.length).trim() : name;
        },
        get prefix() { return this.form && this.form !== 'Lainnya' ? this.form : ''; },
        get full() {
            let r = this.rest.trim();
            if (this.prefix && this.starts(r, this.prefix)) r = r.slice(this.prefix.length).trim();
            r = r.replace(/\s+/g, ' ');
            {{-- Same tidying as Institution::tidy, so the preview matches what is saved. --}}
            if (r === r.toLowerCase() || r === r.toUpperCase()) {
                const caps = r === r.toUpperCase();
                r = r.split(' ').map(w => caps && w.length <= 3 ? w : w.charAt(0).toUpperCase() + w.slice(1).toLowerCase()).join(' ');
            }
            return r ? (this.prefix ? this.prefix + ' ' + r : r) : '';
        },
        get list() {
            const s = this.rest.trim().toLowerCase();
            return (this.names[this.kind] || [])
                .filter(n => this.form === 'Lainnya' ? !this.kindForms.some(f => this.starts(n, f)) : (!this.prefix || this.starts(n, this.prefix)))
                .filter(n => !s || n.toLowerCase().includes(s)).slice(0, 60);
        },
        get exact() { return (this.names[this.kind] || []).some(n => n.toLowerCase() === this.full.toLowerCase()); },
        pick(name) { this.split(name); this.open = false; this.active = -1; },
        move(step) { this.open = true; const n = this.list.length; if (n) this.active = (this.active + step + n) % n; },
    }" x-show="kind" @click.outside="open = false" @keydown.escape="open = false">
    <label for="{{ $id }}" class="{{ $labelClass }}"
        x-text="{ kampus: 'Nama kampus', sekolah: 'Nama sekolah', perusahaan: 'Nama perusahaan atau tempat kerja' }[kind]">Nama kampus, sekolah, atau tempat kerja</label>
    <input type="hidden" name="institution" :value="full">
    <div class="ip-row">
        <select id="{{ $id }}-form" x-model="form" class="{{ $inputClass }}" :required="!!kind" aria-label="Bentuk">
            <option value="" disabled>Bentuk…</option>
            <template x-for="f in kindForms" :key="f"><option :value="f" x-text="f"></option></template>
            <option value="Lainnya">Lainnya</option>
        </select>
        <input type="text" id="{{ $id }}" x-model="rest" maxlength="140" autocomplete="off" spellcheck="false"
            class="{{ $inputClass }}" :required="!!kind" :disabled="!form"
            :placeholder="!form ? 'Pilih bentuk dulu' : ({ kampus: 'mis. Padjadjaran', sekolah: 'mis. Negeri 1 Bandung', perusahaan: 'mis. Sinar Jaya Abadi' }[kind] + (form === 'Lainnya' ? ' (nama lengkap)' : ''))"
            role="combobox" aria-autocomplete="list" aria-controls="{{ $id }}-list" :aria-expanded="open"
            :aria-activedescendant="active >= 0 ? '{{ $id }}-opt-' + active : null"
            @focus="open = true" @input="open = true; active = -1"
            @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
            @keydown.enter="if (open && active >= 0) { $event.preventDefault(); pick(list[active]) }"
            @keydown.tab="open = false">
    </div>
    <ul id="{{ $id }}-list" class="ip-list" role="listbox" x-show="open && form" x-cloak>
        <template x-for="(name, i) in list" :key="name">
            <li :id="'{{ $id }}-opt-' + i" role="option" :aria-selected="i === active" :class="{ 'is-active': i === active }"
                @mousedown.prevent="pick(name)" x-text="name"></li>
        </template>
        <li class="ip-new" x-show="full && !exact" @mousedown.prevent="open = false">
            + Pakai nama baru: "<span x-text="full"></span>"
        </li>
        <li class="ip-note" x-show="!rest.trim() && !list.length">Belum ada di daftar. Ketik namanya.</li>
    </ul>
    <p class="ip-hint" x-show="full" x-cloak>Tersimpan sebagai: <strong x-text="full"></strong></p>
</div>
