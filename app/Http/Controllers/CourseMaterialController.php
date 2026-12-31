<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseDivision;
use App\Models\CourseMaterial;
use App\Models\OneCreditCourse;
use App\Models\OneCreditCourseStep;
use App\Models\OneCreditCourseStepDivision;
use App\Models\OneCreditMaterialCompletion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

use Illuminate\Support\Str;

class CourseMaterialController extends Controller
{
    public function myCourses()
    {
        $user = Auth::user();
        if ($user->role !== 'sta') {
            abort(403);
        }

        $assignedToYear1 = Course::whereHas('staff', fn($q) => $q->where('users.id', $user->id))
            ->where('year', 1)
            ->exists();
        $deptCode = $user->profile?->departments_id;

        $coursesQuery = Course::query();
        $coursesQuery->where(function ($q) use ($user, $assignedToYear1, $deptCode) {
            $q->whereHas('staff', fn($sq) => $sq->where('users.id', $user->id));
            if ($assignedToYear1 && $deptCode) {
                $q->orWhere(function ($yq) use ($deptCode) {
                    $yq->where('department_id', $deptCode)
                       ->where('year', 1);
                });
            }
        });

        // Fetch assigned courses grouped by regulation & curriculum with materials (only own uploaded materials for faculty)
        $courses = $coursesQuery
            ->with(['regulation', 'department', 'materials' => function($q) use ($user) {
                $q->where('staff_id', $user->id)->with('staff.profile');
            }])
            ->withCount([
                'materials' => function($q) use ($user) {
                    $q->where('staff_id', $user->id);
                }, 
                'assignments' => function($q) use ($user) {
                    $q->where('staff_id', $user->id);
                }, 
                'enrollments'
            ])
            ->get();
            
        $groupedCourses = $courses->groupBy(function($course) {
            return $course->regulation_id ?: 0;
        });

        $courseIds = $courses->pluck('id');

        // All materials across all assigned courses for combined section-wise view (only own uploaded materials)
        $allMaterials = CourseMaterial::whereIn('course_id', $courseIds)
            ->where('staff_id', $user->id)
            ->with(['course', 'staff.profile'])
            ->latest()
            ->get();

        // Fetch all assignments for assigned courses (only own created assignments for faculty)
        $assignments = \App\Models\Assignment::where('staff_id', $user->id)
            ->with(['course', 'oneCreditCourse', 'questions'])
            ->withCount('submissions')
            ->latest()
            ->get();

        $recentUploads = CourseMaterial::where('staff_id', $user->id)
            ->with(['course', 'oneCreditCourse'])
            ->latest()
            ->take(6)
            ->get();

        $totalMaterialsCount = \App\Models\CourseMaterial::where('staff_id', $user->id)->count();

        $totalAssignmentsCount = \App\Models\Assignment::where('staff_id', $user->id)->count();

        $customDivisions = CourseDivision::where(function ($q) use ($courseIds, $user) {
            if ($courseIds->isNotEmpty()) {
                $q->whereIn('course_id', $courseIds);
            }
            $q->orWhere('staff_id', $user->id);
        })->orderBy('name')->pluck('name')->unique()->values();

        return view('staff.my_courses', compact(
            'groupedCourses', 
            'recentUploads', 
            'courses',
            'allMaterials',
            'assignments',
            'totalMaterialsCount',
            'totalAssignmentsCount',
            'customDivisions'
        ));
    }

    public function index(Request $request, $course_id)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['sta', 'admin', 'sa'])) {
            abort(403);
        }

        $course = Course::with([
            'regulation', 
            'department.school', 
            'staff.profile',
            'enrollments.profile.department',
            'enrollments.profile.program'
        ])->findOrFail($course_id);

        // Verify only the assigned staff (respective faculty), 1st year authorized faculty, or privileged roles can access this course
        $isAssigned = $course->staff->contains($user->id);
        $isPrivileged = in_array($user->role, ['sa', 'admin']);
        $isYear1Access = false;
        if ((int)$course->year === 1 && $user->profile?->departments_id === $course->department_id) {
            $isYear1Access = Course::whereHas('staff', fn($q) => $q->where('users.id', $user->id))
                ->where('year', 1)
                ->exists();
        }

        if (!$isAssigned && !$isPrivileged && !$isYear1Access) {
            abort(403, 'You do not have permission to access this course.');
        }

        // Department coordinator scope verification
        if ($user->role === 'admin' && !empty($user->profile?->departments_id) && $course->department_id !== $user->profile?->departments_id) {
            abort(403, 'You do not have permission to access courses outside your department.');
        }

        $materials = \App\Services\CacheService::getCourseMaterials($course_id);

        // For faculty, they only see their own uploaded materials for the course
        if ($user->role === 'sta') {
            $materials = $materials->where('staff_id', $user->id);
        }
        // Note: For coordinators ('admin') and superadmin ('sa'), they see ALL materials uploaded for the course by all faculty!

        // Fetch all assigned/accessible courses for the quick course switcher & section view navigation
        if ($user->role === 'admin') {
            $deptId = $user->profile?->departments_id;
            $assignedCourses = Course::when($deptId, fn($q) => $q->where('department_id', $deptId))
                ->withCount('materials')
                ->orderBy('code')
                ->get();
        } elseif ($user->role === 'sa') {
            $assignedCourses = Course::withCount('materials')
                ->orderBy('code')
                ->get();
        } else {
            $assignedCourses = $user->courses()
                ->withCount([
                    'materials' => function($q) use ($user) {
                        $q->where('staff_id', $user->id);
                    },
                    'assignments' => function($q) use ($user) {
                        $q->where('staff_id', $user->id);
                    }
                ])
                ->orderBy('code')
                ->get();
        }

        // Exact counts and breakdown for stats cards
        $totalMaterialsCount = $materials->count();
        $filesCount = $materials->where('type', 'file')->count();
        $linksCount = $materials->where('type', 'link')->count();

        // Fetch assignments for this specific course
        $assignmentsQuery = \App\Models\Assignment::where('course_id', $course_id);
        if ($user->role === 'sta') {
            $assignmentsQuery->where('staff_id', $user->id);
        }
        $assignments = $assignmentsQuery
            ->with(['questions'])
            ->withCount('submissions')
            ->latest()
            ->get();

        $totalAssignmentsCount = $assignments->count();
        $activeAssignmentsCount = $assignments->where('status', '!=', 'draft')->count();
        $draftAssignmentsCount = $assignments->where('status', 'draft')->count();

        $enrolledStudentsCount = $course->enrollments ? $course->enrollments->count() : 0;
        $customDivisions = $course->divisions()->orderBy('name')->pluck('name');

        return view('staff.course_materials', compact(
            'course', 
            'materials', 
            'assignedCourses',
            'assignments',
            'totalMaterialsCount',
            'filesCount',
            'linksCount',
            'totalAssignmentsCount',
            'activeAssignmentsCount',
            'draftAssignmentsCount',
            'enrolledStudentsCount',
            'customDivisions'
        ));
    }

    /**
     * Course Hub (Study Materials, Assessments, Enrolled Students) for an assigned One Credit Course.
     */
    public function oneCreditCourseHub(Request $request, $course_id)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['sta', 'admin', 'sa'])) {
            abort(403);
        }

        $course = \App\Models\OneCreditCourse::with([
            'department.school',
            'faculty.profile',
            'enrollments.profile.department',
            'enrollments.profile.program',
            'visibilityRequester.profile.department',
            'visibilityReviewer.profile',
        ])->findOrFail($course_id);

        $isAssigned = $course->faculty->contains($user->id);
        $isPrivileged = in_array($user->role, ['sa', 'admin']);

        if (!$isAssigned && !$isPrivileged) {
            abort(403, 'You do not have permission to access this value added course.');
        }

        if ($user->role === 'admin' && !empty($user->profile?->departments_id) && !empty($course->department_id) && $course->department_id !== $user->profile?->departments_id) {
            abort(403, 'You do not have permission to access courses outside your department.');
        }

        $materials = \App\Services\CacheService::getOneCreditCourseMaterials($course_id);
        if ($user->role === 'sta') {
            $materials = $materials->where('staff_id', $user->id);
        }

        $assignedCourses = $user->role === 'sta'
            ? $user->courses()->withCount(['materials' => fn($q) => $q->where('staff_id', $user->id), 'assignments' => fn($q) => $q->where('staff_id', $user->id)])->orderBy('code')->get()
            : collect();

        $totalMaterialsCount = $materials->count();
        $filesCount = $materials->where('type', 'file')->count();
        $linksCount = $materials->where('type', 'link')->count();

        $assignmentsQuery = \App\Models\Assignment::where('one_credit_course_id', $course_id);
        if ($user->role === 'sta') {
            $assignmentsQuery->where('staff_id', $user->id);
        }
        $assignments = $assignmentsQuery
            ->with(['questions'])
            ->withCount('submissions')
            ->latest()
            ->get();

        $totalAssignmentsCount = $assignments->count();
        $activeAssignmentsCount = $assignments->where('status', '!=', 'draft')->count();
        $draftAssignmentsCount = $assignments->where('status', 'draft')->count();
        $enrolledStudentsCount = $course->enrollments ? $course->enrollments->count() : 0;
        $isOneCreditCourse = true;
        $customDivisions = $course->divisions()->orderBy('name')->pluck('name');
        $courseSteps = $course->steps()
            ->with([
                'divisions',
                'materials' => fn($q) => $q->orderBy('created_at')->orderBy('id'),
                'assignments' => fn($q) => $q->withCount(['questions', 'submissions'])->orderBy('created_at')->orderBy('id'),
            ])
            ->get();

        return view('staff.course_materials', compact(
            'course',
            'materials',
            'assignedCourses',
            'assignments',
            'totalMaterialsCount',
            'filesCount',
            'linksCount',
            'totalAssignmentsCount',
            'activeAssignmentsCount',
            'draftAssignmentsCount',
            'enrolledStudentsCount',
            'isOneCreditCourse',
            'customDivisions',
            'courseSteps'
        ));
    }

    public function store(Request $request, $course_id)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['sta', 'admin', 'sa'])) {
            abort(403);
        }

        $course = Course::findOrFail($course_id);

        $isAssigned = $course->staff->contains($user->id);
        $isPrivileged = in_array($user->role, ['sa', 'admin']);

        if (!$isAssigned && !$isPrivileged) {
            abort(403, 'You do not have permission to modify this course.');
        }

        if ($user->role === 'admin' && !empty($user->profile?->departments_id) && $course->department_id !== $user->profile?->departments_id) {
            abort(403, 'You do not have permission to modify courses outside your department.');
        }

        return $this->saveMaterialRecord($request, $course, $user, false);
    }

    /**
     * Store a new study material (link or file) for an assigned One Credit Course.
     */
    public function storeOneCreditMaterial(Request $request, $course_id)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['sta', 'admin', 'sa'])) {
            abort(403);
        }

        $course = \App\Models\OneCreditCourse::findOrFail($course_id);

        $isAssigned = $course->faculty->contains($user->id);
        $isPrivileged = in_array($user->role, ['sa', 'admin']);

        if (!$isAssigned && !$isPrivileged) {
            abort(403, 'You do not have permission to modify this value added course.');
        }

        if ($user->role === 'admin' && !empty($user->profile?->departments_id) && !empty($course->department_id) && $course->department_id !== $user->profile?->departments_id) {
            abort(403, 'You do not have permission to modify courses outside your department.');
        }

        return $this->saveMaterialRecord($request, $course, $user, true);
    }

    /**
     * Create a custom course material division for a regular curriculum course.
     */
    public function storeDivision(Request $request, $course_id)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['sta', 'admin', 'sa'])) {
            abort(403);
        }

        $course = Course::findOrFail($course_id);

        $isAssigned = $course->staff->contains($user->id);
        $isPrivileged = in_array($user->role, ['sa', 'admin']);
        if (!$isAssigned && !$isPrivileged) {
            abort(403, 'You do not have permission to modify this course.');
        }

        if ($user->role === 'admin' && !empty($user->profile?->departments_id) && $course->department_id !== $user->profile?->departments_id) {
            abort(403, 'You do not have permission to modify courses outside your department.');
        }

        return $this->handleCreateDivisionRequest($request, $course, $user, false);
    }

    /**
     * Create a custom course material division for a One Credit Course.
     */
    public function storeOneCreditDivision(Request $request, $course_id)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['sta', 'admin', 'sa'])) {
            abort(403);
        }

        $course = OneCreditCourse::findOrFail($course_id);

        $isAssigned = $course->faculty->contains($user->id);
        $isPrivileged = in_array($user->role, ['sa', 'admin']);
        if (!$isAssigned && !$isPrivileged) {
            abort(403, 'You do not have permission to modify this value added course.');
        }

        if ($user->role === 'admin' && !empty($user->profile?->departments_id) && !empty($course->department_id) && $course->department_id !== $user->profile?->departments_id) {
            abort(403, 'You do not have permission to modify courses outside your department.');
        }

        return $this->handleCreateDivisionRequest($request, $course, $user, true);
    }

    /**
     * Authorize faculty / admin access to modify a One Credit Course.
     */
    private function authorizeOneCreditCourseAccess($user, $courseId): OneCreditCourse
    {
        if (!in_array($user->role, ['sta', 'admin', 'sa'])) {
            abort(403);
        }

        $course = OneCreditCourse::findOrFail($courseId);
        $isAssigned = $course->faculty->contains($user->id);
        $isPrivileged = in_array($user->role, ['sa', 'admin']);

        if (!$isAssigned && !$isPrivileged) {
            abort(403, 'You do not have permission to modify this value added course.');
        }

        if ($user->role === 'admin' && !empty($user->profile?->departments_id) && !empty($course->department_id) && $course->department_id !== $user->profile?->departments_id) {
            abort(403, 'You do not have permission to modify courses outside your department.');
        }

        return $course;
    }

    /**
     * Request or toggle student visibility for a Value Added Course.
     * Faculty submissions create a pending Super Admin approval request instead of publishing directly.
     */
    public function toggleOneCreditVisibility(Request $request, $course_id)
    {
        $user = Auth::user();
        $course = $this->authorizeOneCreditCourseAccess($user, $course_id);
        $action = (string) $request->input('action', '');

        if ($user->role === 'sa') {
            $newVisibility = !$course->is_visible_to_students;
            $course->is_visible_to_students = $newVisibility;
            $course->visibility_request_status = 'approved';
            $course->visibility_request_action = $newVisibility ? 'show' : 'hide';
            $course->visibility_reviewed_by = $user->id;
            $course->visibility_reviewed_at = now();
            $course->visibility_review_note = null;
            $course->visibility_decision_seen_at = null;
            $course->save();

            $msg = $newVisibility
                ? "Course '{$course->code} - {$course->name}' is now published and visible to enrolled students."
                : "Course '{$course->code} - {$course->name}' is now hidden from students.";
        } elseif ($action === 'cancel' && $course->visibility_request_status === 'pending') {
            $wasHide = ($course->visibility_request_action ?? 'show') === 'hide';
            $course->visibility_request_status = 'none';
            $course->visibility_decision_seen_at = null;
            $course->save();

            $msg = $wasHide
                ? "Hide-from-students request for '{$course->code} - {$course->name}' has been cancelled."
                : "Show-to-students request for '{$course->code} - {$course->name}' has been cancelled.";
        } else {
            $requestedAction = $course->is_visible_to_students ? 'hide' : 'show';
            $course->visibility_request_status = 'pending';
            $course->visibility_request_action = $requestedAction;
            $course->visibility_requested_by = $user->id;
            $course->visibility_requested_at = now();
            $course->visibility_reviewed_by = null;
            $course->visibility_reviewed_at = null;
            $course->visibility_review_note = null;
            $course->visibility_decision_seen_at = null;
            $course->save();

            $requesterName = trim(($user->profile?->first_name ?? '') . ' ' . ($user->profile?->last_name ?? '')) ?: $user->username;
            $actionDesc = $requestedAction === 'hide'
                ? "requested to hide Value Added Course '{$course->code} - {$course->name}' from enrolled students."
                : "requested to show Value Added Course '{$course->code} - {$course->name}' to enrolled students.";

            \App\Services\ActivityLogger::log(
                'one_credit_visibility_requested',
                $requestedAction === 'hide' ? 'Value Added Course Hide Requested' : 'Value Added Course Show Requested',
                'Interaction Course',
                "Faculty {$requesterName} ({$user->username}) {$actionDesc}",
                'info',
                [
                    'entity_type' => 'OneCreditCourse',
                    'entity_id'   => $course->id,
                    'entity_name' => "{$course->code} - {$course->name}",
                ]
            );

            $msg = $requestedAction === 'hide'
                ? "Hide request sent to Super Admin! '{$course->code} - {$course->name}' will be hidden from students once Super Admin accepts."
                : "Show request sent to Super Admin! '{$course->code} - {$course->name}' will become visible to enrolled students once Super Admin accepts.";
        }

        return redirect()
            ->route('staff.one_credit_courses.materials', ['course' => $course->id, 'tab' => 'overview'])
            ->with('success', $msg);
    }

    /**
     * Dismiss / mark as read a Super Admin visibility decision notification for the requesting faculty.
     */
    public function dismissOneCreditVisibilityDecision(Request $request, $course_id)
    {
        $user = Auth::user();
        $course = $this->authorizeOneCreditCourseAccess($user, $course_id);

        if ((int) $course->visibility_requested_by === (int) $user->id) {
            $course->visibility_decision_seen_at = now();
            $course->save();
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back();
    }

    /**
     * Create a new ordered Step inside a One Credit Course structure.
     */
    public function storeOneCreditStep(Request $request, $course_id)
    {
        $user = Auth::user();
        $course = $this->authorizeOneCreditCourseAccess($user, $course_id);

        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'material_ids' => 'nullable|array',
            'material_ids.*' => 'integer',
            'divisions' => 'nullable|array',
            'divisions.*' => 'string|max:100',
            'assignment_ids' => 'nullable|array',
            'assignment_ids.*' => 'integer',
        ], [
            'title.required' => 'Please enter a step title (e.g., Step 1: Fundamentals).',
        ]);

        $nextOrder = ((int) $course->steps()->max('step_order')) + 1;
        $step = OneCreditCourseStep::create([
            'one_credit_course_id' => $course->id,
            'title' => trim($validated['title']),
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
            'step_order' => $nextOrder,
            'created_by' => $user->id,
        ]);

        $this->syncOneCreditStepItems(
            $course,
            $step,
            $validated['material_ids'] ?? [],
            $validated['divisions'] ?? [],
            $validated['assignment_ids'] ?? [],
            $user->id
        );

        return redirect(route('staff.one_credit_courses.materials', $course->id) . '#structure')
            ->with('success', "Step \"{$step->title}\" created in course structure.");
    }

    /**
     * Update a One Credit Course step (title, linked divisions, linked assignments).
     */
    public function updateOneCreditStep(Request $request, $course_id, $step_id)
    {
        $user = Auth::user();
        $course = $this->authorizeOneCreditCourseAccess($user, $course_id);
        $step = OneCreditCourseStep::where('one_credit_course_id', $course->id)->findOrFail($step_id);

        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'material_ids' => 'nullable|array',
            'material_ids.*' => 'integer',
            'divisions' => 'nullable|array',
            'divisions.*' => 'string|max:100',
            'assignment_ids' => 'nullable|array',
            'assignment_ids.*' => 'integer',
        ], [
            'title.required' => 'Please enter a step title.',
        ]);

        $step->update([
            'title' => trim($validated['title']),
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
        ]);

        $this->syncOneCreditStepItems(
            $course,
            $step,
            $validated['material_ids'] ?? [],
            $validated['divisions'] ?? [],
            $validated['assignment_ids'] ?? [],
            $user->id
        );

        return redirect(route('staff.one_credit_courses.materials', $course->id) . '#structure')
            ->with('success', "Step \"{$step->title}\" structure updated.");
    }

    /**
     * Delete a step from a One Credit Course structure (keeps all materials & assignments intact).
     */
    public function destroyOneCreditStep(Request $request, $course_id, $step_id)
    {
        $user = Auth::user();
        $course = $this->authorizeOneCreditCourseAccess($user, $course_id);
        $step = OneCreditCourseStep::where('one_credit_course_id', $course->id)->findOrFail($step_id);

        CourseMaterial::where('one_credit_course_id', $course->id)
            ->where('one_credit_step_id', $step->id)
            ->update(['one_credit_step_id' => null]);

        Assignment::where('one_credit_course_id', $course->id)
            ->where('one_credit_step_id', $step->id)
            ->update(['one_credit_step_id' => null]);

        $stepTitle = $step->title;
        $step->delete();

        \App\Services\CacheService::invalidateOneCreditCourseMaterials($course->id);

        $remaining = $course->steps()->get()->values();
        foreach ($remaining as $idx => $rem) {
            if ((int) $rem->step_order !== ($idx + 1)) {
                $rem->update(['step_order' => $idx + 1]);
            }
        }

        return redirect(route('staff.one_credit_courses.materials', $course->id) . '#structure')
            ->with('success', "Step \"{$stepTitle}\" removed from course structure.");
    }

    /**
     * Sync individual materials, optional divisions, and assignments assigned to a One Credit Course step cleanly.
     */
    private function syncOneCreditStepItems(OneCreditCourse $course, OneCreditCourseStep $step, array $materialIds, array $divisionNames, array $assignmentIds, int $staffId): void
    {
        $validMaterialIds = CourseMaterial::where('one_credit_course_id', $course->id)
            ->whereIn('id', array_map('intval', $materialIds))
            ->pluck('id')
            ->all();

        CourseMaterial::where('one_credit_course_id', $course->id)
            ->where('one_credit_step_id', $step->id)
            ->when(!empty($validMaterialIds), fn($q) => $q->whereNotIn('id', $validMaterialIds))
            ->update(['one_credit_step_id' => null]);

        if (!empty($validMaterialIds)) {
            CourseMaterial::where('one_credit_course_id', $course->id)
                ->whereIn('id', $validMaterialIds)
                ->update(['one_credit_step_id' => $step->id]);
        }

        $normalizedDivisions = [];
        foreach ($divisionNames as $rawDiv) {
            $resolved = $this->ensureCourseDivisionExists($course, true, $rawDiv, $staffId);
            if ($resolved && !in_array($resolved, $normalizedDivisions, true)) {
                $normalizedDivisions[] = $resolved;
            }
        }

        OneCreditCourseStepDivision::where('step_id', $step->id)->delete();

        if (!empty($normalizedDivisions)) {
            // Move selected divisions cleanly from any previous step in the same course
            OneCreditCourseStepDivision::where('one_credit_course_id', $course->id)
                ->whereIn('division_name', $normalizedDivisions)
                ->delete();

            foreach ($normalizedDivisions as $divName) {
                OneCreditCourseStepDivision::create([
                    'step_id' => $step->id,
                    'one_credit_course_id' => $course->id,
                    'division_name' => $divName,
                ]);
            }
        }

        $validAssignIds = Assignment::where('one_credit_course_id', $course->id)
            ->whereIn('id', array_map('intval', $assignmentIds))
            ->pluck('id')
            ->all();

        Assignment::where('one_credit_course_id', $course->id)
            ->where('one_credit_step_id', $step->id)
            ->when(!empty($validAssignIds), fn($q) => $q->whereNotIn('id', $validAssignIds))
            ->update(['one_credit_step_id' => null]);

        if (!empty($validAssignIds)) {
            Assignment::where('one_credit_course_id', $course->id)
                ->whereIn('id', $validAssignIds)
                ->update(['one_credit_step_id' => $step->id]);
        }

        \App\Services\CacheService::invalidateOneCreditCourseMaterials($course->id);
    }

    private function handleCreateDivisionRequest(Request $request, $course, $user, bool $isOneCredit)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ], [
            'name.required' => 'Please enter a division name.',
            'name.max' => 'Division name must not exceed 100 characters.',
        ]);

        $rawName = trim($validated['name']);
        if ($rawName === '__create_new__') {
            return $request->expectsJson()
                ? response()->json(['message' => 'Please enter a valid division name.'], 422)
                : back()->withErrors(['name' => 'Please enter a valid division name.']);
        }

        $resolved = CourseMaterial::resolveDivisionName($rawName);
        if (!$resolved) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Please enter a valid division name.'], 422)
                : back()->withErrors(['name' => 'Please enter a valid division name.']);
        }

        $isPredefined = false;
        foreach (CourseMaterial::DIVISIONS as $predefined) {
            if (strcasecmp($predefined, $resolved) === 0) {
                $isPredefined = true;
                break;
            }
        }

        $storedName = $this->ensureCourseDivisionExists($course, $isOneCredit, $resolved, $user->id);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'name' => $storedName,
                'is_predefined' => $isPredefined,
                'message' => $isPredefined
                    ? "Division \"{$storedName}\" is already available in predefined divisions and has been selected."
                    : "Custom division \"{$storedName}\" created successfully.",
            ]);
        }

        return back()->with('success', "Division \"{$storedName}\" created successfully.");
    }

    private function ensureCourseDivisionExists($course, bool $isOneCredit, ?string $divisionName, int $staffId): ?string
    {
        $resolved = CourseMaterial::resolveDivisionName($divisionName);
        if (!$resolved || $resolved === '__create_new__') {
            return null;
        }

        foreach (CourseMaterial::DIVISIONS as $predefined) {
            if (strcasecmp(trim($predefined), $resolved) === 0) {
                return $predefined;
            }
        }

        if (!$course) {
            return $resolved;
        }

        $query = CourseDivision::query();
        if ($isOneCredit) {
            $query->where('one_credit_course_id', $course->id);
        } else {
            $query->where('course_id', $course->id);
        }

        $existing = $query->whereRaw('LOWER(name) = ?', [mb_strtolower($resolved)])->first();
        if ($existing) {
            return $existing->name;
        }

        $created = CourseDivision::create([
            'course_id' => $isOneCredit ? null : $course->id,
            'one_credit_course_id' => $isOneCredit ? $course->id : null,
            'staff_id' => $staffId,
            'name' => $resolved,
        ]);

        return $created->name;
    }

    private function saveMaterialRecord(Request $request, $course, $user, bool $isOneCredit)
    {

        $allowedExts = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'pps', 'ppsx', 'xls', 'xlsx', 'csv', 'txt', 'zip', 'rar', 'png', 'jpg', 'jpeg', 'webp'];

        $rules = [
            'title' => 'required|string|max:255',
            'type' => 'required|in:link,file',
            'platform' => 'nullable|string',
            'url' => [
                'nullable',
                'required_if:type,link',
                'url',
                'regex:/^https:\/\/vignanuniversityorg-my\.sharepoint\.com(\/.*)?$/i',
            ],
        ];

        // 1. If base64 file data is provided from FileReader
        if ($request->type === 'file' && $request->filled('file_base64')) {
            $rules['file_name'] = 'nullable|string';
        }
        // 2. If standard multipart file upload is used
        elseif ($request->type === 'file') {
            $rules['file'] = 'required|file|max:25600';
        }

        $messages = [
            'title.required' => 'Please provide a title for the course material.',
            'url.required_if' => 'Please provide a valid OneDrive URL for the resource.',
            'url.url' => 'The resource link must be a valid web URL (e.g., https://...).',
            'url.regex' => 'The link must be an official Vignan University OneDrive link (https://vignanuniversityorg-my.sharepoint.com/...).',
            'file.required' => 'Please select a document file to upload.',
            'file.file' => 'The uploaded file is invalid or corrupted. Please try again.',
            'file.uploaded' => 'The file could not be uploaded. Please ensure the file is under 25MB and try again.',
            'file.max' => 'The file size must not exceed 25MB.',
        ];

        // Pre-validate PHP native file upload status if standard multipart was used
        if ($request->type === 'file' && !$request->filled('file_base64') && $request->hasFile('file')) {
            $uploaded = $request->file('file');
            if (!$uploaded->isValid()) {
                $errCode = $uploaded->getError();
                $errMsg = match ($errCode) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the 25MB file size limit.',
                    UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please check your network and try again.',
                    UPLOAD_ERR_NO_FILE => 'No file was selected. Please choose a file to upload.',
                    UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server temporary disk storage error. Please try uploading again.',
                    default => 'The file failed to upload. Please try selecting the file again.'
                };
                return back()->withInput()->withErrors(['file' => $errMsg]);
            }

            $rawExt = strtolower($uploaded->getClientOriginalExtension());
            if (!in_array($rawExt, $allowedExts)) {
                return back()->withInput()->withErrors([
                    'file' => 'Invalid file format (.'.$rawExt.'). Allowed formats: PDF, Word (.doc, .docx), Excel (.xls, .xlsx, .csv), PowerPoint (.ppt, .pptx), Zip, Images.'
                ]);
            }
        }

        $rules['division'] = 'nullable|string|max:100';
        $rules['custom_division'] = 'nullable|string|max:100';
        $rules['one_credit_step_id'] = 'nullable|integer';

        $request->validate($rules, $messages);

        $rawDivisionInput = $request->input('division');
        if ($rawDivisionInput === '__create_new__') {
            $rawDivisionInput = $request->input('custom_division');
        } elseif (!$request->filled('division') && $request->filled('custom_division')) {
            $rawDivisionInput = $request->input('custom_division');
        }
        $resolvedDivision = $this->ensureCourseDivisionExists($course, $isOneCredit, $rawDivisionInput, $user->id);

        $material = new CourseMaterial();
        if ($isOneCredit) {
            $material->one_credit_course_id = $course->id;
            if ($request->filled('one_credit_step_id')) {
                $stepOk = OneCreditCourseStep::where('one_credit_course_id', $course->id)
                    ->where('id', (int) $request->input('one_credit_step_id'))
                    ->exists();
                if ($stepOk) {
                    $material->one_credit_step_id = (int) $request->input('one_credit_step_id');
                }
            }
        } else {
            $material->course_id = $course->id;
        }
        $material->staff_id = $user->id;
        $material->title = $request->title;
        $material->type = $request->type;
        $material->platform = $request->platform ?: 'file';
        $material->division = $resolvedDivision;

        if ($request->type === 'link') {
            $material->url_or_path = $request->url;
            $urlAnalysis = self::analyzeLinkUrl($request->url);

            // Auto-detect or normalize platform if generic or not explicitly chosen
            if (!$request->filled('platform') || in_array($request->platform, ['file', 'website'])) {
                $material->platform = $urlAnalysis['platform'];
            } else {
                $material->platform = $request->platform;
            }

            // Auto-allocate division if user selected 'Additional material' or left blank and we detected a specific document type
            if ((!$request->filled('division') || $request->division === 'Additional material') && !empty($urlAnalysis['suggestedDivision'])) {
                $material->division = $urlAnalysis['suggestedDivision'];
            }
        } else {
            $filePath = null;

            // 1. Process Base64 upload if provided from client FileReader (Zero-loss, bypasses multipart/temp locks)
            if ($request->filled('file_base64')) {
                $base64Data = $request->input('file_base64');
                if (preg_match('/^data:.*?;base64,/', $base64Data, $match)) {
                    $base64Data = substr($base64Data, strlen($match[0]));
                }
                $fileContent = base64_decode($base64Data);
                if ($fileContent === false || empty($fileContent)) {
                    return back()->withInput()->withErrors(['file' => 'Failed to read uploaded file data. Please try again.']);
                }

                $origName = $request->input('file_name', 'document.pdf');
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION)) ?: 'pdf';
                
                if (!in_array($ext, $allowedExts)) {
                    return back()->withInput()->withErrors(['file' => 'Invalid file extension (.'.$ext.'). Allowed formats: PDF, Word, PowerPoint, Excel, Zip, Images.']);
                }

                if (strlen($fileContent) > 26214400) { // 25MB
                    return back()->withInput()->withErrors(['file' => 'File size exceeds the 25MB limit.']);
                }

                $storageFolder = storage_path('app/public/course_materials');
                if (!file_exists($storageFolder)) {
                    mkdir($storageFolder, 0777, true);
                }

                $cleanBase = Str::slug(pathinfo($origName, PATHINFO_FILENAME));
                $cleanBase = substr($cleanBase, 0, 40);
                $uniqueName = ($cleanBase ? $cleanBase . '_' : '') . Str::random(16) . '.' . $ext;
                file_put_contents($storageFolder . '/' . $uniqueName, $fileContent);
                $filePath = 'course_materials/' . $uniqueName;

                // Auto-detect platform icon if not explicitly chosen
                if (!$request->filled('platform') || $request->platform === 'file') {
                    if (in_array($ext, ['ppt', 'pptx', 'pps', 'ppsx'])) $material->platform = 'ppt';
                    elseif (in_array($ext, ['doc', 'docx'])) $material->platform = 'word';
                    elseif (in_array($ext, ['xls', 'xlsx', 'csv'])) $material->platform = 'excel';
                    elseif ($ext === 'pdf') $material->platform = 'pdf';
                    elseif ($ext === 'txt') $material->platform = 'txt';
                }
            } 
            // 2. Standard Multipart File Upload
            elseif ($request->hasFile('file')) {
                $file = $request->file('file');
                if (!$file->isValid()) {
                    return back()->withInput()->withErrors(['file' => 'The file upload failed. Please try selecting the file again.']);
                }
                $ext = strtolower($file->getClientOriginalExtension());
                if (!in_array($ext, $allowedExts)) {
                    return back()->withInput()->withErrors(['file' => 'Invalid file extension (.'.$ext.'). Allowed formats: PDF, PowerPoint, Word, Excel, Plain Text, Zip, Images.']);
                }

                $cleanBase = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
                $cleanBase = substr($cleanBase, 0, 40);
                $uniqueName = ($cleanBase ? $cleanBase . '_' : '') . Str::random(16) . '.' . $ext;

                $filePath = $file->storeAs('course_materials', $uniqueName, 'public');

                if (!$request->filled('platform') || $request->platform === 'file') {
                    if (in_array($ext, ['ppt', 'pptx', 'pps', 'ppsx'])) $material->platform = 'ppt';
                    elseif (in_array($ext, ['doc', 'docx'])) $material->platform = 'word';
                    elseif (in_array($ext, ['xls', 'xlsx', 'csv'])) $material->platform = 'excel';
                    elseif ($ext === 'pdf') $material->platform = 'pdf';
                    elseif ($ext === 'txt') $material->platform = 'txt';
                }
            } else {
                return back()->withInput()->withErrors(['file' => 'Please select a file to upload.']);
            }

            $material->url_or_path = $filePath;
        }

        $material->save();
        if ($isOneCredit) {
            \App\Services\CacheService::invalidateOneCreditCourseMaterials($course->id);
            if ($request->input('return_tab') === 'structure') {
                return redirect(route('staff.one_credit_courses.materials', $course->id) . '#structure')
                    ->with('success', 'Course material "' . $material->title . '" uploaded successfully!');
            }
        } else {
            \App\Services\CacheService::invalidateCourseMaterials($course->id);
        }

        return back()->with('success', 'Course material "' . $material->title . '" uploaded successfully!');
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['sta', 'admin', 'sa'])) {
            abort(403);
        }

        $material = CourseMaterial::findOrFail($id);
        $isOneCredit = !empty($material->one_credit_course_id);
        $course = $isOneCredit ? $material->oneCreditCourse : $material->course;

        $isAssigned = $course && ($isOneCredit
            ? $course->faculty->contains($user->id)
            : $course->staff->contains($user->id));
        $isOwner = $material->staff_id === $user->id;
        $isPrivileged = in_array($user->role, ['sa', 'admin']);

        if (!$isAssigned && !$isOwner && !$isPrivileged) {
            abort(403, 'You do not have permission to modify this material.');
        }

        if ($user->role === 'admin' && !empty($user->profile?->departments_id) && $course && $course->department_id !== $user->profile?->departments_id) {
            abort(403, 'You do not have permission to modify materials outside your department.');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'division' => 'required|string|max:100',
            'custom_division' => 'nullable|string|max:100',
            'platform' => 'nullable|string|max:100',
            'one_credit_step_id' => 'nullable|integer',
        ], [
            'title.required' => 'Please provide a title for the material.',
            'division.required' => 'Please select a division/section to allocate this material to.',
        ]);

        $rawDivisionInput = $request->input('division') === '__create_new__'
            ? $request->input('custom_division')
            : $request->input('division');
        $resolvedDivision = $this->ensureCourseDivisionExists($course, $isOneCredit, $rawDivisionInput, $user->id);
        if (!$resolvedDivision) {
            return back()->withInput()->withErrors(['division' => 'Please enter a valid division name.']);
        }

        $material->title = $request->title;
        $material->division = $resolvedDivision;
        if ($isOneCredit && $course && $request->has('one_credit_step_id')) {
            $reqStepId = $request->filled('one_credit_step_id') ? (int) $request->input('one_credit_step_id') : null;
            if ($reqStepId && OneCreditCourseStep::where('one_credit_course_id', $course->id)->where('id', $reqStepId)->exists()) {
                $material->one_credit_step_id = $reqStepId;
            } elseif ($reqStepId === null) {
                $material->one_credit_step_id = null;
            }
        }
        if ($request->filled('platform')) {
            $material->platform = trim($request->platform);
        }
        $material->save();

        if ($material->one_credit_course_id) {
            \App\Services\CacheService::invalidateOneCreditCourseMaterials($material->one_credit_course_id);
        } elseif ($material->course_id) {
            \App\Services\CacheService::invalidateCourseMaterials($material->course_id);
        }

        \App\Services\ActivityLogger::log(
            'course_material_allocated',
            'Course Material Allocated',
            'Materials',
            "Allocated course material \"{$material->title}\" to division \"{$material->division}\".",
            'info',
            [
                'department_id' => $course->department_id ?? null,
                'entity_type'   => 'CourseMaterial',
                'entity_id'     => $material->id,
                'entity_name'   => $material->title,
                'payload'       => [
                    'division'    => $material->division,
                    'course_code' => $course->code ?? '',
                ]
            ]
        );

        return back()->with('success', "Material \"{$material->title}\" successfully allocated to {$material->division}.");
    }

    public function destroy($id)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['sta', 'sa', 'admin'])) {
            abort(403);
        }

        $material = CourseMaterial::findOrFail($id);
        $isOneCredit = !empty($material->one_credit_course_id);
        $course = $isOneCredit ? $material->oneCreditCourse : $material->course;

        /*
        // PREVIOUS RESTRICTION: Each faculty can only delete their own uploaded course material
        $isOwner = $material->staff_id === $user->id;
        if (!$isOwner) {
            abort(403, 'You do not have permission to delete this material.');
        }
        */

        // Respective assigned faculty, owner, or privileged admin can delete
        $isAssigned = $course && ($isOneCredit
            ? $course->faculty->contains($user->id)
            : $course->staff->contains($user->id));
        $isOwner = $material->staff_id === $user->id;
        $isPrivileged = in_array($user->role, ['sa', 'admin']);

        if (!$isAssigned && !$isOwner && !$isPrivileged) {
            abort(403, 'You do not have permission to delete this material.');
        }

        if ($user->role === 'admin' && !empty($user->profile?->departments_id) && $course && $course->department_id !== $user->profile?->departments_id) {
            abort(403, 'You do not have permission to delete materials outside your department.');
        }

        $materialTitle = $material->title;
        $courseCode = $course->code ?? 'General';
        $courseName = $course->name ?? 'Course';
        $deptId = $course->department_id ?? null;

        if ($material->type === 'file' && $material->url_or_path) {
            Storage::disk('public')->delete($material->url_or_path);
        }

        $material->delete();

        \App\Services\ActivityLogger::log(
            'course_material_deleted',
            'Course Material Deleted',
            'Materials',
            "Deleted course material \"{$materialTitle}\" from course {$courseName} ({$courseCode}).",
            'warning',
            [
                'department_id' => $deptId,
                'entity_type'   => 'CourseMaterial',
                'entity_id'     => $id,
                'entity_name'   => $materialTitle,
                'payload'       => [
                    'title'       => $materialTitle,
                    'course_code' => $courseCode,
                    'course_name' => $courseName,
                    'type'        => $material->type
                ]
            ]
        );

        if ($course && $isOneCredit) {
            \App\Services\CacheService::invalidateOneCreditCourseMaterials($course->id);
        } elseif ($course) {
            \App\Services\CacheService::invalidateCourseMaterials($course->id);
        }

        return back()->with('success', 'Material deleted successfully.');
    }

    private function enforceStudentMaterialStepAccess(CourseMaterial $material, $user): void
    {
        if ($user && $user->role === 'stu' && !empty($material->one_credit_course_id)) {
            $occ = $material->oneCreditCourse;
            if (!$occ || $occ->status !== 'active' || !$occ->is_visible_to_students) {
                abort(403, 'This value added course is not visible to students yet.');
            }
            $lockInfo = \App\Services\OneCreditCourseProgressService::getMaterialLockInfo($material, $user);
            if ($lockInfo !== null) {
                $blockingTitle = $lockInfo['blocking_assignment']?->title ?? 'the previous step assessment';
                abort(403, "This material is locked. Score 100% in \"{$blockingTitle}\" first to unlock this step.");
            }
        }
    }

    /**
     * Mark a Value Added Course study material as finished for the authenticated student.
     */
    public function finishMaterial(CourseMaterial $material)
    {
        $user = Auth::user();
        if (!$user || $user->role !== 'stu') {
            abort(403, 'Unauthorized.');
        }

        if (!empty($material->one_credit_course_id)) {
            $isEnrolled = $user->enrolledOneCreditCourses()
                ->where('one_credit_courses.id', $material->one_credit_course_id)
                ->exists();
            if (!$isEnrolled) {
                abort(403, 'You are not enrolled in this value added course.');
            }
            $this->enforceStudentMaterialStepAccess($material, $user);
        }

        OneCreditMaterialCompletion::firstOrCreate(
            [
                'student_id' => $user->id,
                'course_material_id' => $material->id,
            ],
            [
                'completed_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'material_id' => $material->id,
        ]);
    }

    public function viewFile(CourseMaterial $material)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }
        $this->enforceStudentMaterialStepAccess($material, $user);

        if ($material->type === 'link') {
            return redirect()->away($material->url_or_path);
        }

        $filePath = $this->resolveMaterialPath($material->url_or_path);
        if (!$filePath || !file_exists($filePath)) {
            abort(404, 'Material file could not be found on the server.');
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $fileSize = file_exists($filePath) ? filesize($filePath) : 0;
        $fileSizeFormatted = $this->formatBytes($fileSize);
        $cleanTitle = $material->title ?: 'Learning Material';
        $fileName = basename($filePath);
        $rawUrl = route('materials.raw', $material->id);
        $downloadUrl = route('materials.download', $material->id);

        $course = $material->one_credit_course_id
            ? $material->oneCreditCourse()->with(['department'])->first()
            : $material->course()->with(['department', 'regulation'])->first();

        return view('materials.viewer', compact(
            'material',
            'course',
            'ext',
            'rawUrl',
            'downloadUrl',
            'cleanTitle',
            'fileName',
            'fileSizeFormatted'
        ));
    }

    public function rawFile(CourseMaterial $material)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }
        $this->enforceStudentMaterialStepAccess($material, $user);

        if ($material->type === 'link') {
            return redirect()->away($material->url_or_path);
        }

        $filePath = $this->resolveMaterialPath($material->url_or_path);
        if (!$filePath || !file_exists($filePath)) {
            abort(404, 'Material file could not be found on the server.');
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $cleanTitle = Str::slug($material->title ?: 'material') . '.' . ($ext ?: 'pdf');
        $mime = $this->getMimeType($ext);

        return response()->file($filePath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $cleanTitle . '"',
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'no-cache, must-revalidate'
        ]);
    }

    private function formatBytes($bytes, $precision = 1)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    public function downloadFile(CourseMaterial $material)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }
        $this->enforceStudentMaterialStepAccess($material, $user);

        if ($material->type === 'link') {
            return redirect()->away($material->url_or_path);
        }

        $filePath = $this->resolveMaterialPath($material->url_or_path);
        if (!$filePath || !file_exists($filePath)) {
            abort(404, 'Material file could not be found on the server.');
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $cleanTitle = Str::slug($material->title ?: 'material') . '.' . ($ext ?: 'pdf');

        return response()->download($filePath, $cleanTitle);
    }

    public function serveStorage($path)
    {
        $filePath = storage_path('app/public/' . $path);
        if (!file_exists($filePath)) {
            $filePath = public_path('storage/' . $path);
        }
        if (!file_exists($filePath)) {
            $filePath = storage_path('app/' . $path);
        }

        if (!file_exists($filePath) || is_dir($filePath)) {
            abort(404, 'File not found.');
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mime = $this->getMimeType($ext);

        return response()->file($filePath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function resolveMaterialPath($relativePath)
    {
        if (empty($relativePath)) return null;

        $candidates = [
            storage_path('app/public/' . $relativePath),
            public_path('storage/' . $relativePath),
            storage_path('app/' . $relativePath),
            public_path($relativePath),
        ];

        foreach ($candidates as $candidate) {
            if (file_exists($candidate) && !is_dir($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function getMimeType($ext)
    {
        $mimes = [
            'pdf' => 'application/pdf',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'pps' => 'application/vnd.ms-powerpoint',
            'ppsx' => 'application/vnd.openxmlformats-officedocument.presentationml.slideshow',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'csv' => 'text/csv',
            'txt' => 'text/plain',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'zip' => 'application/zip',
            'rar' => 'application/x-rar-compressed',
        ];

        return $mimes[$ext] ?? 'application/octet-stream';
    }

    public static function analyzeLinkUrl(?string $rawUrl): array
    {
        if (empty($rawUrl)) {
            return ['platform' => 'website', 'fileType' => null, 'suggestedDivision' => null];
        }

        $url = urldecode($rawUrl);
        $host = strtolower(parse_url($rawUrl, PHP_URL_HOST) ?? '');

        $platform = 'website';
        if (str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be')) {
            $platform = 'youtube';
        } elseif (str_contains($host, 'drive.google.com')) {
            $platform = 'drive';
        } elseif (str_contains($host, 'onedrive.live.com') || str_contains($host, '1drv.ms') || str_contains($host, '-my.sharepoint.com')) {
            $platform = 'onedrive';
        } elseif (str_contains($host, 'sharepoint.com')) {
            $platform = 'sharepoint';
        }

        $fileType = null;
        if (preg_match('/(?::[pP]:|\/p\/|\.pptx?(?:$|[?&#]))/i', $url)) {
            $fileType = 'pptx';
        } elseif (preg_match('/(?::[wW]:|\/w\/|\.docx?(?:$|[?&#]))/i', $url)) {
            $fileType = 'docx';
        } elseif (preg_match('/(?::[xX]:|\/x\/|\.xlsx?(?:$|[?&#]))/i', $url)) {
            $fileType = 'xlsx';
        } elseif (preg_match('/(?::[bB]:|\/b\/|\.pdf(?:$|[?&#]))/i', $url)) {
            $fileType = 'pdf';
        } elseif (preg_match('/(?::[vV]:|\/v\/|\.mp4(?:$|[?&#]))/i', $url) || str_contains($host, 'stream.office.com')) {
            $fileType = 'video';
        }

        $suggestedDivision = null;
        if ($fileType === 'pptx') {
            $suggestedDivision = 'PPTs';
        } elseif (in_array($fileType, ['docx', 'pdf'])) {
            $suggestedDivision = 'Lecture notes';
        } elseif ($fileType === 'xlsx') {
            $suggestedDivision = 'Additional material';
        } elseif ($fileType === 'video' || $platform === 'youtube') {
            $suggestedDivision = 'Videos';
        }

        return [
            'platform' => $platform,
            'fileType' => $fileType,
            'suggestedDivision' => $suggestedDivision,
        ];
    }

    public function analyzeUrlApi(Request $request)
    {
        $url = $request->input('url');
        return response()->json(self::analyzeLinkUrl($url));
    }
}
