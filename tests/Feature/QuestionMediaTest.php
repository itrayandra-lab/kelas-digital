<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseQuestion;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuestionMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_lines_starting_with_a_bar_become_a_table_and_text_stays_escaped(): void
    {
        $html = (string) (new CourseQuestion(['question' => "Produk mana yang <b>tidak</b> sesuai?\n| Produk | Pesanan | Disiapkan |\n|---|---|---|\n| Serum | 30 ml x 180 | 30 ml x 108 |\nPilih satu."]))->html();

        $this->assertStringContainsString('&lt;b&gt;tidak&lt;/b&gt;', $html);
        $this->assertSame(3, substr_count($html, '<th '));
        $this->assertSame(3, substr_count($html, '<td '));
        $this->assertStringContainsString('30 ml x 108', $html);
        $this->assertStringContainsString('Pilih satu.</p>', $html);
        $this->assertStringNotContainsString('---', $html);
    }

    public function test_admin_attaches_replaces_and_removes_a_question_picture(): void
    {
        Storage::fake('public');
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'adminsoal'])->assignRole('admin'));
        $course = Course::createAssessment(['title' => 'Demo', 'description' => '-'], null);
        $section = $course->sections()->create(['title' => 'Part 1', 'order' => 1, 'is_free' => true]);
        $fields = ['type' => 'single', 'question' => 'Lihat gambar.', 'options' => [['text' => 'A'], ['text' => 'B']], 'correct' => ['0']];

        $this->post(route('admin.questions.store', [$section, 'post']), $fields + ['image' => UploadedFile::fake()->image('rak.png', 800, 600)])->assertSessionHasNoErrors();
        $question = CourseQuestion::sole();
        Storage::disk('public')->assertExists($first = $question->image);
        $this->assertStringContainsString('<img src=', (string) $question->html());

        $this->put(route('admin.questions.update', $question), $fields + ['image' => UploadedFile::fake()->image('rak2.jpg', 800, 600)])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second = $question->fresh()->image);

        $this->put(route('admin.questions.update', $question), $fields + ['remove_image' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($question->fresh()->image);
        Storage::disk('public')->assertMissing($second);

        $this->post(route('admin.questions.store', [$section, 'post']), $fields + ['image' => UploadedFile::fake()->create('soal.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('image');
    }
}
