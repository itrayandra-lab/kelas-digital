<?php

use App\Models\Institution;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Every known place now shows in the sign-up dropdown, and all-lowercase or all-caps names are tidied. */
    public function up(): void
    {
        DB::table('institutions')->update(['is_listed' => true]);

        foreach (DB::table('institutions')->get(['id', 'name']) as $row) {
            $tidy = Institution::tidy($row->name);
            if ($tidy !== $row->name) {
                DB::table('institutions')->where('id', $row->id)->update(['name' => $tidy]);
            }
        }

        // The two MagangHub partner companies, so their staff can pick them from the list.
        foreach (['CV Dian Indah Abadi', 'PT Lunaray Cahya Abadi'] as $company) {
            Institution::idFor('karyawan', $company);
        }
    }

    public function down(): void
    {
        // Names and visibility are data; nothing to undo.
    }
};
