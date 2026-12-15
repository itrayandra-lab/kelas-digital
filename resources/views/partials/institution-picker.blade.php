{{--
    Name of the learner's campus, school or workplace. Needs a parent x-data with `type` (the origin select).
    Shows the known names for that origin as soon as the box is focused, filters while typing, and accepts a new name.
    Params: $id, $value, $inputClass, $labelClass
--}}
@once
<style>
    .ip { position: relative; }
    .ip-list { position: absolute; z-index: 30; left: 0; right: 0; top: calc(100% + 4px); max-height: 15rem; overflow-y: auto;
        margin: 0; padding: .25rem; list-style: none; background: #fff; border: 1px solid #e5e7eb; border-radius: .6rem;
        box-shadow: 0 10px 25px -5px rgba(0,0,0,.15); text-align: left; }
    .ip-list li { padding: .6rem .75rem; border-radius: .4rem; font-size: .92rem; color: #1f2937; cursor: pointer; line-height: 1.35; }
    .ip-list li.is-active, .ip-list li:hover { background: #eef2ff; }
    .ip-list .ip-new { color: #4338ca; font-weight: 600; }
    .ip-list .ip-note { color: #6b7280; font-size: .82rem; cursor: default; background: none; }
</style>
@endonce
<div class="ip" x-data="{
        q: @js($value ?? ''), open: false, active: -1,
        all: @js(\App\Models\Institution::suggestions()), map: @js(\App\Models\Institution::FOR_ORIGIN),
        get list() {
            const names = this.all[this.map[type]] || [], s = this.q.trim().toLowerCase();
            return (s ? names.filter(n => n.toLowerCase().includes(s)) : names).slice(0, 60);
        },
        get exact() { const s = this.q.trim().toLowerCase(); return (this.all[this.map[type]] || []).some(n => n.toLowerCase() === s); },
        pick(name) { this.q = name; this.open = false; this.active = -1; },
        move(step) { this.open = true; const n = this.list.length; if (n) this.active = (this.active + step + n) % n; },
    }" x-show="map[type]" @click.outside="open = false" @keydown.escape="open = false">
    <label for="{{ $id }}" class="{{ $labelClass }}"
        x-text="{ kampus: 'Nama kampus', sekolah: 'Nama sekolah', perusahaan: 'Nama perusahaan atau tempat kerja' }[map[type]]">Nama kampus, sekolah, atau tempat kerja</label>
    <input type="text" id="{{ $id }}" name="institution" x-model="q" maxlength="150" autocomplete="off" spellcheck="false"
        class="{{ $inputClass }}" :required="!!map[type]"
        :placeholder="{ kampus: 'Ketik atau pilih, mis. Universitas Padjadjaran', sekolah: 'Ketik atau pilih, mis. SMA Negeri 1 Bandung', perusahaan: 'Ketik atau pilih, mis. PT Sinar Jaya atau CV Maju' }[map[type]]"
        role="combobox" aria-autocomplete="list" aria-controls="{{ $id }}-list" :aria-expanded="open"
        :aria-activedescendant="active >= 0 ? '{{ $id }}-opt-' + active : null"
        @focus="open = true" @input="open = true; active = -1"
        @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
        @keydown.enter="if (open && active >= 0) { $event.preventDefault(); pick(list[active]) }"
        @keydown.tab="open = false">
    <ul id="{{ $id }}-list" class="ip-list" role="listbox" x-show="open" x-cloak>
        <template x-for="(name, i) in list" :key="name">
            <li :id="'{{ $id }}-opt-' + i" role="option" :aria-selected="i === active" :class="{ 'is-active': i === active }"
                @mousedown.prevent="pick(name)" x-text="name"></li>
        </template>
        <li class="ip-new" x-show="q.trim() && !exact" @mousedown.prevent="open = false">
            + Pakai nama baru: "<span x-text="q.trim()"></span>"
        </li>
        <li class="ip-note" x-show="!q.trim() && !list.length">Belum ada nama di daftar. Ketik nama lengkapnya.</li>
    </ul>
</div>
