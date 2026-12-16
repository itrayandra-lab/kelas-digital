<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Employee Profiling Form moves from config/profiling.php into the database, so an admin can change it without a programmer.
 * The 30 questions keep their codes (q01-q30): answers already sent are stored under those codes and stay readable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiling_steps', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('intro', 300)->nullable();
            $table->unsignedSmallInteger('order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('profiling_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profiling_step_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->unique();
            $table->string('type', 10);
            $table->text('text');
            $table->string('hint', 300)->nullable();
            $table->json('options')->nullable();
            $table->json('rows')->nullable();
            $table->json('cols')->nullable();
            $table->unsignedTinyInteger('max')->nullable();
            $table->boolean('optional')->default(false);
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
            $table->index(['profiling_step_id', 'order']);
        });

        $form = require database_path('data/profiling-v1.php');

        // Table columns become numbered by position (0, 1, 2 ...) like every other table, so a table question that is removed
        // and added back later reads old answers right. Only q21 used words ("ya", "pertimbangan", "belum"); its answers follow.
        foreach ($form['sections'] as $s => $step) {
            foreach ($step['questions'] as $q => $question) {
                if (isset($question['cols']) && array_keys($question['cols']) !== range(0, count($question['cols']) - 1)) {
                    $renumber = array_flip(array_map('strval', array_keys($question['cols'])));
                    $form['sections'][$s]['questions'][$q]['cols'] = array_values($question['cols']);
                    DB::table('profiling_responses')->orderBy('id')->each(function ($response) use ($question, $renumber) {
                        $answers = json_decode($response->answers ?? '[]', true) ?: [];
                        if (! is_array($answers[$question['id']] ?? null)) {
                            return;
                        }
                        $answers[$question['id']] = array_map(fn ($v) => isset($renumber[(string) $v]) ? (string) $renumber[(string) $v] : $v, $answers[$question['id']]);
                        DB::table('profiling_responses')->where('id', $response->id)->update(['answers' => json_encode($answers)]);
                    });
                }
            }
        }

        foreach ($form['sections'] as $s => $step) {
            $stepId = DB::table('profiling_steps')->insertGetId(['title' => $step['title'], 'intro' => $step['intro'] ?? null, 'order' => $s, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($step['questions'] as $q => $question) {
                DB::table('profiling_questions')->insert([
                    'profiling_step_id' => $stepId, 'code' => $question['id'], 'type' => $question['type'], 'text' => $question['text'],
                    'hint' => $question['hint'] ?? null,
                    'options' => isset($question['options']) ? json_encode($question['options']) : null,
                    'rows' => isset($question['rows']) ? json_encode($question['rows']) : null,
                    // A list of [key, label] pairs: a JSON object would come back in MySQL's own key order.
                    'cols' => isset($question['cols']) ? json_encode(array_map(fn ($k, $label) => [(string) $k, $label], array_keys($question['cols']), $question['cols'])) : null,
                    'max' => $question['max'] ?? null, 'optional' => ! empty($question['optional']), 'order' => $q,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Give q21 its word keys back, which config/profiling.php expects.
        $words = ['ya', 'pertimbangan', 'belum'];
        DB::table('profiling_responses')->orderBy('id')->each(function ($response) use ($words) {
            $answers = json_decode($response->answers ?? '[]', true) ?: [];
            if (is_array($answers['q21'] ?? null)) {
                $answers['q21'] = array_map(fn ($v) => is_numeric($v) ? ($words[(int) $v] ?? $v) : $v, $answers['q21']);
                DB::table('profiling_responses')->where('id', $response->id)->update(['answers' => json_encode($answers)]);
            }
        });
        Schema::dropIfExists('profiling_questions');
        Schema::dropIfExists('profiling_steps');
    }
};
