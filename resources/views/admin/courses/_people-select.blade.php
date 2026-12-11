{{-- Pakar and mentor of a class. An admin picks a pakar of the chosen school, then one of that pakar's mentors.
     A pakar is the pakar and picks one of their own mentors; a mentor is the mentor and their pakar the pakar.
     Expects $course (or null), $experts and $mentors (from formOptions) and $startSchool. --}}
@php
    $user = auth()->user();
    $select = 'w-full block px-4 py-3 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition disabled:bg-gray-50 disabled:text-gray-400';
    $fixed = 'px-4 py-3 border border-dashed border-gray-300 rounded-lg text-base text-gray-700 bg-gray-50';
    $label = 'block text-sm font-semibold text-gray-800 mb-2';
    $mentorId = (int) old('mentor_id', $course?->mentor_id) ?: '';
    $pakarName = $course
        ? ($course->expert?->name ?? $course->instructor)
        : ($user->isMentor() ? ($user->supervisor?->expertProfile?->name ?? $user->supervisor?->name) : ($user->expertProfile?->name ?? $user->name));
@endphp

@if ($user->managesAllCourses())
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4"
        x-data="{ experts: @js($experts), mentors: @js($mentors), school: @js($startSchool ?? ''),
                  expert: @js((int) old('expert_id', $course?->expert_id) ?: ''), mentor: @js($mentorId),
                  get pakars() { return this.experts.filter(e => ! e.schools.length || e.schools.includes(+this.school)) },
                  get team() { const e = this.experts.find(e => e.id == this.expert); return e && e.user_id ? this.mentors.filter(m => m.supervisor_id == e.user_id) : [] } }"
        @school-picked.window="school = $event.detail; if (! pakars.some(e => e.id == expert)) { expert = ''; mentor = '' }">
        <div>
            <label for="expert_id" class="{{ $label }}">Pakar <span class="text-red-600">*</span></label>
            {{-- Options built by Alpine: hiding <option>s with CSS does not work in Safari on iPhone. --}}
            <select name="expert_id" id="expert_id" x-model.number="expert" @change="mentor = ''" required :disabled="! school" class="{{ $select }}">
                <option value="" x-text="school ? 'Pilih pakar…' : 'Pilih sekolah dulu'"></option>
                <template x-for="e in pakars" :key="e.id">
                    <option :value="e.id" :selected="e.id == expert" x-text="e.name"></option>
                </template>
            </select>
        </div>
        <div>
            <label for="mentor_id" class="{{ $label }}">Mentor <span class="font-normal text-gray-500">(boleh kosong)</span></label>
            <select name="mentor_id" id="mentor_id" x-model.number="mentor" :disabled="! team.length" class="{{ $select }}">
                <option value="" x-text="! expert ? 'Pilih pakar dulu' : (team.length ? 'Tanpa mentor' : 'Pakar ini belum punya mentor')"></option>
                <template x-for="m in team" :key="m.id">
                    <option :value="m.id" :selected="m.id == mentor" x-text="m.name"></option>
                </template>
            </select>
        </div>
        <p class="sm:col-span-2 -mt-2 text-xs text-gray-500">
            Pakar tampil sebagai pengajar di halaman kelas. Mentor membantu pakar: bisa mengubah kelas ini dan melihat pesertanya.
            Pakar atau mentor belum ada? <a href="{{ route('admin.users.create', ['role' => 'pakar']) }}" target="_blank" class="text-primary-600 hover:underline">Tambah lewat menu Pakar atau Mentor</a>, lalu muat ulang halaman ini.
        </p>
    </div>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <span class="{{ $label }}">Pakar</span>
            <p class="{{ $fixed }}">{{ $pakarName ?: '-' }}</p>
        </div>
        <div>
            @if ($user->isPakar())
                <label for="mentor_id" class="{{ $label }}">Mentor <span class="font-normal text-gray-500">(boleh kosong)</span></label>
                @php $team = $mentors->when($course?->mentor && ! $mentors->contains('id', $course->mentor_id), fn ($m) => $m->push($course->mentor)); @endphp
                <select name="mentor_id" id="mentor_id" class="{{ $select }}" @disabled($team->isEmpty())>
                    <option value="">{{ $team->isEmpty() ? 'Kamu belum punya mentor' : 'Tanpa mentor' }}</option>
                    @foreach ($team as $m)
                        <option value="{{ $m->id }}" @selected($mentorId === $m->id)>{{ $m->name }}</option>
                    @endforeach
                </select>
            @else
                <span class="{{ $label }}">Mentor</span>
                <p class="{{ $fixed }}">{{ $course?->mentor?->name ?? ($course ? '-' : $user->name) }}</p>
            @endif
        </div>
        <p class="sm:col-span-2 -mt-2 text-xs text-gray-500">
            @if ($user->isPakar())
                Kelas ini atas namamu sebagai pakar. Pilih mentormu kalau ada yang membantu.
            @else
                Diisi otomatis: kamu mentornya, dan pakarmu tampil sebagai pengajar.
            @endif
        </p>
    </div>
@endif
@error('expert_id')<p class="md:col-span-2 -mt-4 text-sm text-red-600">{{ $message }}</p>@enderror
@error('mentor_id')<p class="md:col-span-2 -mt-4 text-sm text-red-600">{{ $message }}</p>@enderror
