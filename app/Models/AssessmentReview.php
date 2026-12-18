<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A reviewer's note on one participant: the employee's own context, what was verified, and the agreed follow-up. */
class AssessmentReview extends Model
{
    public const STATUSES = ['belum' => 'Belum ditinjau', 'berjalan' => 'Sedang ditinjau', 'selesai' => 'Selesai ditinjau'];

    protected $fillable = ['course_id', 'email', 'status', 'context', 'verification', 'follow_up', 'reviewer_id', 'reviewed_at'];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
