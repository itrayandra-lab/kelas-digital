<?php

namespace Tests\Feature;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CreateAnnualAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = storage_path('framework/testing/soal-v16');
        File::ensureDirectoryExists($this->folder);
        foreach (range(1, 5) as $part) {
            File::copy(public_path('templates/template-soal.xlsx'), "{$this->folder}/awal-part-{$part}-contoh.xlsx");
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_it_builds_the_v16_schedule_and_imports_each_part(): void
    {
        $this->artisan('assessment:buat-v16', ['folder' => $this->folder, '--tanggal' => '2026-12-20'])->assertSuccessful();

        $assessment = Course::where('is_assessment', true)->with('sections.questions')->sole();
        $sections = $assessment->sections->sortBy('order')->values();
        $this->assertSame(6, $sections->count());
        $this->assertTrue($sections[0]->is_profiling);
        $this->assertSame(0, $sections[0]->questions->count());
        $this->assertSame([4, 4, 4, 4, 4], $sections->slice(1)->map(fn ($s) => $s->questions->count())->values()->all());
        $this->assertSame('2026-12-20 15:55', $sections[3]->opens_at->format('Y-m-d H:i'));
        $this->assertSame(12, $assessment->dimensions()->count());
        $this->assertNotEmpty($assessment->access_code);
    }

    public function test_a_missing_part_file_creates_nothing(): void
    {
        File::delete("{$this->folder}/awal-part-4-contoh.xlsx");

        $this->artisan('assessment:buat-v16', ['folder' => $this->folder])->assertFailed();

        $this->assertSame(0, Course::where('is_assessment', true)->count());
    }
}
