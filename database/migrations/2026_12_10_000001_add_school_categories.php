<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Schools become the top course categories and the old categories their sub categories, so a class is filed as
 * "Sekolah Kosmetik Indonesia > Formulasi". The schools an expert is shown under become a relation instead of JSON.
 */
return new class extends Migration
{
    /** The schools and the categories that were filed under them in config/homepage.php before this change. */
    private const SCHOOLS = [
        'sekolah-kosmetik-indonesia' => ['Sekolah Kosmetik Indonesia', []],
        'amaizing-class' => ['amAIzing Class', ['technology-ai']],
        'dobetter-class' => ['doBetter Class', ['digital-marketing', 'personal-branding', 'content-social-media']],
        'levelup-class' => ['LevelUp Class', ['business-strategy', 'leadership', 'komunikasi-soft-skills']],
    ];

    public function up(): void
    {
        Schema::table('course_categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('course_categories')->nullOnDelete();
        });

        $roots = [];
        foreach (self::SCHOOLS as $slug => [$name, $children]) {
            $roots[$slug] = DB::table('course_categories')->where('slug', $slug)->value('id')
                ?? DB::table('course_categories')->insertGetId(['name' => $name, 'slug' => $slug, 'description' => null, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('course_categories')->whereIn('slug', $children)->update(['parent_id' => $roots[$slug]]);
        }

        // The schools an expert profile is shown under on the public pages.
        Schema::create('course_category_expert', function (Blueprint $table) {
            $table->foreignId('expert_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['expert_id', 'course_category_id']);
        });

        foreach (DB::table('experts')->whereNotNull('schools')->get(['id', 'schools']) as $expert) {
            foreach (json_decode($expert->schools, true) ?: [] as $slug) {
                if (isset($roots[$slug])) {
                    DB::table('course_category_expert')->insertOrIgnore(['expert_id' => $expert->id, 'course_category_id' => $roots[$slug]]);
                }
            }
        }

        Schema::table('experts', fn (Blueprint $table) => $table->dropColumn('schools'));
    }

    public function down(): void
    {
        Schema::table('experts', fn (Blueprint $table) => $table->json('schools')->nullable());
        Schema::dropIfExists('course_category_expert');
        DB::table('course_categories')->update(['parent_id' => null]);
        Schema::table('course_categories', fn (Blueprint $table) => $table->dropConstrainedForeignId('parent_id'));
    }
};
