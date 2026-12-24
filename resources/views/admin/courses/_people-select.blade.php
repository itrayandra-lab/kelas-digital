{{-- Pakar and mentor of a class. An admin picks a pakar of the chosen school, then any mentor. A pakar is the pakar
     and picks any mentor. A mentor making a class is its mentor and picks its pakar.
     Expects $course (or null), $experts and $mentors (from formOptions) and $startSchool. --}}
@php
    $user = auth()->user();
    $select = 'w-full block px-4 py-3 text-base border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition disabled:bg-gray-50 disabled:text-gray-400';
    $fixed = 'px-4 py-3 border border-dashed border-gray-300 rounded-lg text-base text-gray-700 bg-gray-50';
    $label = 'block text-sm font-semibold text-gray-800 mb-2';
    $mentorId = (int) old('mentor_id', $course?->mentor_id) ?: '';
    $pakarName = $course
        ? ($course->expert?->name ?? $course->instructor)
        : ($user->expertProfile?->name ?? $user->name);
@endphp

@if ($user->managesAllCourses() || ($user->isMentor() && ! $user->isPakar() && ! $course))
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4"
        x-data="{ experts: @js($experts), mentors: @js($mentors), school: @js($startSchool ?? ''),
                  expert: @js((int) old('expert_id', $course?->expert_id) ?: ''), mentor: @js($mentorId),
                  get pakars() { return this.experts.filter(e => ! e.schools.length || e.schools.includes(+this.school)) } }"
        @school-picked.window="school = $event.detail; if (! pakars.some(e => e.id == expert)) expert = ''">
        <div>
            <label for="expert_id" class="{{ $label }}">Pakar <span class="text-red-600">*</span></label>
            {{-- Options built by Alpine: hiding <option>s with CSS does not work in Safari on iPhone. --}}
            <select name="expert_id" id="expert_id" x-model.number="expert" required :disabled="! school" class="{{ $select }}">
                <option value="" x-text="school ? 'Pilih pakar…' : 'Pilih sekolah dulu'"></option>
                <template x-for="e in pakars" :key="e.id">
                    <option :value="e.id" :selected="e.id == expert" x-text="e.name"></option>
                </template>
            </select>
        </div>
        <div>
            @if ($user->managesAllCourses())
                <label for="mentor_id" class="{{ $label }}">Mentor <span class="font-normal text-gray-500">(boleh kosong)</span></label>
                <select name="mentor_id" id="mentor_id" x-model.number="mentor" class="{{ $select }}">
                    <option value="">Tanpa mentor</option>
                    @foreach ($mentors as $m)
                        <option value="{{ $m->id }}" @selected($mentorId === $m->id)>{{ $m->name }}</option>
                    @endforeach
                </select>
            @else
                <span class="{{ $label }}">Mentor</span>
                <p class="{{ $fixed }}">{{ $user->name }}</p>
            @endif
        </div>
        <p class="sm:col-span-2 -mt-2 text-xs text-gray-500">
            Pakar tampil sebagai pengajar di halaman kelas. Mentor membantu pakar: bisa mengubah kelas ini dan melihat pesertanya.
            @if ($user->managesAllCourses())
                Pakar atau mentor belum ada? <a href="{{ route('admin.users.create', ['role' => 'pakar']) }}" target="_blank" class="text-primary-600 hover:underline">Tambah lewat menu Pakar atau Mentor</a>, lalu muat ulang halaman ini.
            @endif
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
                <select name="mentor_id" id="mentor_id" class="{{ $select }}">
                    <option value="">Tanpa mentor</option>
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
                Kelas ini atas namamu sebagai pakar. Pilih mentor kalau ada yang membantu.
            @else
                Pakar kelas ini dipilih saat kelas dibuat. Minta admin kalau perlu diganti.
            @endif
        </p>
    </div>
@endif
@error('expert_id')<p class="md:col-span-2 -mt-4 text-sm text-red-600">{{ $message }}</p>@enderror
@error('mentor_id')<p class="md:col-span-2 -mt-4 text-sm text-red-600">{{ $message }}</p>@enderror
