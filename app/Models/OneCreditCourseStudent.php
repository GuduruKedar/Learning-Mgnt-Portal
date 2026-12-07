<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OneCreditCourseStudent extends Model
{
    use HasFactory;

    protected $table = 'one_credit_course_students';

    protected $fillable = [
        'one_credit_course_id',
        'student_id',
        'enrolled_by',
    ];

    public function course()
    {
        return $this->belongsTo(OneCreditCourse::class, 'one_credit_course_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function enrolledBy()
    {
        return $this->belongsTo(User::class, 'enrolled_by');
    }
}
