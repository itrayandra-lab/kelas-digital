<?php

namespace Tests\Feature;

use App\Http\Controllers\PaymentController;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PartlyFreeCourseTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private Lesson $freeLesson;

    private Lesson $paidLesson;

    protected function setUp(): void
    {
        parent::setUp();

        $category = CourseCategory::create(['name' => 'Marketing', 'description' => '-']);
        $this->course = Course::create([
            'title' => 'Marketing di Era AI', 'instructor' => 'Tim', 'description' => 'Kelas.', 'course_type' => 'paid',
            'price' => 100000, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'course_category_id' => $category->id, 'level' => 'Beginner',
        ]);
        $free = CourseSection::create(['course_id' => $this->course->id, 'title' => 'Bab gratis', 'order' => 1, 'is_free' => true]);
        $paid = CourseSection::create(['course_id' => $this->course->id, 'title' => 'Bab berbayar', 'order' => 2]);
        $this->freeLesson = $this->lesson($free, 'Materi gratis');
        $this->paidLesson = $this->lesson($paid, 'Materi berbayar');
    }

    private function lesson(CourseSection $section, string $title): Lesson
    {
        return Lesson::create([
            'course_id' => $this->course->id, 'section_id' => $section->id, 'title' => $title, 'type' => 'text',
            'content' => '<p>Isi singkat.</p>', 'order' => 1, 'module' => $section->title,
        ]);
    }

    private function student(): User
    {
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create(['username' => 'peserta'])->assignRole('student');
    }

    public function test_free_chapters_are_studied_for_free_and_the_rest_waits_for_payment(): void
    {
        $slug = $this->course->slug;
        $this->assertTrue($this->course->isPartlyFree());

        // Only the trailer is public: visitors and users who haven't started can't open any lesson.
        $this->get(route('course.lesson', [$slug, $this->freeLesson]))->assertRedirect(route('course.show', $slug));
        $this->get(route('course.lesson', [$slug, $this->paidLesson]))->assertRedirect(route('course.show', $slug));
        $this->get(route('course.show', $slug))->assertSee('Sebagian Gratis')->assertSee('Login untuk Mulai Gratis')->assertDontSee('Rp100.000')
            ->assertDontSee(route('course.lesson', [$slug, $this->freeLesson]));

        $this->actingAs($user = $this->student());
        $this->get(route('course.lesson', [$slug, $this->freeLesson]))->assertRedirect(route('course.show', $slug));
        $this->post(route('course.enroll', $slug))->assertRedirect(route('course.learn', $slug));
        $this->assertSame('trial', Enrollment::firstOrFail()->payment_method);

        // A module released later (no lessons or tests yet) isn't listed.
        CourseSection::create(['course_id' => $this->course->id, 'title' => 'Modul minggu depan', 'order' => 3]);
        $this->get(route('course.intro', $slug))->assertOk()->assertSee('Bab berbayar')->assertDontSee('Modul minggu depan');

        // The free chapter runs like a paid course, with progress saved.
        $this->get(route('course.learn', $slug))->assertRedirect(route('course.lesson', [$slug, $this->freeLesson]));
        $this->get(route('course.lesson', [$slug, $this->freeLesson]))->assertOk();
        $this->travel(15)->seconds();
        $this->postJson(route('course.lesson.complete', [$slug, $this->freeLesson]))->assertOk();

        // The next chapter is paid: the learner is sent to checkout and can't open it directly.
        $this->get(route('course.learn', $slug))->assertRedirect(route('course.show', $slug))->assertSessionHas('checkout');
        $this->get(route('course.lesson', [$slug, $this->paidLesson]))->assertRedirect(route('course.learn', $slug));
        $this->postJson(route('course.lesson.complete', [$slug, $this->paidLesson]))->assertForbidden();
        $this->get(route('course.show', $slug))->assertSee('Lanjutkan ke Modul Berbayar')->assertSee('Lanjut Belajar');
        $this->get(route('dashboard'))->assertSee('Marketing di Era AI')->assertDontSee('Menunggu pembayaran (1)');

        // Paying opens the rest, continuing from where the learner stopped.
        Enrollment::firstOrFail()->markPaid(['payment_method' => 'midtrans']);
        $this->get(route('course.learn', $slug))->assertRedirect(route('course.lesson', [$slug, $this->paidLesson]));
        $this->assertTrue($user->fresh()->enrolledCourses->contains($this->course));
    }

    public function test_finishing_every_released_module_shows_results_and_lessons_stay_open_for_review(): void
    {
        $slug = $this->course->slug;
        // Only the free module is released; the paid one has no lessons yet.
        $this->paidLesson->delete();
        $this->actingAs($user = $this->student());
        $this->post(route('course.enroll', $slug));
        $user->completedLessons()->attach($this->freeLesson->id, ['completed_at' => now()]);

        $this->get(route('course.learn', $slug))->assertRedirect(route('course.completed', $slug));
        $this->get(route('course.completed', $slug))->assertOk()
            ->assertSee('Modul berikutnya dibuka bertahap')
            ->assertSee(route('course.lesson', [$slug, $this->freeLesson]));
        $this->get(route('course.lesson', [$slug, $this->freeLesson]))->assertOk();
        $this->get(route('course.show', $slug))->assertSee('Lihat Hasil')->assertDontSee('Lanjutkan ke Modul Berbayar');
    }

    public function test_vouchers_discount_the_price_and_count_each_payment_once(): void
    {
        $slug = $this->course->slug;
        $this->actingAs($this->student());
        $other = Course::create($this->course->only(['instructor', 'description', 'course_type', 'price', 'thumbnail', 'trailer_video_id', 'course_category_id', 'level']) + ['title' => 'Kelas lain']);

        Voucher::create(['code' => 'hemat50', 'discount_type' => 'percent', 'discount_value' => 50, 'approved_at' => now()]);
        Voucher::create(['code' => 'LEWAT', 'discount_type' => 'percent', 'discount_value' => 50, 'expires_at' => now()->subDay(), 'approved_at' => now()]);
        Voucher::create(['code' => 'KHUSUS', 'discount_type' => 'fixed', 'discount_value' => 20000, 'course_id' => $other->id, 'approved_at' => now()]);
        $gratis = Voucher::create(['code' => 'GRATIS', 'discount_type' => 'fixed', 'discount_value' => 500000, 'max_uses' => 1, 'approved_at' => now()]);

        $check = fn (string $code) => $this->postJson(route('payment.voucher', $slug), ['voucher' => $code])->json();

        $this->assertSame(['ok' => true, 'total_label' => 'Rp50.000'], array_intersect_key($check(' Hemat50 '), ['ok' => 0, 'total_label' => 0]));
        $this->assertFalse($check('LEWAT')['ok']);
        $this->assertFalse($check('KHUSUS')['ok']);
        $this->assertFalse($check('TIDAKADA')['ok']);
        $this->postJson(route('payment.checkout', $slug), ['voucher' => 'LEWAT'])->assertStatus(422)->assertJson(['error' => 'voucher']);

        // A voucher covering the whole price opens the course without Midtrans, and is used up.
        $this->postJson(route('payment.checkout', $slug), ['voucher' => 'GRATIS'])->assertOk()->assertJson(['paid_by_voucher' => true]);
        $enrollment = Enrollment::firstOrFail();
        $this->assertSame('completed', $enrollment->payment_status);
        $this->assertSame(0, $enrollment->paid_amount);
        $enrollment->markPaid();
        $this->assertSame(1, $gratis->fresh()->used_count);
        $this->assertFalse($check('GRATIS')['ok']);
    }

    public function test_a_limited_voucher_counts_unpaid_orders_and_a_cheaper_old_order_does_not_unlock(): void
    {
        $voucher = Voucher::create(['code' => 'SATU', 'discount_type' => 'percent', 'discount_value' => 50, 'max_uses' => 1, 'approved_at' => now()]);
        $first = $this->student();
        $second = User::factory()->create(['username' => 'peserta2'])->assignRole('student');

        // The first learner's order holds the only use while it waits for payment.
        $order = Enrollment::create(['user_id' => $first->id, 'course_id' => $this->course->id, 'enrolled_at' => now(), 'payment_method' => 'midtrans',
            'payment_status' => 'pending', 'status' => 'pending', 'voucher_id' => $voucher->id, 'paid_amount' => 50000]);
        $this->assertTrue($voucher->isFullFor($second->id, $this->course->id));
        $this->assertFalse($voucher->isFullFor($first->id, $this->course->id));
        $this->assertTrue($voucher->isFullFor($first->id, $this->course->id + 1)); // not again on another course
        $this->actingAs($second)->postJson(route('payment.checkout', $this->course->slug), ['voucher' => 'SATU'])
            ->assertStatus(422)->assertJson(['error' => 'voucher']);

        // A day-old unpaid order no longer holds it.
        $order->forceFill(['updated_at' => now()->subDays(2)])->saveQuietly();
        $this->assertFalse($voucher->isFullFor($second->id, $this->course->id));

        // The learner checks out again at full price; the half-price order from before stays payable for a day.
        $oldOrder = 'ENR-'.$order->id.'-'.(time() - 60).'-'.$voucher->id;
        $order->update(['voucher_id' => null, 'paid_amount' => 100000, 'order_id' => 'ENR-'.$order->id.'-'.time().'-0']);
        $apply = fn (...$args) => (fn () => $this->apply(...$args))->call(new PaymentController);

        // The old order expiring leaves the newest one open.
        $apply($order->fresh(), $oldOrder, (object) ['transaction_status' => 'expire']);
        $this->assertSame('pending', $order->fresh()->payment_status);
        // A card payment held by the fraud check is not paid yet.
        $this->assertFalse($apply($order->fresh(), $oldOrder, (object) ['transaction_status' => 'capture', 'fraud_status' => 'challenge', 'gross_amount' => '50000.00']));

        // Paying the old order opens the class at that order's price, and its voucher use is counted.
        $this->assertTrue($apply($order->fresh(), $oldOrder, (object) ['transaction_status' => 'settlement', 'gross_amount' => '50000.00', 'transaction_id' => 't1']));
        $paid = $order->fresh();
        $this->assertSame(['completed', 50000, $voucher->id], [$paid->payment_status, (int) $paid->paid_amount, $paid->voucher_id]);
        $this->assertSame(1, $voucher->fresh()->used_count);

        // A refund keeps the class open but is written to the log for the admin.
        Log::spy();
        $this->assertFalse($apply($order->fresh(), $oldOrder, (object) ['transaction_status' => 'refund']));
        $this->assertSame('completed', $order->fresh()->payment_status);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_admins_open_any_lesson_in_any_order(): void
    {
        $slug = $this->course->slug;
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'admin1'])->assignRole('admin'));

        // The paid chapter's lesson opens straight away, before the free chapter is done.
        $this->get(route('course.lesson', [$slug, $this->paidLesson]))->assertOk()->assertSee('Mode admin');
        $this->get(route('course.show', $slug))->assertSee(route('course.lesson', [$slug, $this->paidLesson]))->assertSee('Lihat Isi Kelas');

        // Tests show as a preview with the answer key; admins never leave attempts or progress behind.
        $section = $this->paidLesson->section;
        $question = $section->questions()->create(['course_id' => $this->course->id, 'kind' => 'post', 'type' => 'single', 'question' => 'Apa itu nilai?', 'order' => 1]);
        $question->options()->create(['text' => 'Manfaat dibanding pengorbanan', 'is_correct' => true]);
        $question->options()->create(['text' => 'Harga termahal', 'is_correct' => false]);

        $this->get(route('course.test', [$slug, $section, 'post']))->assertOk()->assertSee('pratinjau soal')->assertSee('Manfaat dibanding pengorbanan');
        $this->post(route('course.test.start', [$slug, $section, 'post']))->assertRedirect(route('course.test', [$slug, $section, 'post']));
        $this->assertDatabaseCount('quiz_attempts', 0);
        $this->assertDatabaseCount('lesson_progress', 0);
    }
}
