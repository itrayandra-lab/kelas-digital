<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomepageAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create(['username' => 'adminberanda'])->assignRole('admin');
    }

    private function slideForm(array $overrides = []): array
    {
        return $overrides + [
            'label' => 'PROMO AKHIR TAHUN', 'lines' => "BELAJAR AI\nMULAI HARI INI", 'text' => 'Kelas AI untuk pemula.',
            'cta' => 'Lihat kelas', 'href' => '/courses', 'button' => 'navy', 'align' => 'left', 'theme' => 'dark',
            'accent' => '#38c8f5', 'bar' => '#f5b544', 'visible' => '1', 'arrow' => '1',
        ];
    }

    public function test_only_admins_with_site_settings_can_open_the_editor(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $student = User::factory()->create(['username' => 'siswa'])->assignRole('student');

        $this->actingAs($student)->get(route('admin.homepage.index'))->assertForbidden();
        $this->actingAs($student)->put(route('admin.homepage.faq.save'), ['faq' => [['q' => 'x', 'a' => 'y']]])->assertForbidden();
        $this->assertNull(Setting::get('faq'));
    }

    public function test_editing_a_slide_keeps_its_decorations_and_hiding_removes_it_from_the_homepage(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.homepage.slides.update', 1), $this->slideForm())->assertRedirect(route('admin.homepage.index'));

        $slide = Setting::heroSlides()[1];
        $this->assertSame(['BELAJAR AI', 'MULAI HARI INI'], $slide['lines']);
        $this->assertSame(2, $slide['image']);
        $this->assertCount(4, $slide['steps']);
        $this->get('/')->assertSee('MULAI HARI INI');

        $this->actingAs($admin)->put(route('admin.homepage.slides.update', 1), $this->slideForm(['visible' => null]));
        $this->get('/')->assertDontSee('MULAI HARI INI')->assertSee('WHERE KNOWLEDGE');
    }

    public function test_a_new_slide_needs_a_picture_and_gets_a_phone_size(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.homepage.slides.store'), $this->slideForm())->assertSessionHasErrors('image');
        $this->actingAs($admin)->post(route('admin.homepage.slides.store'), $this->slideForm(['href' => 'courses', 'image' => UploadedFile::fake()->image('a.jpg', 1600, 900)]))->assertSessionHasErrors('href');

        $this->actingAs($admin)->post(route('admin.homepage.slides.store'), $this->slideForm(['image' => UploadedFile::fake()->image('kecil.jpg', 800, 450)]))
            ->assertSessionHasErrors('image');
        $this->assertCount(7, Setting::heroSlides());

        $this->actingAs($admin)->post(route('admin.homepage.slides.store'), $this->slideForm(['image' => UploadedFile::fake()->image('promo.jpg', 1600, 900)]))
            ->assertSessionHasNoErrors();

        $slides = Setting::heroSlides();
        $this->assertCount(8, $slides);
        $base = str_replace('storage/', '', end($slides)['image']);
        Storage::disk('public')->assertExists([$base.'.webp', $base.'-m.webp']);
        $this->assertSame(1000, getimagesize(Storage::disk('public')->path($base.'-m.webp'))[0]);

        $this->actingAs($admin)->delete(route('admin.homepage.slides.destroy', 7));
        Storage::disk('public')->assertMissing($base.'.webp');
        $this->assertCount(7, Setting::heroSlides());
    }

    public function test_saved_faq_shows_on_the_homepage_and_in_its_search_markup(): void
    {
        $this->actingAs($this->admin())->put(route('admin.homepage.faq.save'), ['faq' => [
            ['q' => 'Apakah ada kelas akhir pekan?', 'a' => 'Ada, setiap Sabtu.'],
            ['q' => 'Bisa bayar pakai QRIS?', 'a' => 'Bisa.'],
        ]])->assertSessionHasNoErrors();

        $this->assertCount(2, Setting::faq());
        $this->get('/')->assertSee('Apakah ada kelas akhir pekan?')->assertSee('"name":"Bisa bayar pakai QRIS?"', false)
            ->assertDontSee('Apakah ada kelas gratis?');
    }

    public function test_faq_import_reports_bad_rows_and_changes_nothing_then_replaces_the_list(): void
    {
        $admin = $this->admin();
        $csv = fn (string $body) => UploadedFile::fake()->createWithContent('faq.csv', "\xEF\xBB\xBF".$body);

        $this->actingAs($admin)->post(route('admin.homepage.faq.import'), ['file' => $csv("Pertanyaan;Jawaban\nContoh: a;b\nTanpa jawaban;\n")])
            ->assertSessionHasErrors(['file' => "Baris 2: ini baris contoh dari template. Hapus atau ganti dengan pertanyaan sendiri.\nBaris 3: jawaban masih kosong."]);
        $this->assertNull(Setting::get('faq'));

        $this->actingAs($admin)->post(route('admin.homepage.faq.import'), ['file' => $csv("Pertanyaan;Jawaban\n\"Ada sertifikat?\";\"Ada; untuk kelas berbayar.\"\n")])
            ->assertSessionHasNoErrors();
        $this->assertSame([['q' => 'Ada sertifikat?', 'a' => 'Ada; untuk kelas berbayar.']], Setting::faq());

        $download = $this->actingAs($admin)->get(route('admin.homepage.faq.export'))->streamedContent();
        $this->assertStringContainsString('"Ada sertifikat?";"Ada; untuk kelas berbayar."', $download);

        // A CSV saved as .txt (allowed by the upload rule) is read as CSV too.
        $this->actingAs($admin)->post(route('admin.homepage.faq.import'), ['file' => UploadedFile::fake()->createWithContent('faq.txt', "Pertanyaan;Jawaban\nBisa dari HP?;Bisa.\n")])
            ->assertSessionHasNoErrors();
        $this->assertSame('Bisa dari HP?', Setting::faq()[0]['q']);
    }
}
