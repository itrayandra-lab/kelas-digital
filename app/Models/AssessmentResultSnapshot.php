<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentResultSnapshot extends Model
{
    protected $fillable = ['course_id', 'name', 'username', 'email', 'company', 'position', 'parts', 'pillars', 'dimensions', 'final_score'];

    protected $casts = ['pillars' => 'array', 'dimensions' => 'array', 'final_score' => 'float'];
}
