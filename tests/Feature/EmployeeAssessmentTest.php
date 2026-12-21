<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Employee;
use App\Models\ProfilingResponse;
use App\Models\QuizAttempt;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function assessment(): Course
    {
        return Course::create([
            'title' => 'Annual Human Assessment', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0,
            'is_assessment' => true, 'is_published' => true, 'for_employees' => true, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'level' => 'Beginner',
        ]);
    }

    public function test_employee_signs_in_with_sso_and_lands_enrolled(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $course = $this->assessment();
        $siti = Employee::create(['code' => '10234', 'name' => 'Siti Contoh', 'email' => 'siti@raycorp.test', 'company' => 'PT Contoh', 'division' => 'Produksi']);
        config(['services.ssoraycorp' => ['issuer' => 'https://sso.test', 'client_id' => 'rayacademy', 'client_secret' => 's3cret', 'redirect_uri' => 'https://rayacademy.test/auth/sso/callback']]);

        // A real RSA key signs the id_token, so the JWK-to-PEM conversion and the signature check run for real.
        // The tiny config file lets PHP on Windows make a key without a system openssl.cnf.
        $cnf = tempnam(sys_get_temp_dir(), 'ossl');
        file_put_contents($cnf, "[req]\ndistinguished_name=dn\n[dn]\n");
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'config' => $cnf]);
        $rsa = openssl_pkey_get_details($key)['rsa'];
        $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $email = 'siti@raycorp.test';
        // Raycorp SSO leaves nonce out of its tokens (it isn't in its claims_supported); null mimics that.
        $idToken = function (?string $nonce) use ($key, $b64) {
            $head = $b64(json_encode(['alg' => 'RS256', 'kid' => 'k1']));
            $body = $b64(json_encode(['iss' => 'https://sso.test', 'aud' => 'rayacademy', 'exp' => time() + 300, 'sub' => 'u-siti'] + array_filter(['nonce' => $nonce])));
            openssl_sign("$head.$body", $sig, $key, OPENSSL_ALGO_SHA256);

            return "$head.$body.".$b64($sig);
        };
        $sub = 'u-siti';
        $sendIdToken = true;
        Http::fake(function ($request) use (&$email, &$sub, &$sendIdToken, $idToken, $rsa, $b64) {
            return match (true) {
                str_ends_with($request->url(), '/oauth/token') => Http::response(['access_token' => 'at'] + ($sendIdToken ? ['id_token' => $idToken(session('sso_test_nonce') ?: null)] : [])),
                str_ends_with($request->url(), '/oauth/userinfo') => Http::response(['email' => $email, 'name' => 'Siti', 'sub' => $sub]),
                str_ends_with($request->url(), '/oauth/jwks') => Http::response(['keys' => [
                    ['kty' => 'RSA', 'kid' => 'other', 'n' => $b64(str_repeat("\x01", 256)), 'e' => 'AQAB'],
                    ['kty' => 'RSA', 'kid' => 'k1', 'n' => $b64($rsa['n']), 'e' => $b64($rsa['e'])],
                ]]),
            };
        });
        $signIn = function () {
            $this->get(route('sso.redirect'))->assertRedirectContains('https://sso.test/oauth/authorize?')->assertRedirectContains('code_challenge_method=S256');
            session(['sso_test_nonce' => session('sso_nonce')]);

            return $this->get(route('sso.callback', ['code' => 'c', 'state' => session('sso_state')]));
        };

        $this->get(route('employee.sso'))->assertOk()->assertSee('Masuk dengan akun Raycorp');

        // A state that doesn't match, or an email HR doesn't have, never signs anyone in.
        $this->get(route('sso.redirect'));
        $this->get(route('sso.callback', ['code' => 'c', 'state' => 'palsu']))->assertSessionHasErrors('sso');
        $email = 'orang.lain@luar.test';
        $signIn()->assertSessionHasErrors('sso');
        $this->assertGuest();

        // A profile for someone other than the person the id_token names is refused, even with a known email.
        [$email, $sub] = ['siti@raycorp.test', 'u-lain'];
        $signIn()->assertSessionHasErrors('sso');
        $this->assertGuest();

        // A nonce that is sent must match this sign-in.
        $sub = 'u-siti';
        $this->get(route('sso.redirect'));
        session(['sso_test_nonce' => 'nonce-lain']);
        $this->get(route('sso.callback', ['code' => 'c', 'state' => session('sso_state')]))->assertSessionHasErrors('sso');
        $this->assertGuest();

        // A token reply without an id_token signs in through userinfo.
        $this->get(route('sso.redirect'));
        session(['sso_test_nonce' => '']);
        $sendIdToken = false;
        $this->get(route('sso.callback', ['code' => 'c', 'state' => session('sso_state')]))->assertRedirect('/dashboard');
        auth()->logout();
        $sendIdToken = true;

        // Like Raycorp SSO: no nonce in the token, state and PKCE still guard the sign-in.
        $this->get(route('sso.redirect'));
        session(['sso_test_nonce' => '']);
        $this->get(route('sso.callback', ['code' => 'c', 'state' => session('sso_state')]))->assertRedirect('/dashboard');
        $user = User::where('username', '10234')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, $siti->fresh()->user_id);
        $this->assertTrue($user->enrollments()->where('course_id', $course->id)->where('payment_status', 'completed')->exists());

        // Signing in again reuses the same account.
        auth()->logout();
        $signIn()->assertRedirect('/dashboard');
        $this->assertSame(1, User::where('email', 'siti@raycorp.test')->count());

        // Someone signed up with Budi's office email first: SSO hands the account to Budi and the old password stops working.
        auth()->logout();
        Employee::create(['code' => '10235', 'name' => 'Budi Contoh', 'email' => 'budi@raycorp.test', 'company' => 'PT Contoh', 'division' => 'Gudang']);
        $squatter = User::create(['name' => 'Bukan Budi', 'username' => 'bukanbudi', 'email' => 'budi@raycorp.test', 'password' => 'Rahasia123!']);
        $squatter->assignRole('student');
        $email = 'budi@raycorp.test';
        $signIn()->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($squatter);
        $this->assertFalse(Hash::check('Rahasia123!', $squatter->fresh()->password));
    }

    public function test_admin_can_manually_create_an_employee_linked_to_an_existing_user(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $course = $this->assessment();
        $admin = User::factory()->create(['username' => 'admin1'])->assignRole('admin');
        $account = User::factory()->create([
            'name' => 'Dewi Contoh', 'username' => 'dewi20001', 'email' => 'dewi@contoh.test',
            'password' => Hash::make('rahasia123'),
        ]);
        $passwordBefore = $account->password;
        $usersBefore = User::count();
        $this->actingAs($admin);
        $this->getJson(route('admin.employees.user-options', ['q' => 'dewi20001']))
            ->assertOk()->assertJsonPath('users.0.id', $account->id)->assertJsonPath('users.0.username', 'dewi20001');

        $this->from(route('admin.employees.index'));
        $this->post(route('admin.employees.store'), [
            'user_id' => $account->id, 'code' => '20001',
            'company' => 'PT Contoh', 'division' => 'QC',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.employees.index'));

        $employee = Employee::where('code', '20001')->sole();
        $this->assertSame($account->id, $employee->user_id);
        $this->assertSame('Dewi Contoh', $employee->name);
        $this->assertSame('dewi@contoh.test', $employee->email);
        $this->assertSame($usersBefore, User::count());
        $this->assertSame($passwordBefore, $account->fresh()->password);
        $this->assertTrue($account->enrollments()->where('course_id', $course->id)->where('payment_status', 'completed')->exists());

        // The same account cannot be linked again.
        $this->post(route('admin.employees.store'), [
            'user_id' => $account->id, 'code' => '20002',
        ])->assertSessionHasErrors('user_id');
        $this->getJson(route('admin.employees.user-options', ['q' => 'dewi20001']))
            ->assertOk()->assertJsonPath('users.0.employee_exists', true);

        auth()->logout();
        $this->post(route('login'), ['login' => 'dewi20001', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($account);
    }

    public function test_admin_can_link_an_unclaimed_employee_to_an_existing_user(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $course = $this->assessment();
        $admin = User::factory()->create(['username' => 'admin1'])->assignRole('admin');
        $account = User::factory()->create([
            'name' => 'Rina Contoh', 'username' => '30001', 'email' => 'rina@contoh.test',
        ]);
        $hr = Employee::create([
            'code' => '30001', 'name' => 'RINA CONTOH', 'email' => 'rina.lama@contoh.test',
            'company' => 'PT Contoh', 'division' => 'Produksi',
        ]);
        $this->actingAs($admin);

        $this->getJson(route('admin.employees.user-options', ['employee_id' => $hr->id]))
            ->assertOk()->assertJsonPath('users.0.id', $account->id)
            ->assertJsonPath('users.0.suggestion', 'Username = ID karyawan');

        $this->from(route('admin.employees.index', ['status' => 'belum']));
        $this->put(route('admin.employees.link', $hr), [
            'user_id' => $account->id, 'sync_email' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.employees.index', ['status' => 'belum']));

        $hr->refresh();
        $this->assertSame($account->id, $hr->user_id);
        $this->assertSame('rina@contoh.test', $hr->email);
        $this->assertNotNull($hr->claimed_at);
        $this->assertTrue($account->enrollments()->where('course_id', $course->id)->where('payment_status', 'completed')->exists());
        $this->assertSame('RINA CONTOH', $hr->name);

        // Already claimed: linking again is refused server-side.
        $other = User::factory()->create(['username' => 'oranglain']);
        $this->put(route('admin.employees.link', $hr), ['user_id' => $other->id])
            ->assertSessionHasErrors('user_id');
    }

    public function test_sso_signs_in_an_employee_linked_to_an_account_with_a_different_hr_email(): void
    {
        $this->seed(RolePermissionSeeder::class);
        config(['services.ssoraycorp' => ['issuer' => 'https://sso.test', 'client_id' => 'rayacademy', 'client_secret' => 's3cret', 'redirect_uri' => 'https://rayacademy.test/auth/sso/callback']]);
        $account = User::factory()->create(['name' => 'Rina Contoh', 'username' => '30002', 'email' => 'rina@contoh.test'])->assignRole('student');
        $employee = Employee::create([
            'code' => '30002', 'name' => 'RINA CONTOH', 'email' => 'rina.lama@contoh.test',
            'company' => 'PT Contoh', 'division' => 'Produksi', 'user_id' => $account->id, 'claimed_at' => now(),
        ]);
        Http::fake(function ($request) {
            return match (true) {
                str_ends_with($request->url(), '/oauth/token') => Http::response(['access_token' => 'at']),
                str_ends_with($request->url(), '/oauth/userinfo') => Http::response(['email' => 'rina@contoh.test']),
                default => Http::response([]),
            };
        });

        $this->get(route('sso.redirect'));
        $this->get(route('sso.callback', ['code' => 'c', 'state' => session('sso_state')]))->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($account);
        $this->assertSame($account->id, $employee->fresh()->user_id);
    }

    /** A link in Data Karyawan must never let someone sign in to another person's staff account through SSO. */
    public function test_sso_opens_a_linked_staff_account_only_for_its_own_email(): void
    {
        $this->seed(RolePermissionSeeder::class);
        config(['services.ssoraycorp' => ['issuer' => 'https://sso.test', 'client_id' => 'x', 'client_secret' => 'y', 'redirect_uri' => 'https://rayacademy.test/auth/sso/callback']]);
        $super = User::factory()->create(['username' => 'boss', 'email' => 'boss@contoh.test'])->assignRole('Super-Admin');
        $admin = User::factory()->create(['username' => 'adminbiasa', 'email' => 'admin@pribadi.test'])->assignRole('admin');
        $writer = User::factory()->create(['username' => 'hagi', 'email' => 'hagi@raycorp.test'])->assignRole('admin');
        $row = fn (string $code, string $email) => Employee::create(['code' => $code, 'name' => "K$code", 'email' => $email, 'company' => 'PT', 'division' => 'IT']);
        $own = $row('90001', 'admin@raycorp.test');
        $hagi = $row('90002', 'hagi@raycorp.test');
        $ssoEmail = '';
        Http::fake(function ($r) use (&$ssoEmail) {
            return match (true) {
                str_ends_with($r->url(), '/oauth/token') => Http::response(['access_token' => 'at']),
                str_ends_with($r->url(), '/oauth/userinfo') => Http::response(['email' => $ssoEmail]),
                default => Http::response([]),
            };
        });
        $sso = function (string $email) use (&$ssoEmail) {
            $ssoEmail = $email;
            $this->get(route('sso.redirect'));

            return $this->get(route('sso.callback', ['code' => 'c', 'state' => session('sso_state')]));
        };

        // The Super-Admin is neither offered nor accepted.
        $this->actingAs($admin);
        $this->getJson(route('admin.employees.user-options', ['q' => 'boss']))->assertJsonCount(0, 'users');
        $this->put(route('admin.employees.link', $own), ['user_id' => $super->id])->assertSessionHasErrors('user_id');
        $this->post(route('admin.employees.store'), ['user_id' => $super->id, 'code' => '90009'])->assertSessionHasErrors('user_id');

        // An admin account linked to an HR row with another email does not open through SSO.
        $this->put(route('admin.employees.link', $own), ['user_id' => $writer->id])->assertSessionHasNoErrors();
        auth()->logout();
        $sso('admin@raycorp.test')->assertSessionHasErrors('sso');
        $this->assertGuest();

        // An admin who is also an employee with the same email (Hagi) signs in to his own account.
        $own->update(['user_id' => null, 'claimed_at' => null]);
        $hagi->update(['user_id' => $writer->id, 'claimed_at' => now()]);
        $sso('hagi@raycorp.test')->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($writer);
    }

    public function test_profiling_form_is_saved_step_by_step_and_admins_can_read_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(now()->setTime(14, 35));
        $course = $this->assessment();
        $form = CourseSection::create(['course_id' => $course->id, 'title' => 'Employee Profiling Form', 'order' => 1, 'is_profiling' => true,
            'opens_at' => now()->setTime(14, 30), 'closes_at' => now()->setTime(14, 45)]);
        $user = User::factory()->create(['username' => 'budi'])->assignRole('student');
        Employee::enroll([$user->id]);
        $this->actingAs($user);
        $url = fn (array $q = []) => route('assessment.profile', [$course->slug, $form] + $q);

        $this->get(route('assessment.room', $course->slug))->assertOk()->assertSee('Mulai isi form')->assertSee('30 pertanyaan');
        $this->get($url())->assertOk()->assertSee('Ini bukan ujian')->assertSee('Di bagian mana Anda bekerja saat ini?');

        // A step can't be skipped, answers must come from the list, and "Lainnya" carries its own text.
        $this->post(route('assessment.profile.save', [$course->slug, $form]), ['step' => 3])->assertStatus(409);
        $this->post(route('assessment.profile.save', [$course->slug, $form]), ['step' => 0, 'q01' => 'Bagian palsu', 'q02' => 'Operator', 'q03' => '1-2 tahun'])
            ->assertSessionHasErrors('q01');
        $this->post(route('assessment.profile.save', [$course->slug, $form]), ['step' => 0, 'q01' => 'Lainnya', 'q01_lainnya' => 'Maintenance', 'q02' => 'Operator', 'q03' => '1-2 tahun'])
            ->assertRedirect($url(['langkah' => 1]));

        // Pick at most three where the form says so.
        $answers = ProfilingResponse::sections();
        $fill = function (int $step) use ($answers) {
            $data = ['step' => $step];
            foreach ($answers[$step]['questions'] as $q) {
                $data[$q['id']] = match ($q['type']) {
                    'select', 'radio' => $q['options'][0],
                    'checks' => array_slice($q['options'], 0, 2),
                    'matrix' => array_fill(0, count($q['rows']), (string) array_key_first($q['cols'])),
                    default => 'Jawaban langkah '.$step,
                };
            }

            return $data;
        };
        foreach (range(1, 7) as $step) {
            if ($step === 4) {
                $tooMany = $fill(4);
                $tooMany['q15'] = array_slice($answers[4]['questions'][2]['options'], 0, 4);
                $this->post(route('assessment.profile.save', [$course->slug, $form]), $tooMany)->assertSessionHasErrors('q15');
            }
            $this->post(route('assessment.profile.save', [$course->slug, $form]), $fill($step))->assertSessionHasNoErrors();
        }
        $response = ProfilingResponse::firstOrFail();
        $this->assertNotNull($response->submitted_at);
        $this->assertSame('Lainnya: Maintenance', $response->answerFor($answers[0]['questions'][0]));
        $this->get($url())->assertRedirect(route('assessment.room', $course->slug));

        // An admin reads it per person; the list shows it as sent.
        $admin = User::factory()->create(['username' => 'admin1'])->assignRole('admin');
        $this->actingAs($admin);
        $this->get(route('admin.assessments.answers', $course))->assertOk()->assertSee($user->name)->assertSee('Terkirim');
        $this->get(route('admin.assessments.person', [$course, $user]))->assertOk()
            ->assertSee('Lainnya: Maintenance')->assertSee('Microsoft Excel')->assertSee('Jawaban langkah 7');
        $this->getJson(route('admin.assessments.live.data', $course))->assertOk()->assertJsonPath('sections.0.done', 1);
    }

    public function test_admin_uploads_the_hr_list_and_multiple_choice_needs_exactly_three(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'admin1'])->assignRole('admin');
        $this->actingAs($admin);

        $csv = "ID karyawan;Nama;Email;No. HP;Status;Perusahaan;Divisi\n10001;Andi Contoh;;0812;Aktif;PT A;Gudang\n10002;Bela Contoh;;;Nonaktif;PT A;QC\n";
        $file = UploadedFile::fake()->createWithContent('karyawan.csv', $csv);
        $this->post(route('admin.employees.import'), ['file' => $file])->assertSessionHas('success');
        $this->assertSame(['10001'], Employee::pluck('code')->all());
        $this->assertSame('Gudang', Employee::first()->division);
        $this->get(route('admin.employees.index'))->assertOk()->assertSee('Andi Contoh')->assertSee('Belum daftar');

        // Multiple choice in an assessment: six options, pick exactly three; essays get four minutes.
        $this->travelTo(now()->setTime(15, 50));
        $course = $this->assessment();
        $part = CourseSection::create(['course_id' => $course->id, 'title' => 'Multiple Choice', 'order' => 1,
            'opens_at' => now()->setTime(15, 45), 'closes_at' => now()->setTime(16, 25)]);
        foreach ([1, 2] as $n) {
            $q = $part->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'multiple', 'question' => "Soal $n", 'order' => $n]);
            $q->options()->createMany(collect(range(1, 6))->map(fn ($i) => ['text' => "Opsi $i", 'is_correct' => $i <= 3])->all());
        }
        $essay = $part->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'essay', 'question' => 'Kasus', 'order' => 3]);
        $this->assertSame(240, QuizAttempt::secondsFor($essay));

        $user = User::factory()->create(['username' => 'cici'])->assignRole('student');
        Employee::enroll([$user->id]);
        $this->actingAs($user);
        $urls = fn (string $a) => route('assessment.'.$a, [$course->slug, $part]);
        $start = $this->postJson($urls('start'))->assertJsonPath('question.picks', 3);
        $ids = collect($start->json('question.options'))->pluck('id');

        $next = $this->postJson($urls('answer'), ['index' => 0, 'answer' => $ids->all()]);
        $this->postJson($urls('answer'), ['index' => 1, 'answer' => collect($next->json('question.options'))->pluck('id')->take(3)->all()]);
        $answers = QuizAttempt::firstOrFail()->answers;
        $this->assertNull(array_values($answers)[0]);
        $this->assertCount(3, array_values($answers)[1]);
    }

    public function test_instruction_pages_of_a_part_show_before_it_starts(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(now()->setTime(15, 0));
        $course = $this->assessment();
        $part = CourseSection::create(['course_id' => $course->id, 'title' => 'Single Choice', 'order' => 1,
            'opens_at' => now()->setTime(14, 45), 'closes_at' => now()->setTime(15, 25)]);
        $part->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'single', 'question' => 'Soal?', 'order' => 1]);
        $part->lessons()->create(['course_id' => $course->id, 'title' => 'Baca dulu', 'type' => 'text', 'content' => '<p>Kerjakan dengan teliti.</p>', 'order' => 1]);
        Storage::disk('local')->put('lesson-pdfs/petunjuk.pdf', '%PDF-1.4 test');
        $pdf = $part->lessons()->create(['course_id' => $course->id, 'title' => 'Petunjuk', 'type' => 'pdf', 'pdf_path' => 'lesson-pdfs/petunjuk.pdf', 'order' => 2]);
        $user = User::factory()->create(['username' => 'rina'])->assignRole('student');
        Employee::enroll([$user->id]);
        $this->actingAs($user);

        $this->get(route('assessment.exam', [$course->slug, $part]))->assertOk()->assertSee('Baca dulu')->assertSee('Kerjakan dengan teliti.')->assertSee('Buka petunjuk (PDF)');
        $this->get(route('course.lesson.pdf', [$course->slug, $pdf]))->assertOk();

        // The next part in the same window waits for this one, and so do its pages; the admin may open them any time.
        $second = CourseSection::create(['course_id' => $course->id, 'title' => 'Multiple Choice', 'order' => 2,
            'opens_at' => now()->setTime(14, 45), 'closes_at' => now()->setTime(15, 25)]);
        $second->questions()->create(['course_id' => $course->id, 'kind' => 'post', 'type' => 'single', 'question' => 'Soal 2?', 'order' => 1]);
        $laterPdf = $second->lessons()->create(['course_id' => $course->id, 'title' => 'Petunjuk 2', 'type' => 'pdf', 'pdf_path' => 'lesson-pdfs/petunjuk.pdf', 'order' => 1]);
        $this->get(route('course.lesson.pdf', [$course->slug, $laterPdf]))->assertForbidden();
        $this->actingAs(User::factory()->create(['username' => 'pdfadmin'])->assignRole('admin'))
            ->get(route('course.lesson.pdf', [$course->slug, $laterPdf]))->assertOk();
    }

    public function test_human_framework_adds_the_twelve_dimensions_once_without_weights(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $course = $this->assessment();
        $course->dimensions()->create(['name' => 'D08 Problem Solving', 'weight' => 40]);
        $this->actingAs(User::factory()->create(['username' => 'admin'])->assignRole('admin'));

        $this->post(route('admin.assessments.dimensions.framework', $course))->assertSessionHas('success');
        $this->post(route('admin.assessments.dimensions.framework', $course));

        $this->assertSame(12, $course->dimensions()->count());
        $this->assertSame(40, $course->dimensions()->sum('weight'));
        $this->assertSame(3, $course->dimensions()->where('pillar', 'Smart Human')->count());
        $this->get(route('admin.curriculum.show', [$course, 'tab' => 'kompetensi']))->assertOk()->assertSee('Indikator: Kejujuran')->assertSee('Bagi rata');

        // All weights are saved together and must come to 100%, or all 0 for a plain average.
        $ids = $course->dimensions()->orderBy('id')->pluck('id');
        $this->put(route('admin.assessments.weights', $course), ['weights' => $ids->mapWithKeys(fn ($id) => [$id => 10])->all()])->assertSessionHasErrors('weights');
        $this->assertSame(40, $course->dimensions()->sum('weight'));
        $weights = $ids->mapWithKeys(fn ($id, $i) => [$id => $i < 4 ? 25 : 0])->all();
        $this->put(route('admin.assessments.weights', $course), ['weights' => $weights])->assertSessionHasNoErrors();
        $this->assertSame(100, $course->dimensions()->sum('weight'));
        $this->put(route('admin.assessments.weights', $course), ['weights' => array_map(fn () => 0, $weights)])->assertSessionHasNoErrors();
        $this->assertSame(0, $course->dimensions()->sum('weight'));
    }
}
