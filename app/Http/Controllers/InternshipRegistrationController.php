<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class InternshipRegistrationController extends Controller
{
    // Map company code ke nama perusahaan
    private const COMPANY_MAP = [
        'LCA' => 'PT Lunaray Cahya Abadi',
        'DIA' => 'CV Dian Indah Abadi',
    ];

    public function showRegister(Request $request)
    {
        $companyCode = strtoupper($request->query('company'));

        // Validasi company code dari URL
        if (!$companyCode || !in_array($companyCode, array_keys(self::COMPANY_MAP))) {
            abort(404, 'Company tidak ditemukan');
        }

        $companyName = self::COMPANY_MAP[$companyCode];

        return view('auth.register-internship', [
            'companyCode' => $companyCode,
            'companyName' => $companyName,
        ]);
    }

    public function register(Request $request)
    {
        $companyCode = strtoupper($request->input('company_code'));

        // Validasi company code
        if (!$companyCode || !in_array($companyCode, array_keys(self::COMPANY_MAP))) {
            throw ValidationException::withMessages(['company_code' => 'Company code tidak valid.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:20', 'unique:users', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users', 'indisposable'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['required', 'string', 'max:20'],
            'company_code' => ['required', 'in:LCA,DIA'],
            'internship_position' => ['required', 'in:prodev,production,marketing,content_creator'],
        ], [
            'phone.required' => 'Nomor telepon wajib diisi.',
            'company_code.required' => 'Company code wajib diisi.',
            'company_code.in' => 'Company code tidak valid.',
            'internship_position.required' => 'Posisi magang wajib dipilih.',
            'internship_position.in' => 'Posisi magang tidak valid.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'],
            'origin_type' => 'mahasiswa',
            'institution' => null,
            'company_code' => $companyCode,
            'internship_position' => $validated['internship_position'],
        ]);

        // Assign student role
        $user->assignRole('student');

        // Kirim welcome email (cek apakah email aktif)
        try {
            $user->notify(new WelcomeNotification($user));
        } catch (\Throwable $e) {
            // Jika gagal, log saja, akun tetap terdaftar
            logger('Gagal kirim email ke '.$user->email.': '.$e->getMessage());
        }

        Auth::login($user);

        return $this->done($request, redirect('/dashboard'));
    }

    /** The login and register forms submit with fetch; they get the destination as JSON and navigate themselves. */
    private function done(Request $request, RedirectResponse $redirect): RedirectResponse|JsonResponse
    {
        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }
}
