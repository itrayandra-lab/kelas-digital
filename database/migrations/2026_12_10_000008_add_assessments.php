<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * An assessment is an exam that is not a class: it keeps the course machinery (parts, timed questions, AI-marked essays,
 * monitoring) but stays out of the catalog and the schools. Its questions can be scored per option (a psychological scale)
 * and grouped into competencies with a weight, so participants can be ranked. The MagangHub test becomes the first
 * assessment; every account, enrollment and result stays where it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('is_assessment')->default(false)->after('course_type')->index();
            $table->unsignedBigInteger('course_category_id')->nullable()->change();
        });

        Schema::create('assessment_dimensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedTinyInteger('weight')->default(0);
            $table->string('low_label', 60)->nullable();
            $table->string('high_label', 60)->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
        });

        Schema::table('course_questions', function (Blueprint $table) {
            $table->foreignId('dimension_id')->nullable()->after('kind')->constrained('assessment_dimensions')->nullOnDelete();
        });

        Schema::table('question_options', function (Blueprint $table) {
            $table->smallInteger('score')->nullable()->after('is_correct');
        });

        $this->moveMagangHub();
    }

    /** The MagangHub test becomes an assessment; its enrollments and results are not touched. */
    public function moveMagangHub(): void
    {
        $magang = DB::table('courses')->where('slug', 'assessment-maganghub-kemnaker')->first(['id', 'course_category_id']);
        if ($magang) {
            DB::table('courses')->where('id', $magang->id)->update(['is_assessment' => true, 'course_category_id' => null]);

            // "Recruitment Tool" only held this test; empty now, it would otherwise show as a school.
            $category = $magang->course_category_id;
            if ($category && ! DB::table('courses')->where('course_category_id', $category)->exists()
                && ! DB::table('course_categories')->where('parent_id', $category)->exists()) {
                DB::table('course_categories')->where('id', $category)->delete();
            }
        }
    }

    public function down(): void
    {
        $orphans = DB::table('courses')->whereNull('course_category_id');
        if ($orphans->exists()) {
            $category = DB::table('course_categories')->where('slug', 'penilaian-asesmen')->value('id')
                ?? DB::table('course_categories')->insertGetId(['name' => 'Recruitment Tool', 'slug' => 'penilaian-asesmen',
                    'description' => 'Program Penilaian dan Asesmen', 'created_at' => now(), 'updated_at' => now()]);
            $orphans->update(['course_category_id' => $category]);
        }

        Schema::table('question_options', fn (Blueprint $table) => $table->dropColumn('score'));
        Schema::table('course_questions', fn (Blueprint $table) => $table->dropConstrainedForeignId('dimension_id'));
        Schema::dropIfExists('assessment_dimensions');
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['is_assessment']);
            $table->dropColumn('is_assessment');
            $table->unsignedBigInteger('course_category_id')->nullable(false)->change();
        });
    }
};
