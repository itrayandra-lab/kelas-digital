<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** "Udayana" next to "Universitas Udayana" is one campus: move its people to the full name and drop the short one. */
    public function up(): void
    {
        foreach (DB::table('institutions')->get(['id', 'name']) as $short) {
            $full = DB::table('institutions')->where('id', '!=', $short->id)
                ->whereRaw('lower(name) = ?', [mb_strtolower('Universitas '.$short->name)])->first(['id', 'type']);
            if (! $full) {
                continue;
            }
            DB::transaction(function () use ($short, $full) {
                DB::table('users')->where('institution_id', $short->id)->update(['institution_id' => $full->id]);
                DB::table('institutions')->where('id', $short->id)->delete();
            });
        }
    }

    public function down(): void
    {
        // Merged people can't be told apart again.
    }
};
