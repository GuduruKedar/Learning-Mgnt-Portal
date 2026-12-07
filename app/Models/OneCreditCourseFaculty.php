<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OneCreditCourseFaculty extends Model
{
    use HasFactory;

    protected $table = 'one_credit_course_faculty';

    protected $fillable = [
        'one_credit_course_id',
        'faculty_id',
        'assigned_by',
    ];

    public function course()
    {
        return $this->belongsTo(OneCreditCourse::class, 'one_credit_course_id');
    }

    public function faculty()
    {
        return $this->belongsTo(User::class, 'faculty_id');
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
