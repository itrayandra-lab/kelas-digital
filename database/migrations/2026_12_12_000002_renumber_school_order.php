<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Schools that shared a number get their own place (1, 2, 3, ...), keeping the order they are shown in now. */
    public function up(): void
    {
        DB::table('course_categories')->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->pluck('id')
            ->each(fn ($id, $i) => DB::table('course_categories')->where('id', $id)->update(['sort_order' => $i + 1]));
        Cache::forget('school-families');
    }

    public function down(): void
    {
        // The old numbers aren't needed: the order itself is unchanged.
    }
};
