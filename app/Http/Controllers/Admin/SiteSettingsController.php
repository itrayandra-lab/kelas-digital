<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuizAttempt;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SiteSettingsController extends Controller
{
    /**
     * Display the site settings management page.
     */
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');

        return view('admin.site-settings.index', compact('settings'));
    }

    /**
     * Update the site settings.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'contact_email' => 'required|email',
            'contact_phone' => 'required|string|max:255',
            'contact_address' => 'required|string|max:500',
            'social_facebook' => 'nullable|url',
            'social_twitter' => 'nullable|url',
            'social_instagram' => 'nullable|url',
            'social_youtube' => 'nullable|url',
            'social_tiktok' => 'nullable|url',
            'social_whatsapp' => 'nullable|url',
            'social_linkedin' => 'nullable|url',
        ]);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'type' => 'string']
            );
        }

        Cache::forget('site_settings');

        return redirect()->route('admin.site-settings.index')
            ->with('success', 'Settings updated successfully.');
    }

    /** Exam timing and warnings (QuizAttempt::RULES), in the units the participants read: seconds for choices, minutes for essays. */
    public function exam()
    {
        $rules = collect(QuizAttempt::RULES)->mapWithKeys(fn ($default, $name) => [$name => QuizAttempt::rule($name)]);

        return view('admin.site-settings.exam', compact('rules'));
    }

    public function updateExam(Request $request)
    {
        $data = $request->validate([
            'choice_seconds' => 'required|integer|min:10|max:600',
            'essay_minutes' => 'required|integer|min:1|max:30',
            'assessment_essay_minutes' => 'required|integer|min:1|max:30',
            'retake_minutes' => 'required|integer|min:0|max:1440',
            'max_warnings' => 'required|integer|min:0|max:10',
        ]);

        foreach ([
            'choice_seconds' => $data['choice_seconds'],
            'essay_seconds' => $data['essay_minutes'] * 60,
            'assessment_essay_seconds' => $data['assessment_essay_minutes'] * 60,
            'retake_minutes' => $data['retake_minutes'],
            'max_warnings' => $data['max_warnings'],
        ] as $name => $value) {
            Setting::put('exam_'.$name, $value, 'integer');
        }

        return back()->with('success', 'Pengaturan ujian disimpan. Berlaku langsung, termasuk untuk peserta yang sedang mengerjakan.');
    }
}
