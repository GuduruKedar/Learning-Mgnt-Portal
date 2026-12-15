<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OneCreditCourseStepDivision extends Model
{
    use HasFactory;

    protected $fillable = [
        'step_id',
        'one_credit_course_id',
        'division_name',
    ];

    public function step()
    {
        return $this->belongsTo(OneCreditCourseStep::class, 'step_id');
    }

    public function course()
    {
        return $this->belongsTo(OneCreditCourse::class, 'one_credit_course_id');
    }
}
