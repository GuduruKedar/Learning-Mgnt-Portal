<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OneCreditCourse extends Model
{
    use HasFactory;

    protected $table = 'one_credit_courses';

    protected $fillable = [
        'code',
        'name',
        'description',
        'credits',
        'department_id',
        'academic_year',
        'semester',
        'status',
        'created_by',
    ];

    protected $casts = [
        'credits' => 'integer',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'code');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function faculty()
    {
        return $this->belongsToMany(User::class, 'one_credit_course_faculty', 'one_credit_course_id', 'faculty_id')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'one_credit_course_students', 'one_credit_course_id', 'student_id')
            ->withPivot('enrolled_by')
            ->withTimestamps();
    }

    public function facultyAssignments()
    {
        return $this->hasMany(OneCreditCourseFaculty::class, 'one_credit_course_id');
    }

    public function studentEnrollments()
    {
        return $this->hasMany(OneCreditCourseStudent::class, 'one_credit_course_id');
    }

    /**
     * Alias matching regular Course::enrollments() so shared hub views render enrolled students uniformly.
     */
    public function enrollments()
    {
        return $this->belongsToMany(User::class, 'one_credit_course_students', 'one_credit_course_id', 'student_id')
            ->withPivot('enrolled_by')
            ->withTimestamps();
    }

    public function materials()
    {
        return $this->hasMany(CourseMaterial::class, 'one_credit_course_id');
    }

    public function divisions()
    {
        return $this->hasMany(CourseDivision::class, 'one_credit_course_id')->orderBy('name');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'one_credit_course_id');
    }

    public function steps()
    {
        return $this->hasMany(OneCreditCourseStep::class, 'one_credit_course_id')
            ->orderBy('step_order')
            ->orderBy('id');
    }

    public function stepDivisions()
    {
        return $this->hasMany(OneCreditCourseStepDivision::class, 'one_credit_course_id');
    }

    protected static function booted()
    {
        static::deleting(function (self $course) {
            $course->faculty()->detach();
            $course->students()->detach();
        });
    }
}
