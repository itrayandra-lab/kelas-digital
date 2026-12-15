<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required'], // Bisa username atau email
            'password' => ['required'],
        ]);

        // Cek apakah input adalah email atau username
        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $credentials[$field] = $credentials['login'];
        unset($credentials['login']);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            // Update last login
            $user = User::find(Auth::id());
            if ($user) {
                $user->last_login = now();
                $user->save();
            }

            // Redirect based on user role
            if ($user && $user->can('access admin panel')) {
                return $this->done($request, redirect()->intended('/admin'));
            }

            // Student role goes to dashboard
            return $this->done($request, redirect()->intended('/dashboard'));
        }

        // Answers with a JSON 422 for the AJAX form, or redirects back with the input otherwise.
        throw ValidationException::withMessages(['login' => 'Username/email atau password salah.']);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:20', 'unique:users', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users', 'indisposable'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ] + User::originRules(true), [
            'origin_type.required' => 'Pilih asal kamu: mahasiswa, pelajar, karyawan, atau umum.',
            'institution.required_if' => 'Pilih atau tulis nama kampus, sekolah, atau tempat kerja kamu.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'origin_type' => $validated['origin_type'],
            'institution_id' => Institution::idFor($validated['origin_type'], $validated['institution'] ?? null),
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

        return $this->done($request, redirect()->intended('/'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /** The login and register forms submit with fetch; they get the destination as JSON and navigate themselves. */
    private function done(Request $request, RedirectResponse $redirect): RedirectResponse|JsonResponse
    {
        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }
}
