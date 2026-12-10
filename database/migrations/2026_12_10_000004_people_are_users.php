<?php

use App\Models\Expert;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Every person is a user, managed in one place (Admin > Users):
 * - each expert profile belongs to an account: the person's existing staff account, or a new pakar account;
 * - article authors become accounts with the new "penulis" role, and articles.author_id points at users;
 * - email and password may stay empty, for someone who doesn't log in yet; they can be filled in later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
        });

        DB::table('roles')->insertOrIgnore(['name' => 'penulis', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        $roleId = fn (string $name) => DB::table('roles')->where('name', $name)->where('guard_name', 'web')->value('id');

        $newUser = function (string $name, string $role) use ($roleId): int {
            $base = rtrim(substr(Str::slug($name, '_'), 0, 16), '_') ?: 'user';
            $username = $base;
            for ($i = 2; DB::table('users')->where('username', $username)->exists(); $i++) {
                $username = substr($base, 0, 16 - strlen((string) $i)).$i;
            }
            $id = DB::table('users')->insertGetId(['name' => $name, 'username' => $username, 'email' => null, 'password' => null, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('model_has_roles')->insert(['role_id' => $roleId($role), 'model_type' => 'App\Models\User', 'model_id' => $id]);

            return $id;
        };

        // Someone who already has a staff account (on the live site Wendra and Elan are admins) keeps it. Names are
        // compared without titles and degrees, and only a single match counts.
        $key = fn (string $name) => strtolower(implode(' ', Expert::nameWords($name)));
        $staff = DB::table('users')
            ->join('model_has_roles', fn ($j) => $j->on('model_has_roles.model_id', '=', 'users.id')->where('model_has_roles.model_type', 'App\Models\User'))
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', '!=', 'student')
            ->distinct()->get(['users.id', 'users.name']);
        $staffFor = function (string $name) use ($staff, $key): ?int {
            $matches = $staff->filter(fn ($u) => $key($u->name) === $key($name));

            return $matches->count() === 1 ? $matches->first()->id : null;
        };

        foreach (DB::table('experts')->whereNull('user_id')->get(['id', 'name']) as $expert) {
            $userId = $staffFor($expert->name);
            if ($userId && DB::table('experts')->where('user_id', $userId)->exists()) {
                $userId = null;
            }
            if (! $userId) {
                $userId = $newUser($expert->name, 'pakar');
                // The schools the profile was shown under become the schools this pakar looks after.
                foreach (DB::table('course_category_expert')->where('expert_id', $expert->id)->pluck('course_category_id') as $school) {
                    DB::table('course_category_user')->insertOrIgnore(['user_id' => $userId, 'course_category_id' => $school]);
                }
            }
            DB::table('experts')->where('id', $expert->id)->update(['user_id' => $userId]);
        }

        $userFor = [];
        foreach (DB::table('authors')->get(['id', 'name']) as $author) {
            // An author who also teaches, or already has a staff account, keeps that account.
            $userFor[$author->id] = DB::table('experts')->where('name', $author->name)->value('user_id')
                ?? $staffFor($author->name)
                ?? $newUser($author->name, 'penulis');
        }
        $articles = DB::table('articles')->whereNotNull('author_id')->pluck('author_id', 'id');

        Schema::table('articles', fn (Blueprint $table) => $table->dropConstrainedForeignId('author_id'));
        Schema::dropIfExists('authors');
        Schema::table('articles', fn (Blueprint $table) => $table->foreignId('author_id')->nullable()->after('author')->constrained('users')->nullOnDelete());
        foreach ($articles as $articleId => $authorId) {
            DB::table('articles')->where('id', $articleId)->update(['author_id' => $userFor[$authorId]]);
        }
    }

    public function down(): void
    {
        // shortcut: restores the schema only; the accounts made here stay, and articles lose their author link.
        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });
        Schema::table('articles', fn (Blueprint $table) => $table->dropConstrainedForeignId('author_id'));
        Schema::table('articles', fn (Blueprint $table) => $table->foreignId('author_id')->nullable()->after('author')->constrained()->nullOnDelete());
        DB::table('roles')->where('name', 'penulis')->delete();
    }
};
