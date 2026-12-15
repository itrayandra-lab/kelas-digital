<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Campuses and companies get their own table, so the admin can filter learners by them and merge spellings of
     * the same place. The names learners typed so far become rows: spellings that differ only in case or spaces are
     * one row, named after the most used spelling. Students' names become campuses, everyone else's companies.
     */
    public function up(): void
    {
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('type', 20)->index();
            // Shown as a suggestion on the sign-up form even before three people chose it (set by an admin).
            $table->boolean('is_listed')->default(false);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->after('origin_type')->constrained()->nullOnDelete();
        });

        $groups = DB::table('users')->whereNotNull('institution')->get(['id', 'origin_type', 'institution'])
            ->groupBy(fn ($u) => mb_strtolower(Str::squish($u->institution)));

        foreach ($groups as $users) {
            $name = Str::squish($users->countBy(fn ($u) => Str::squish($u->institution))->sortDesc()->keys()->first());
            $type = $users->countBy('origin_type')->sortDesc()->keys()->first() === 'mahasiswa' ? 'kampus' : 'perusahaan';
            $id = DB::table('institutions')->insertGetId(['name' => $name, 'type' => $type, 'is_listed' => false, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('users')->whereIn('id', $users->pluck('id'))->update(['institution_id' => $id]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['institution']);
            $table->dropColumn('institution');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('institution', 150)->nullable()->index()->after('origin_type');
        });
        foreach (DB::table('institutions')->get(['id', 'name']) as $institution) {
            DB::table('users')->where('institution_id', $institution->id)->update(['institution' => $institution->name]);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
        });
        Schema::dropIfExists('institutions');
    }
};
