<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseDivision extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'one_credit_course_id',
        'staff_id',
        'name',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function oneCreditCourse()
    {
        return $this->belongsTo(OneCreditCourse::class, 'one_credit_course_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
