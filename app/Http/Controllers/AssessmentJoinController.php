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

        if (! $assessment->isScheduled() && ! ($request->user() && $assessment->isManageableBy($request->user()))) {
            return back()->withErrors(['kode' => 'Jadwal assessment ini belum ditentukan. Tunggu informasi dari panitia.'])->withInput();
        }
        if ($assessment->assessment_end_datetime && now()->gt($assessment->assessment_end_datetime)) {
            return back()->withErrors(['kode' => 'Assessment ini sudah ditutup.'])->withInput();
        }
        // An employee assessment is for people on the HR list, who come in through SSO.
        if ($assessment->for_employees && $request->user() && ! $request->user()->employee && ! $assessment->isManageableBy($request->user())) {
            return back()->withErrors(['kode' => 'Assessment ini khusus karyawan RayCorp. Masuk lewat halaman karyawan dengan akun Raycorp Anda.'])->withInput();
        }

        $request->session()->put('assessment_code', $code);
        if (! $request->user()) {
            // Back to the join page itself, not to an older ?kode= link that would overwrite the code just typed.
            $request->session()->put('url.intended', route('assessment.join'));

            return redirect()->route('login')->with('message', "Kode {$code} sudah tersimpan. Masuk atau daftar dulu, lalu Anda kembali ke assessment ini.");
        }

        DB::transaction(function () use ($request, $assessment) {
            // The user's row is locked so a double click can't make two enrollments.
            User::whereKey($request->user()->id)->lockForUpdate()->value('id');
            // A leftover pending row would otherwise keep sending them back here.
            $enrollment = Enrollment::firstOrNew(['user_id' => $request->user()->id, 'course_id' => $assessment->id]);
            $enrollment->fill(['status' => 'active', 'payment_status' => 'completed', 'payment_method' => 'free', 'enrolled_at' => $enrollment->enrolled_at ?? now()])->save();
        });
        $request->session()->forget('assessment_code');

        return redirect()->route('assessment.room', $assessment->slug);
    }

    private static function find(string $code): ?Course
    {
        return Course::where('is_assessment', true)->whereNotNull('access_code')->where('access_code', strtoupper(trim($code)))->first();
    }
}
