<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What a pakar or mentor may do themselves (programs) and what waits for an admin (vouchers, prices). */
class StaffRequestsTest extends TestCase
{
    use RefreshDatabase;

    private CourseCategory $school;

    private CourseCategory $program;

    private User $pakar;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->school = CourseCategory::create(['name' => 'Sekolah Kuliner']);
        $this->program = CourseCategory::create(['name' => 'Pastry', 'parent_id' => $this->school->id]);
        $this->pakar = User::factory()->create(['username' => 'pakarkuliner'])->assignRole('pakar');
        $this->pakar->schools()->attach($this->school);
        $this->admin = User::factory()->create(['username' => 'adminsetuju'])->assignRole('admin');
    }

    private function course(int $price, bool $published = true): Course
    {
        return Course::create(['title' => 'Kelas Roti', 'instructor' => 'Tim', 'description' => 'd', 'course_type' => 'paid', 'price' => $price,
            'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'course_category_id' => $this->program->id, 'level' => 'Beginner', 'is_published' => $published]);
    }

    public function test_a_pakar_adds_programs_to_their_own_school_only(): void
    {
        $other = CourseCategory::where('slug', 'amaizing-class')->firstOrFail();
        $this->actingAs($this->pakar);

        $this->post(route('admin.course-categories.store'), ['name' => 'Masakan Nusantara', 'parent_id' => $this->school->id])->assertSessionHasNoErrors();
        $this->assertSame($this->school->id, CourseCategory::where('name', 'Masakan Nusantara')->value('parent_id'));
        $this->post(route('admin.course-categories.store'), ['name' => 'Prompting', 'parent_id' => $other->id])->assertSessionHasErrors('parent_id');

        // The list and the form only offer their own school.
        $this->get(route('admin.programs.index'))->assertOk()->assertSee('Masakan Nusantara')->assertDontSee($other->name);
        $this->get(route('admin.course-categories.edit', $this->program))->assertOk();
        $this->put(route('admin.course-categories.update', $this->program), ['name' => 'Pastry & Bakery', 'parent_id' => $this->school->id])->assertSessionHasNoErrors();

        // Schools, and other schools' programs, stay with the admin.
        $this->get(route('admin.course-categories.index'))->assertForbidden();
        $this->get(route('admin.course-categories.edit', $this->school))->assertForbidden();
        $this->get(route('admin.course-categories.edit', CourseCategory::create(['name' => 'Riset AI', 'parent_id' => $other->id])))->assertForbidden();
        $this->post(route('admin.course-categories.store'), ['name' => 'Sekolah Baru', 'description' => 'x', 'theme' => 'navy'])->assertForbidden();
        $this->delete(route('admin.course-categories.destroy', $this->program))->assertForbidden();
    }

    public function test_a_mentors_voucher_works_only_after_an_admin_approves_it(): void
    {
        $course = $this->course(200000);
        $mentor = User::factory()->create(['username' => 'mentorkuliner', 'supervisor_id' => $this->pakar->id])->assignRole('mentor');
        $course->update(['mentor_id' => $mentor->id]);
        $voucher = ['code' => 'roti50', 'discount_type' => 'percent', 'discount_value' => 50, 'is_active' => 1, 'berlaku' => 'selamanya'];
        $this->actingAs($mentor);

        // Only for a class of their own, never for every class.
        $this->post(route('admin.vouchers.store'), $voucher)->assertSessionHasErrors('course_id');
        $this->post(route('admin.vouchers.store'), $voucher + ['course_id' => $this->course(100000, true)->id])->assertSessionHasErrors('course_id');
        $this->post(route('admin.vouchers.store'), $voucher + ['course_id' => $course->id])->assertSessionHasNoErrors();
        $made = Voucher::where('code', 'ROTI50')->firstOrFail();
        $this->assertSame($mentor->id, $made->created_by);
        $this->assertSame('Voucher ini belum bisa dipakai.', $made->problemFor($course));
        $this->put(route('admin.vouchers.approve', $made))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('1 voucher');
        $this->get(route('admin.vouchers.index', ['status' => 'menunggu']))->assertSee('ROTI50')->assertSee('Menunggu persetujuan');
        $this->put(route('admin.vouchers.approve', $made));
        $this->assertNull($made->fresh()->problemFor($course));

        // Changing an approved voucher sends it back to the admin; a used one can't be deleted by the mentor.
        $this->actingAs($mentor)->put(route('admin.vouchers.update', $made), ['course_id' => $course->id, 'discount_value' => 90] + $voucher)->assertSessionHasNoErrors();
        $this->assertNull($made->fresh()->approved_at);

        // A dated voucher needs an end date; switching back to "selamanya" clears both dates.
        $dated = ['course_id' => $course->id, 'berlaku' => 'tanggal'] + $voucher;
        $this->put(route('admin.vouchers.update', $made), $dated)->assertSessionHasErrors('expires_at');
        $this->put(route('admin.vouchers.update', $made), ['expires_at' => now()->addWeek()->toDateString()] + $dated)->assertSessionHasNoErrors();
        $this->assertTrue($made->fresh()->expires_at->isSameDay(now()->addWeek()));
        $this->put(route('admin.vouchers.update', $made), ['course_id' => $course->id, 'starts_at' => '2030-01-01'] + $voucher)->assertSessionHasNoErrors();
        $this->assertNull($made->fresh()->starts_at);
        $this->assertNull($made->fresh()->expires_at);
        $this->actingAs($this->admin)->get(route('admin.vouchers.index'))->assertSee('Selamanya');

        $this->actingAs($mentor);
        $made->update(['used_count' => 1]);
        $this->delete(route('admin.vouchers.destroy', $made))->assertSessionHas('error');
        $this->assertModelExists($made);

        // The pakar is chosen by us: their vouchers work straight away.
        $this->actingAs($this->pakar)->post(route('admin.vouchers.store'), ['code' => 'PAKAR20', 'course_id' => $course->id] + $voucher)
            ->assertSessionHas('success', 'Voucher dibuat dan langsung bisa dipakai.');
        $this->assertNull(Voucher::where('code', 'PAKAR20')->firstOrFail()->problemFor($course));
    }

    public function test_a_new_price_on_a_published_class_waits_for_an_admin(): void
    {
        $course = $this->course(200000);
        $form = ['title' => 'Kelas Roti', 'description' => 'd', 'course_type' => 'paid', 'level' => 'Beginner', 'course_category_id' => $this->program->id];
        $this->actingAs($this->pakar);

        $this->followingRedirects()->put(route('admin.courses.update', $course->id), $form + ['price' => '150.000'])->assertOk();
        $this->assertSame(150000, $course->fresh()->pending_price);
        $this->put(route('admin.courses.update', $course->id), $form + ['price' => '150.000'])->assertSessionHas('success', fn ($m) => str_contains($m, 'menunggu persetujuan admin'));
        $course->refresh();
        $this->assertSame(200000, (int) $course->price);
        $this->assertSame(150000, $course->pending_price);
        // The form keeps showing the asked price, so saving other changes doesn't drop the request.
        $this->get(route('admin.courses.edit', $course->id))->assertSee('value="150.000"', false)->assertSee('menunggu persetujuan admin');
        $this->put(route('admin.courses.update', $course->id), ['title' => 'Kelas Roti Manis', 'price' => '150.000'] + $form);
        $this->assertSame(150000, $course->fresh()->pending_price);
        $this->put(route('admin.courses.price', $course), ['approve' => 1])->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('1 harga kelas');
        $this->get(route('admin.courses.index', ['harga' => 1]))->assertSee('Kelas Roti Manis')->assertSee('Setujui harga');
        $this->put(route('admin.courses.price', $course), ['approve' => 1]);
        $course->refresh();
        $this->assertSame(150000, (int) $course->price);
        $this->assertNull($course->pending_price);

        // A draft is checked by the admin when it is published, so its price changes straight away.
        $draft = $this->course(100000, false);
        $this->actingAs($this->pakar)->put(route('admin.courses.update', $draft->id), $form + ['price' => '80.000']);
        $this->assertSame(80000, (int) $draft->fresh()->price);
        $this->assertNull($draft->fresh()->pending_price);
    }

    public function test_the_class_form_offers_free_partly_free_and_fully_paid(): void
    {
        $form = ['title' => 'Kelas Kue', 'description' => 'd', 'level' => 'Beginner', 'course_category_id' => $this->program->id, 'price' => '100.000'];
        $this->actingAs($this->pakar);

        // Sebagian gratis: a paid class whose first module, made for it here, is free.
        $this->post(route('admin.courses.store'), $form + ['course_type' => 'partial'])->assertSessionHasNoErrors();
        $course = Course::where('title', 'Kelas Kue')->firstOrFail();
        $this->assertSame('paid', $course->course_type);
        $this->assertSame(['Modul 1'], $course->freeSections()->pluck('title')->all());
        $this->assertTrue($course->isPartlyFree());
        $this->get(route('admin.courses.edit', $course->id))->assertSee("courseType: 'partial'", false);

        // Berbayar penuh closes the free modules; sebagian gratis opens the first one again.
        $course->sections()->create(['title' => 'Modul 2', 'order' => 2, 'is_free' => true]);
        $this->put(route('admin.courses.update', $course->id), $form + ['course_type' => 'paid']);
        $this->assertSame(0, $course->freeSections()->count());
        $this->get(route('admin.courses.edit', $course->id))->assertSee("courseType: 'paid'", false);
        $this->put(route('admin.courses.update', $course->id), $form + ['course_type' => 'partial']);
        $this->assertSame(['Modul 1'], $course->freeSections()->pluck('title')->all());
    }
}
