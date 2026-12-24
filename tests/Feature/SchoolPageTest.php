<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Expert;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolPageTest extends TestCase
{
    use RefreshDatabase;

    private function course(CourseCategory $category, Expert $expert): Course
    {
        return Course::create(['title' => 'Marketing Strategy in the AI Era', 'course_category_id' => $category->id, 'description' => 'Strategi marketing.',
            'instructor' => 'ditimpa', 'expert_id' => $expert->id, 'price' => 0, 'course_type' => 'free', 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'level' => 'Beginner']);
    }

    public function test_name_words_drop_titles_and_degrees(): void
    {
        $this->assertSame(['Anis', 'Yohana', 'Chaerunisaa'], Expert::nameWords('Prof. Dr. rer. nat. apt. Anis Yohana Chaerunisaa'));
        $this->assertSame(['Ria', 'Christiana'], Expert::nameWords('Ria R. Christiana, MBA'));
    }

    public function test_school_page_lists_its_classes_and_experts(): void
    {
        // The migration adds the eight experts of the homepage photo.
        $wendra = Expert::where('name', 'Wendra Wilendra, M.MT')->firstOrFail();
        $course = $this->course(CourseCategory::create(['name' => 'Digital Marketing', 'slug' => 'digital-marketing']), $wendra);

        $this->assertSame('Wendra Wilendra, M.MT', $course->instructor);
        $this->get(route('school.show', 'dobetter-class'))
            ->assertOk()
            ->assertSee('Marketing Strategy in the AI Era')
            ->assertSee('Wendra Wilendra, M.MT');

        $this->get(route('experts.index'))->assertOk()->assertSee('Mengajar', false);
        $this->get(route('home'))->assertOk()->assertSee('Prof. Dr. apt. Sriwidodo, M.Si');
        $this->get('/schools/tidak-ada')->assertNotFound();
    }

    public function test_school_page_shows_its_programs_and_each_opens_its_classes(): void
    {
        // Sekolah Kosmetik Indonesia gets its six domains as programs from the migration, none with classes yet.
        $this->get(route('school.show', 'sekolah-kosmetik-indonesia'))->assertOk()
            ->assertSeeInOrder(['Cosmetic Science &amp; Formulation', 'Kelas segera hadir', 'Skin Science'], false)
            ->assertDontSee('Lihat semua');

        $skin = CourseCategory::where('name', 'Skin Science')->firstOrFail();
        $this->course($skin, Expert::firstOrFail());
        $this->get(route('school.show', 'sekolah-kosmetik-indonesia'))
            ->assertSee('href="'.route('course.index', ['category' => $skin->slug]).'"', false)
            ->assertSee('1 kelas')->assertSee('Lihat semua 1 kelas');
        $this->get(route('course.index', ['category' => $skin->slug]))->assertOk()->assertSee('Marketing Strategy in the AI Era');

        // A school with neither programs nor classes still says so.
        $empty = CourseCategory::create(['name' => 'Sekolah Kosong', 'description' => 'Belum ada isinya.']);
        $this->get(route('school.show', $empty->slug))->assertOk()->assertSee('sedang disiapkan');
    }

    public function test_pakar_and_authors_are_accounts_whose_name_follows_everywhere(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'adminray'])->assignRole('admin'));
        $levelup = CourseCategory::where('slug', 'levelup-class')->value('id');

        // A pakar shown on the site, added without email or password: no login yet.
        $this->post(route('admin.users.store'), ['name' => 'Tamu Satu, S.E.', 'username' => 'tamu1', 'roles' => ['pakar'], 'schools' => [$levelup], 'on_website' => '1', 'website_schools' => [$levelup]])
            ->assertSessionHasNoErrors();
        $pakar = User::where('username', 'tamu1')->firstOrFail();
        $expert = $pakar->expertProfile;
        $this->assertFalse($pakar->canLogIn());
        $this->assertSame([$levelup], $expert->schools()->pluck('course_categories.id')->all());

        $course = $this->course(CourseCategory::create(['name' => 'Bisnis', 'slug' => 'bisnis']), $expert);
        $this->put(route('admin.users.update', $pakar), ['name' => 'Tamu Satu, S.E., M.M.', 'username' => 'tamu1', 'roles' => ['pakar'], 'schools' => [$levelup], 'on_website' => '1', 'website_schools' => [$levelup]])
            ->assertSessionHasNoErrors();
        $this->assertSame('Tamu Satu, S.E., M.M.', $course->fresh()->instructor);

        // A student account still needs an email and password.
        $this->post(route('admin.users.store'), ['name' => 'Murid', 'username' => 'murid1', 'roles' => ['student']])->assertSessionHasErrors(['email', 'password']);

        // An article author is a penulis account, renamed the same way.
        $this->post(route('admin.users.store'), ['name' => 'Penulis Tamu', 'username' => 'penulis1', 'roles' => ['penulis']])->assertSessionHasNoErrors();
        $author = User::where('username', 'penulis1')->firstOrFail();
        $article = Article::create(['title' => 'Tips', 'content' => '<p>Isi.</p>', 'status' => 'draft', 'post_type' => 'post', 'author' => 'x', 'author_id' => $author->id]);
        $this->assertSame('Penulis Tamu', $article->author);
        $this->put(route('admin.users.update', $author), ['name' => 'Penulis Tamu, M.Si', 'username' => 'penulis1', 'roles' => ['penulis']])->assertSessionHasNoErrors();
        $this->assertSame('Penulis Tamu, M.Si', $article->fresh()->author);
        $this->get(route('admin.articles.create'))->assertOk()->assertSee('Penulis Tamu, M.Si')->assertSee('Tamu Satu, S.E., M.M.');

        // Someone who still teaches a class can't be deleted, nor taken off the site.
        $this->delete(route('admin.users.destroy', $pakar));
        $this->assertModelExists($pakar);
        $this->put(route('admin.users.update', $pakar), ['name' => 'Tamu Satu, S.E., M.M.', 'username' => 'tamu1', 'roles' => ['pakar'], 'schools' => [$levelup]]);
        $this->assertModelExists($expert);

        // The course form only takes an expert from the list, never typed text.
        $this->put(route('admin.courses.update', $course->id), ['title' => 'Baru', 'instructor' => 'Diketik', 'description' => 'D', 'course_type' => 'free',
            'course_category_id' => $course->course_category_id, 'level' => 'Beginner'])->assertSessionHasErrors('expert_id');
    }
}
