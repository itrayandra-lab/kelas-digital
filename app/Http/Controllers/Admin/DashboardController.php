<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Models\Voucher;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Event staff only run events; the dashboard's course and article figures are not theirs.
        if (! $user->can('view dashboard')) {
            return redirect()->route('admin.events.index');
        }

        $draftCourses = $totalAssessments = null;
        $waiting = [];

        if ($user->hasAnyRole(['pakar', 'mentor'])) {
            // Only the classes this pakar or mentor manages.
            $totalCourses = Course::classes()->manageableBy($user)->count();
            // Their team, shown on the dashboard: a pakar's schools and mentors, a mentor's pakar.
            $user->load(['schools:id,name', 'mentors:id,name,supervisor_id', 'supervisor:id,name', 'supervisor.schools:id,name']);
            $totalUsers = null; // Hidden untuk instructor
            $totalEnrollments = null; // Hidden untuk instructor
            $pendingPayments = null; // Hidden untuk instructor

            $recentEnrollments = collect();

        } elseif ($user->hasRole('content-manager')) {
            // Dashboard khusus untuk content manager
            $totalCourses = null; // Hidden untuk content manager
            $totalUsers = null; // Hidden untuk content manager
            $totalEnrollments = null; // Hidden untuk content manager
            $pendingPayments = null; // Hidden untuk content manager

            // Get recent enrollments - tidak ada untuk content manager
            $recentEnrollments = collect();

        } else {
            // Dashboard untuk admin (data lengkap)
            $totalCourses = Course::classes()->count();
            $draftCourses = Course::classes()->where('is_published', false)->count();
            $totalAssessments = Course::assessments()->count();
            $totalUsers = User::count();
            $totalEnrollments = Enrollment::count();
            $pendingPayments = Enrollment::where('payment_status', 'pending')->count();
            // Asked for by a pakar or mentor; the admin approves them.
            $waiting = array_filter([
                'harga kelas' => [Course::whereNotNull('pending_price')->count(), route('admin.courses.index', ['harga' => 1])],
                'voucher' => [Voucher::whereNull('approved_at')->count(), route('admin.vouchers.index', ['status' => 'menunggu'])],
            ], fn ($item) => $item[0] > 0);

            // Get recent enrollments
            $recentEnrollments = Enrollment::with(['user:id,name,email', 'course:id,title,instructor'])
                ->latest()
                ->take(5)
                ->get();
        }

        // Get article data for content manager and admin
        $totalArticles = null;
        $recentArticles = collect();
        $scheduledArticles = null;
        $publishedToday = null;
        $readyToPublish = null;

        if ($user->hasRole('content-manager') || $user->hasRole('admin') || $user->hasRole('super-admin')) {
            $totalArticles = Article::count();
            $recentArticles = Article::latest()->take(5)->get();

            // Scheduling statistics
            $scheduledArticles = Article::scheduled()->count();
            $publishedToday = Article::whereDate('published_at', today())->count();
            $readyToPublish = Article::readyToPublish()->count();
        }

        return view('admin.dashboard', compact(
            'totalCourses',
            'draftCourses',
            'totalAssessments',
            'totalUsers',
            'totalEnrollments',
            'pendingPayments',
            'waiting',
            'recentEnrollments',
            'totalArticles',
            'recentArticles',
            'scheduledArticles',
            'publishedToday',
            'readyToPublish'
        ));
    }
}
