<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One thing an assessment measures, e.g. "Problem solving" or "Sosial" (Introvert to Ekstrovert). Questions belong to a
 * dimension; a participant's result in it is the share of points earned there, and the weight is its share of the final score.
 */
class AssessmentDimension extends Model
{
    protected $fillable = ['course_id', 'name', 'weight', 'low_label', 'high_label', 'order'];

    protected $casts = ['weight' => 'integer'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function questions()
    {
        return $this->hasMany(CourseQuestion::class, 'dimension_id');
    }

    /** "Ekstrovert" for 70%, "Introvert" for 30%: which end of the scale a result leans to, when both ends are named. */
    public function leaning(float $percent): ?string
    {
        return $percent >= 50 ? $this->high_label : $this->low_label;
    }
}
