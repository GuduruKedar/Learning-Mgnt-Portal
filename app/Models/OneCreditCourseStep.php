<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OneCreditCourseStep extends Model
{
    use HasFactory;

    protected $fillable = [
        'one_credit_course_id',
        'title',
        'description',
        'step_order',
        'created_by',
    ];

    protected $casts = [
        'step_order' => 'integer',
    ];

    public function course()
    {
        return $this->belongsTo(OneCreditCourse::class, 'one_credit_course_id');
    }

    public function divisions()
    {
        return $this->hasMany(OneCreditCourseStepDivision::class, 'step_id')->orderBy('id');
    }

    public function materials()
    {
        return $this->hasMany(CourseMaterial::class, 'one_credit_step_id')->latest();
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'one_credit_step_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
