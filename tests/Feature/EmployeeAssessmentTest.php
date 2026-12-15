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

    public function test_employee_claims_their_name_with_the_employee_id_and_lands_enrolled(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $course = $this->assessment();
        $siti = Employee::create(['code' => '10234', 'name' => 'Siti Contoh', 'company' => 'PT Contoh', 'division' => 'Produksi']);

        $this->get(route('employee.search', ['nama' => 'sit']))->assertOk()->assertSee('Siti Contoh')->assertSee('Ini saya');
        $this->get(route('employee.search', ['nama' => 'si']))->assertDontSee('Siti Contoh');

        // A wrong ID never creates an account.
        $this->post(route('employee.claim', $siti), ['code' => '99999', 'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('employee.claim', $siti), ['code' => '10234', 'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123'])
            ->assertRedirect('/dashboard');
        $user = User::where('username', '10234')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, $siti->fresh()->user_id);
        $this->assertTrue($user->enrollments()->where('course_id', $course->id)->where('payment_status', 'completed')->exists());

        // The name can't be claimed twice, and the employee ID now signs in.
        auth()->logout();
        $this->post(route('employee.claim', $siti), ['code' => '10234', 'password' => 'Lainlagi123', 'password_confirmation' => 'Lainlagi123'])
            ->assertSessionHasErrors('code');
        $this->post('/login', ['login' => '10234', 'password' => 'Rahasia123'])->assertRedirect('/dashboard');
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
}
