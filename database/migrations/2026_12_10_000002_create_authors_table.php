<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Article authors get their own list, apart from the experts who teach classes. Articles that pointed at an expert
 * now point at an author with the same name; experts that only ever wrote articles are removed from the experts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->foreignId('author_id')->nullable()->after('author')->constrained()->nullOnDelete();
        });

        $authorFor = function (string $name): int {
            if ($id = DB::table('authors')->where('name', $name)->value('id')) {
                return $id;
            }
            $base = Str::slug($name) ?: 'penulis';
            $slug = $base;
            for ($i = 2; DB::table('authors')->where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }

            return DB::table('authors')->insertGetId(['name' => $name, 'slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
        };

        foreach (DB::table('articles')->whereNotNull('author')->where('author', '!=', '')->distinct()->pluck('author') as $name) {
            DB::table('articles')->where('author', $name)->update(['author_id' => $authorFor(trim($name))]);
        }

        $writers = DB::table('articles')->whereNotNull('expert_id')->distinct()->pluck('expert_id');
        Schema::table('articles', fn (Blueprint $table) => $table->dropConstrainedForeignId('expert_id'));

        // Profiles created only because someone wrote an article: no class, not on the homepage.
        DB::table('experts')->whereIn('id', $writers)->where('featured', false)
            ->whereNotExists(fn ($q) => $q->from('courses')->whereColumn('courses.expert_id', 'experts.id'))
            ->delete();
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->foreignId('expert_id')->nullable()->after('author')->constrained()->nullOnDelete();
        });
        Schema::table('articles', fn (Blueprint $table) => $table->dropConstrainedForeignId('author_id'));
        Schema::dropIfExists('authors');
    }
};
