{{-- One pakar or mentor in the Pakar & Mentor tab. Expects $person (with articles_count) and $label. --}}
<div class="flex flex-wrap items-center gap-x-3 gap-y-1">
    <span class="font-medium text-gray-900">{{ $person->name }}</span>
    <span class="text-sm text-gray-500">{{ $person->username }}</span>
    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">{{ $label }}</span>
    @unless($person->canLogIn())
        <span class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-600">Belum bisa login</span>
    @endunless
    @if($person->relationLoaded('expertProfile') && $person->expertProfile)
        <span class="px-2 py-0.5 text-xs rounded-full bg-blue-50 text-blue-700">Tampil di website</span>
    @endif
    @if($person->articles_count)
        <span class="px-2 py-0.5 text-xs rounded-full bg-amber-50 text-amber-800">Menulis {{ $person->articles_count }} artikel</span>
    @endif
    <a href="{{ route('admin.users.edit', $person->id) }}" class="ml-auto text-sm font-medium text-primary-600 hover:text-primary-800">Edit</a>
</div>
