{{-- Pakar & Mentor tab: one block per school, each pakar with their mentors under them. A pakar of two schools
     shows in both. Expects $groups and $loneMentors from UserController::teams(). --}}
<div class="space-y-6">
    @foreach ($groups as $group)
        <section class="bg-white rounded-lg shadow-sm" aria-labelledby="school-{{ $loop->index }}">
            <header class="flex flex-wrap items-baseline justify-between gap-2 px-5 py-3 border-b border-gray-200">
                <h2 id="school-{{ $loop->index }}" class="font-semibold text-gray-900">{{ $group['name'] }}</h2>
                <span class="text-sm text-gray-500">{{ $group['pakars']->count() }} pakar · {{ $group['pakars']->sum(fn ($p) => $p->mentors->count()) }} mentor</span>
            </header>
            @if ($loop->last)
                <p class="px-5 pt-3 text-sm text-gray-500">Tidak terikat sekolah, jadi bisa dipilih sebagai pakar di kelas sekolah mana pun. Kalau ada penulis artikel di sini, buka Edit dan ganti perannya jadi Penulis.</p>
            @endif
            @forelse ($group['pakars'] as $pakar)
                <div class="px-5 py-4 border-b border-gray-100 last:border-0">
                    @include('admin.users._person', ['person' => $pakar, 'label' => 'Pakar'])
                    <ul class="mt-3 ml-2 pl-4 border-l-2 border-gray-200 space-y-2">
                        @foreach ($pakar->mentors as $mentor)
                            <li>@include('admin.users._person', ['person' => $mentor, 'label' => 'Mentor'])</li>
                        @endforeach
                        <li>
                            <a href="{{ route('admin.users.create', ['role' => 'mentor', 'supervisor' => $pakar->id]) }}" class="text-sm text-primary-600 hover:underline">+ Tambah mentor untuk {{ $pakar->name }}</a>
                        </li>
                    </ul>
                </div>
            @empty
                <p class="px-5 py-4 text-sm text-gray-500">Belum ada pakar di sini.</p>
            @endforelse
        </section>
    @endforeach

    @if ($loneMentors->isNotEmpty())
        <section class="bg-white rounded-lg shadow-sm border border-amber-200" aria-labelledby="lone-mentors">
            <header class="px-5 py-3 border-b border-amber-200">
                <h2 id="lone-mentors" class="font-semibold text-gray-900">Mentor tanpa pakar</h2>
                <p class="text-sm text-gray-500">Belum bisa dipilih di kelas mana pun. Buka Edit lalu isi Pakar atasan.</p>
            </header>
            @foreach ($loneMentors as $mentor)
                <div class="px-5 py-3 border-b border-gray-100 last:border-0">
                    @include('admin.users._person', ['person' => $mentor, 'label' => 'Mentor'])
                </div>
            @endforeach
        </section>
    @endif
</div>
