<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\CourseProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * /assessment: participants type the code the organiser gave them and land in the assessment room.
 * An invite link /assessment?kode=XXXX fills the code in, and a guest keeps it through login or sign-up.
 */
class AssessmentJoinController extends Controller
{
    public function show(Request $request)
    {
        // ?kode=XXXX remembers a code; an empty ?kode= ("type another code") forgets it.
        if ($request->has('kode')) {
            $request->filled('kode')
                ? $request->session()->put('assessment_code', strtoupper(trim((string) $request->query('kode'))))
                : $request->session()->forget('assessment_code');
        }
        $code = $request->session()->get('assessment_code');
        $assessment = $code ? self::find($code) : null;

        // Someone already in goes straight to the room.
        if ($assessment && $request->user() && CourseProgress::canStart($request->user(), $assessment)) {
            $request->session()->forget('assessment_code');

            return redirect()->route('assessment.room', $assessment->slug);
        }

        return view('assessments.join', ['code' => $code, 'assessment' => $assessment]);
    }

    public function join(Request $request)
    {
        $data = $request->validate(['kode' => 'required|string|max:32'], ['kode.required' => 'Ketik kode akses dari panitia.']);
        $code = strtoupper(trim($data['kode']));
        $assessment = self::find($code);
        if (! $assessment) {
            return back()->withErrors(['kode' => 'Kode akses tidak ditemukan. Cek lagi huruf dan angkanya, atau tanyakan ke panitia.'])->withInput();
        }

        $request->session()->put('assessment_code', $code);
        if (! $request->user()) {
            return redirect()->guest(route('login'))->with('message', "Kode {$code} sudah tersimpan. Masuk atau daftar dulu, lalu Anda kembali ke assessment ini.");
        }

        DB::transaction(function () use ($request, $assessment) {
            // The user's row is locked so a double click can't make two enrollments.
            User::whereKey($request->user()->id)->lockForUpdate()->value('id');
            Enrollment::firstOrCreate(['user_id' => $request->user()->id, 'course_id' => $assessment->id], [
                'status' => 'active', 'enrolled_at' => now(), 'payment_status' => 'completed', 'payment_method' => 'free',
            ]);
        });
        $request->session()->forget('assessment_code');

        return redirect()->route('assessment.room', $assessment->slug);
    }

    private static function find(string $code): ?Course
    {
        return Course::where('is_assessment', true)->whereNotNull('access_code')->where('access_code', strtoupper(trim($code)))->first();
    }
}
