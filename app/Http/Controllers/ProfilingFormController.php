<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\ProfilingResponse;
use App\Support\CourseProgress;
use Illuminate\Http\Request;

/**
 * The Employee Profiling Form part of an assessment: 8 short steps, each saved as soon as it is sent,
 * so a dropped connection or a closed tab loses at most one page. No answer is right or wrong.
 */
class ProfilingFormController extends Controller
{
    public function show(Request $request, string $slug, CourseSection $section)
    {
        $course = $this->context($slug, $section);
        $response = ProfilingResponse::firstWhere(['user_id' => auth()->id(), 'section_id' => $section->id]);
        $sections = ProfilingResponse::sections();

        if ($response?->submitted_at || $section->schedule(auth()->id()) !== 'open') {
            return redirect()->route('assessment.room', $slug);
        }

        // Steps already passed can be revisited; later ones open in order.
        $step = min((int) $request->query('langkah', $response?->step ?? 0), $response?->step ?? 0, count($sections) - 1);

        return view('assessments.profiling', [
            'course' => $course, 'section' => $section, 'sections' => $sections, 'step' => max(0, $step),
            'answers' => $response?->answers ?? [], 'employee' => auth()->user()->employee,
        ]);
    }

    public function save(Request $request, string $slug, CourseSection $section)
    {
        $this->context($slug, $section);
        $sections = ProfilingResponse::sections();
        $step = min(max(0, (int) $request->input('step')), count($sections) - 1);

        if ($section->schedule(auth()->id()) !== 'open') {
            return redirect()->route('assessment.room', $slug)->with('error', 'Waktu mengisi form sudah habis. Jawaban yang sudah tersimpan tetap dipakai.');
        }

        $response = ProfilingResponse::firstOrNew(['user_id' => auth()->id(), 'section_id' => $section->id]);
        abort_if($response->submitted_at !== null || $step > ($response->step ?? 0), 409);

        $rules = ProfilingResponse::rules($sections[$step]);
        $data = $request->validate($rules, [
            'required' => 'Pertanyaan ini perlu dijawab.',
            'in' => 'Pilih salah satu jawaban yang tersedia.',
        ], array_fill_keys(array_keys($rules), 'Jawaban'));

        // A step sent again replaces that step's answers, so an untick or a cleared field really clears.
        $keys = collect($sections[$step]['questions'])->flatMap(fn ($q) => [$q['id'], $q['id'].'_lainnya'])->all();
        $response->answers = array_merge($response->answers ?? [], array_fill_keys($keys, null), $data);
        $last = $step === count($sections) - 1;
        $response->step = max($response->step ?? 0, $last ? $step : $step + 1);
        if ($last) {
            $response->submitted_at = now();
        }
        $response->save();

        return $last
            ? redirect()->route('assessment.room', $slug)->with('message', 'Terima kasih, form profil sudah terkirim.')
            : redirect()->route('assessment.profile', [$slug, $section, 'langkah' => $step + 1]);
    }

    private function context(string $slug, CourseSection $section): Course
    {
        $course = Course::where('slug', $slug)->where('is_assessment', true)->firstOrFail();
        abort_unless($section->course_id === $course->id && $section->is_profiling, 404);
        abort_unless(CourseProgress::canStart(auth()->user(), $course), 403);
        abort_unless($course->isScheduled() || $course->isManageableBy(auth()->user()), 404);

        return $course;
    }
}
