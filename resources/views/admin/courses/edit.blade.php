@extends('layouts.admin')

@section('title', 'Edit Course')

@section('content')

    <form action="{{ route('admin.courses.update', $course->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-8">
            <div>
                <a href="{{ route('admin.courses.index') }}"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700">
                    <i class="fas fa-arrow-left w-5 h-5 mr-2 text-sm"></i>
                    Back to Courses
                </a>
            </div>
            <div class="mt-4 sm:mt-0 flex items-center space-x-3">
                <a href="{{ route('admin.curriculum.show', $course) }}"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-white border border-gray-300 text-gray-700 font-semibold text-sm rounded-lg shadow-sm hover:bg-gray-50 transition-colors duration-300">
                    <i class="fas fa-list-ol mr-2"></i> Kurikulum &amp; Tes
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center px-6 py-2.5 bg-primary-600 text-white font-semibold text-sm rounded-lg shadow-sm hover:bg-primary-700 transition-colors duration-300">
                    Update Course
                </button>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm" x-data="{ courseType: '{{ old('course_type', $course->course_type ?? 'paid') }}' }">
            <div class="p-6 md:p-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">

                    <!-- Course Type -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Kelas</label>
                        <div class="flex flex-wrap gap-3">
                            <label class="flex items-center gap-2 cursor-pointer px-4 py-3 border-2 rounded-lg transition-all"
                                :class="courseType === 'paid' ? 'border-primary-500 bg-primary-50' : 'border-gray-200'">
                                <input type="radio" name="course_type" value="paid" x-model="courseType" class="sr-only">
                                <i class="fas fa-crown text-primary-600"></i>
                                <span class="font-semibold text-sm">Paid Course</span>
                                <span class="text-xs text-gray-500">— Video + materi berbayar</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer px-4 py-3 border-2 rounded-lg transition-all"
                                :class="courseType === 'free' ? 'border-green-500 bg-green-50' : 'border-gray-200'">
                                <input type="radio" name="course_type" value="free" x-model="courseType" class="sr-only">
                                <i class="fas fa-bolt text-green-600"></i>
                                <span class="font-semibold text-sm">Free Class</span>
                                <span class="text-xs text-gray-500">— Kelas gratis / webinar</span>
                            </label>
                        </div>
                        <p class="mt-2 text-xs text-gray-500" x-show="courseType === 'paid'"><i class="fas fa-gift text-amber-500 mr-1"></i> Mau <strong>kelas sebagian gratis</strong>? Pilih Paid Course, lalu tandai modul yang gratis lewat tombol <strong>Modul gratis</strong> di halaman Kurikulum &amp; Tes.</p>
                    </div>

                    <!-- Course Title -->
                    <div class="md:col-span-2">
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Course Title</label>
                        <input type="text" name="title" id="title" value="{{ old('title', $course->title) }}"
                            required placeholder="e.g., Basic Skincare Routine: From Zero to Hero"
                            class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                        @error('title')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @include('admin._expert-select', ['label' => 'Instructor', 'selected' => $course->expert_id])

                    <!-- Price (paid only) -->
                    <div x-show="courseType === 'paid'">
                        <label for="price" class="block text-sm font-medium text-gray-700 mb-2">Price (Rp)</label>
                        <input type="number" name="price" id="price" value="{{ old('price', $course->price) }}"
                            placeholder="e.g., 150000"
                            class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                        @error('price')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="course_category_id" class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                        <select name="course_category_id" id="course_category_id" required
                            class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                            <option value="" disabled>-- Select category --</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ old('course_category_id', optional($course->category)->id) == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('course_category_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="level" class="block text-sm font-medium text-gray-700 mb-2">Level</label>
                        <select name="level" id="level" required
                            class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                            <option value="Beginner" {{ old('level', $course->level) == 'Beginner' ? 'selected' : '' }}>Beginner</option>
                            <option value="Intermediate" {{ old('level', $course->level) == 'Intermediate' ? 'selected' : '' }}>Intermediate</option>
                            <option value="Advanced" {{ old('level', $course->level) == 'Advanced' ? 'selected' : '' }}>Advanced</option>
                        </select>
                        @error('level')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Trailer video (also the automatic preview image when no thumbnail is uploaded) -->
                    <div class="md:col-span-2">
                        <label for="trailer_video_id" class="block text-sm font-medium text-gray-700 mb-2">Trailer Video (link atau ID YouTube)</label>
                        <input type="text" name="trailer_video_id" id="trailer_video_id"
                            value="{{ old('trailer_video_id', $course->trailer_video_id) }}"
                            placeholder="e.g., dQw4w9WgXcQ"
                            class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                        @error('trailer_video_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="thumbnail" class="block text-sm font-medium text-gray-700 mb-2">Thumbnail</label>
                        <div class="flex items-center space-x-6">
                            @if($course->thumbnail_url)
                                <img src="{{ $course->thumbnail_url }}" alt="Current Thumbnail"
                                    class="h-16 w-16 object-cover rounded-lg">
                            @endif
                            <input type="file" name="thumbnail" id="thumbnail"
                                class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                        </div>
                        <p class="mt-2 text-xs text-gray-500">Leave blank to keep the current thumbnail.</p>
                        @error('thumbnail')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" id="description" rows="5" required
                            placeholder="Deskripsi kelas..."
                            class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">{{ old('description', $course->description) }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Learning points and an optional live session, for every course type -->
                    <div class="md:col-span-2 border-t border-gray-100 pt-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                            <i class="fas fa-list-check text-primary-500"></i> Isi Kelas &amp; Sesi Live (opsional)
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">

                            <div>
                                <label for="schedule_start" class="block text-sm font-medium text-gray-700 mb-2">Jadwal Mulai</label>
                                <input type="datetime-local" name="schedule_start" id="schedule_start"
                                    value="{{ old('schedule_start', $course->schedule_start?->format('Y-m-d\TH:i')) }}"
                                    class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                                @error('schedule_start')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="schedule_end" class="block text-sm font-medium text-gray-700 mb-2">Jadwal Selesai</label>
                                <input type="datetime-local" name="schedule_end" id="schedule_end"
                                    value="{{ old('schedule_end', $course->schedule_end?->format('Y-m-d\TH:i')) }}"
                                    class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                                @error('schedule_end')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label for="meeting_platform" class="block text-sm font-medium text-gray-700 mb-2">Platform Meeting</label>
                                <input type="text" name="meeting_platform" id="meeting_platform"
                                    value="{{ old('meeting_platform', $course->meeting_platform) }}"
                                    placeholder="e.g., Zoom, Google Meet, Microsoft Teams"
                                    class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                                @error('meeting_platform')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="md:col-span-2">
                                <label for="meeting_link" class="block text-sm font-medium text-gray-700 mb-2">Link Meeting</label>
                                <input type="url" name="meeting_link" id="meeting_link"
                                    value="{{ old('meeting_link', $course->meeting_link) }}"
                                    placeholder="https://zoom.us/j/... atau https://meet.google.com/..."
                                    class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                                <p class="mt-1 text-xs text-gray-500">Hanya ditampilkan ke peserta yang sudah terdaftar.</p>
                                @error('meeting_link')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="assessment_start_datetime" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Launching Kelas (Mulai)</label>
                                <input type="datetime-local" name="assessment_start_datetime" id="assessment_start_datetime"
                                    value="{{ old('assessment_start_datetime', $course->assessment_start_datetime?->format('Y-m-d\TH:i')) }}"
                                    class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                                @error('assessment_start_datetime')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="assessment_end_datetime" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Launching Kelas (Selesai)</label>
                                <input type="datetime-local" name="assessment_end_datetime" id="assessment_end_datetime"
                                    value="{{ old('assessment_end_datetime', $course->assessment_end_datetime?->format('Y-m-d\TH:i')) }}"
                                    class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                                @error('assessment_end_datetime')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>


                            <div class="md:col-span-2">
                                <label for="benefits" class="block text-sm font-medium text-gray-700 mb-2">Yang Akan Didapat (Benefits)</label>
                                <textarea name="benefits" id="benefits" rows="4"
                                    placeholder="Contoh:&#10;✅ Gratis E-Certificate&#10;✅ Live Class dan Q&A bersama mentor&#10;✅ Case Study dan Praktik"
                                    class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">{{ old('benefits', $course->benefits) }}</textarea>
                                @error('benefits')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label for="topics_preview" class="block text-sm font-medium text-gray-700 mb-2">Preview Topik / Materi</label>
                                <textarea name="topics_preview" id="topics_preview" rows="4"
                                    placeholder="Contoh:&#10;• Pengenalan Data Analysis&#10;• Tools yang digunakan&#10;• Studi kasus nyata"
                                    class="w-full block px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">{{ old('topics_preview', $course->topics_preview) }}</textarea>
                                @error('topics_preview')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                        </div>
                    </div>

                </div>
            </div>

            <div class="px-6 md:px-8 py-4 bg-gray-50 border-t border-gray-200 rounded-b-lg flex justify-end">
                <button type="submit"
                    class="inline-flex items-center justify-center px-6 py-2.5 bg-primary-600 text-white font-semibold text-sm rounded-lg shadow-sm hover:bg-primary-700 transition-colors duration-300">
                    Update Course
                </button>
            </div>
        </div>
    </form>

@endsection

@push('scripts')
@include('partials.tour-assets')
<script>
KATour.page('admin-course-form', [
  { element: '#title', popover: { title: 'Judul kelas', description: 'Nama kelas yang tampil di katalog dan halaman kelas.', side: 'bottom' } },
  { element: '#price', popover: { title: 'Tipe & harga', description: 'Pilih Berbayar atau Gratis di atas. Untuk kelas berbayar, isi harga minimal Rp1.000. Pembayaran lewat Midtrans.', side: 'bottom' } },
  { element: '#trailer_video_id', popover: { title: 'Trailer', description: 'Tempel link YouTube apa saja. Video ini diputar di kartu kelas, dan sampulnya otomatis jadi gambar preview kalau thumbnail kosong.', side: 'top' } },
  { element: '#thumbnail', popover: { title: 'Thumbnail (opsional)', description: 'Gambar sampul kelas. Kalau tidak diisi, dipakai sampul video trailer.', side: 'top' } },
  { element: '#meeting_link', popover: { title: 'Sesi live (opsional)', description: 'Isi jadwal dan link Zoom/Meet kalau kelas punya sesi live. Link hanya terlihat oleh peserta terdaftar.', side: 'top' } },
  { element: '#benefits', popover: { title: 'Yang akan dipelajari', description: 'Tulis satu poin per baris. Poin-poin ini tampil sebagai checklist "Yang akan kamu pelajari".', side: 'top' } },
  { popover: { title: 'Langkah berikutnya', description: 'Simpan, lalu buka tombol "Kurikulum & Tes" untuk mengisi modul, materi, dan soal.' } }
]);
</script>
@endpush
