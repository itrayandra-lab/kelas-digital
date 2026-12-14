{{-- Expects $course (a class). Shows whether it is in the catalog; admins can switch it, others see who will. --}}
<div class="flex flex-wrap items-center gap-2 text-xs">
    @if($course->is_published)
        <span class="px-2 py-0.5 rounded-full bg-green-50 text-green-700 font-semibold">Terbit</span>
    @else
        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-semibold">Draf · belum tampil di katalog</span>
    @endif
    @can('publish classes')
        <form method="POST" action="{{ route('admin.courses.publish', $course) }}"
            @if($course->is_published) onsubmit="return confirm(@js('Jadikan '.$course->title.' draf? Kelas hilang dari katalog, tetapi peserta yang sudah terdaftar tetap bisa belajar.'));" @endif>
            @csrf @method('PUT')
            <input type="hidden" name="is_published" value="{{ $course->is_published ? 0 : 1 }}">
            <button type="submit" class="py-1 font-semibold underline {{ $course->is_published ? 'text-gray-600 hover:text-gray-900' : 'text-primary-600 hover:text-primary-800' }}">
                {{ $course->is_published ? 'Jadikan draf' : 'Terbitkan' }}
            </button>
        </form>
    @elseif(! $course->is_published)
        <span class="text-gray-500">Pakar atau admin yang menerbitkan</span>
    @endif
    @if($course->pending_price !== null)
        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-semibold">Harga baru {{ \App\Models\Course::priceLabel($course->pending_price) }} menunggu persetujuan</span>
        @can('publish courses')
            @foreach([1 => ['Setujui harga', 'text-primary-600 hover:text-primary-800'], 0 => ['Tolak harga', 'text-gray-600 hover:text-gray-900']] as $approve => [$text, $color])
                <form method="POST" action="{{ route('admin.courses.price', $course) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="approve" value="{{ $approve }}">
                    <button type="submit" class="py-1 font-semibold underline {{ $color }}">{{ $text }}</button>
                </form>
            @endforeach
        @endcan
    @endif
</div>
