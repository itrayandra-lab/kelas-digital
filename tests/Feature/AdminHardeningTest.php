<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Employee;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_html_reaches_the_page_without_scripts(): void
    {
        $article = Article::create([
            'title' => 'Tips Branding', 'content' => '<p>Isi <b>tebal</b>.</p><script>alert(1)</script><img src="x.jpg" onerror="alert(2)">',
            'excerpt' => 'Ringkasan.', 'status' => 'published', 'published_at' => now(), 'post_type' => 'post', 'author' => 'Tim',
        ]);

        $html = $this->get(route('article.show', $article->slug))->assertOk()->getContent();

        $this->assertStringContainsString('<b>tebal</b>', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringNotContainsString('alert(2)', $html);
        $this->assertStringNotContainsString('onerror', $article->processed_content);
    }

    public function test_a_category_with_classes_or_programs_is_not_deleted(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'admin1'])->assignRole('admin'));
        $school = CourseCategory::create(['name' => 'Sekolah Uji', 'slug' => 'sekolah-uji']);
        $program = CourseCategory::create(['name' => 'Program Uji', 'slug' => 'program-uji', 'parent_id' => $school->id]);
        Course::create(['title' => 'Kelas Uji', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0, 'trailer_video_id' => '', 'course_category_id' => $program->id]);

        $this->delete(route('admin.course-categories.destroy', $school))->assertSessionHas('error');
        $this->delete(route('admin.course-categories.destroy', $program))->assertSessionHas('error');
        $this->assertSame(2, CourseCategory::whereKey([$school->id, $program->id])->count());
    }

    public function test_a_voucher_keeps_its_course_after_the_course_becomes_free(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'admin2'])->assignRole('admin'));
        $category = CourseCategory::create(['name' => 'Kategori Uji', 'slug' => 'kategori-uji']);
        $course = Course::create(['title' => 'Kelas Dulu Berbayar', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0, 'trailer_video_id' => '', 'course_category_id' => $category->id]);
        $voucher = Voucher::create(['code' => 'HEMAT', 'discount_type' => 'percent', 'discount_value' => 10, 'course_id' => $course->id, 'is_active' => true]);

        // Without its course in the list, saving the form would quietly turn it into a voucher for every course.
        $this->get(route('admin.vouchers.edit', $voucher))->assertOk()
            ->assertSee('<option value="'.$course->id.'" selected>Kelas Dulu Berbayar (sekarang gratis)</option>', false);
    }

    public function test_a_new_article_with_a_taken_slug_gets_a_message_not_an_error_page(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'admin3'])->assignRole('admin'));
        Article::create(['title' => 'Tips Branding', 'content' => '<p>Isi</p>', 'status' => 'draft', 'post_type' => 'post', 'author' => 'Tim']);

        $this->post(route('admin.articles.store'), ['title' => 'Tips Branding Baru', 'slug' => 'Tips Branding'])
            ->assertSessionHasErrors('slug');
    }

    public function test_admin_class_list_filters_by_school_and_shows_school_and_program(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'admin4'])->assignRole('admin'));
        $schoolA = CourseCategory::create(['name' => 'Sekolah A']);
        $schoolB = CourseCategory::create(['name' => 'Sekolah B']);
        $program = CourseCategory::create(['name' => 'Program A1', 'parent_id' => $schoolA->id]);
        $make = fn ($title, $cat) => Course::create(['title' => $title, 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0, 'trailer_video_id' => '', 'course_category_id' => $cat->id]);
        $make('Kelas Program A1', $program);
        $make('Kelas Umum B', $schoolB);

        $this->get(route('admin.courses.index', ['sekolah' => $schoolA->id]))->assertOk()
            ->assertSeeInOrder(['Sekolah A', 'Program A1'])->assertSee('Kelas Program A1')->assertDontSee('Kelas Umum B');
        $this->get(route('admin.courses.index', ['q' => 'Umum B']))->assertSee('Kelas Umum B')->assertDontSee('Kelas Program A1');
    }

    public function test_a_faked_forwarded_ip_does_not_reset_the_login_limit(): void
    {
        // The test client is not a Cloudflare address, so X-Forwarded-For must be ignored.
        foreach (range(1, 5) as $i) {
            $this->withHeader('X-Forwarded-For', "1.2.3.$i")->post('/login', ['login' => 'korban', 'password' => 'salah'])->assertStatus(302);
        }
        $this->withHeader('X-Forwarded-For', '1.2.3.99')->post('/login', ['login' => 'korban', 'password' => 'salah'])->assertStatus(429);
    }

    public function test_viewing_users_is_not_enough_to_add_an_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Role::findByName('pakar')->givePermissionTo('view users');
        $this->actingAs(User::factory()->create(['username' => 'pakar1'])->assignRole('pakar'));

        $this->get(route('admin.users.index'))->assertOk();
        $this->post(route('admin.users.store'), ['name' => 'Baru', 'username' => 'baru', 'roles' => ['admin']])->assertForbidden();
        $this->assertDatabaseMissing('users', ['username' => 'baru']);
    }

    public function test_an_admin_cannot_hand_out_super_admin_or_change_their_own_role(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'adminray'])->assignRole('admin');
        $student = User::factory()->create(['username' => 'murid'])->assignRole('student');
        $this->actingAs($admin);

        $form = fn (User $u, string $role) => ['name' => $u->name, 'username' => $u->username, 'email' => $u->email, 'roles' => [$role]];

        $this->put(route('admin.users.update', $student), $form($student, 'Super-Admin'))->assertSessionHasErrors('roles.0');
        $this->assertFalse($student->fresh()->hasRole('Super-Admin'));

        $this->put(route('admin.users.update', $admin), $form($admin, 'student'));
        $this->assertTrue($admin->fresh()->hasRole('admin'));

        $this->put(route('admin.users.update', $student), $form($student, 'event-staff'))->assertSessionHasNoErrors();
        $this->assertTrue($student->fresh()->hasRole('event-staff'));

        // A mentor needs a pakar to work under.
        $this->put(route('admin.users.update', $student), $form($student, 'mentor'))->assertSessionHasErrors('supervisor_id');

        // The Mentor tab lists only mentors and its add button opens the form with the mentor role chosen.
        $mentor = User::factory()->create(['name' => 'Mentor Satu', 'username' => 'mentor1'])->assignRole('mentor');
        $this->get(route('admin.users.index', ['role' => 'mentor']))->assertOk()->assertSee($mentor->name)->assertDontSee('murid')
            ->assertSee('<title>Mentor', false)->assertSee('Belum punya pakar');
        $this->get(route('admin.users.create', ['role' => 'mentor']))->assertOk()->assertSee('name="roles[]" value="mentor" x-model="roles" checked', false);

        // Pakar and mentor have their own lists: a pakar with their schools and mentors, a mentor with their pakar.
        // A pakar who writes shows under Penulis too.
        $pakar = User::factory()->create(['name' => 'Pakar Satu', 'username' => 'pakar1'])->assignRole('pakar');
        $pakar->schools()->attach(CourseCategory::where('slug', 'amaizing-class')->value('id'));
        $mentor->update(['supervisor_id' => $pakar->id]);
        Article::create(['title' => 'Tulisan Pakar', 'content' => '<p>Isi</p>', 'status' => 'draft', 'post_type' => 'post', 'author' => 'Pakar Satu', 'author_id' => $pakar->id]);
        $this->get(route('admin.users.index', ['role' => 'pakar']))->assertOk()
            ->assertSeeInOrder(['Pakar Satu', 'Menulis 1 artikel', 'amAIzing Class', '1 mentor', 'Tambah mentor'])->assertDontSee('Mentor Satu');
        $this->get(route('admin.users.index', ['role' => 'mentor', 'pakar' => $pakar->id]))->assertOk()
            ->assertSee('Menampilkan mentor dari <strong>Pakar Satu</strong>', false)
            ->assertSeeInOrder(['Mentor Satu', 'Pakar Satu', 'amAIzing Class'])->assertDontSee('Belum punya pakar');
        $this->get(route('admin.users.index', ['role' => 'penulis']))->assertOk()->assertSee('Pakar Satu')->assertDontSee('Mentor Satu');
        $this->get(route('admin.users.create', ['role' => 'mentor', 'supervisor' => $pakar->id]))->assertOk()->assertSee('<option value="'.$pakar->id.'" selected', false);

        // Each sees their own team on the dashboard.
        $this->actingAs($pakar)->get(route('admin.dashboard'))->assertOk()->assertSeeInOrder(['Tim kamu', 'amAIzing Class', 'Mentor Satu']);
        $this->actingAs($mentor)->get(route('admin.dashboard'))->assertOk()->assertSeeInOrder(['Tim kamu', 'Pakar Satu', 'amAIzing Class']);
    }

    public function test_an_employee_can_hold_several_roles_and_stay_a_participant(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'adminpeserta'])->assignRole('admin');
        $hagi = User::factory()->create(['username' => 'hagi'])->assignRole('student');
        Employee::create(['code' => '20001', 'name' => $hagi->name, 'email' => $hagi->email, 'company' => 'PT Contoh', 'division' => 'Creative', 'user_id' => $hagi->id]);
        $writer = User::factory()->create(['username' => 'penulisluar'])->assignRole('student');
        $form = fn (User $u, array $roles) => ['name' => $u->name, 'username' => $u->username, 'email' => $u->email, 'roles' => $roles];

        // Several roles at once: an employee who writes, manages articles and still takes assessments.
        $this->actingAs($admin)->put(route('admin.users.update', $hagi), $form($hagi, ['penulis', 'content-manager', 'student']))->assertSessionHasNoErrors();
        $this->put(route('admin.users.update', $writer), $form($writer, ['content-manager']))->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['penulis', 'content-manager', 'student'], $hagi->fresh()->getRoleNames()->all());
        $this->assertSame(['content-manager'], $writer->fresh()->getRoleNames()->all());
        $this->get(route('admin.users.edit', $hagi))
            ->assertSee('value="content-manager" x-model="roles" checked', false)->assertSee('value="student" x-model="roles" checked', false)
            ->assertDontSee('value="admin" x-model="roles" checked', false);
        $this->put(route('admin.users.update', $writer), $form($writer, []))->assertSessionHasErrors('roles');

        // The employee moves between the learner area and the admin panel; a writer who isn't one goes to the panel.
        $this->actingAs($hagi->fresh())->get(route('dashboard'))->assertOk()->assertSee('Panel admin');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Area Peserta')->assertDontSee(route('admin.courses.index'));
        // The participant role's "view courses" is for the catalog; it must not open class management in the panel.
        $this->get(route('admin.courses.index'))->assertForbidden();
        $this->actingAs($writer->fresh())->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }
}
