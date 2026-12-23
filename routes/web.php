<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\ArticleCategoryController as AdminArticleCategoryController;
use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\AssessmentController as AdminAssessmentController;
use App\Http\Controllers\Admin\AssessmentSimulationController;
use App\Http\Controllers\Admin\CourseCategoryController as AdminCourseCategoryController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmployeeController as AdminEmployeeController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\HeroSliderController as AdminHeroSliderController;
use App\Http\Controllers\Admin\HomepageController as AdminHomepageController;
use App\Http\Controllers\Admin\InstitutionController as AdminInstitutionController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ProfilingFormController as AdminProfilingFormController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ShareDomainController;
use App\Http\Controllers\Admin\SiteSettingsController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AssessmentExamController;
use App\Http\Controllers\AssessmentJoinController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InternshipRegistrationController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilingFormController;
use App\Http\Controllers\RayaChatController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\TicketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Files for search engines and AI assistants (robots, sitemaps, llms.txt, ai.txt, RSS, OpenSearch, IndexNow)
Route::controller(SeoController::class)->group(function () {
    Route::get('/robots.txt', 'robots')->name('robots');
    Route::get('/sitemap.xml', 'sitemapIndex')->name('sitemap');
    Route::get('/sitemap/{name}.xml', 'sitemap')->where('name', '[a-z]+')->name('sitemap.part');
    Route::get('/llms.txt', 'llms')->name('llms');
    Route::get('/llms-full.txt', 'llmsFull')->name('llms.full');
    Route::get('/ai.txt', 'aiTxt')->name('ai.txt');
    Route::get('/.well-known/ai.txt', 'aiTxt');
    Route::get('/feed.xml', 'feed')->name('feed');
    Route::get('/opensearch.xml', 'opensearch')->name('opensearch');
    Route::get('/indexnow.txt', 'indexNowKey');
});

// Public routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::get('/register/maganghub', [InternshipRegistrationController::class, 'showRegister'])->name('internship.show');
Route::post('/register/maganghub', [InternshipRegistrationController::class, 'register'])->middleware('throttle:register')->name('internship.register');
// Employees sign in with their Raycorp SSO account.
Route::middleware('guest')->controller(SsoController::class)->group(function () {
    Route::get('/karyawan', 'page')->name('employee.sso');
    Route::get('/auth/sso/redirect', 'redirect')->middleware('throttle:300,1')->name('sso.redirect');
    Route::get('/auth/sso/callback', 'callback')->middleware('throttle:300,1')->name('sso.callback');
});
// Participants type the organiser's code here; an invite link /assessment?kode=XXXX fills it in.
Route::get('/assessment', [AssessmentJoinController::class, 'show'])->middleware('throttle:120,1')->name('assessment.join');
Route::post('/assessment', [AssessmentJoinController::class, 'join'])->middleware('throttle:60,1')->name('assessment.join.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/courses', [CourseController::class, 'index'])->name('course.index');
Route::get('/course/{slug}', [CourseController::class, 'show'])->name('course.show');
Route::get('/course/{slug}/lesson/{lesson}', [LessonController::class, 'show'])->name('course.lesson');
Route::middleware('auth')->group(function () {
    Route::get('/course/{slug}/learn', [LessonController::class, 'learn'])->name('course.learn');
    Route::get('/course/{slug}/pengenalan', [LessonController::class, 'intro'])->name('course.intro');
    Route::post('/course/{slug}/lesson/{lesson}/complete', [LessonController::class, 'complete'])->name('course.lesson.complete');
    Route::get('/course/{slug}/lesson/{lesson}/pdf', [LessonController::class, 'pdf'])->middleware('throttle:30,1')->name('course.lesson.pdf');
    Route::post('/course/{slug}/lesson/{lesson}/progress', [LessonController::class, 'ping'])->middleware('throttle:30,1')->name('course.lesson.progress');
    // Per-section pre-test and post-test, one question at a time with a server-side timer
    Route::controller(TestController::class)->prefix('/course/{slug}/bab/{section}/{kind}')->whereIn('kind', ['pre', 'post'])->group(function () {
        Route::get('/', 'show')->name('course.test');
        Route::post('/start', 'start')->name('course.test.start');
        Route::post('/answer', 'answer')->name('course.test.answer');
    });
    Route::get('/course/{slug}/completed', [LessonController::class, 'completed'])->name('course.completed');
    // Assessment: a room with the parts' hours, and one full-screen page per part that talks JSON.
    Route::controller(AssessmentExamController::class)->prefix('/assessment/{slug}')->group(function () {
        Route::get('/', 'room')->name('assessment.room');
        Route::get('/bagian/{section}', 'exam')->name('assessment.exam');
        Route::get('/bagian/{section}/status', 'state')->name('assessment.state');
        Route::post('/bagian/{section}/mulai', 'start')->name('assessment.start');
        Route::post('/bagian/{section}/jawab', 'answer')->middleware('throttle:120,1')->name('assessment.answer');
        Route::post('/bagian/{section}/pelanggaran', 'violation')->middleware('throttle:30,1')->name('assessment.violation');
    });
    Route::controller(ProfilingFormController::class)->prefix('/assessment/{slug}/profil/{section}')->group(function () {
        Route::get('/', 'show')->name('assessment.profile');
        Route::post('/', 'save')->middleware('throttle:60,1')->name('assessment.profile.save');
    });
});
Route::post('/course/{slug}/enroll', [CourseController::class, 'enroll'])->middleware('throttle:10,1')->name('course.enroll');
// Events: anyone can look; signing up needs an account so name and email come from the profile.
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/sebelumnya', [EventController::class, 'past'])->name('events.past');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{event}/daftar', [EventController::class, 'join'])->name('events.join');
Route::middleware('auth')->controller(EventController::class)->group(function () {
    Route::post('/events/{event}/daftar', 'register')->middleware('throttle:10,1')->name('events.register');
    Route::delete('/events/{event}/daftar', 'cancel')->name('events.cancel');
    Route::get('/events/{event}/berhasil', 'success')->name('events.success');
});
// Tickets: the QR opens the ticket page; event staff check people in from it.
Route::get('/tiket/{registration}', [TicketController::class, 'show'])->middleware('throttle:60,1')->name('tickets.show');
Route::middleware('auth')->controller(TicketController::class)->group(function () {
    Route::get('/tiket/{registration}/unduh', 'download')->name('tickets.download');
    Route::middleware('can:manage events')->group(function () {
        Route::post('/tiket/{registration}/hadir', 'checkIn')->name('tickets.checkin');
        Route::get('/cek-tiket', 'lookup')->name('tickets.lookup');
    });
});
Route::get('/article/{slug}', [HomeController::class, 'showArticle'])->name('article.show');
Route::get('/articles', [ArticleController::class, 'index'])->name('article.index');
Route::get('/articles/category/{slug}', [ArticleController::class, 'showByCategory'])->name('article.category');
Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/schools', [SchoolController::class, 'index'])->name('school.index');
Route::get('/schools/{slug}', [SchoolController::class, 'show'])->name('school.show');
Route::get('/experts', [SchoolController::class, 'experts'])->name('experts.index');
Route::post('/raya/chat', [RayaChatController::class, 'chat'])->middleware('throttle:raya')->name('raya.chat');

// Midtrans payment routes
// Each checkout calls Midtrans, so one person can't hammer it.
Route::post('/payment/checkout/{course}', [PaymentController::class, 'checkout'])->middleware('throttle:10,1')->name('payment.checkout');
Route::post('/payment/voucher/{course}', [PaymentController::class, 'voucher'])->middleware(['auth', 'throttle:20,1'])->name('payment.voucher');
Route::post('/payment/complete/{enrollment}', [PaymentController::class, 'complete'])->name('payment.complete')->middleware('auth');
Route::post('/payment/notification', [PaymentController::class, 'notification'])->middleware('throttle:60,1')->name('payment.notification');
Route::get('/payment/finish', [PaymentController::class, 'finish'])->name('payment.finish');
Route::get('/payment/unfinish', [PaymentController::class, 'unfinish'])->name('payment.unfinish');
Route::get('/payment/error', [PaymentController::class, 'error'])->name('payment.error');

// Tag browsing routes
// Tags are listed in the article sidebar; the old topics page sends visitors there.
Route::redirect('/articles/tags', '/articles', 301)->name('tag.index');
Route::get('/articles/tag/{tag:slug}', [ArticleController::class, 'showByTag'])->name('tag.show');

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/assessment', [DashboardController::class, 'assessments'])->name('dashboard.assessments');
    Route::get('/dashboard/kelas', [DashboardController::class, 'courses'])->name('dashboard.courses');
    Route::get('/dashboard/tiket', [DashboardController::class, 'tickets'])->name('dashboard.tickets');

    // Profile management routes
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::put('/profile/origin', [ProfileController::class, 'updateOrigin'])->name('profile.origin');
    Route::get('/profile/change-password', [ProfileController::class, 'changePassword'])->name('profile.change-password');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:10,1')->name('profile.update-password');

    Route::post('/attachments', function (Request $request) {
        $request->validate([
            // No SVG: it can carry scripts that would run on this domain.
            'attachment' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ]);

        $path = $request->file('attachment')->store('trix-attachments', 'public');

        return [
            'image_url' => '/storage/'.$path,
        ];
    })->middleware('admin')->name('attachments.store');
});

// ═══════════════════════════════════════════════════════════════
// ADMIN ROUTES - HANYA UNTUK ADMIN & SUPER-ADMIN
// ═══════════════════════════════════════════════════════════════
Route::prefix('admin')
    ->middleware(['auth', 'admin']) // PROTEKSI ADMIN
    ->name('admin.')
    ->group(function () {

        // Admin Dashboard
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Course management routes
        Route::middleware(['can:edit courses', 'course.access'])->group(function () {
            Route::resource('courses', AdminCourseController::class);
            Route::get('courses/{course}/learners.csv', [AdminCourseController::class, 'exportLearners'])->name('courses.learners.export');
            Route::put('courses/{course}/publish', [AdminCourseController::class, 'publish'])->middleware('can:publish classes')->name('courses.publish');
            Route::put('courses/{course}/price', [AdminCourseController::class, 'decidePrice'])->middleware('can:publish courses')->name('courses.price');
            Route::put('courses/{course}/feature', [AdminCourseController::class, 'feature'])->middleware('can:publish courses')->name('courses.feature');
        });

        // Schools are the admin's; programs also a pakar's, inside their own schools (checked in the controller).
        Route::middleware('can:manage programs')->group(function () {
            Route::get('programs', [AdminCourseCategoryController::class, 'programs'])->name('programs.index');
            Route::put('course-categories/{course_category}/move/{direction}', [AdminCourseCategoryController::class, 'move'])
                ->whereIn('direction', ['up', 'down'])->middleware('can:edit course categories')->name('course-categories.move');
            Route::resource('course-categories', AdminCourseCategoryController::class)->except(['show'])
                ->middlewareFor('index', 'can:view course categories')
                ->middlewareFor('create', 'can:create course categories')
                ->middlewareFor('destroy', 'can:delete course categories');
        });

        // Assessments (exams that are not classes, e.g. MagangHub): admins only. Parts and questions use the curriculum builder.
        Route::middleware('can:manage assessments')->controller(AdminAssessmentController::class)->group(function () {
            Route::resource('assessments', AdminAssessmentController::class)->except(['show']);
            Route::get('assessments/{assessment}/hasil', 'results')->name('assessments.results');
            Route::get('assessments/{assessment}/analisis', 'analysis')->name('assessments.analysis');
            Route::post('assessments/{assessment}/analisis/ai', 'analysisAi')->name('assessments.analysis.ai');
            Route::get('assessments/{assessment}/analisis/peserta', 'analysisPerson')->name('assessments.analysis.person');
            Route::post('assessments/{assessment}/analisis/tinjauan', 'analysisReview')->name('assessments.analysis.review');
            Route::get('assessments/{assessment}/coba', 'preview')->name('assessments.preview');
            Route::post('assessments/{assessment}/coba', 'previewScore')->middleware('throttle:10,1')->name('assessments.preview.score');
            Route::controller(AssessmentSimulationController::class)->scopeBindings()->prefix('assessments/{assessment}/simulasi')->group(function () {
                Route::get('/', 'room')->name('assessments.simulation');
                Route::post('/ulang', 'reset')->name('assessments.simulation.reset');
                Route::get('/bagian/{section}', 'exam')->name('assessments.simulation.exam');
                Route::get('/bagian/{section}/status', 'state')->name('assessments.simulation.state');
                Route::post('/bagian/{section}/mulai', 'start')->name('assessments.simulation.start');
                Route::post('/bagian/{section}/jawab', 'answer')->name('assessments.simulation.answer');
                Route::post('/bagian/{section}/pelanggaran', 'violation')->name('assessments.simulation.violation');
            });
            Route::get('assessments/{assessment}/pantau', 'live')->name('assessments.live');
            Route::get('assessments/{assessment}/pantau/data', 'liveData')->name('assessments.live.data');
            Route::get('assessments/{assessment}/hasil.csv', 'exportResults')->name('assessments.results.export');
            Route::get('assessments/{assessment}/jawaban', 'answers')->name('assessments.answers');
            Route::get('assessments/{assessment}/jawaban/{user}', 'person')->name('assessments.person');
            Route::post('assessments/{assessment}/kompetensi', 'storeDimension')->name('assessments.dimensions.store');
            Route::post('assessments/{assessment}/kompetensi/human-framework', 'storeFramework')->name('assessments.dimensions.framework');
            Route::put('assessments/{assessment}/bobot', 'updateWeights')->name('assessments.weights');
            Route::put('kompetensi/{dimension}', 'updateDimension')->name('assessments.dimensions.update');
            Route::delete('kompetensi/{dimension}', 'destroyDimension')->name('assessments.dimensions.destroy');
        });

        // Employee Profiling Form: the questions themselves, editable without a programmer.
        Route::middleware('can:manage assessments')->controller(AdminProfilingFormController::class)->prefix('form-profil')->name('profiling.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('unduh', 'export')->name('export');
            Route::post('unggah', 'import')->middleware('throttle:10,1')->name('import');
            Route::post('langkah', 'storeStep')->name('steps.store');
            Route::put('langkah/{step}', 'updateStep')->name('steps.update');
            Route::delete('langkah/{step}', 'destroyStep')->name('steps.destroy');
            Route::post('langkah/{step}/pindah/{direction}', 'moveStep')->whereIn('direction', ['up', 'down'])->name('steps.move');
            Route::post('langkah/{step}/pertanyaan', 'storeQuestion')->name('questions.store');
            Route::put('pertanyaan/{question}', 'updateQuestion')->name('questions.update');
            Route::delete('pertanyaan/{question}', 'destroyQuestion')->name('questions.destroy');
            Route::post('pertanyaan/{question}/pindah/{direction}', 'moveQuestion')->whereIn('direction', ['up', 'down'])->name('questions.move');
        });

        Route::middleware('can:manage assessments')->controller(AdminEmployeeController::class)->group(function () {
            Route::get('karyawan', 'index')->name('employees.index');
            Route::post('karyawan', 'store')->name('employees.store');
            Route::get('karyawan/pilihan-user', 'userOptions')->name('employees.user-options');
            Route::post('karyawan/unggah', 'import')->name('employees.import');
            Route::delete('karyawan/{employee}/akun', 'release')->name('employees.release');
            Route::put('karyawan/{employee}/hubung-user', 'link')->name('employees.link');
        });

        // Curriculum builder: sections, lessons and pre/post-test questions of one course
        Route::middleware(['can:edit courses', 'course.access'])->controller(CurriculumController::class)->group(function () {
            Route::get('courses/{course}/curriculum', 'show')->name('curriculum.show');
            Route::put('courses/{course}/curriculum/settings', 'updateSettings')->name('curriculum.settings');
            Route::post('courses/{course}/sections', 'storeSection')->name('sections.store');
            Route::put('sections/{section}', 'updateSection')->name('sections.update');
            Route::post('sections/{section}/free', 'toggleSectionFree')->name('sections.free');
            Route::delete('sections/{section}', 'destroySection')->name('sections.destroy');
            Route::post('sections/{section}/move/{direction}', 'moveSection')->whereIn('direction', ['up', 'down'])->name('sections.move');
            Route::post('sections/{section}/lessons', 'storeLesson')->name('curriculum.lessons.store');
            Route::put('curriculum/lessons/{lesson}', 'updateLesson')->name('curriculum.lessons.update');
            Route::delete('curriculum/lessons/{lesson}', 'destroyLesson')->name('curriculum.lessons.destroy');
            Route::post('curriculum/lessons/{lesson}/move/{direction}', 'moveLesson')->whereIn('direction', ['up', 'down'])->name('curriculum.lessons.move');
            Route::post('sections/{section}/questions/{kind}/import', 'importQuestions')->whereIn('kind', ['pre', 'post'])->name('questions.import');
            Route::post('sections/{section}/questions/{kind}', 'storeQuestion')->whereIn('kind', ['pre', 'post'])->name('questions.store');
            Route::post('sections/{section}/questions/{from}/copy', 'copyQuestions')->whereIn('from', ['pre', 'post'])->name('questions.copy');
            Route::delete('sections/{section}/questions/{kind}', 'destroyAllQuestions')->whereIn('kind', ['pre', 'post'])->name('questions.destroy-all');
            Route::put('questions/{question}', 'updateQuestion')->name('questions.update');
            Route::delete('questions/{question}', 'destroyQuestion')->name('questions.destroy');
            Route::post('questions/{question}/move/{direction}', 'moveQuestion')->whereIn('direction', ['up', 'down'])->name('questions.move');
            Route::put('attempts/{attempt}/review', 'reviewAttempt')->name('attempts.review');

            // Realtime monitoring: who registered/started/finished the test; server-safe polling
            Route::get('courses/{course}/curriculum/monitoring', 'monitoring')->name('curriculum.monitoring');
            Route::get('courses/{course}/curriculum/monitoring/data', 'monitoringData')->name('curriculum.monitoring.data');
            Route::get('courses/{course}/curriculum/monitoring/detail/{user}', 'monitoringDetail')->name('curriculum.monitoring.detail');
            Route::get('courses/{course}/curriculum/monitoring/detail/{user}/data', 'monitoringDetailData')->name('curriculum.monitoring.detail.data');
        });

        // Events and their registrations
        Route::middleware('can:manage events')->group(function () {
            Route::resource('events', AdminEventController::class)->except(['show']);
            Route::get('events/{event}/peserta', [AdminEventController::class, 'registrations'])->name('events.registrations');
            Route::post('events/{event}/salin', [AdminEventController::class, 'duplicate'])->name('events.duplicate');
            Route::get('scan-tiket', [AdminEventController::class, 'scanPicker'])->name('events.scan-picker');
            Route::get('events/{event}/scan', [AdminEventController::class, 'scanner'])->name('events.scan');
            Route::post('events/{event}/scan', [AdminEventController::class, 'scanCheckIn'])->middleware('throttle:120,1')->name('events.scan.checkin');
            Route::get('events/{event}/peserta.csv', [AdminEventController::class, 'exportRegistrations'])->name('events.registrations.export');
            Route::delete('event-registrations/{registration}', [AdminEventController::class, 'destroyRegistration'])->name('events.registrations.destroy');
        });

        // User management
        Route::middleware('can:view users')->group(function () {
            // Viewing the list is not enough to add, change or remove accounts.
            Route::resource('users', AdminUserController::class)
                ->middlewareFor(['create', 'store'], 'can:create users')
                ->middlewareFor(['edit', 'update'], 'can:edit users')
                ->middlewareFor('destroy', 'can:delete users');
            Route::get('institusi', [AdminInstitutionController::class, 'index'])->name('institutions.index');
            Route::middleware('can:edit users')->controller(AdminInstitutionController::class)->group(function () {
                Route::post('institusi', 'store')->name('institutions.store');
                Route::post('institusi/gabung', 'merge')->name('institutions.merge');
                Route::put('institusi/{institution}', 'update')->name('institutions.update');
            });
        });

        // Payment management
        Route::middleware('can:manage enrollments')->group(function () {
            Route::get('payments', [AdminPaymentController::class, 'index'])->name('payments.index');
            Route::post('payments/approve/{id}', [AdminPaymentController::class, 'approve'])->name('payments.approve');
            Route::put('vouchers/{voucher}/approve', [AdminVoucherController::class, 'approve'])->name('vouchers.approve');
        });
        Route::resource('vouchers', AdminVoucherController::class)->except(['show'])->middleware('can:manage vouchers');

        // Article management
        Route::middleware('can:view articles')->group(function () {
            Route::resource('articles', AdminArticleController::class)
                ->middlewareFor(['create', 'store'], 'can:create articles')
                ->middlewareFor(['edit', 'update'], 'can:edit articles')
                ->middlewareFor('destroy', 'can:delete articles');
            Route::post('articles/{id}/publish', [AdminArticleController::class, 'publish'])->middleware('can:publish articles')->name('articles.publish');
            Route::post('articles/{id}/unschedule', [AdminArticleController::class, 'unschedule'])->middleware('can:publish articles')->name('articles.unschedule');
        });

        // Hero slider management
        Route::middleware('can:view articles')->group(function () {
            Route::get('hero-slider', [AdminHeroSliderController::class, 'index'])->name('hero-slider.index');
            Route::post('hero-slider', [AdminHeroSliderController::class, 'update'])->name('hero-slider.update');
            Route::delete('hero-slider/{article}', [AdminHeroSliderController::class, 'remove'])->name('hero-slider.remove');
        });

        // Article category management
        Route::middleware('can:view article categories')->group(function () {
            Route::resource('article-categories', AdminArticleCategoryController::class)->except(['show'])
                ->middlewareFor(['create', 'store'], 'can:create article categories')
                ->middlewareFor(['edit', 'update'], 'can:edit article categories')
                ->middlewareFor('destroy', 'can:delete article categories');
        });

        // Tag management
        Route::middleware('can:view tags')->group(function () {
            Route::resource('tags', AdminTagController::class)->except(['show'])
                ->middlewareFor(['create', 'store'], 'can:create tags')
                ->middlewareFor(['edit', 'update'], 'can:edit tags')
                ->middlewareFor('destroy', 'can:delete tags');
        });

        // Site settings management
        Route::middleware('can:manage site settings')->group(function () {
            Route::get('site-settings', [SiteSettingsController::class, 'index'])->name('site-settings.index');
            Route::put('site-settings', [SiteSettingsController::class, 'update'])->name('site-settings.update');
            Route::get('pengaturan-ujian', [SiteSettingsController::class, 'exam'])->name('exam-settings.index');
            Route::put('pengaturan-ujian', [SiteSettingsController::class, 'updateExam'])->name('exam-settings.update');

            Route::controller(AdminHomepageController::class)->prefix('beranda')->name('homepage.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::put('teks', 'intro')->name('intro');
                Route::get('slide/baru', 'create')->name('slides.create');
                Route::post('slide', 'store')->name('slides.store');
                Route::get('slide/{slide}', 'edit')->whereNumber('slide')->name('slides.edit');
                Route::put('slide/{slide}', 'update')->whereNumber('slide')->name('slides.update');
                Route::post('slide/{slide}/{direction}', 'move')->whereNumber('slide')->whereIn('direction', ['up', 'down'])->name('slides.move');
                Route::delete('slide/{slide}', 'destroy')->whereNumber('slide')->name('slides.destroy');
                Route::get('faq', 'faq')->name('faq');
                Route::put('faq', 'saveFaq')->name('faq.save');
                Route::get('faq/unduh', 'exportFaq')->name('faq.export');
                Route::post('faq/unggah', 'importFaq')->middleware('throttle:10,1')->name('faq.import');
            });
        });

        // Share Domains Management
        Route::middleware('can:view share domains')->group(function () {
            Route::resource('share-domains', ShareDomainController::class)
                ->middlewareFor(['create', 'store'], 'can:create share domains')
                ->middlewareFor(['edit', 'update'], 'can:edit share domains')
                ->middlewareFor('destroy', 'can:delete share domains');

            Route::patch('share-domains/{id}/activate', [ShareDomainController::class, 'activate'])
                ->middleware('can:edit share domains')->name('share-domains.activate');

            Route::patch('share-domains/{id}/deactivate', [ShareDomainController::class, 'deactivate'])
                ->middleware('can:edit share domains')->name('share-domains.deactivate');
        });

        // Role and permission management
        Route::middleware('can:manage roles and permissions')->group(function () {
            Route::resource('roles', RoleController::class)->except(['show']);
            Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
        });
    });
