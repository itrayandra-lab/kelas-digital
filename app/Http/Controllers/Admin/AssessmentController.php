<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentDimension;
use App\Models\Course;
use App\Models\QuizAttempt;
use App\Support\AssessmentResults;
use App\Support\Csv;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Kelola Assessment: exams that are not classes (the MagangHub test). Parts and questions are built on the curriculum
 * page; here an admin adds the assessment, sets its competencies and reads the ranking.
 */
class AssessmentController extends Controller
{
    public function index()
    {
        $assessments = Course::assessments()->withCount(['enrollments', 'sections', 'questions'])->latest()->get();

        return view('admin.assessments.index', compact('assessments'));
    }

    public function create()
    {
        return view('admin.assessments.form', ['assessment' => null]);
    }

    public function store(Request $request)
    {
        $assessment = Course::create($this->validated($request) + [
            'is_assessment' => true,
            'course_type' => 'free',
            'price' => 0,
            'level' => 'Beginner',
            'instructor' => 'Tim RayAcademy',
            'thumbnail' => 'default-course.jpg',
            'trailer_video_id' => null,
            // Every hand-in counts as done; there is no pass mark.
            'post_test_pass_score' => 0,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.curriculum.show', $assessment)->with('success', 'Assessment dibuat. Sekarang tambahkan bagian dan soalnya.');
    }

    public function edit(Course $assessment)
    {
        return view('admin.assessments.form', ['assessment' => $this->assessment($assessment)]);
    }

    public function update(Request $request, Course $assessment)
    {
        $this->assessment($assessment)->update($this->validated($request));

        return redirect()->route('admin.assessments.index')->with('success', "{$assessment->title} disimpan.");
    }

    public function destroy(Course $assessment)
    {
        // Deleting would take every participant's answers with it.
        $taken = QuizAttempt::where('course_id', $this->assessment($assessment)->id)->distinct()->count('user_id');
        if ($taken) {
            return back()->with('error', "{$assessment->title} sudah dikerjakan {$taken} peserta, jadi tidak bisa dihapus supaya hasil mereka tetap ada.");
        }
        $assessment->delete();

        return redirect()->route('admin.assessments.index')->with('success', "{$assessment->title} dihapus.");
    }

    public function results(Course $assessment)
    {
        $assessment = $this->assessment($assessment)->load('dimensions');

        return view('admin.assessments.results', ['assessment' => $assessment, 'rows' => AssessmentResults::for($assessment)]);
    }

    public function exportResults(Course $assessment): StreamedResponse
    {
        $assessment = $this->assessment($assessment)->load('dimensions');
        $rows = AssessmentResults::for($assessment);

        return response()->streamDownload(function () use ($assessment, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads the names as UTF-8
            Csv::put($out, ['Peringkat', 'Nama', 'Username', 'Email', 'Telepon', 'Perusahaan', 'Posisi', 'Bagian selesai',
                ...$assessment->dimensions->map(fn ($d) => $d->name.' (%)'), 'Nilai akhir', 'Catatan']);
            foreach ($rows as $row) {
                $u = $row['user'];
                Csv::put($out, [
                    $row['rank'], $u->name, $u->username, $u->email, $u->phone, $u->company_code, $u->internship_position, $row['parts'],
                    ...$assessment->dimensions->map(fn ($d) => $row['scores'][$d->id]),
                    $row['final'],
                    collect([$row['unmarked'] ? "{$row['unmarked']} essay belum dinilai" : null, $row['duplicate'] ? 'Kemungkinan akun ganda' : null])->filter()->implode(', '),
                ]);
            }
            fclose($out);
        }, 'hasil-'.$assessment->slug.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function storeDimension(Request $request, Course $assessment)
    {
        $this->assessment($assessment)->dimensions()->create($this->dimensionData($request) + [
            'order' => (int) $assessment->dimensions()->max('order') + 1,
        ]);

        return redirect()->route('admin.assessments.results', $assessment)->with('success', 'Kompetensi ditambahkan. Pilih kompetensi ini di soal-soal yang mengukurnya.');
    }

    public function updateDimension(Request $request, AssessmentDimension $dimension)
    {
        $dimension->update($this->dimensionData($request));

        return redirect()->route('admin.assessments.results', $dimension->course)->with('success', "Kompetensi {$dimension->name} disimpan.");
    }

    public function destroyDimension(AssessmentDimension $dimension)
    {
        // Its questions stay; they just no longer count toward a competency.
        $dimension->delete();

        return redirect()->route('admin.assessments.results', $dimension->course)->with('success', "Kompetensi {$dimension->name} dihapus.");
    }

    /** Class ids and slugs share the route; only an assessment may be opened here. */
    private function assessment(Course $course): Course
    {
        abort_unless($course->is_assessment, 404);

        return $course;
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'assessment_start_datetime' => 'nullable|date',
            'assessment_end_datetime' => 'nullable|date|after:assessment_start_datetime',
            'access_code' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9-]+$/'],
        ], [
            'access_code.regex' => 'Kode akses hanya boleh huruf, angka, dan tanda minus, tanpa spasi.',
            'assessment_end_datetime.after' => 'Waktu tutup harus setelah waktu buka.',
        ]);
    }

    private function dimensionData(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'weight' => 'required|integer|min:0|max:100',
            'low_label' => 'nullable|string|max:60',
            'high_label' => 'nullable|string|max:60',
        ], [
            'weight.max' => 'Bobot paling besar 100%.',
        ]);
    }
}
