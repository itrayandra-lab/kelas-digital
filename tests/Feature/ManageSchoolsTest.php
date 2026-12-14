<?php

namespace Tests\Feature;

use App\Models\CourseCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManageSchoolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_adds_a_school_with_programs_and_it_shows_on_the_site(): void
    {
        Storage::fake('public');
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'admin1'])->assignRole('admin'));

        // The four schools keep what the homepage showed before they moved into the database.
        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['Flagship Learning Family', 'Sekolah Kosmetik Indonesia', 'amAIzing Class', 'doBetter Class', 'LevelUp Class'])
            ->assertSee(asset('img/home/family-ski.webp'));
        $this->get(route('admin.course-categories.index'))->assertOk()->assertSee('Kelola Sekolah')->assertSee('Lihat &amp; atur 6 program', false);
        $cosmetics = CourseCategory::where('slug', 'sekolah-kosmetik-indonesia')->value('id');
        $this->get(route('admin.programs.index', ['sekolah' => $cosmetics]))->assertOk()->assertSee('Program di Sekolah Kosmetik Indonesia')->assertSee('Manufacturing &amp; Production', false);

        // An initial program whose name another school already uses is refused with a message.
        $form = ['name' => 'Sekolah Kuliner', 'description' => 'Belajar memasak dan bisnis kuliner.', 'theme' => 'teal',
            'on_homepage' => '1', 'featured' => '1', 'image' => UploadedFile::fake()->image('sampul.jpg', 1290, 450)];
        $this->post(route('admin.course-categories.store'), $form + ['programs' => "Pastry\nSkin Science"])->assertSessionHasErrors('programs');

        $this->post(route('admin.course-categories.store'), $form + ['programs' => "Pastry\n\nBisnis Kuliner\nPastry"])->assertSessionHasNoErrors();
        $school = CourseCategory::where('name', 'Sekolah Kuliner')->firstOrFail();
        $this->assertSame(['Bisnis Kuliner', 'Pastry'], $school->children->pluck('name')->all());
        Storage::disk('public')->assertExists($school->image);

        // One flagship only: the new one takes over from Sekolah Kosmetik Indonesia.
        $this->assertFalse(CourseCategory::where('slug', 'sekolah-kosmetik-indonesia')->value('featured'));
        $this->get(route('home'))->assertSeeInOrder(['Flagship Learning Family', 'Sekolah Kuliner'])->assertSee(asset('storage/'.$school->image));
        $this->get(route('school.show', $school->slug))->assertOk()->assertSee('Belajar memasak dan bisnis kuliner.')->assertSee('Pastry');

        // A program added on Kelola Program, then given a description; the list can show only this school's programs.
        $this->post(route('admin.course-categories.store'), ['name' => 'Kopi', 'parent_id' => $school->id])->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.programs.index', ['sekolah' => $school->id]));
        $this->get(route('admin.programs.index', ['sekolah' => $school->id]))->assertSee('Kopi')->assertDontSee('Manufacturing');
        $kopi = CourseCategory::where('name', 'Kopi')->firstOrFail();
        $this->assertSame($school->id, $kopi->parent_id);
        $this->put(route('admin.course-categories.update', $kopi), ['name' => 'Kopi', 'parent_id' => $school->id, 'description' => 'Seduh kopi.'])->assertSessionHasNoErrors();
        $this->get(route('school.show', $school->slug))->assertSee('Seduh kopi.');

        // Off the homepage, a new picture replaces the old file, and the school page still opens.
        $old = $school->image;
        $this->put(route('admin.course-categories.update', $school), ['name' => 'Sekolah Kuliner', 'description' => 'Baru.', 'theme' => 'navy',
            'image' => UploadedFile::fake()->image('baru.png')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        $this->assertFalse($school->fresh()->featured);
        $this->get(route('home'))->assertDontSee('Sekolah Kuliner');
        $this->get(route('school.show', $school->slug))->assertOk()->assertSee('Baru.');

        // A school is deleted only when it has no programs left.
        $this->delete(route('admin.course-categories.destroy', $school))->assertSessionHas('error');
        $school->children()->get()->each->delete();
        $latest = $school->fresh()->image;
        Storage::disk('public')->assertExists($latest);
        $this->delete(route('admin.course-categories.destroy', $school))->assertSessionHas('success');
        Storage::disk('public')->assertMissing($latest);
        $this->get(route('school.show', 'sekolah-kuliner'))->assertNotFound();
    }

    public function test_schools_are_moved_with_arrows_and_never_share_a_place(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'admin2'])->assignRole('admin'));
        // Two schools typed with the same number before: the arrows sort that out.
        CourseCategory::roots()->update(['sort_order' => 4]);

        $this->post(route('admin.course-categories.store'), ['name' => 'Sekolah Kuliner', 'description' => 'Masak.', 'theme' => 'teal', 'on_homepage' => '1'])
            ->assertSessionHasNoErrors();
        $kuliner = CourseCategory::where('name', 'Sekolah Kuliner')->firstOrFail();
        $this->assertSame(5, $kuliner->sort_order);

        $this->put(route('admin.course-categories.move', [$kuliner, 'up']))->assertSessionHas('success', 'Sekolah Kuliner sekarang di urutan 4.');
        $names = CourseCategory::roots()->orderBy('sort_order')->pluck('name')->all();
        $this->assertSame([1, 2, 3, 4, 5], CourseCategory::roots()->orderBy('sort_order')->pluck('sort_order')->all());
        $this->assertSame('Sekolah Kuliner', $names[3]);
        // The sekolah utama is pinned at 1: it can't move, and nothing moves above it.
        $flagship = CourseCategory::where('name', $names[0])->firstOrFail();
        $this->assertTrue($flagship->featured);
        $this->put(route('admin.course-categories.move', [$flagship, 'down']))->assertSessionHas('error');
        $this->put(route('admin.course-categories.move', [CourseCategory::where('name', $names[1])->firstOrFail(), 'up']))
            ->assertSessionHas('success', "{$names[1]} sekarang di urutan 2.");
        $this->assertSame($names, CourseCategory::roots()->inSchoolOrder()->pluck('name')->all());
        // The homepage and the admin list follow the same order.
        $this->get(route('home'))->assertSeeInOrder([$names[2], 'Sekolah Kuliner']);
        $this->get(route('admin.course-categories.index'))->assertSeeInOrder($names);
        // Making Kuliner the sekolah utama puts it at 1 straight away.
        $this->put(route('admin.course-categories.update', $kuliner), ['name' => 'Sekolah Kuliner', 'description' => 'Masak.', 'theme' => 'teal', 'on_homepage' => '1', 'featured' => '1'])
            ->assertSessionHasNoErrors();
        $this->get(route('admin.course-categories.index'))->assertSeeInOrder(['Sekolah Kuliner', $names[0]]);
        $this->assertSame('Sekolah Kuliner', CourseCategory::families()->first()->name);
        // A program has no place of its own.
        $program = CourseCategory::whereNotNull('parent_id')->firstOrFail();
        $this->put(route('admin.course-categories.move', [$program, 'up']))->assertNotFound();
    }

    public function test_same_slug_gets_a_suffix_and_raya_only_offers_homepage_schools(): void
    {
        $first = CourseCategory::create(['name' => 'Pastry & Bakery']);
        $second = CourseCategory::create(['name' => 'Pastry Bakery']);
        $this->assertSame(['pastry-bakery', 'pastry-bakery-2'], [$first->slug, $second->slug]);

        // A top category that is not a school on the homepage (the MagangHub test) is not offered by RAYA.
        CourseCategory::create(['name' => 'Recruitment Tool', 'description' => 'Program Penilaian dan Asesmen']);
        $titles = array_column((new \App\Services\Raya\KnowledgeBase)->search('recruitment tool penilaian asesmen'), 'title');
        $this->assertNotContains('Recruitment Tool', $titles);
        $this->assertContains('Sekolah Kosmetik Indonesia', array_column((new \App\Services\Raya\KnowledgeBase)->search('sekolah kosmetik'), 'title'));
    }
}
