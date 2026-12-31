<?php

namespace App\Http\Controllers;

use App\Exports\OneCreditCourseStudentTemplateExport;
use App\Mail\OneCreditVisibilityDecisionMail;
use App\Models\Department;
use App\Models\OneCreditCourse;
use App\Models\OneCreditCourseFaculty;
use App\Models\OneCreditCourseStudent;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class InteractionCourseController extends Controller
{
    /**
     * Strictly enforce Super Admin ('sa') authorization on every endpoint.
     */
    private function ensureSuperAdmin(): void
    {
        if (!Auth::check() || Auth::user()->role !== 'sa') {
            abort(403, 'Unauthorized. Only Super Admin can manage Value Added Courses.');
        }
    }

    /**
     * Display One Credit Courses directory, counts, and Super Admin management hub.
     */
    public function oneCreditCourses(Request $request)
    {
        $this->ensureSuperAdmin();

        $courses = OneCreditCourse::with([
            'department.school',
            'faculty.profile.department',
            'visibilityRequester.profile.department',
        ])
            ->withCount(['faculty', 'students', 'materials', 'assignments', 'steps'])
            ->latest('id')
            ->get();

        $totalCoursesCount = $courses->count();
        $activeCoursesCount = $courses->where('status', 'active')->count();
        $totalFacultySeats = OneCreditCourseFaculty::count();
        $distinctFacultyCount = OneCreditCourseFaculty::distinct('faculty_id')->count('faculty_id');
        $totalStudentSeats = OneCreditCourseStudent::count();
        $distinctStudentsCount = OneCreditCourseStudent::distinct('student_id')->count('student_id');
        $pendingPublishRequests = $courses
            ->where('visibility_request_status', 'pending')
            ->values();

        $departments = Department::with('school')->orderBy('name', 'asc')->get();

        return view('interaction_courses.one_credit_courses', compact(
            'courses',
            'totalCoursesCount',
            'activeCoursesCount',
            'totalFacultySeats',
            'distinctFacultyCount',
            'totalStudentSeats',
            'distinctStudentsCount',
            'pendingPublishRequests',
            'departments'
        ));
    }

    /**
     * Create a new One Credit Course (Super Admin only).
     */
    public function storeOneCreditCourse(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'code'   => 'required|string|max:50',
            'name'   => 'required|string|max:255',
            'status' => 'required|in:active,inactive',
        ], [
            'code.required' => 'Course code is required (e.g., OCC-101).',
            'name.required' => 'Course name is required.',
        ]);

        $courseCode = strtoupper(trim($validated['code']));
        if (OneCreditCourse::whereRaw('UPPER(TRIM(code)) = ?', [$courseCode])->exists()) {
            return back()->withInput()->withErrors([
                'code' => "A Value Added Course with code '{$courseCode}' already exists.",
            ]);
        }

        $course = DB::transaction(function () use ($courseCode, $validated) {
            $created = OneCreditCourse::create([
                'code'                   => $courseCode,
                'name'                   => trim($validated['name']),
                'credits'                => 1,
                'status'                 => $validated['status'],
                'is_visible_to_students' => false,
                'created_by'             => Auth::id(),
            ]);
            $created->ensureDefaultSteps(Auth::id());

            return $created;
        });

        ActivityLogger::log(
            'one_credit_course_created',
            'Value Added Course Created',
            'Interaction Course',
            "Super Admin created Value Added Course '{$course->name}' ({$course->code}).",
            'success',
            [
                'entity_type' => 'OneCreditCourse',
                'entity_id'   => $course->id,
                'entity_name' => "{$course->code} - {$course->name}",
            ]
        );

        return redirect()->route('interaction.one_credit_courses.index')
            ->with('success', "Value Added Course '{$course->code} - {$course->name}' created successfully.");
    }

    /**
     * Update an existing One Credit Course (Super Admin only).
     */
    public function updateOneCreditCourse(Request $request, $id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::findOrFail($id);

        $validated = $request->validate([
            'code'   => 'required|string|max:50',
            'name'   => 'required|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $courseCode = strtoupper(trim($validated['code']));
        if (OneCreditCourse::where('id', '!=', $course->id)->whereRaw('UPPER(TRIM(code)) = ?', [$courseCode])->exists()) {
            return back()->withInput()->withErrors([
                'code' => "Another Value Added Course with code '{$courseCode}' already exists.",
            ]);
        }

        $course->update([
            'code'          => $courseCode,
            'name'          => trim($validated['name']),
            'description'   => null,
            'department_id' => null,
            'academic_year' => null,
            'semester'      => null,
            'status'        => $validated['status'],
        ]);

        ActivityLogger::log(
            'one_credit_course_updated',
            'Value Added Course Updated',
            'Interaction Course',
            "Super Admin updated Value Added Course '{$course->name}' ({$course->code}).",
            'info',
            [
                'entity_type' => 'OneCreditCourse',
                'entity_id'   => $course->id,
                'entity_name' => "{$course->code} - {$course->name}",
            ]
        );

        return redirect()->route('interaction.one_credit_courses.index')
            ->with('success', "Value Added Course '{$course->code} - {$course->name}' updated successfully.");
    }

    /**
     * Delete a One Credit Course cleanly (Super Admin only).
     */
    public function destroyOneCreditCourse($id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::withCount(['faculty', 'students'])->findOrFail($id);
        $courseName = $course->name;
        $courseCode = $course->code;
        $facultyCount = $course->faculty_count;
        $studentsCount = $course->students_count;

        if ($facultyCount > 0 || $studentsCount > 0) {
            $enrolledParts = [];
            if ($facultyCount > 0) {
                $enrolledParts[] = $facultyCount . ' faculty ' . ($facultyCount === 1 ? 'member' : 'members');
            }
            if ($studentsCount > 0) {
                $enrolledParts[] = $studentsCount . ' ' . ($studentsCount === 1 ? 'student' : 'students');
            }
            $enrolledSummary = implode(' and ', $enrolledParts);
            $verb = ($facultyCount > 0 && $studentsCount > 0) || $facultyCount > 1 || $studentsCount > 1 ? 'are' : 'is';
            $unenrollTarget = ($facultyCount > 0 && $studentsCount > 0)
                ? 'faculty and students'
                : ($facultyCount > 0 ? 'faculty' : 'students');

            return redirect()->route('interaction.one_credit_courses.index')
                ->with('error', "Cannot delete Value Added Course '{$courseCode} - {$courseName}' because {$enrolledSummary} {$verb} currently enrolled. Please unenroll all {$unenrollTarget} first before deleting this course.");
        }

        DB::transaction(function () use ($course) {
            $course->delete();
        });

        ActivityLogger::log(
            'one_credit_course_deleted',
            'Value Added Course Deleted',
            'Interaction Course',
            "Super Admin deleted Value Added Course '{$courseName}' ({$courseCode}). Detached {$facultyCount} faculty and {$studentsCount} student(s).",
            'warning',
            [
                'entity_type' => 'OneCreditCourse',
                'entity_name' => "{$courseCode} - {$courseName}",
            ]
        );

        return redirect()->route('interaction.one_credit_courses.index')
            ->with('success', "Value Added Course '{$courseCode} - {$courseName}' deleted successfully.");
    }

    /**
     * Return full course inspector details (JSON) for the view modal.
     */
    public function courseDetails($id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::with([
            'department.school',
            'faculty.profile.department',
            'students.profile.department',
        ])->findOrFail($id);

        return response()->json([
            'id'            => $course->id,
            'code'          => $course->code,
            'name'          => $course->name,
            'credits'       => $course->credits,
            'status'        => $course->status,
            'faculty_count' => $course->faculty->count(),
            'students_count'=> $course->students->count(),
            'faculty'       => $course->faculty->map(function ($f) {
                $fullName = trim(($f->profile?->title ? $f->profile->title . ' ' : '') . ($f->profile?->first_name ?? '') . ' ' . ($f->profile?->last_name ?? ''));
                return [
                    'id'         => $f->id,
                    'username'   => $f->username,
                    'name'       => $fullName ?: $f->username,
                    'department' => $f->profile?->department?->name ?? ($f->profile?->departments_id ?? 'N/A'),
                    'designation'=> $f->profile?->designation ?? 'Faculty',
                    'email'      => $f->profile?->email ?? '',
                    'phone'      => $f->profile?->phone ?? '',
                ];
            })->values(),
            'students'      => $course->students->map(function ($s) {
                $fullName = trim(($s->profile?->first_name ?? '') . ' ' . ($s->profile?->last_name ?? ''));
                return [
                    'id'         => $s->id,
                    'username'   => $s->username,
                    'name'       => $fullName ?: $s->username,
                    'department' => $s->profile?->department?->name ?? ($s->profile?->departments_id ?? 'N/A'),
                    'year'       => $s->profile?->academic_year ?? '-',
                    'email'      => $s->profile?->email ?? '',
                    'phone'      => $s->profile?->phone ?? '',
                ];
            })->values(),
        ]);
    }

    /**
     * Return comprehensive Value Added Course details (steps, materials, assessments, requester, enrollments)
     * so Super Admin can thoroughly review a Faculty "Show to Students" request before accepting/declining.
     */
    public function publishReviewDetails($id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::with([
            'department.school',
            'faculty.profile.department',
            'students.profile.department',
            'visibilityRequester.profile.department',
            'steps.divisions',
            'steps.materials',
            'steps.assignments' => fn($q) => $q->withCount(['questions', 'submissions']),
            'materials',
            'assignments' => fn($q) => $q->withCount(['questions', 'submissions']),
        ])->findOrFail($id);

        $requester = $course->visibilityRequester;
        $requesterName = $requester
            ? (trim(($requester->profile?->title ? $requester->profile->title . ' ' : '') . ($requester->profile?->first_name ?? '') . ' ' . ($requester->profile?->last_name ?? '')) ?: $requester->username)
            : null;

        $stepsPayload = $course->steps->values()->map(function ($step, $idx) {
            return [
                'id'          => $step->id,
                'step_number' => $idx + 1,
                'title'       => $step->title,
                'description' => $step->description,
                'divisions'   => $step->divisions->pluck('division_name')->values()->all(),
                'materials'   => $step->materials->map(function ($m) {
                    return [
                        'id'       => $m->id,
                        'title'    => $m->title,
                        'type'     => $m->type,
                        'platform' => $m->platform ?: $m->type,
                        'division' => $m->effective_division,
                    ];
                })->values()->all(),
                'assignments' => $step->assignments->map(function ($a) {
                    return [
                        'id'              => $a->id,
                        'title'           => $a->title,
                        'status'          => $a->status ?? 'published',
                        'questions_count' => $a->questions_count ?? 0,
                        'max_marks'       => $a->max_marks ?? 0,
                        'due_date'        => $a->due_date ? $a->due_date->format('M d, Y h:i A') : null,
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        $unassignedMaterialsCount = $course->materials->whereNull('one_credit_step_id')->count();
        $unassignedAssignmentsCount = $course->assignments->whereNull('one_credit_step_id')->count();

        return response()->json([
            'id'                        => $course->id,
            'code'                      => $course->code,
            'name'                      => $course->name,
            'credits'                   => $course->credits ?? 1,
            'status'                    => $course->status,
            'department'                => $course->department?->name ?? 'General / Inter-Departmental',
            'is_visible_to_students'    => (bool) $course->is_visible_to_students,
            'visibility_request_status' => $course->visibility_request_status ?? 'none',
            'visibility_request_action' => $course->visibility_request_action ?: ($course->is_visible_to_students ? 'hide' : 'show'),
            'requested_at'              => $course->visibility_requested_at ? $course->visibility_requested_at->format('M d, Y h:i A') : null,
            'requested_at_human'        => $course->visibility_requested_at ? $course->visibility_requested_at->diffForHumans() : null,
            'review_note'               => $course->visibility_review_note,
            'requester'                 => $requester ? [
                'id'          => $requester->id,
                'name'        => $requesterName,
                'username'    => $requester->username,
                'designation' => $requester->profile?->designation ?? 'Faculty',
                'department'  => $requester->profile?->department?->name ?? 'N/A',
            ] : null,
            'counts'                    => [
                'steps'                  => count($stepsPayload),
                'materials'              => $course->materials->count(),
                'assignments'            => $course->assignments->count(),
                'faculty'                => $course->faculty->count(),
                'students'               => $course->students->count(),
                'unassigned_materials'   => $unassignedMaterialsCount,
                'unassigned_assignments' => $unassignedAssignmentsCount,
            ],
            'steps'                     => $stepsPayload,
            'faculty'                   => $course->faculty->map(function ($f) {
                $fullName = trim(($f->profile?->title ? $f->profile->title . ' ' : '') . ($f->profile?->first_name ?? '') . ' ' . ($f->profile?->last_name ?? ''));
                return [
                    'username'   => $f->username,
                    'name'       => $fullName ?: $f->username,
                    'department' => $f->profile?->department?->name ?? 'N/A',
                ];
            })->values()->all(),
            'hub_url'                   => route('staff.one_credit_courses.materials', $course->id),
        ]);
    }

    /**
     * Super Admin accepts a faculty publish request and makes the Value Added Course visible to students.
     */
    public function approveVisibility(Request $request, $id)
    {
        return $this->recordVisibilityDecision($request, $id, true);
    }

    /**
     * Super Admin declines a faculty publish request while keeping the course hidden from students.
     */
    public function rejectVisibility(Request $request, $id)
    {
        return $this->recordVisibilityDecision($request, $id, false);
    }

    /**
     * Persist Super Admin accept/decline decision, log activity, and notify the requesting faculty member.
     */
    private function recordVisibilityDecision(Request $request, $id, bool $approved)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'note' => 'nullable|string|max:500',
        ]);

        $course = OneCreditCourse::with(['visibilityRequester.profile'])->findOrFail($id);
        $decision = $approved ? 'approved' : 'rejected';
        $reqAction = $course->visibility_request_action ?: ($course->is_visible_to_students ? 'hide' : 'show');
        $isHideRequest = $reqAction === 'hide';
        $note = !empty($validated['note'])
            ? trim($validated['note'])
            : ($approved ? null : ($isHideRequest
                ? 'Super Admin declined hiding this course at this time.'
                : 'Please review and update course content before requesting visibility again.'));

        $newVisibleState = $approved
            ? ($isHideRequest ? false : true)
            : (bool) $course->is_visible_to_students;

        $course->is_visible_to_students = $newVisibleState;
        $course->visibility_request_status = $decision;
        $course->visibility_request_action = $reqAction;
        $course->visibility_reviewed_by = Auth::id();
        $course->visibility_reviewed_at = now();
        $course->visibility_review_note = $note;
        $course->visibility_decision_seen_at = null;
        $course->save();

        ActivityLogger::log(
            $approved ? 'one_credit_visibility_approved' : 'one_credit_visibility_rejected',
            $approved
                ? ($isHideRequest ? 'Value Added Course Hide Approved' : 'Value Added Course Show Approved')
                : ($isHideRequest ? 'Value Added Course Hide Declined' : 'Value Added Course Show Declined'),
            'Interaction Course',
            $approved
                ? ($isHideRequest
                    ? "Super Admin approved hiding Value Added Course '{$course->code} - {$course->name}' from enrolled students."
                    : "Super Admin approved and published Value Added Course '{$course->code} - {$course->name}' to enrolled students.")
                : ($isHideRequest
                    ? "Super Admin declined hide request for Value Added Course '{$course->code} - {$course->name}'."
                    : "Super Admin declined show request for Value Added Course '{$course->code} - {$course->name}'."),
            $approved ? 'success' : 'warning',
            [
                'entity_type' => 'OneCreditCourse',
                'entity_id'   => $course->id,
                'entity_name' => "{$course->code} - {$course->name}",
            ]
        );

        $requester = $course->visibilityRequester;
        $requesterNotifiedLabel = '';
        if ($requester) {
            $requesterName = trim(($requester->profile?->first_name ?? '') . ' ' . ($requester->profile?->last_name ?? '')) ?: $requester->username;
            $requesterNotifiedLabel = " Notification sent to {$requesterName}.";

            $reviewer = Auth::user();
            $reviewerName = trim(($reviewer->profile?->first_name ?? '') . ' ' . ($reviewer->profile?->last_name ?? '')) ?: 'Super Admin';
            $requesterEmail = $requester->email ?: ($requester->profile?->email ?? null);

            if (!empty($requesterEmail) && filter_var($requesterEmail, FILTER_VALIDATE_EMAIL)) {
                $this->dispatchVisibilityDecisionEmailAsync($course, $requester, $decision, $note, $reviewerName, $reqAction, $reviewer?->id ?? 0);
            }
        }

        if ($approved) {
            $msg = $isHideRequest
                ? "Approved! Value Added Course '{$course->code} - {$course->name}' is now hidden from enrolled students.{$requesterNotifiedLabel}"
                : "Approved! Value Added Course '{$course->code} - {$course->name}' is now visible to enrolled students.{$requesterNotifiedLabel}";
        } else {
            $msg = $isHideRequest
                ? "Hide request declined. Value Added Course '{$course->code} - {$course->name}' remains visible to students.{$requesterNotifiedLabel}"
                : "Show request declined. Value Added Course '{$course->code} - {$course->name}' remains hidden from students.{$requesterNotifiedLabel}";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success'                   => true,
                'message'                   => $msg,
                'is_visible_to_students'    => $newVisibleState,
                'visibility_request_status' => $decision,
                'visibility_request_action' => $reqAction,
                'notified_requester'        => (bool) $requester,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Dispatch the visibility decision email without blocking the Super Admin HTTP response.
     */
    private function dispatchVisibilityDecisionEmailAsync(
        OneCreditCourse $course,
        User $requester,
        string $decision,
        ?string $note,
        string $reviewerName,
        string $reqAction,
        int $reviewerId
    ): void {
        if (Mail::getFacadeRoot() instanceof \Illuminate\Support\Testing\Fakes\MailFake) {
            $requesterEmail = $requester->email ?: ($requester->profile?->email ?? null);
            if ($requesterEmail) {
                Mail::to($requesterEmail)->send(new OneCreditVisibilityDecisionMail($course, $requester, $decision, $note, $reviewerName, $reqAction));
            }
            return;
        }

        try {
            $phpBin = str_contains(strtolower(basename(PHP_BINARY)), 'php')
                ? PHP_BINARY
                : (is_file(PHP_BINDIR . DIRECTORY_SEPARATOR . 'php.exe') ? PHP_BINDIR . DIRECTORY_SEPARATOR . 'php.exe' : 'php');
            $artisanPath = base_path('artisan');
            $courseId = (int) $course->id;
            $revId = (int) $reviewerId;

            if (DIRECTORY_SEPARATOR === '\\') {
                if (function_exists('popen')) {
                    $cmd = 'start /B "" ' . escapeshellarg($phpBin) . ' ' . escapeshellarg($artisanPath) . " occ:send-visibility-decision-mail {$courseId} {$revId} > NUL 2>&1";
                    $proc = @popen($cmd, 'r');
                    if (is_resource($proc)) {
                        @pclose($proc);
                    }
                }
            } elseif (function_exists('exec')) {
                @exec(escapeshellarg($phpBin) . ' ' . escapeshellarg($artisanPath) . " occ:send-visibility-decision-mail {$courseId} {$revId} > /dev/null 2>&1 &");
            }
        } catch (\Throwable $e) {
            Log::warning('[OneCreditVisibilityDecisionMail] Failed queuing async email process: ' . $e->getMessage());
        }
    }

    /**
     * Fetch faculty candidates & currently enrolled faculty for a course (JSON).
     */
    public function fetchFacultyCandidates(Request $request, $id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::findOrFail($id);
        $enrolledIds = OneCreditCourseFaculty::where('one_credit_course_id', $course->id)
            ->pluck('faculty_id')
            ->toArray();

        $search = trim((string)$request->query('search', ''));
        $deptId = $request->query('department_id', 'all');
        $status = $request->query('status', 'all'); // all, enrolled, available

        $query = User::role('sta')
            ->with(['profile.department'])
            ->orderBy('username', 'asc');

        if ($deptId && $deptId !== 'all') {
            $query->whereHas('profile', function ($q) use ($deptId) {
                $q->where('departments_id', $deptId);
            });
        }

        if ($status === 'enrolled') {
            $query->whereIn('id', !empty($enrolledIds) ? $enrolledIds : [0]);
        } elseif ($status === 'available' && !empty($enrolledIds)) {
            $query->whereNotIn('id', $enrolledIds);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhereHas('profile', function ($pq) use ($search) {
                      $pq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhereRaw("CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) LIKE ?", ["%{$search}%"])
                         ->orWhere('email', 'like', "%{$search}%")
                         ->orWhere('designation', 'like', "%{$search}%");
                  });
            });
        }

        $totalMatched = (clone $query)->count();
        $list = $query->take(100)->get()->map(function ($u) use ($enrolledIds) {
            $fullName = trim(($u->profile?->title ? $u->profile->title . ' ' : '') . ($u->profile?->first_name ?? '') . ' ' . ($u->profile?->last_name ?? ''));
            return [
                'id'          => $u->id,
                'username'    => $u->username,
                'name'        => $fullName ?: $u->username,
                'department'  => $u->profile?->department?->name ?? ($u->profile?->departments_id ?? 'N/A'),
                'dept_code'   => $u->profile?->departments_id ?? '',
                'designation' => $u->profile?->designation ?? 'Faculty',
                'email'       => $u->profile?->email ?? '',
                'is_enrolled' => in_array($u->id, $enrolledIds),
            ];
        })->values();

        return response()->json([
            'course'                 => ['id' => $course->id, 'code' => $course->code, 'name' => $course->name],
            'enrolled_count'         => count($enrolledIds),
            'distinct_faculty_count' => OneCreditCourseFaculty::distinct('faculty_id')->count('faculty_id'),
            'total_matched'          => $totalMatched,
            'items'                  => $list,
        ]);
    }

    /**
     * Enroll selected faculty into a One Credit Course (Super Admin only).
     */
    public function enrollFaculty(Request $request, $id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::findOrFail($id);

        $validated = $request->validate([
            'faculty_ids'   => 'required|array|min:1',
            'faculty_ids.*' => 'integer|exists:users,id',
        ]);

        // Ensure only valid faculty ('sta') users are enrolled
        $validFacultyIds = User::role('sta')
            ->whereIn('id', $validated['faculty_ids'])
            ->pluck('id')
            ->toArray();

        if (empty($validFacultyIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No valid faculty accounts selected.',
            ], 422);
        }

        $existingIds = OneCreditCourseFaculty::where('one_credit_course_id', $course->id)
            ->pluck('faculty_id')
            ->toArray();
        $newlyAddedIds = array_values(array_diff($validFacultyIds, $existingIds));

        $syncPayload = [];
        foreach ($validFacultyIds as $fid) {
            $syncPayload[$fid] = ['assigned_by' => Auth::id()];
        }
        $course->faculty()->syncWithoutDetaching($syncPayload);

        $newCount = count($newlyAddedIds);
        $totalEnrolled = $course->faculty()->count();

        if ($newCount > 0) {
            ActivityLogger::log(
                'one_credit_faculty_enrolled',
                'Faculty Enrolled in Value Added Course',
                'Interaction Course',
                "Super Admin enrolled {$newCount} faculty member(s) into '{$course->code} - {$course->name}'.",
                'success',
                [
                    'entity_type' => 'OneCreditCourse',
                    'entity_id'   => $course->id,
                    'entity_name' => "{$course->code} - {$course->name}",
                ]
            );
        }

        return response()->json([
            'success'                => true,
            'newly_enrolled'         => $newCount,
            'enrolled_count'         => $totalEnrolled,
            'distinct_faculty_count' => OneCreditCourseFaculty::distinct('faculty_id')->count('faculty_id'),
            'message'                => $newCount > 0
                ? "Successfully enrolled {$newCount} faculty member(s) into {$course->code}."
                : 'Selected faculty member(s) are already enrolled in this course.',
        ]);
    }

    /**
     * Remove/unenroll a faculty member from a One Credit Course (Super Admin only).
     */
    public function unenrollFaculty($id, $facultyId)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::findOrFail($id);
        $faculty = User::findOrFail($facultyId);

        $course->faculty()->detach($faculty->id);
        $totalEnrolled = $course->faculty()->count();

        ActivityLogger::log(
            'one_credit_faculty_unenrolled',
            'Faculty Unenrolled from Value Added Course',
            'Interaction Course',
            "Super Admin removed faculty '{$faculty->username}' from '{$course->code} - {$course->name}'.",
            'info',
            [
                'entity_type' => 'OneCreditCourse',
                'entity_id'   => $course->id,
                'entity_name' => "{$course->code} - {$course->name}",
            ]
        );

        return response()->json([
            'success'                => true,
            'enrolled_count'         => $totalEnrolled,
            'distinct_faculty_count' => OneCreditCourseFaculty::distinct('faculty_id')->count('faculty_id'),
            'message'                => "Removed faculty '{$faculty->username}' from {$course->code}.",
        ]);
    }

    /**
     * Remove/unenroll ALL faculty members from a Value Added Course at once (Super Admin only).
     */
    public function unenrollAllFaculty($id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::findOrFail($id);
        $removedCount = $course->faculty()->count();

        if ($removedCount > 0) {
            $course->faculty()->detach();

            ActivityLogger::log(
                'one_credit_faculty_unenrolled_all',
                'All Faculty Unenrolled from Value Added Course',
                'Interaction Course',
                "Super Admin removed all {$removedCount} faculty member(s) from '{$course->code} - {$course->name}'.",
                'warning',
                [
                    'entity_type' => 'OneCreditCourse',
                    'entity_id'   => $course->id,
                    'entity_name' => "{$course->code} - {$course->name}",
                ]
            );
        }

        return response()->json([
            'success'                => true,
            'removed_count'          => $removedCount,
            'enrolled_count'         => 0,
            'distinct_faculty_count' => OneCreditCourseFaculty::distinct('faculty_id')->count('faculty_id'),
            'message'                => $removedCount > 0
                ? "Removed all {$removedCount} faculty member(s) from {$course->code}."
                : "No faculty members were enrolled in {$course->code}.",
        ]);
    }

    /**
     * Fetch student candidates & currently enrolled students for a course (JSON, optimized for 4000+ students).
     */
    public function fetchStudentCandidates(Request $request, $id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::findOrFail($id);
        $enrolledIds = OneCreditCourseStudent::where('one_credit_course_id', $course->id)
            ->pluck('student_id')
            ->toArray();

        $search = trim((string)$request->query('search', ''));
        $deptId = $request->query('department_id', 'all');
        $year = $request->query('year', 'all');
        $status = $request->query('status', 'all'); // all, enrolled, available

        $query = User::role('stu')
            ->with(['profile.department', 'profile.program'])
            ->orderBy('username', 'asc');

        if (($deptId && $deptId !== 'all') || ($year && $year !== 'all')) {
            $query->whereHas('profile', function ($q) use ($deptId, $year) {
                if ($deptId && $deptId !== 'all') {
                    $q->where('departments_id', $deptId);
                }
                if ($year && $year !== 'all') {
                    $q->where('academic_year', $year);
                }
            });
        }

        if ($status === 'enrolled') {
            $query->whereIn('id', !empty($enrolledIds) ? $enrolledIds : [0]);
        } elseif ($status === 'available' && !empty($enrolledIds)) {
            $query->whereNotIn('id', $enrolledIds);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhereHas('profile', function ($pq) use ($search) {
                      $pq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhereRaw("CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) LIKE ?", ["%{$search}%"])
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $totalMatched = (clone $query)->count();
        $list = $query->take(100)->get()->map(function ($u) use ($enrolledIds) {
            $fullName = trim(($u->profile?->first_name ?? '') . ' ' . ($u->profile?->last_name ?? ''));
            return [
                'id'          => $u->id,
                'username'    => $u->username,
                'name'        => $fullName ?: $u->username,
                'department'  => $u->profile?->department?->name ?? ($u->profile?->departments_id ?? 'N/A'),
                'dept_code'   => $u->profile?->departments_id ?? '',
                'year'        => $u->profile?->academic_year ?? '-',
                'program'     => $u->profile?->program?->name ?? ($u->profile?->programs_id ?? ''),
                'email'       => $u->profile?->email ?? '',
                'is_enrolled' => in_array($u->id, $enrolledIds),
            ];
        })->values();

        return response()->json([
            'course'                  => ['id' => $course->id, 'code' => $course->code, 'name' => $course->name],
            'enrolled_count'          => count($enrolledIds),
            'distinct_students_count' => OneCreditCourseStudent::distinct('student_id')->count('student_id'),
            'total_matched'           => $totalMatched,
            'limit_shown'             => 100,
            'items'                   => $list,
        ]);
    }

    /**
     * Enroll selected students into a One Credit Course (Super Admin only).
     */
    public function enrollStudents(Request $request, $id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::findOrFail($id);

        $validated = $request->validate([
            'student_ids'   => 'required|array|min:1',
            'student_ids.*' => 'integer|exists:users,id',
        ]);

        // Ensure only valid student ('stu') users are enrolled
        $validStudentIds = User::role('stu')
            ->whereIn('id', $validated['student_ids'])
            ->pluck('id')
            ->toArray();

        if (empty($validStudentIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No valid student accounts selected.',
            ], 422);
        }

        $existingIds = OneCreditCourseStudent::where('one_credit_course_id', $course->id)
            ->pluck('student_id')
            ->toArray();
        $newlyAddedIds = array_values(array_diff($validStudentIds, $existingIds));

        $syncPayload = [];
        foreach ($validStudentIds as $sid) {
            $syncPayload[$sid] = ['enrolled_by' => Auth::id()];
        }
        $course->students()->syncWithoutDetaching($syncPayload);

        $newCount = count($newlyAddedIds);
        $totalEnrolled = $course->students()->count();

        if ($newCount > 0) {
            ActivityLogger::log(
                'one_credit_students_enrolled',
                'Students Enrolled in Value Added Course',
                'Interaction Course',
                "Super Admin enrolled {$newCount} student(s) into '{$course->code} - {$course->name}'.",
                'success',
                [
                    'entity_type' => 'OneCreditCourse',
                    'entity_id'   => $course->id,
                    'entity_name' => "{$course->code} - {$course->name}",
                ]
            );
        }

        return response()->json([
            'success'                 => true,
            'newly_enrolled'          => $newCount,
            'enrolled_count'          => $totalEnrolled,
            'distinct_students_count' => OneCreditCourseStudent::distinct('student_id')->count('student_id'),
            'message'                 => $newCount > 0
                ? "Successfully enrolled {$newCount} student(s) into {$course->code}."
                : 'Selected student(s) are already enrolled in this course.',
        ]);
    }

    /**
     * Download a sample Excel file containing only the register_number column (Super Admin only).
     */
    public function downloadStudentSampleExcel()
    {
        $this->ensureSuperAdmin();

        $sampleStudents = User::role('stu')
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->orderBy('username', 'asc')
            ->limit(3)
            ->pluck('username')
            ->toArray();

        return Excel::download(
            new OneCreditCourseStudentTemplateExport($sampleStudents),
            'One_Credit_Course_Students_Sample.xlsx'
        );
    }

    /**
     * Bulk enroll students by pasting register numbers (Super Admin only).
     */
    public function bulkEnrollStudentsByRegNo(Request $request, $id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::findOrFail($id);

        $validated = $request->validate([
            'register_numbers' => 'required|string|max:50000',
        ]);

        $tokens = preg_split('/[\s,;]+/', trim($validated['register_numbers']), -1, PREG_SPLIT_NO_EMPTY);
        $tokens = array_values(array_unique(array_map(fn($t) => strtoupper(trim($t)), $tokens)));

        if (empty($tokens)) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter at least one valid register number.',
            ], 422);
        }

        return response()->json($this->enrollStudentTokens($course, $tokens, 'register number'));
    }

    /**
     * Bulk enroll students by uploading an Excel/CSV sheet of register numbers (Super Admin only).
     */
    public function bulkEnrollStudentsByExcel(Request $request, $id)
    {
        $this->ensureSuperAdmin();
        @set_time_limit(180);

        $course = OneCreditCourse::findOrFail($id);

        $file = $request->file('file');
        $base64 = $request->input('file_base64');
        $chunkData = $request->input('chunk_data');

        if (!$file && !$base64 && !$chunkData) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a valid .xlsx, .xls, or .csv file to upload.',
            ], 422);
        }

        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $tempPath = null;
        $cleanupTemp = false;
        $partPath = null;
        $ext = 'xlsx';

        try {
            if ($chunkData !== null) {
                $request->validate([
                    'upload_id'    => 'required|string|max:80',
                    'chunk_index'  => 'required|integer|min:0',
                    'total_chunks' => 'required|integer|min:1|max:500',
                    'chunk_data'   => 'required|string|max:100000',
                    'file_name'    => 'nullable|string|max:255',
                ]);

                $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('upload_id'));
                $chunkIndex = (int) $request->input('chunk_index');
                $totalChunks = (int) $request->input('total_chunks');
                $partPath = $tempDir . '/occ_chunk_' . $safeId . '.part';

                file_put_contents($partPath, $chunkData, $chunkIndex === 0 ? 0 : FILE_APPEND);

                if ($chunkIndex < $totalChunks - 1) {
                    $partPath = null; // Keep assembled partial chunks until final chunk arrives
                    return response()->json([
                        'success'        => true,
                        'complete'       => false,
                        'chunk_received' => $chunkIndex,
                    ]);
                }

                $base64 = (string) file_get_contents($partPath);
                @unlink($partPath);
                $partPath = null;
            }

            if ($base64) {
                if ($chunkData === null) {
                    $request->validate([
                        'file_base64' => 'required|string|max:15000000',
                        'file_name'   => 'nullable|string|max:255',
                    ]);
                }

                if (preg_match('/^data:.*?;base64,/', $base64, $match)) {
                    $base64 = substr($base64, strlen($match[0]));
                }
                $decoded = base64_decode($base64, true);
                if ($decoded === false || $decoded === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Uploaded file data is invalid. Please re-select the Excel file and try again.',
                    ], 422);
                }

                $ext = strtolower(pathinfo((string) $request->input('file_name', 'students.xlsx'), PATHINFO_EXTENSION)) ?: 'xlsx';
                if (!in_array($ext, ['xlsx', 'xls', 'csv', 'txt'], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unsupported file type. Please upload an .xlsx, .xls, or .csv file.',
                    ], 422);
                }

                $tempPath = $tempDir . '/' . uniqid('occ_students_', true) . '.' . $ext;
                file_put_contents($tempPath, $decoded);
                $cleanupTemp = true;
            } else {
                $request->validate([
                    'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
                ]);

                if (!$file->isValid()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Uploaded file could not be read. Please select a valid Excel or CSV file.',
                    ], 422);
                }

                $ext = strtolower($file->getClientOriginalExtension() ?: 'xlsx');
                $tempPath = $file->getRealPath();
            }

            $tokens = $this->extractRegisterNumbersFromExcel($tempPath, $ext);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('OCC Bulk Excel error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'success' => false,
                'message' => 'Could not read the Excel file. Please use the sample Excel template and try again.',
            ], 422);
        } finally {
            if ($partPath && file_exists($partPath)) {
                @unlink($partPath);
            }
            if ($cleanupTemp && $tempPath && file_exists($tempPath)) {
                @unlink($tempPath);
            }
        }

        if (empty($tokens)) {
            return response()->json([
                'success' => false,
                'message' => 'No register numbers were found in the uploaded file. Please add register numbers under the "register_number" column.',
            ], 422);
        }

        return response()->json($this->enrollStudentTokens($course, $tokens, 'Excel upload'));
    }

    /**
     * Match normalized register numbers to student accounts and enroll them into a course.
     */
    private function enrollStudentTokens(OneCreditCourse $course, array $tokens, string $sourceLabel): array
    {
        $matchedStudents = collect();
        foreach (array_chunk($tokens, 500) as $tokenChunk) {
            $chunkUsers = User::role('stu')
                ->whereIn(DB::raw('UPPER(username)'), $tokenChunk)
                ->get(['id', 'username']);
            $matchedStudents = $matchedStudents->merge($chunkUsers);
        }

        $matchedStudents = $matchedStudents->unique('id')->values();
        $matchedUpper = $matchedStudents->pluck('username')->map(fn($u) => strtoupper(trim($u)))->toArray();
        $notFound = array_values(array_diff($tokens, $matchedUpper));

        $matchedIds = $matchedStudents->pluck('id')->toArray();
        $existingIds = OneCreditCourseStudent::where('one_credit_course_id', $course->id)
            ->pluck('student_id')
            ->toArray();
        $newlyAddedIds = array_values(array_diff($matchedIds, $existingIds));
        $alreadyIds = array_values(array_intersect($matchedIds, $existingIds));

        if (!empty($newlyAddedIds)) {
            $now = now();
            $enrolledBy = Auth::id();
            DB::transaction(function () use ($newlyAddedIds, $course, $enrolledBy, $now) {
                foreach (array_chunk($newlyAddedIds, 500) as $idChunk) {
                    $rows = array_map(fn($sid) => [
                        'one_credit_course_id' => $course->id,
                        'student_id'           => $sid,
                        'enrolled_by'          => $enrolledBy,
                        'created_at'           => $now,
                        'updated_at'           => $now,
                    ], $idChunk);

                    OneCreditCourseStudent::insertOrIgnore($rows);
                }
            });
        }

        $previewLimit = 200;
        $previewNewIds = array_slice($newlyAddedIds, 0, $previewLimit);
        $previewAlreadyIds = array_slice($alreadyIds, 0, $previewLimit);
        $previewUserIds = array_values(array_unique(array_merge($previewNewIds, $previewAlreadyIds)));
        $previewUsersById = !empty($previewUserIds)
            ? User::with('profile')->whereIn('id', $previewUserIds)->get(['id', 'username'])->keyBy('id')
            : collect();

        $formatUser = static function ($u): array {
            $fullName = trim(($u->profile?->first_name ?? '') . ' ' . ($u->profile?->last_name ?? ''));
            return [
                'username' => $u->username,
                'name'     => $fullName ?: $u->username,
            ];
        };

        $enrolledList = collect($previewNewIds)
            ->map(fn($id) => $previewUsersById->get($id))
            ->filter()
            ->map($formatUser)
            ->values()
            ->toArray();
        $alreadyEnrolledList = collect($previewAlreadyIds)
            ->map(fn($id) => $previewUsersById->get($id))
            ->filter()
            ->map($formatUser)
            ->values()
            ->toArray();

        $newCount = count($newlyAddedIds);
        $alreadyCount = count($alreadyIds);
        $matchedCount = count($matchedIds);
        $totalUploaded = count($tokens);
        $notFoundCount = count($notFound);
        $totalEnrolled = $course->students()->count();

        if ($newCount > 0) {
            ActivityLogger::log(
                'one_credit_students_bulk_enrolled',
                'Students Bulk-Enrolled in Value Added Course',
                'Interaction Course',
                "Super Admin bulk-enrolled {$newCount} student(s) via {$sourceLabel} into '{$course->code} - {$course->name}'.",
                'success',
                [
                    'entity_type' => 'OneCreditCourse',
                    'entity_id'   => $course->id,
                    'entity_name' => "{$course->code} - {$course->name}",
                ]
            );
        }

        if ($matchedCount === 0) {
            $statusType = 'error';
            $isSuccess = false;
            $message = "Enrollment failed: None of the {$totalUploaded} register number(s) matched any student account.";
        } elseif ($notFoundCount > 0) {
            $statusType = 'partial';
            $isSuccess = true;
            $message = "Enrolled {$newCount} new student(s) ({$alreadyCount} already enrolled), but {$notFoundCount} register number(s) were not found.";
        } elseif ($newCount === 0) {
            $statusType = 'warning';
            $isSuccess = true;
            $message = "All {$alreadyCount} matched student(s) are already enrolled in {$course->code}.";
        } else {
            $statusType = 'success';
            $isSuccess = true;
            $message = "Successfully enrolled {$newCount} new student(s) into {$course->code}" . ($alreadyCount > 0 ? " ({$alreadyCount} already enrolled)." : '.');
        }

        return [
            'success'                 => $isSuccess,
            'status_type'             => $statusType,
            'total_uploaded'          => $totalUploaded,
            'matched_count'           => $matchedCount,
            'newly_enrolled'          => $newCount,
            'already_enrolled_count'  => $alreadyCount,
            'not_found_count'         => $notFoundCount,
            'enrolled_list'           => $enrolledList,
            'already_enrolled_list'   => $alreadyEnrolledList,
            'not_found'               => array_slice($notFound, 0, $previewLimit),
            'enrolled_count'          => $totalEnrolled,
            'distinct_students_count' => OneCreditCourseStudent::distinct('student_id')->count('student_id'),
            'message'                 => $message,
        ];
    }

    /**
     * Extract unique uppercase student register numbers from an uploaded .xlsx, .xls, or .csv file.
     */
    private function extractRegisterNumbersFromExcel(string $filePath, string $ext): array
    {
        $cleanCell = static function ($val): string {
            $val = trim((string) $val);
            $val = trim($val, "'\" \t\n\r\0\x0B");
            if (preg_match('/^[0-9]+(\.[0-9]+)?[eE]\+[0-9]+$/', $val)) {
                $val = sprintf('%.0f', (float) $val);
            } elseif (preg_match('/^([0-9]+)\.0+$/', $val, $m)) {
                $val = $m[1];
            }
            return strtoupper(trim($val));
        };

        $rows = [];
        if (in_array($ext, ['csv', 'txt'], true)) {
            $handle = @fopen($filePath, 'r');
            if ($handle) {
                while (($data = fgetcsv($handle, 0, ',')) !== false) {
                    if (!empty($data) && array_filter($data, fn($v) => trim((string) $v) !== '')) {
                        if (empty($rows)) {
                            $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
                        }
                        $rows[] = $data;
                    }
                }
                fclose($handle);
            }
        } else {
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }

        if (empty($rows)) {
            return [];
        }

        $headerAliases = [
            'registernumber', 'registerno', 'registrationnumber', 'registrationno',
            'rollnumber', 'rollno', 'regno', 'htno', 'username', 'studentid',
            'studentregno', 'studentregnumber', 'userid',
        ];

        $targetCol = 0;
        $startRow = 0;
        foreach (array_slice($rows, 0, 5) as $rIdx => $row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($row as $cIdx => $cell) {
                $norm = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $cell));
                if (in_array($norm, $headerAliases, true)) {
                    $targetCol = $cIdx;
                    $startRow = $rIdx + 1;
                    break 2;
                }
            }
        }

        $tokens = [];
        for ($i = $startRow; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (!is_array($row)) {
                continue;
            }
            $val = $cleanCell($row[$targetCol] ?? '');
            if ($val !== '') {
                $tokens[$val] = true;
            }
        }

        return array_keys($tokens);
    }

    /**
     * Remove/unenroll a student from a One Credit Course (Super Admin only).
     */
    public function unenrollStudent($id, $studentId)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::findOrFail($id);
        $student = User::findOrFail($studentId);

        $course->students()->detach($student->id);
        $totalEnrolled = $course->students()->count();

        ActivityLogger::log(
            'one_credit_student_unenrolled',
            'Student Unenrolled from Value Added Course',
            'Interaction Course',
            "Super Admin removed student '{$student->username}' from '{$course->code} - {$course->name}'.",
            'info',
            [
                'entity_type' => 'OneCreditCourse',
                'entity_id'   => $course->id,
                'entity_name' => "{$course->code} - {$course->name}",
            ]
        );

        return response()->json([
            'success'                 => true,
            'enrolled_count'          => $totalEnrolled,
            'distinct_students_count' => OneCreditCourseStudent::distinct('student_id')->count('student_id'),
            'message'                 => "Removed student '{$student->username}' from {$course->code}.",
        ]);
    }

    /**
     * Remove/unenroll ALL students from a Value Added Course at once (Super Admin only).
     */
    public function unenrollAllStudents($id)
    {
        $this->ensureSuperAdmin();

        $course = OneCreditCourse::findOrFail($id);
        $removedCount = $course->students()->count();

        if ($removedCount > 0) {
            $course->students()->detach();

            ActivityLogger::log(
                'one_credit_students_unenrolled_all',
                'All Students Unenrolled from Value Added Course',
                'Interaction Course',
                "Super Admin removed all {$removedCount} student(s) from '{$course->code} - {$course->name}'.",
                'warning',
                [
                    'entity_type' => 'OneCreditCourse',
                    'entity_id'   => $course->id,
                    'entity_name' => "{$course->code} - {$course->name}",
                ]
            );
        }

        return response()->json([
            'success'                 => true,
            'removed_count'           => $removedCount,
            'enrolled_count'          => 0,
            'distinct_students_count' => OneCreditCourseStudent::distinct('student_id')->count('student_id'),
            'message'                 => $removedCount > 0
                ? "Removed all {$removedCount} student(s) from {$course->code}."
                : "No students were enrolled in {$course->code}.",
        ]);
    }

    /**
     * Allow an assigned faculty member to view students enrolled in their One Credit Course.
     */
    public function facultyEnrolledStudents(Request $request, $id)
    {
        if (!Auth::check() || Auth::user()->role !== 'sta') {
            abort(403, 'Unauthorized.');
        }

        $course = OneCreditCourse::where('status', 'active')->findOrFail($id);

        $isAssigned = $course->faculty()->where('users.id', Auth::id())->exists();
        if (!$isAssigned) {
            abort(403, 'You are not assigned to this Value Added Course.');
        }

        $search = trim((string) $request->query('search', ''));
        $query = $course->students()
            ->with(['profile.department'])
            ->orderBy('username', 'asc');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('users.username', 'like', "%{$search}%")
                  ->orWhereHas('profile', function ($pq) use ($search) {
                      $pq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhereRaw("CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) LIKE ?", ["%{$search}%"])
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $totalEnrolled = $course->students()->count();
        $totalMatched = (clone $query)->count();
        $items = $query->take(200)->get()->map(function ($s) {
            $fullName = trim(($s->profile?->first_name ?? '') . ' ' . ($s->profile?->last_name ?? ''));
            return [
                'id'         => $s->id,
                'username'   => $s->username,
                'name'       => $fullName ?: $s->username,
                'department' => $s->profile?->department?->name ?? ($s->profile?->departments_id ?? 'N/A'),
                'year'       => $s->profile?->academic_year ?? '-',
                'email'      => $s->profile?->email ?? '',
            ];
        })->values();

        return response()->json([
            'course'         => ['id' => $course->id, 'code' => $course->code, 'name' => $course->name],
            'total_enrolled' => $totalEnrolled,
            'total_matched'  => $totalMatched,
            'items'          => $items,
        ]);
    }
}
