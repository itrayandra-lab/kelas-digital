<?php

namespace Tests\Feature;

use App\Models\AssessmentDimension;
use App\Models\AssessmentResultSnapshot;
use App\Models\Course;
use App\Models\User;
use App\Support\AssessmentAnalysis;
use App\Support\AssessmentEngine;
use App\Support\AssessmentInterpretation;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssessmentAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private function assessment(): Course
    {
        $course = Course::create([
            'title' => 'Analisis', 'instructor' => 'Tim', 'description' => '-', 'course_type' => 'free', 'price' => 0,
            'is_assessment' => true, 'thumbnail' => 'default-course.jpg', 'trailer_video_id' => '', 'level' => 'Beginner',
        ]);
        AssessmentDimension::installFramework($course);

        return $course;
    }

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create(['username' => 'adm'])->assignRole('admin');
    }

    public function test_analysis_page_shows_an_empty_state_before_any_result(): void
    {
        $course = $this->assessment();

        $this->actingAs($this->admin())->get(route('admin.assessments.analysis', $course))
            ->assertOk()->assertSee('Belum ada hasil untuk dianalisis')->assertSee('assessment:impor-hasil');
    }

    public function test_analysis_page_works_from_a_loaded_csv(): void
    {
        $course = $this->assessment();
        AssessmentResultSnapshot::create([
            'course_id' => $course->id, 'name' => 'Budi Contoh', 'email' => 'budi@example.test', 'parts' => 5,
            'pillars' => ['Good Human' => 80.5, 'Smart Human' => 60], 'dimensions' => ['D01' => 70, 'D06' => null], 'final_score' => 66.5,
        ]);

        $this->actingAs($this->admin())->get(route('admin.assessments.analysis', $course))
            ->assertOk()->assertSee('Ringkasan untuk manajemen')->assertSee('Gaya profil di perusahaan')->assertSee('Budi Contoh')->assertSee('Hasil dari file CSV yang dimuat');
    }

    public function test_the_profile_style_compares_a_person_with_the_group_and_needs_enough_parts(): void
    {
        // Two pillars clearly above the rest name the style (framework order, not rank order); an even profile is "seimbang".
        $this->assertSame('good+smart', AssessmentInterpretation::type(['Good Human' => 1.2, 'Smart Human' => 0.9, 'Responsible Human' => -0.5, 'Growing Human' => -1.0], 5));
        $this->assertSame('good+smart', AssessmentInterpretation::type(['Smart Human' => 1.2, 'Good Human' => 0.9, 'Responsible Human' => -0.5, 'Growing Human' => -1.0], 5));
        $this->assertSame('seimbang', AssessmentInterpretation::type(['Good Human' => 0.2, 'Smart Human' => 0.1, 'Responsible Human' => -0.1, 'Growing Human' => -0.3], 5));
        $this->assertSame('belum', AssessmentInterpretation::type(['Good Human' => 1.2, 'Smart Human' => 0.9, 'Responsible Human' => -0.5, 'Growing Human' => -1.0], 2));
        $this->assertSame(['good+smart', 'good+resp', 'good+grow', 'smart+resp', 'smart+grow', 'resp+grow', 'seimbang', 'belum'], array_keys(AssessmentInterpretation::dictionary()['types']));
    }

    public function test_enrich_flags_people_to_review_and_never_gives_high_confidence_from_a_test_alone(): void
    {
        $dims = fn ($v) => array_fill_keys(['D01', 'D02', 'D03', 'D04', 'D05', 'D06', 'D07', 'D08', 'D09', 'D10', 'D11', 'D12'], $v);
        $pillars = fn ($v) => ['Good Human' => $v, 'Smart Human' => $v, 'Responsible Human' => $v, 'Growing Human' => $v];
        $mk = fn ($parts, $v) => ['parts' => $parts, 'dims' => $dims($v), 'pillars' => $pillars($v), 'final' => $v];
        $enough = array_fill_keys(array_keys($dims(0)), true);

        [$strong, $weak, $partial] = AssessmentInterpretation::enrich([$mk(5, 90), $mk(5, 40), $mk(1, 0)], $enough);

        $this->assertSame('sedang', $strong['conf']); // never "tinggi" from a test alone
        $this->assertContains('menonjol', $strong['flags']);
        $this->assertContains('perlu-tinjau', $weak['flags']);
        $this->assertSame('belum', $partial['type']);
        $this->assertContains('belum-lengkap', $partial['flags']);
        $this->assertSame('dibina', $weak['bands']['D01']);
    }

    public function test_the_command_loads_the_csv_exported_from_the_results_page(): void
    {
        $course = $this->assessment();
        $file = tempnam(sys_get_temp_dir(), 'hasil');
        file_put_contents($file, "\xEF\xBB\xBF".'Peringkat;Nama;Username;Email;Telepon;Perusahaan;Posisi;"Bagian selesai";"Pilar Good Human (%)";"D01 Integrity & Ethics (%)";"D05 Learning & Adaptability (%)";"Nilai akhir";Catatan'
            ."\n".'1;"Ani";ani;ani@example.test;;;;5;81.3;68.8;;85.7;'."\n");

        $this->artisan('assessment:impor-hasil', ['slug' => $course->slug, 'file' => $file])->assertSuccessful();

        $row = AssessmentResultSnapshot::firstOrFail();
        $this->assertSame('Ani', $row->name);
        $this->assertSame(['Good Human' => 81.3], $row->pillars);
        $this->assertSame(['D01' => 68.8, 'D05' => null], $row->dimensions);
        $this->assertSame(85.7, $row->final_score);

        // Loading again replaces the earlier load instead of doubling it.
        $this->artisan('assessment:impor-hasil', ['slug' => $course->slug, 'file' => $file])->assertSuccessful();
        $this->assertSame(1, AssessmentResultSnapshot::count());
        unlink($file);
    }

    /** Twelve people whose pillars differ, so ranks and patterns have something to separate. */
    private function crowd(Course $course): void
    {
        $names = ['Good Human', 'Smart Human', 'Responsible Human', 'Growing Human'];
        foreach (range(1, 12) as $i) {
            $pillars = [];
            foreach ($names as $k => $n) {
                $pillars[$n] = 40 + (($i * 7 + $k * 13) % 55);
            }
            AssessmentResultSnapshot::create([
                'course_id' => $course->id, 'name' => 'Orang '.$i, 'email' => "o{$i}@example.test", 'parts' => 5, 'pillars' => $pillars,
                'dimensions' => ['D01' => 50 + $i * 4, 'D02' => 90 - $i * 3, 'D06' => 40 + $i * 2, 'D07' => 60 + ($i % 4) * 8, 'D08' => 30 + $i * 5, 'D10' => 95], 'final_score' => 50 + $i * 3,
            ]);
        }
    }

    public function test_the_human_review_is_saved_per_participant_and_only_for_people_in_the_analysis(): void
    {
        $admin = $this->admin();
        $course = $this->assessment();
        $this->crowd($course);
        $this->actingAs($admin);

        $this->getJson(route('admin.assessments.analysis.person', [$course, 'email' => 'o3@example.test']))->assertOk()->assertJsonPath('review', null);
        $this->getJson(route('admin.assessments.analysis.person', [$course, 'email' => 'asing@example.test']))->assertNotFound();

        $this->postJson(route('admin.assessments.analysis.review', $course), ['email' => 'o3@example.test', 'status' => 'selesai', 'context' => 'Sedang pindah bagian', 'verification' => 'Sampel cek stok', 'follow_up' => 'Evaluasi 3 bulan'])->assertOk()->assertJsonPath('status', 'selesai');
        $this->postJson(route('admin.assessments.analysis.review', $course), ['email' => 'o3@example.test', 'status' => 'berjalan'])->assertOk();
        $this->assertDatabaseCount('assessment_reviews', 1);
        $this->getJson(route('admin.assessments.analysis.person', [$course, 'email' => 'o3@example.test']))->assertJsonPath('review.status', 'berjalan');
        $this->postJson(route('admin.assessments.analysis.review', $course), ['email' => 'asing@example.test', 'status' => 'selesai'])->assertNotFound();
        $this->postJson(route('admin.assessments.analysis.review', $course), ['email' => 'o3@example.test', 'status' => 'lulus'])->assertJsonValidationErrors('status');
        $this->get(route('admin.assessments.analysis', $course))->assertOk()->assertSee('data-panel="item"', false)->assertSee('Kualitas soal');
    }

    public function test_the_engine_ranks_people_from_several_sides_and_never_ranks_unfinished_ones(): void
    {
        $course = $this->assessment();
        $this->crowd($course);
        AssessmentResultSnapshot::create(['course_id' => $course->id, 'name' => 'Baru Mulai', 'email' => 'b@example.test', 'parts' => 1, 'pillars' => ['Good Human' => 100], 'dimensions' => ['D01' => 100], 'final_score' => 100]);

        $data = AssessmentAnalysis::for($course);
        $people = collect($data['participants']);

        $this->assertSame([], $people->firstWhere('name', 'Baru Mulai')['rk']);
        $ranked = $people->filter(fn ($p) => isset($p['rk']['gabungan']));
        $this->assertCount(12, $ranked);
        $this->assertSame(1, $ranked->min(fn ($p) => $p['rk']['nilai']));
        $this->assertSame(1, $ranked->min(fn ($p) => $p['rk']['gabungan']));
        $this->assertSame($data['org']['ranked'], 12);
        $this->assertNotEmpty($data['org']['findings']);
        foreach ($ranked as $p) {
            $this->assertSame($p['rk']['nilai'] - $p['rk']['gabungan'], $p['shift']);
        }
    }

    public function test_cross_dimension_patterns_need_evidence_and_a_real_gap(): void
    {
        $enough = array_fill_keys(['D01', 'D02', 'D03', 'D04', 'D05', 'D06', 'D07', 'D08', 'D09', 'D10', 'D11', 'D12'], true);
        $base = ['parts' => 5, 'pillars' => ['Good Human' => 90, 'Smart Human' => 90, 'Responsible Human' => 90, 'Growing Human' => 90], 'z' => []];
        $run = fn (array $dims, array $extra = []) => (new \ReflectionMethod(AssessmentEngine::class, 'patterns'))->invoke(null, ['dims' => $dims] + $extra + $base, $enough);

        $this->assertContains('tahu-tapi-ragu', $run(['D06' => 80, 'D08' => 30]));
        $this->assertNotContains('tahu-tapi-ragu', $run(['D06' => 80, 'D08' => 55]));
        // D08 is IE here, so a pattern built on it must not fire.
        $this->assertNotContains('tahu-tapi-ragu', (new \ReflectionMethod(AssessmentEngine::class, 'patterns'))->invoke(null, ['dims' => ['D06' => 80, 'D08' => 30]] + $base, ['D06' => true, 'D08' => false]));
        // Smart far above the others relative to the group, but only 2 points apart in raw terms: not flagged.
        $z = ['Smart Human' => 1.5, 'Good Human' => 0.0, 'Responsible Human' => 0.0, 'Growing Human' => 0.0];
        $this->assertNotContains('cerdas-sikap-dicek', $run([], ['z' => $z, 'pillars' => ['Good Human' => 88, 'Smart Human' => 90, 'Responsible Human' => 88, 'Growing Human' => 80]]));
        $this->assertContains('cerdas-sikap-dicek', $run([], ['z' => $z, 'pillars' => ['Good Human' => 60, 'Smart Human' => 90, 'Responsible Human' => 70, 'Growing Human' => 80]]));
    }

    public function test_pearson_needs_ten_pairs_and_a_spread(): void
    {
        $this->assertNull(AssessmentEngine::pearson([1, 2, 3], [1, 2, 3]));
        $a = range(1, 12);
        $this->assertEqualsWithDelta(1.0, AssessmentEngine::pearson($a, $a), 0.0001);
        $this->assertEqualsWithDelta(-1.0, AssessmentEngine::pearson($a, array_reverse($a)), 0.0001);
        $this->assertNull(AssessmentEngine::pearson($a, array_fill(0, 12, 5)));
    }

    public function test_results_holds_the_numbers_and_ranking_while_analysis_holds_the_interpretation(): void
    {
        $course = $this->assessment();
        $this->crowd($course);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.assessments.results', $course))->assertOk()
            ->assertSee('Peringkat dari berbagai aspek')->assertSee('Peringkat gabungan')->assertSee('Peringkat yang paling bergeser')
            ->assertDontSee('data-panel="org"', false)->assertDontSee('Gaya profil di perusahaan');
        $this->actingAs($admin)->get(route('admin.assessments.analysis', $course))->assertOk()
            ->assertSee('data-panel="org"', false)->assertDontSee('Peringkat dari berbagai aspek')->assertDontSee('data-panel="rank"', false);
    }

    public function test_ai_analysis_needs_a_key_sends_no_personal_data_and_caches_the_answer(): void
    {
        $course = $this->assessment();
        $this->crowd($course);
        $admin = $this->admin();

        config(['services.groq.key' => null, 'services.deepseek.key' => null]);
        $this->actingAs($admin)->postJson(route('admin.assessments.analysis.ai', $course), ['scope' => 'org'])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'GROQ_API_KEY'));

        config(['services.groq.key' => 'test-key', 'services.groq.model' => 'm', 'services.groq.base_url' => 'https://ai.test/v1']);
        Http::fake(['ai.test/*' => Http::response(['choices' => [['message' => ['content' => json_encode([
            'ringkasan' => 'Ringkas.', 'temuan' => [['judul' => 'J', 'isi' => 'I', 'bukti' => 'B']], 'risiko' => [], 'rekomendasi' => [], 'pertanyaan_tinjau' => ['Q?'], 'batas' => 'Pra-pilot.',
        ])]]]])]);

        $first = $this->actingAs($admin)->postJson(route('admin.assessments.analysis.ai', $course), ['scope' => 'person', 'id' => 0])->assertOk()->assertJsonPath('result.ringkasan', 'Ringkas.')->assertJsonPath('cached', false);
        Http::assertSent(function ($request) {
            $body = json_encode($request->data());

            return ! str_contains($body, 'example.test') && ! str_contains($body, 'Orang ') && str_contains($body, 'individu_anonim');
        });
        $this->actingAs($admin)->postJson(route('admin.assessments.analysis.ai', $course), ['scope' => 'person', 'id' => 0])->assertOk()->assertJsonPath('cached', true);
        $this->actingAs($admin)->postJson(route('admin.assessments.analysis.ai', $course), ['scope' => 'person', 'id' => 999])->assertNotFound();
        $this->assertNotNull($first->json('provider'));
    }
}
