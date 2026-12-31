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
        'is_visible_to_students',
        'visibility_request_status',
        'visibility_request_action',
        'visibility_requested_by',
        'visibility_requested_at',
        'visibility_reviewed_by',
        'visibility_reviewed_at',
        'visibility_review_note',
        'visibility_decision_seen_at',
        'created_by',
    ];

    protected $casts = [
        'credits' => 'integer',
        'is_visible_to_students' => 'boolean',
        'visibility_requested_at' => 'datetime',
        'visibility_reviewed_at' => 'datetime',
        'visibility_decision_seen_at' => 'datetime',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'code');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function visibilityRequester()
    {
        return $this->belongsTo(User::class, 'visibility_requested_by');
    }

    public function visibilityReviewer()
    {
        return $this->belongsTo(User::class, 'visibility_reviewed_by');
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

    public const DEFAULT_STEP_COUNT = 8;

    public function stepDivisions()
    {
        return $this->hasMany(OneCreditCourseStepDivision::class, 'one_credit_course_id');
    }

    /**
     * Populate 8 default ordered learning steps ("Step 1".."Step 8") when the course has none.
     */
    public function ensureDefaultSteps(?int $creatorId = null): void
    {
        if ($this->steps()->exists()) {
            return;
        }

        $ownerId = $creatorId
            ?: $this->created_by
            ?: $this->faculty()->value('users.id')
            ?: User::orderBy('id')->value('id');

        if (!$ownerId) {
            return;
        }

        for ($i = 1; $i <= self::DEFAULT_STEP_COUNT; $i++) {
            OneCreditCourseStep::create([
                'one_credit_course_id' => $this->id,
                'title'                => "Step {$i}",
                'description'          => null,
                'step_order'           => $i,
                'created_by'           => $ownerId,
            ]);
        }
    }

    protected static function booted()
    {
        static::deleting(function (self $course) {
            $course->faculty()->detach();
            $course->students()->detach();
        });
    }
}
