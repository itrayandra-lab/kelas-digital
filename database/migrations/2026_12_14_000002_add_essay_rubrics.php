<?php

use App\Support\QuestionImport;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An essay can carry a rubric (criteria with weights adding up to 100), and an attempt keeps the AI's or admin's
     * score per criterion. Essays imported earlier have their rubric as text at the end of the answer key; it is read
     * into the new column and the answer key is left as it was.
     */
    public function up(): void
    {
        Schema::table('course_questions', function (Blueprint $table) {
            $table->json('rubric')->nullable()->after('answer_key');
        });
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->json('essay_rubric')->nullable()->after('essay_marks');
        });

        DB::table('course_questions')->where('type', 'essay')->where('answer_key', 'like', '%rubrik%')->orderBy('id')
            ->each(function ($question) {
                $lines = explode("\n", $question->answer_key);
                $start = array_key_first(preg_grep('/^\s*Rubrik\s+(Baku|Penilaian)/i', $lines));
                $rubric = $start === null ? null : QuestionImport::rubric(array_slice($lines, $start));

                if ($rubric) {
                    DB::table('course_questions')->where('id', $question->id)->update(['rubric' => json_encode($rubric, JSON_UNESCAPED_UNICODE)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('course_questions', fn (Blueprint $table) => $table->dropColumn('rubric'));
        Schema::table('quiz_attempts', fn (Blueprint $table) => $table->dropColumn('essay_rubric'));
    }
};
