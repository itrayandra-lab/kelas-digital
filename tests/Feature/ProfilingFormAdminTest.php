<?php

namespace Tests\Feature;

use App\Models\ProfilingQuestion;
use App\Models\ProfilingResponse;
use App\Models\ProfilingStep;
use App\Models\User;
use App\Support\ProfilingSheet;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProfilingFormAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create(['username' => 'adminform'])->assignRole('admin');
    }

    private function csv(array $rows): UploadedFile
    {
        $text = implode("\n", array_map(fn ($row) => implode(',', array_map(fn ($c) => '"'.str_replace('"', '""', (string) $c).'"', $row)), $rows));

        return UploadedFile::fake()->createWithContent('form.csv', "\xEF\xBB\xBF".$text);
    }

    public function test_the_installed_form_still_has_thirty_questions_in_eight_steps(): void
    {
        $form = ProfilingResponse::sections();

        $this->assertCount(8, $form);
        $this->assertSame(30, collect($form)->sum(fn ($s) => count($s['questions'])));
        // Table columns are numbered by position, q21 included, so a table removed and added back reads old answers right.
        $this->assertSame(['Bersedia', 'Dengan pertimbangan', 'Belum bersedia'], $form[5]['questions'][0]['cols']);
    }

    public function test_admin_adds_a_question_and_employees_get_it(): void
    {
        $admin = $this->admin();
        $step = ProfilingStep::orderBy('order')->first();

        $this->actingAs($admin)->get(route('admin.profiling.index'))->assertOk()->assertSee('Unduh form sekarang');
        $this->post(route('admin.profiling.questions.store', $step), [
            'type' => 'checks', 'text' => 'Hari kerja yang Anda sukai?', 'options' => "Senin\nSelasa\nLainnya", 'max' => 2,
        ])->assertSessionHasNoErrors();

        $added = ProfilingQuestion::firstWhere('text', 'Hari kerja yang Anda sukai?');
        $this->assertSame('q31', $added->code);
        $this->assertContains('q31', array_column(ProfilingResponse::sections()[0]['questions'], 'id'));
        $this->assertArrayHasKey('q31', ProfilingResponse::rules(ProfilingResponse::sections()[0]));

        $this->post(route('admin.profiling.questions.store', $step), ['type' => 'radio', 'text' => 'Satu pilihan saja?', 'options' => 'Ya'])
            ->assertSessionHasErrors(['text' => 'Isi minimal 2 pilihan jawaban, dipisah tanda | atau baris baru.']);
    }

    public function test_downloaded_form_uploads_back_unchanged(): void
    {
        $admin = $this->admin();
        $before = ProfilingResponse::sections();

        $rows = ProfilingSheet::rows();
        $this->actingAs($admin)->get(route('admin.profiling.export'))->assertOk()->assertDownload('form-profil-karyawan.csv');
        $this->post(route('admin.profiling.import'), ['file' => $this->csv($rows)])->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Form diganti: 30 pertanyaan dalam 8 langkah.');

        $this->assertEquals($before, ProfilingResponse::sections());
    }

    public function test_a_file_with_mistakes_changes_nothing_and_names_the_rows(): void
    {
        $admin = $this->admin();
        $before = ProfilingResponse::sections();

        $this->actingAs($admin)->post(route('admin.profiling.import'), ['file' => $this->csv([
            ProfilingSheet::HEADER,
            ['Langkah A', '', '', 'pilih satu', 'Bagian Anda?', '', 'Produksi', '', '', '', 'Ya'],
            ['Langkah A', '', '', 'bebas', 'Jenisnya salah', '', '', '', '', '', 'Ya'],
        ])])->assertSessionHasErrors('file');

        $message = session('errors')->first('file');
        $this->assertStringContainsString('Baris 2: Isi minimal 2 pilihan jawaban', $message);
        $this->assertStringContainsString('Baris 3: Jenis tidak dikenal', $message);
        $this->assertEquals($before, ProfilingResponse::sections());
    }

    public function test_the_blank_template_imports_and_new_questions_never_reuse_old_codes(): void
    {
        $admin = $this->admin();

        $template = $this->actingAs($admin)->get(route('admin.profiling.export', ['kosong' => 1]))->streamedContent();
        $this->post(route('admin.profiling.import'), ['file' => UploadedFile::fake()->createWithContent('template.csv', $template)])
            ->assertSessionHasNoErrors()->assertSessionHas('success', 'Form diganti: 6 pertanyaan dalam 2 langkah.');

        $form = ProfilingResponse::sections();
        $this->assertSame(['q31', 'q32', 'q33'], array_column($form[0]['questions'], 'id'));
        $this->assertSame('select', $form[0]['questions'][1]['type']);
        $this->assertSame(3, $form[1]['questions'][0]['max']);
        $this->assertSame(['Belum pernah', 'Bisa sedikit', 'Mandiri'], array_values($form[1]['questions'][1]['cols']));
        $this->assertTrue($form[1]['questions'][2]['optional']);
    }

    public function test_only_assessment_managers_reach_the_form_editor(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create(['username' => 'pesertabiasa']))->get(route('admin.profiling.index'))->assertForbidden();
    }
}
