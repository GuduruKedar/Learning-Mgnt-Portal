<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentAnswer;
use App\Models\AssignmentQuestion;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\OneCreditCourse;
use App\Models\User;
use App\Services\OneCreditCourseProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $filterCourse = (string) $request->get('course_id', '');
        if ($filterCourse !== '' && str_starts_with($filterCourse, 'occ-')) {
            $occId = (int) substr($filterCourse, 4);
            if ($occId > 0) {
                return redirect()->route('student.one_credit_courses.materials', $occId);
            }
        }

        // Get enrolled regular course IDs (enrolled or having private assignments assigned to student)
        $enrolledCourseIds = Course::where(function ($cq) use ($user) {
            $cq->whereHas('enrollments', fn($q) => $q->where('users.id', $user->id))
              ->orWhereHas('assignments', fn($aq) => $aq->where('type', 'private')->whereHas('assignedStudents', fn($asq) => $asq->where('users.id', $user->id)));
        })->pluck('id');

        $query = Assignment::whereIn('course_id', $enrolledCourseIds)
            ->whereNull('one_credit_course_id')
            ->whereIn('status', ['published', 'closed'])
            ->where(function($q) use ($user) {
                $q->where('type', 'public')
                  ->orWhereNull('type')
                  ->orWhere(function($sub) use ($user) {
                      $sub->where('type', 'private')
                          ->whereHas('assignedStudents', function($sq) use ($user) {
                              $sq->where('users.id', $user->id);
                          });
                  });
            })
            ->with(['course', 'staff', 'questions', 'submissions' => function ($q) use ($user) {
                $q->where('student_id', $user->id);
            }]);

        if ($filterCourse !== '' && !str_starts_with($filterCourse, 'occ-')) {
            $query->where('course_id', $filterCourse);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('course', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        $allAssignments = $query->orderBy('due_date', 'asc')->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();
        $lockStateByAssignmentId = [];

        $tab = $request->get('tab', 'all');
        $filteredAssignments = $allAssignments->filter(function ($assignment) use ($tab) {
            $submission = $assignment->submissions->first();
            $isSubmitted = !is_null($submission);
            $isOverdue = $assignment->isPastDue() && !$isSubmitted;

            if ($tab === 'pending') {
                return !$isSubmitted && !$assignment->isPastDue();
            } elseif ($tab === 'completed' || $tab === 'submitted' || $tab === 'graded') {
                return $isSubmitted;
            } elseif ($tab === 'overdue') {
                return $isOverdue;
            }
            return true;
        });

        // Summary metrics
        $totalCount = $allAssignments->count();
        $submittedCount = $allAssignments->filter(fn($a) => $a->submissions->isNotEmpty())->count();
        $completedCount = $submittedCount;
        $pendingCount = $allAssignments->filter(fn($a) => $a->submissions->isEmpty() && !$a->isPastDue())->count();
        $overdueCount = $allAssignments->filter(fn($a) => $a->submissions->isEmpty() && $a->isPastDue())->count();

        // Calculate average score percentage for completed assignments
        $completedAssignments = $allAssignments->filter(fn($a) => $a->submissions->isNotEmpty());
        $avgScorePercent = 0;
        if ($completedAssignments->isNotEmpty()) {
            $totalMarksScored = $completedAssignments->sum(fn($a) => $a->submissions->first()->marks_awarded ?? 0);
            $totalMaxMarks = $completedAssignments->sum(fn($a) => $a->max_marks > 0 ? $a->max_marks : 1);
            $avgScorePercent = round(($totalMarksScored / max(1, $totalMaxMarks)) * 100);
        }

        $regularEnrolledCourses = Course::whereIn('id', $enrolledCourseIds)->orderBy('code')->get()->map(function ($course) {
            $course->select_value = (string) $course->id;
            $course->is_one_credit = false;
            return $course;
        });

        $enrolledCourses = $regularEnrolledCourses;

        return view('student.assignments.index', compact(
            'filteredAssignments',
            'tab',
            'totalCount',
            'submittedCount',
            'completedCount',
            'pendingCount',
            'overdueCount',
            'avgScorePercent',
            'enrolledCourses',
            'lockStateByAssignmentId'
        ));
    }

    public function show(Assignment $assignment)
    {
        $user = Auth::user();

        if (!$this->studentHasAssignmentAccess($user, $assignment)) {
            abort(403, 'You are not enrolled in the course for this assignment.');
        }

        if (!$assignment->isAccessibleBy($user)) {
            abort(403, 'This is a private assignment and your account has not been granted access.');
        }

        $lockState = $this->evaluateOneCreditLock($assignment, $user);
        if ($lockState['is_locked']) {
            $reason = $lockState['blocking_reason'] ?? 'step_locked';
            if ($reason === 'materials_pending') {
                $stepName = !empty($lockState['step_title']) ? " in \"{$lockState['step_title']}\"" : '';
                return redirect()->route('student.one_credit_courses.materials', $assignment->one_credit_course_id)
                    ->with('error', "Please finish all study materials{$stepName} first before writing this assessment.");
            }
            $blockingTitle = $lockState['blocking_assignment']?->title ?? 'the previous assessment';
            return redirect()->route('student.one_credit_courses.materials', $assignment->one_credit_course_id)
                ->with('error', "This Value Added Course assessment is locked. Score 100% in \"{$blockingTitle}\" first to unlock it.");
        }

        $assignment->load(['course.department', 'oneCreditCourse.department', 'staff', 'questions']);
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->with(['answers.question'])
            ->first();

        $isOccMastered = !empty($assignment->one_credit_course_id)
            ? OneCreditCourseProgressService::isAssignmentMastered($assignment, $submission)
            : (bool) $submission;

        $userAnswersByQuestionId = [];
        $correctCount = 0;
        $incorrectCount = 0;
        $unattemptedCount = 0;

        if ($submission) {
            $userAnswersByQuestionId = $submission->answers->keyBy('question_id');
            foreach ($assignment->questions as $question) {
                $ans = $userAnswersByQuestionId->get($question->id);
                $isAttempted = false;
                if ($ans) {
                    if ($question->isCoding()) {
                        $isAttempted = !empty(trim((string)$ans->code));
                    } else {
                        $isAttempted = !empty($ans->selected_option);
                    }
                }

                if ($isAttempted) {
                    if ($ans->is_correct || $ans->marks_awarded > 0) {
                        $correctCount++;
                    } else {
                        $incorrectCount++;
                    }
                } else {
                    $unattemptedCount++;
                }
            }
        }

        return view('student.assignments.show', compact(
            'assignment',
            'submission',
            'isOccMastered',
            'userAnswersByQuestionId',
            'correctCount',
            'incorrectCount',
            'unattemptedCount'
        ));
    }

    public function submit(Request $request, Assignment $assignment, \App\Services\CodeExecutionService $codeExecutor)
    {
        $user = Auth::user();

        if (!$this->studentHasAssignmentAccess($user, $assignment)) {
            abort(403, 'You are not enrolled in this course.');
        }

        if (!$assignment->isAccessibleBy($user)) {
            abort(403, 'This is a private assignment and your account has not been granted access.');
        }

        $lockState = $this->evaluateOneCreditLock($assignment, $user);
        if ($lockState['is_locked']) {
            $reason = $lockState['blocking_reason'] ?? 'step_locked';
            if ($reason === 'materials_pending') {
                $stepName = !empty($lockState['step_title']) ? " in \"{$lockState['step_title']}\"" : '';
                return redirect()->route('student.one_credit_courses.materials', $assignment->one_credit_course_id)
                    ->with('error', "Submission blocked: finish all study materials{$stepName} first before writing this assessment.");
            }
            $blockingTitle = $lockState['blocking_assignment']?->title ?? 'the previous assessment';
            return redirect()->route('student.one_credit_courses.materials', $assignment->one_credit_course_id)
                ->with('error', "Submission blocked: score 100% in \"{$blockingTitle}\" first to unlock this Value Added Course assessment.");
        }

        $assignment->loadMissing('questions');
        $isOcc = !empty($assignment->one_credit_course_id);

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        if ($submission && (!$isOcc || OneCreditCourseProgressService::isAssignmentMastered($assignment, $submission))) {
            return redirect()->route('student.assignments.show', $assignment->id)
                ->with('error', $isOcc
                    ? 'You have already achieved 100% on this assessment.'
                    : 'You have already submitted this assignment.');
        }

        $answersInput = $request->input('answers', []);
        $codeAnswersInput = $request->input('code_answers', []);
        $questions = $assignment->questions;

        $totalScore = 0;
        $maxPossible = $assignment->max_marks ?: $assignment->recalculateMaxMarks();

        DB::transaction(function () use (
            &$submission,
            $assignment,
            $user,
            $questions,
            $answersInput,
            $codeAnswersInput,
            $codeExecutor,
            &$totalScore
        ) {
            if ($submission) {
                $submission->answers()->delete();
                $submission->update([
                    'submitted_at' => now(),
                    'status' => 'graded',
                    'marks_awarded' => 0,
                    'graded_at' => now(),
                    'feedback' => 'Auto-evaluated upon re-attempt.',
                ]);
            } else {
                $submission = AssignmentSubmission::create([
                    'assignment_id' => $assignment->id,
                    'student_id' => $user->id,
                    'submitted_at' => now(),
                    'status' => 'graded',
                    'marks_awarded' => 0,
                    'graded_at' => now(),
                    'feedback' => 'Auto-evaluated upon submission.',
                ]);
            }

            foreach ($questions as $question) {
                if ($question->isCoding()) {
                    $qCodeData = $codeAnswersInput[$question->id] ?? [];
                    $submittedCode = is_array($qCodeData) ? ($qCodeData['code'] ?? '') : (string)$qCodeData;
                    $submittedLang = is_array($qCodeData) ? ($qCodeData['language'] ?? 'python') : 'python';

                    $isCorrect = false;
                    $marksEarned = 0;
                    $testCaseResults = [];
                    $execOutput = '';

                    if (!empty(trim($submittedCode))) {
                        $testCases = is_array($question->test_cases) ? $question->test_cases : [];
                        $eval = $codeExecutor->runTestCases($submittedLang, $submittedCode, $testCases, $question->marks);

                        $isCorrect = !empty($eval['passed']);
                        $marksEarned = (int)($eval['score'] ?? 0);
                        $testCaseResults = $eval['results'] ?? [];
                        $execOutput = "Passed {$eval['passed_count']} / {$eval['total_test_cases']} Test Cases.";
                        $totalScore += $marksEarned;
                    }

                    AssignmentAnswer::create([
                        'submission_id' => $submission->id,
                        'question_id' => $question->id,
                        'selected_option' => null,
                        'code' => $submittedCode,
                        'language' => $submittedLang,
                        'test_case_results' => $testCaseResults,
                        'code_output' => $execOutput,
                        'is_correct' => $isCorrect,
                        'marks_awarded' => $marksEarned,
                    ]);
                } else {
                    // MCQ evaluation
                    $selected = isset($answersInput[$question->id]) ? strtoupper(trim((string)$answersInput[$question->id])) : null;
                    $isCorrect = false;
                    $marksEarned = 0;

                    if ($selected && in_array($selected, ['A', 'B', 'C', 'D'])) {
                        if ($selected === $question->correct_option) {
                            $isCorrect = true;
                            $marksEarned = $question->marks;
                            $totalScore += $marksEarned;
                        }
                    } else {
                        $selected = null;
                    }

                    AssignmentAnswer::create([
                        'submission_id' => $submission->id,
                        'question_id' => $question->id,
                        'selected_option' => $selected,
                        'is_correct' => $isCorrect,
                        'marks_awarded' => $marksEarned,
                    ]);
                }
            }

            $submission->update([
                'marks_awarded' => $totalScore,
            ]);
        });

        if ($isOcc) {
            $percentage = ($maxPossible > 0) ? (int) round(($totalScore / $maxPossible) * 100) : 100;
            $isMastered = ($maxPossible <= 0) || ((float) $totalScore >= (float) $maxPossible);

            if (!$isMastered) {
                return redirect()->route('student.assignments.show', $assignment->id)
                    ->with('occ_incomplete_popup', [
                        'percentage' => $percentage,
                        'course_id' => $assignment->one_credit_course_id,
                    ]);
            }

            return redirect()->route('student.assignments.show', $assignment->id)
                ->with('occ_mastered_popup', [
                    'percentage' => 100,
                    'course_id' => $assignment->one_credit_course_id,
                ]);
        }

        return redirect()->route('student.assignments.show', $assignment->id)
            ->with('success', "Assignment submitted! You scored {$totalScore} / {$maxPossible} Marks.");
    }

    public function runCode(Request $request, \App\Services\CodeExecutionService $codeExecutor)
    {
        $request->validate([
            'language' => 'required|string|in:c,java,python',
            'code' => 'required|string',
            'stdin' => 'nullable|string',
            'test_cases' => 'nullable|array',
        ]);

        $language = strtolower($request->language);
        $code = $request->code;
        $stdin = (string)$request->input('stdin', '');
        $testCases = $request->input('test_cases', null);

        if (is_array($testCases) && count($testCases) > 0) {
            // For interactive runs in student view, evaluate against public test cases only
            $publicTestCases = array_values(array_filter($testCases, function ($tc) {
                return empty($tc['is_hidden']);
            }));
            $result = $codeExecutor->runTestCases($language, $code, $publicTestCases);
        } else {
            $result = $codeExecutor->execute($language, $code, $stdin);
        }

        return response()->json($result);
    }

    public function downloadReport(Assignment $assignment)
    {
        $user = Auth::user();

        if (!$this->studentHasAssignmentAccess($user, $assignment)) {
            abort(403, 'You are not enrolled in the course for this assignment.');
        }

        $assignment->load(['course.department', 'oneCreditCourse.department', 'staff', 'questions']);
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->with(['answers.question'])
            ->firstOrFail();

        if (!empty($assignment->one_credit_course_id)
            && !OneCreditCourseProgressService::isAssignmentMastered($assignment, $submission)) {
            return redirect()->route('student.assignments.show', $assignment->id)
                ->with('error', 'You can view and download your assessment PDF only after achieving 100%.');
        }

        $user->loadMissing('profile.department');

        $userAnswersByQuestionId = $submission->answers->keyBy('question_id');
        $correctCount = 0;
        $incorrectCount = 0;
        $unattemptedCount = 0;

        foreach ($assignment->questions as $question) {
            $ans = $userAnswersByQuestionId->get($question->id);
            $isAttempted = false;
            if ($ans) {
                $isAttempted = $question->isCoding()
                    ? !empty(trim((string) $ans->code))
                    : !empty($ans->selected_option);
            }

            if ($isAttempted) {
                if ($ans->is_correct || $ans->marks_awarded > 0) {
                    $correctCount++;
                } else {
                    $incorrectCount++;
                }
            } else {
                $unattemptedCount++;
            }
        }

        $percentage = ($assignment->max_marks > 0) ? round(($submission->marks_awarded / $assignment->max_marks) * 100) : 0;

        return view('student.assignments.report', compact(
            'assignment',
            'submission',
            'user',
            'userAnswersByQuestionId',
            'correctCount',
            'incorrectCount',
            'unattemptedCount',
            'percentage'
        ));
    }

    /**
     * Check whether the student is enrolled in the assignment's regular or one-credit course,
     * or has direct private assignment roster access.
     */
    private function studentHasAssignmentAccess(User $user, Assignment $assignment): bool
    {
        if ($assignment->one_credit_course_id) {
            $occVisible = OneCreditCourse::where('id', $assignment->one_credit_course_id)
                ->where('status', 'active')
                ->where('is_visible_to_students', true)
                ->exists();

            if (!$occVisible) {
                return false;
            }

            return $assignment->assignedStudents()->where('users.id', $user->id)->exists()
                || OneCreditCourse::where('id', $assignment->one_credit_course_id)
                    ->whereHas('students', fn($q) => $q->where('users.id', $user->id))
                    ->exists();
        }

        if ($assignment->assignedStudents()->where('users.id', $user->id)->exists()) {
            return true;
        }

        if ($assignment->course_id) {
            return Course::where('id', $assignment->course_id)
                ->whereHas('enrollments', fn($eq) => $eq->where('users.id', $user->id))
                ->exists();
        }

        return false;
    }

    /**
     * Build sequential lock state per assignment ID for One Credit Courses
     * via the shared OneCreditCourseProgressService (step-wise when configured,
     * falling back to sequential assignment unlock otherwise).
     */
    private function buildOneCreditLockMap(User $user, array $occIds): array
    {
        $occIds = array_values(array_unique(array_filter(array_map('intval', $occIds))));
        if (empty($occIds)) {
            return [];
        }

        $courses = OneCreditCourse::whereIn('id', $occIds)->get();
        $lockMap = [];

        foreach ($courses as $course) {
            $progress = \App\Services\OneCreditCourseProgressService::evaluate($course, $user);
            foreach ($progress['assignment_lock_map'] as $assignId => $state) {
                $lockMap[$assignId] = $state;
            }
        }

        return $lockMap;
    }

    /**
     * Evaluate sequential lock status for a single assignment.
     */
    private function evaluateOneCreditLock(Assignment $assignment, User $user): array
    {
        if (empty($assignment->one_credit_course_id)) {
            return [
                'is_locked' => false,
                'blocking_assignment' => null,
                'sequence_number' => null,
                'total_in_sequence' => null,
            ];
        }

        $map = $this->buildOneCreditLockMap($user, [$assignment->one_credit_course_id]);
        return $map[$assignment->id] ?? [
            'is_locked' => false,
            'blocking_assignment' => null,
            'sequence_number' => null,
            'total_in_sequence' => null,
        ];
    }
}

