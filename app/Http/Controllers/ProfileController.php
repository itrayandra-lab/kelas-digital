<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Display the user's profile page.
     */
    public function index()
    {
        $user = Auth::user();
        $user->load('enrolledCourses'); // Load enrolled courses relationship

        return view('profile.index', compact('user'));
    }

    /**
     * Show the form for editing the user's profile.
     */
    public function edit()
    {
        $user = Auth::user();

        return view('profile.edit', compact('user'));
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:20',
                'regex:/^[a-zA-Z0-9_-]+$/',
                Rule::unique('users')->ignore($user->id),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
        ] + User::originRules(false), [
            'institution.required_if' => 'Pilih atau tulis nama kampus, sekolah, atau tempat kerja kamu.',
        ]);

        $user->update([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
        ] + ($request->filled('origin_type') ? [
            'origin_type' => $request->origin_type,
            'institution_id' => Institution::idFor($request->origin_type, $request->institution),
        ] : []));

        return redirect()->route('profile.index')
            ->with('success', 'Profile updated successfully.');
    }

    /** The dashboard prompt for learners who signed up before sign-up asked where they come from. */
    public function updateOrigin(Request $request)
    {
        $data = $request->validate(User::originRules(true), [
            'origin_type.required' => 'Pilih salah satu dulu.',
            'institution.required_if' => 'Pilih atau tulis nama kampus, sekolah, atau tempat kerja kamu.',
        ]);

        $request->user()->update([
            'origin_type' => $data['origin_type'],
            'institution_id' => Institution::idFor($data['origin_type'], $data['institution'] ?? null),
        ]);

        return back();
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('profile.index')
            ->with('success', 'Password updated successfully.');
    }

    /**
     * Show the form for changing password.
     */
    public function changePassword()
    {
        return view('profile.change-password');
    }
}
