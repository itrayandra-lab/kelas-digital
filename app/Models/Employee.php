<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** One row of the HR employee list. Claimed once on /karyawan, which links it to the account it creates. */
class Employee extends Model
{
    protected $fillable = ['code', 'name', 'email', 'company', 'division', 'user_id', 'claimed_at'];

    protected $casts = ['claimed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Signs the user up for every assessment meant for employees; already enrolled ones are left as they are. */
    public static function enroll(iterable $userIds, ?Course $only = null): void
    {
        $courses = $only ? collect([$only]) : Course::where('is_assessment', true)->where('for_employees', true)->get(['id']);
        foreach ($courses as $course) {
            $have = DB::table('enrollments')->where('course_id', $course->id)->pluck('user_id')->flip();
            $rows = collect($userIds)->reject(fn ($id) => $have->has($id))->map(fn ($id) => [
                'user_id' => $id, 'course_id' => $course->id, 'status' => 'active', 'enrolled_at' => now(),
                'payment_status' => 'completed', 'payment_method' => 'free', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($rows->isNotEmpty()) {
                DB::table('enrollments')->insert($rows->values()->all());
            }
        }
    }
}
