<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * /karyawan: an employee finds their own name in the HR list, confirms it with their employee ID, sets a password,
 * and lands signed in with every employee assessment already open to them. Each name can be claimed once.
 */
class EmployeeRegistrationController extends Controller
{
    public function search(Request $request)
    {
        $q = trim((string) $request->query('nama'));
        // Only a few matches, and only after 3 letters, so the page can't be used to list everyone.
        $matches = mb_strlen($q) >= 3
            ? Employee::where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%')->orderBy('name')->limit(8)
                ->get(['id', 'name', 'company', 'division', 'user_id'])
            : collect();

        return view('auth.employee-search', compact('q', 'matches'));
    }

    public function show(Employee $employee)
    {
        return view('auth.employee-claim', compact('employee'));
    }

    public function claim(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'code.required' => 'Isi nomor ID karyawan Anda.',
            'password.required' => 'Buat password dulu.',
            'password.confirmed' => 'Kedua password belum sama. Ketik ulang dengan teliti.',
            'password.min' => 'Password minimal 8 huruf atau angka.',
        ]);

        $user = DB::transaction(function () use ($employee, $data) {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            if ($employee->user_id) {
                throw ValidationException::withMessages(['code' => 'Nama ini sudah didaftarkan. Silakan masuk dengan ID karyawan dan password Anda.']);
            }
            if (! hash_equals(strtolower($employee->code), strtolower(trim($data['code'])))) {
                throw ValidationException::withMessages(['code' => 'Nomor ID karyawan tidak cocok dengan nama ini. Tanyakan ke HR atau panitia kalau lupa.']);
            }

            // The employee ID is the username, so they can sign in with it later; a taken email is left out.
            $username = User::where('username', $employee->code)->exists() ? 'k'.$employee->code : $employee->code;
            $email = $employee->email && ! User::where('email', $employee->email)->exists() ? $employee->email : null;
            $user = User::create([
                'name' => $employee->name, 'username' => $username, 'email' => $email,
                'password' => Hash::make($data['password']), 'job_title' => $employee->division, 'origin_type' => 'karyawan',
            ]);
            $user->assignRole('student');
            $employee->update(['user_id' => $user->id, 'claimed_at' => now()]);
            Employee::enroll([$user->id]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/dashboard')->with('success', 'Akun Anda sudah jadi. Lain kali masuk dengan ID karyawan '.$user->username.' dan password yang baru dibuat.');
    }
}
