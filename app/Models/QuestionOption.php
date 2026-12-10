<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionOption extends Model
{
    protected $fillable = ['course_question_id', 'text', 'is_correct', 'score'];

    /** score: points for this answer on a "skala sikap" question, set freely by the admin. */
    protected $casts = ['is_correct' => 'boolean', 'score' => 'integer'];
}
