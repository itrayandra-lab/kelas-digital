{{-- The profiling form as participants see it, step by step; inputs here are never submitted. Expects $form (ProfilingResponse::sections()). --}}
<div class="space-y-6">
    @foreach ($form as $s => $step)
        <div class="border border-gray-200 rounded-lg p-4" x-data="{ open: false }">
            <button type="button" @click="open = !open" :aria-expanded="open" class="w-full flex items-center justify-between gap-3 text-left">
                <span><span class="text-xs text-gray-500">Langkah {{ $s + 1 }} dari {{ count($form) }}</span><span class="block font-semibold text-gray-900">{{ $step['title'] }}</span></span>
                <span class="flex items-center gap-3 text-xs text-gray-500">{{ count($step['questions']) }} pertanyaan <i class="fas fa-chevron-down transition-transform" :class="open && 'rotate-180'" aria-hidden="true"></i></span>
            </button>
            <div x-show="open" x-cloak class="mt-3 space-y-4">
                @if ($s === 0)<p class="text-sm bg-blue-50 text-blue-900 rounded-lg p-3">Ini bukan ujian. Tidak ada jawaban benar atau salah. Jawablah sesuai keadaan Anda yang sebenarnya, dengan bahasa sederhana. Jawaban tersimpan setiap kali Anda menekan Lanjut.</p>@endif
                @if (! empty($step['intro']))<p class="text-sm text-gray-600">{{ $step['intro'] }}</p>@endif
                @foreach ($step['questions'] as $q)
                    @php $id = $q['id']; $no = (int) substr($id, 1); @endphp
                    <div class="border border-gray-100 rounded-lg p-3">
                        <p class="text-sm font-semibold text-gray-900">{{ $no }}. {{ $q['text'] }} {!! empty($q['optional']) ? '' : '<span class="font-normal text-gray-500">(tidak wajib)</span>' !!}</p>
                        @isset($q['hint'])<p class="text-xs text-gray-500 mb-2">{{ $q['hint'] }}</p>@endisset
                        @switch($q['type'])
                            @case('short')<input type="text" class="mt-2 w-full border border-gray-300 rounded-lg p-2 text-sm">@break
                            @case('long')<textarea rows="3" class="mt-2 w-full border border-gray-300 rounded-lg p-2 text-sm"></textarea>@break
                            @case('select')
                                <select class="mt-2 w-full border border-gray-300 rounded-lg p-2 text-sm"><option>Pilih bagian…</option>@foreach ($q['options'] as $o)<option>{{ $o }}</option>@endforeach</select>
                                @break
                            @case('matrix')
                                @if (count($q['cols']) > 3)<p class="mt-2 text-xs text-gray-600">@foreach ($q['cols'] as $k => $label)<span class="mr-3"><b>{{ $k }}</b> = {{ $label }}</span>@endforeach</p>@endif
                                @foreach ($q['rows'] as $r => $row)
                                    <div class="mt-2 pt-2 border-t border-gray-100">
                                        <p class="text-sm">{{ $row }}</p>
                                        <div class="flex flex-wrap gap-3 mt-1">@foreach ($q['cols'] as $k => $label)<label class="text-xs inline-flex items-center gap-1"><input type="radio" name="pv-{{ $id }}-{{ $r }}"> {{ count($q['cols']) > 3 ? $k.' · '.$label : $label }}</label>@endforeach</div>
                                    </div>
                                @endforeach
                                @break
                            @default
                                <div class="mt-2 grid sm:grid-cols-2 gap-1">
                                    @foreach ($q['options'] as $o)
                                        <label class="text-sm inline-flex items-center gap-2"><input type="{{ $q['type'] === 'checks' ? 'checkbox' : 'radio' }}" name="pv-{{ $id }}"> {{ $o }}</label>
                                    @endforeach
                                </div>
                                @if (isset($q['max']))<p class="text-xs text-gray-500 mt-1">Maksimal {{ $q['max'] }} pilihan.</p>@endif
                        @endswitch
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
