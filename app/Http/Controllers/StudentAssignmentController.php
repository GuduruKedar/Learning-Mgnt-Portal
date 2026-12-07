<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentAnswer;
use App\Models\AssignmentQuestion;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\OneCreditCourse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Get enrolled course IDs (enrolled or having private assignments assigned to student)
        $enrolledCourseIds = Course::where(function ($cq) use ($user) {
            $cq->whereHas('enrollments', fn($q) => $q->where('users.id', $user->id))
              ->orWhereHas('assignments', fn($aq) => $aq->where('type', 'private')->whereHas('assignedStudents', fn($asq) => $asq->where('users.id', $user->id)));
        })->pluck('id');

        // Get active One Credit Courses where student is enrolled or has private assignments
        $enrolledOccIds = OneCreditCourse::where('status', 'active')
            ->where(function ($cq) use ($user) {
                $cq->whereHas('students', fn($q) => $q->where('users.id', $user->id))
                   ->orWhereHas('assignments', fn($aq) => $aq->where('type', 'private')->whereHas('assignedStudents', fn($asq) => $asq->where('users.id', $user->id)));
            })->pluck('id');

        $query = Assignment::where(function ($cq) use ($enrolledCourseIds, $enrolledOccIds) {
                $cq->whereIn('course_id', $enrolledCourseIds)
                   ->orWhereIn('one_credit_course_id', $enrolledOccIds);
            })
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
            ->with(['course', 'oneCreditCourse', 'staff', 'questions', 'submissions' => function ($q) use ($user) {
                $q->where('student_id', $user->id);
            }]);

        if ($request->filled('course_id')) {
            $filterCourse = (string) $request->course_id;
            if (str_starts_with($filterCourse, 'occ-')) {
                $query->where('one_credit_course_id', (int) substr($filterCourse, 4));
            } else {
                $query->where('course_id', $filterCourse);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('course', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%");
                  })
                  ->orWhereHas('oneCreditCourse', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        $allAssignments = $query->orderBy('due_date', 'asc')->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();
        $lockStateByAssignmentId = $this->buildOneCreditLockMap($user, $enrolledOccIds->all());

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

        $oneCreditEnrolledCourses = OneCreditCourse::whereIn('id', $enrolledOccIds)->orderBy('code')->get()->map(function ($occ) {
            $occ->select_value = 'occ-' . $occ->id;
            $occ->is_one_credit = true;
            return $occ;
        });

        $enrolledCourses = $regularEnrolledCourses->concat($oneCreditEnrolledCourses);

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
            $blockingTitle = $lockState['blocking_assignment']?->title ?? 'the previous assessment';
            return redirect()->route('student.assignments.index', [
                'course_id' => 'occ-' . $assignment->one_credit_course_id,
            ])->with('error', "This One Credit Course assessment is locked. Please complete \"{$blockingTitle}\" first to unlock it.");
        }

        $assignment->load(['course.department', 'oneCreditCourse.department', 'staff', 'questions']);
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->with(['answers.question'])
            ->first();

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
            $blockingTitle = $lockState['blocking_assignment']?->title ?? 'the previous assessment';
            return redirect()->route('student.assignments.index', [
                'course_id' => 'occ-' . $assignment->one_credit_course_id,
            ])->with('error', "Submission blocked: please complete \"{$blockingTitle}\" first to unlock this One Credit Course assessment.");
        }

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        if ($submission) {
            return redirect()->route('student.assignments.show', $assignment->id)
                ->with('error', 'You have already submitted this assignment.');
        }

        $answersInput = $request->input('answers', []);
        $codeAnswersInput = $request->input('code_answers', []);
        $questions = $assignment->questions;

        $totalScore = 0;
        $maxPossible = $assignment->max_marks ?: $assignment->recalculateMaxMarks();

        $submission = AssignmentSubmission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $user->id,
            'submitted_at' => now(),
            'status' => 'graded',
            'marks_awarded' => 0,
            'graded_at' => now(),
            'feedback' => 'Auto-evaluated upon submission.',
        ]);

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

        $userAnswersByQuestionId = $submission->answers->keyBy('question_id');
        $correctCount = 0;
        $incorrectCount = 0;
        $unattemptedCount = 0;

        foreach ($assignment->questions as $question) {
            $ans = $userAnswersByQuestionId->get($question->id);
            if ($ans && $ans->selected_option) {
                if ($ans->is_correct) {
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
        if ($assignment->assignedStudents()->where('users.id', $user->id)->exists()) {
            return true;
        }

        if ($assignment->one_credit_course_id) {
            return OneCreditCourse::where('id', $assignment->one_credit_course_id)
                ->where('status', 'active')
                ->whereHas('students', fn($q) => $q->where('users.id', $user->id))
                ->exists();
        }

        if ($assignment->course_id) {
            return Course::where('id', $assignment->course_id)
                ->whereHas('enrollments', fn($eq) => $eq->where('users.id', $user->id))
                ->exists();
        }

        return false;
    }

    /**
     * Build sequential lock state per assignment ID for One Credit Courses.
     * Normal curriculum courses never have sequential locking; One Credit Course
     * assessments unlock strictly in sequence as each preceding assessment is completed.
     */
    private function buildOneCreditLockMap(User $user, array $occIds): array
    {
        $occIds = array_values(array_unique(array_filter(array_map('intval', $occIds))));
        if (empty($occIds)) {
            return [];
        }

        $occAssignments = Assignment::whereIn('one_credit_course_id', $occIds)
            ->whereIn('status', ['published', 'closed'])
            ->where(function ($q) use ($user) {
                $q->where('type', 'public')
                  ->orWhereNull('type')
                  ->orWhere(function ($sub) use ($user) {
                      $sub->where('type', 'private')
                          ->whereHas('assignedStudents', fn($sq) => $sq->where('users.id', $user->id));
                  });
            })
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($occAssignments->isEmpty()) {
            return [];
        }

        $submittedIds = AssignmentSubmission::where('student_id', $user->id)
            ->whereIn('assignment_id', $occAssignments->pluck('id'))
            ->pluck('assignment_id')
            ->flip();

        $lockMap = [];
        foreach ($occAssignments->groupBy('one_credit_course_id') as $group) {
            $ordered = $group->values();
            $totalInSeq = $ordered->count();
            $firstBlocking = null;

            foreach ($ordered as $idx => $item) {
                $isSubmitted = $submittedIds->has($item->id);
                if ($isSubmitted) {
                    $lockMap[$item->id] = [
                        'is_locked' => false,
                        'blocking_assignment' => null,
                        'sequence_number' => $idx + 1,
                        'total_in_sequence' => $totalInSeq,
                    ];
                    continue;
                }

                $lockMap[$item->id] = [
                    'is_locked' => $firstBlocking !== null,
                    'blocking_assignment' => $firstBlocking,
                    'sequence_number' => $idx + 1,
                    'total_in_sequence' => $totalInSeq,
                ];

                if ($firstBlocking === null) {
                    $firstBlocking = $item;
                }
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

