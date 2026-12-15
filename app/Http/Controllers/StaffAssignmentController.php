<?php

namespace App\Http\Controllers;

use App\Exports\AssignmentResponsesExport;
use App\Exports\AssignmentTemplateExport;
use App\Exports\PrivateAssignmentStudentTemplateExport;
use App\Imports\AssignmentsImport;
use App\Models\Assignment;
use App\Models\AssignmentQuestion;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Department;
use App\Models\OneCreditCourse;
use App\Models\OneCreditCourseStep;
use App\Models\Program;
use App\Models\User;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class StaffAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isGlobalAdmin = in_array($user->role, ['sa', 'admin']);

        $assignedCourses = $this->getStaffEligibleCourses($user);

        $query = Assignment::with(['course.enrollments', 'oneCreditCourse.enrollments', 'questions', 'submissions.student'])->withCount('assignedStudents');

        if (!$isGlobalAdmin) {
            $query->where('staff_id', $user->id);
        }

        // Filters
        if ($request->filled('course_id')) {
            $filterCourse = (string) $request->course_id;
            if (str_starts_with($filterCourse, 'occ-')) {
                $query->where('one_credit_course_id', (int) substr($filterCourse, 4));
            } else {
                $query->where('course_id', $filterCourse);
            }
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('status', 'published')->where('due_date', '>=', now());
            } elseif ($request->status === 'past_due') {
                $query->where('status', 'published')->where('due_date', '<', now());
            } else {
                $query->where('status', $request->status);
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

        $assignments = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();

        // Metrics
        $baseStaffQuery = Assignment::query();
        if (!$isGlobalAdmin) {
            $baseStaffQuery->where('staff_id', $user->id);
        }
        
        $totalAssignments = (clone $baseStaffQuery)->count();
        $activeAssignmentsCount = (clone $baseStaffQuery)->where('status', 'published')->where('due_date', '>=', now())->count();
        $pastDueAssignmentsCount = (clone $baseStaffQuery)->where('status', 'published')->where('due_date', '<', now())->count();
        $assignedCoursesCount = $assignedCourses->count();

        $allStaffAssignmentIds = (clone $baseStaffQuery)->pluck('id');
        $totalSubmissions = AssignmentSubmission::whereIn('assignment_id', $allStaffAssignmentIds)->count();
        $totalQuestions = AssignmentQuestion::whereIn('assignment_id', $allStaffAssignmentIds)->count();

        return view('staff.assignments.index', compact(
            'assignments',
            'assignedCourses',
            'totalAssignments',
            'activeAssignmentsCount',
            'pastDueAssignmentsCount',
            'assignedCoursesCount',
            'totalSubmissions',
            'totalQuestions'
        ));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $isGlobalAdmin = in_array($user->role, ['sa', 'admin']);

        $assignedCourses = $this->getStaffEligibleCourses($user);

        $selectedCourseId = $request->filled('one_credit_course_id')
            ? 'occ-' . $request->get('one_credit_course_id')
            : $request->get('course_id');
        if (!$selectedCourseId && $assignedCourses->isNotEmpty()) {
            $firstCourse = $assignedCourses->first();
            $selectedCourseId = $firstCourse->select_value ?? (string) $firstCourse->id;
        }

        $programs = $this->getStaffEligiblePrograms($user, $assignedCourses);
        $occStepsByCourse = $this->buildOccStepsMap($assignedCourses);

        return view('staff.assignments.create', compact('assignedCourses', 'selectedCourseId', 'programs', 'occStepsByCourse'));
    }

    public function downloadStudentTemplate()
    {
        $sampleStudents = User::role('stu')
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->limit(3)
            ->pluck('username')
            ->toArray();

        return Excel::download(
            new PrivateAssignmentStudentTemplateExport($sampleStudents ?: ['241FA04001', '241FA04002', '241FA04003']),
            'Private_Assignment_Students_Template.xlsx'
        );
    }

    public function getCourseCohortStudents(Request $request, $course_id)
    {
        $user = Auth::user();
        $isGlobalAdmin = in_array($user->role, ['sa', 'admin']);

        $target = $this->resolveCourseSelection((string) $course_id);
        $course = $target['model'];
        if (!$course) {
            abort(404);
        }

        if (!$this->staffHasCourseAccess($user, $course)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Enrolled student IDs and department cohort matching
        $enrolledIds = $course->enrollments()->pluck('users.id')->toArray();
        $targetDeptCode = $course->department_id ?: ($user->profile?->departments_id);

        $query = User::role('stu')->with(['profile.program']);

        if (!empty($enrolledIds)) {
            // Include enrolled students as well as cohort students in this course's department
            $query->where(function ($q) use ($enrolledIds, $targetDeptCode) {
                $q->whereIn('users.id', $enrolledIds);
                if ($targetDeptCode) {
                    $q->orWhereHas('profile', fn($sq) => $sq->where('departments_id', $targetDeptCode));
                }
            });
        } elseif ($targetDeptCode) {
            // No direct enrollments yet: show cohort students matching course/faculty department
            $query->whereHas('profile', fn($sq) => $sq->where('departments_id', $targetDeptCode));
        }

        if ($request->filled('academic_year') && $request->academic_year !== 'all') {
            $yearVal = $request->academic_year;
            $courseYear = $course->year ?? null;
            $courseYearMatches = $courseYear && ((string)$courseYear === (string)$yearVal);

            $query->whereHas('profile', function ($q) use ($yearVal, $courseYearMatches) {
                $q->where(function ($sq) use ($yearVal, $courseYearMatches) {
                    $sq->where('academic_year', $yearVal);
                    if ($courseYearMatches) {
                        $sq->orWhereNull('academic_year')
                           ->orWhere('academic_year', '');
                    }
                });
            });
        }

        if ($request->filled('semester') && $request->semester !== 'all') {
            $semVal = $request->semester;
            $yearVal = $request->input('academic_year');

            $acceptableSems = [(string)$semVal];
            if ($yearVal && $yearVal !== 'all') {
                $y = (int)$yearVal;
                if ((int)$semVal === ($y * 2 - 1)) {
                    $acceptableSems[] = '1';
                } elseif ((int)$semVal === ($y * 2)) {
                    $acceptableSems[] = '2';
                } elseif ((int)$semVal === 1) {
                    $acceptableSems[] = (string)($y * 2 - 1);
                } elseif ((int)$semVal === 2) {
                    $acceptableSems[] = (string)($y * 2);
                }
            } else {
                if ((string)$semVal === '1') {
                    $acceptableSems = array_merge($acceptableSems, ['1', '3', '5', '7']);
                } elseif ((string)$semVal === '2') {
                    $acceptableSems = array_merge($acceptableSems, ['2', '4', '6', '8']);
                } elseif (in_array((int)$semVal, [1, 3, 5, 7])) {
                    $acceptableSems[] = '1';
                } elseif (in_array((int)$semVal, [2, 4, 6, 8])) {
                    $acceptableSems[] = '2';
                }
            }
            $acceptableSems = array_values(array_unique($acceptableSems));

            $courseSemMatches = $course->semester && in_array((string)$course->semester, $acceptableSems);

            $query->whereHas('profile', function ($q) use ($acceptableSems, $courseSemMatches) {
                $q->where(function ($sq) use ($acceptableSems, $courseSemMatches) {
                    $sq->whereIn('semester', $acceptableSems);
                    if ($courseSemMatches) {
                        $sq->orWhereNull('semester')
                           ->orWhere('semester', '');
                    }
                });
            });
        }

        if ($request->filled('program') && $request->program !== 'all') {
            $query->whereHas('profile', fn($q) => $q->where('programs_id', $request->program));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhereHas('profile', function ($pq) use ($search) {
                      $pq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $students = $query->get()->map(function ($stu) use ($course) {
            $profile = $stu->profile;
            $name = trim(($profile->first_name ?? '') . ' ' . ($profile->last_name ?? ''));
            $ay = $profile->academic_year ?: ($course->year ?: 'N/A');
            $sem = $profile->semester ?: ($course->semester ?: 'N/A');
            if (is_numeric($sem) && (int)$sem > 2) {
                $sem = ((int)$sem % 2 === 1) ? '1' : '2';
            }

            return [
                'id' => $stu->id,
                'username' => $stu->username,
                'name' => $name ?: $stu->username,
                'email' => $profile->email ?? '',
                'academic_year' => $ay,
                'semester' => $sem,
                'program' => $profile->program->name ?? ($profile->programs_id ?? 'N/A'),
                'section' => $profile->section ?? 'N/A',
            ];
        });

        $courseDept = $course->department;
        $targetDeptCode = $course->department_id ?: ($user->profile?->departments_id);
        $programsQuery = Program::query();

        if ($targetDeptCode) {
            $dept = Department::where('code', $targetDeptCode)->first();
            if ($dept) {
                $programsQuery->where('department_id', $dept->id);
            }
        } elseif ($courseDept?->school_id) {
            $deptIds = Department::where('school_id', $courseDept->school_id)->pluck('id');
            if ($deptIds->isNotEmpty()) {
                $programsQuery->whereIn('department_id', $deptIds);
            }
        }
        $availablePrograms = $programsQuery->orderBy('name')->get(['id', 'name', 'code']);

        return response()->json([
            'students' => $students,
            'count' => $students->count(),
            'course_code' => $course->code,
            'course_name' => $course->name,
            'course_year' => $course->year,
            'course_semester' => $course->semester,
            'programs' => $availablePrograms,
        ]);
    }

    public function parseStudentsExcel(Request $request)
    {
        $file = $request->file('file') ?: $request->file('student_excel');
        $base64 = $request->input('file_base64');

        if (!$file && !$base64) {
            return response()->json(['error' => 'No spreadsheet file was received. Please select a valid .xlsx, .xls or .csv file.'], 422);
        }

        if ($file && !$file->isValid()) {
            return response()->json(['error' => 'File upload error: ' . $file->getErrorMessage()], 422);
        }

        $tempPath = null;
        if ($base64) {
            if (preg_match('/^data:.*?;base64,/', $base64, $match)) {
                $base64 = substr($base64, strlen($match[0]));
            }
            $content = base64_decode($base64);
            $ext = strtolower(pathinfo($request->input('file_name', 'students.xlsx'), PATHINFO_EXTENSION)) ?: 'xlsx';
            $tempDir = storage_path('app/temp');
            if (!file_exists($tempDir)) @mkdir($tempDir, 0777, true);
            $tempPath = $tempDir . '/' . uniqid('students_', true) . '.' . $ext;
            file_put_contents($tempPath, $content);
        } elseif ($file) {
            $ext = strtolower($file->getClientOriginalExtension());
            $tempDir = storage_path('app/temp');
            if (!file_exists($tempDir)) @mkdir($tempDir, 0777, true);
            $tempPath = $tempDir . '/' . uniqid('students_', true) . '.' . ($ext ?: 'xlsx');
            $file->move($tempDir, basename($tempPath));
        }

        if (!$tempPath || !file_exists($tempPath)) {
            return response()->json(['error' => 'Unable to read uploaded file on the server. Please check file permissions and try again.'], 422);
        }

        try {
            $extractedRegs = $this->extractRegisterNumbersFromSpreadsheet($tempPath);
            if (file_exists($tempPath)) @unlink($tempPath);

            if (empty($extractedRegs)) {
                return response()->json([
                    'error' => 'No student register numbers found in the uploaded file. Please make sure there is a column with register/roll numbers (e.g. header "register_number").',
                    'students' => [],
                    'count' => 0,
                ], 422);
            }

            $matchedUsers = User::role('stu')
                ->with(['profile.program'])
                ->whereIn('username', $extractedRegs)
                ->get();

            $courseId = $request->input('course_id');
            $course = $courseId ? ($this->resolveCourseSelection((string) $courseId)['model'] ?? null) : null;

            $matchedRegs = $matchedUsers->pluck('username')->map(fn($u) => strtolower(trim($u)))->toArray();
            $unmatched = array_values(array_filter($extractedRegs, fn($r) => !in_array(strtolower(trim($r)), $matchedRegs)));

            $students = $matchedUsers->map(function ($stu) {
                $p = $stu->profile;
                $name = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
                return [
                    'id' => $stu->id,
                    'username' => $stu->username,
                    'name' => $name ?: $stu->username,
                    'email' => $p->email ?? '',
                    'academic_year' => $p->academic_year ?? 'N/A',
                    'semester' => $p->semester ?? 'N/A',
                    'program' => $p->program->name ?? ($p->programs_id ?? 'N/A'),
                    'section' => $p->section ?? 'N/A',
                ];
            });

            $unmatchedCount = count($unmatched);
            $matchedCount = $students->count();

            $msg = "Successfully matched {$matchedCount} student(s) from Excel file.";
            if ($unmatchedCount > 0) {
                $preview = implode(', ', array_slice($unmatched, 0, 5));
                if ($unmatchedCount > 5) {
                    $preview .= " ... (+" . ($unmatchedCount - 5) . " more)";
                }
                $msg .= " ({$unmatchedCount} register number(s) not found in database: {$preview})";
            }

            return response()->json([
                'success' => true,
                'count' => $matchedCount,
                'students' => $students,
                'unmatched' => $unmatched,
                'message' => $msg,
            ]);
        } catch (\Throwable $e) {
            if ($tempPath && file_exists($tempPath)) @unlink($tempPath);
            return response()->json(['error' => 'Failed to parse spreadsheet: ' . $e->getMessage()], 422);
        }
    }

    public function matchStudents(Request $request)
    {
        $raw = $request->input('register_numbers', '');
        $regs = preg_split('/[\s,;]+/', trim($raw));
        $regs = array_values(array_filter(array_map('trim', $regs)));

        if (empty($regs)) {
            return response()->json([
                'success' => false,
                'message' => 'No register numbers provided.',
                'students' => [],
                'unmatched' => [],
                'count' => 0
            ], 422);
        }

        $matchedUsers = User::role('stu')
            ->with(['profile.program'])
            ->whereIn('username', $regs)
            ->get();

        $matchedUsernames = $matchedUsers->pluck('username')->map(fn($u) => strtolower(trim($u)))->toArray();
        $unmatched = array_values(array_filter($regs, fn($r) => !in_array(strtolower(trim($r)), $matchedUsernames)));

        $students = $matchedUsers->map(function ($stu) {
            $p = $stu->profile;
            $name = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
            return [
                'id' => $stu->id,
                'username' => $stu->username,
                'name' => $name ?: $stu->username,
                'email' => $p->email ?? '',
                'academic_year' => $p->academic_year ?? 'N/A',
                'semester' => $p->semester ?? 'N/A',
                'program' => $p->program->name ?? ($p->programs_id ?? 'N/A'),
                'section' => $p->section ?? 'N/A',
            ];
        });

        return response()->json([
            'success' => true,
            'count' => $students->count(),
            'students' => $students,
            'unmatched' => $unmatched,
            'message' => "Successfully matched {$students->count()} student(s)." . (!empty($unmatched) ? " (" . count($unmatched) . " not found in student database: " . implode(', ', $unmatched) . ")" : ""),
        ]);
    }

    protected function resolvePrivateStudentIds(Request $request): array
    {
        $studentIds = (array) $request->input('student_ids', []);

        if ($request->hasFile('student_excel')) {
            $file = $request->file('student_excel');
            if ($file->isValid()) {
                $excelRegs = $this->extractRegisterNumbersFromSpreadsheet($file->getRealPath());
                if (!empty($excelRegs)) {
                    $matched = User::role('stu')->whereIn('username', $excelRegs)->pluck('id')->toArray();
                    $studentIds = array_merge($studentIds, $matched);
                }
            }
        } elseif ($request->filled('student_file_base64')) {
            $base64 = $request->input('student_file_base64');
            if (preg_match('/^data:.*?;base64,/', $base64, $match)) {
                $base64 = substr($base64, strlen($match[0]));
            }
            $content = base64_decode($base64);
            $ext = strtolower(pathinfo($request->input('student_file_name', 'students.xlsx'), PATHINFO_EXTENSION)) ?: 'xlsx';
            $tempDir = storage_path('app/temp');
            if (!file_exists($tempDir)) mkdir($tempDir, 0777, true);
            $tempPath = $tempDir . '/' . uniqid('stus_', true) . '.' . $ext;
            file_put_contents($tempPath, $content);
            $excelRegs = $this->extractRegisterNumbersFromSpreadsheet($tempPath);
            if (file_exists($tempPath)) @unlink($tempPath);
            if (!empty($excelRegs)) {
                $matched = User::role('stu')->whereIn('username', $excelRegs)->pluck('id')->toArray();
                $studentIds = array_merge($studentIds, $matched);
            }
        }

        if ($request->filled('student_register_numbers')) {
            $raw = $request->input('student_register_numbers');
            $regs = preg_split('/[\s,;]+/', trim($raw));
            $regs = array_filter(array_map('trim', $regs));
            if (!empty($regs)) {
                $matched = User::role('stu')->whereIn('username', $regs)->pluck('id')->toArray();
                $studentIds = array_merge($studentIds, $matched);
            }
        }

        $allIds = array_values(array_unique(array_filter(array_map('intval', $studentIds))));

        return $allIds;
    }

    protected function extractRegisterNumbersFromSpreadsheet(string $filePath): array
    {
        $extracted = [];
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        $headerAliases = [
            'registernumber', 'register_number', 'registerno', 'register_no',
            'registrationnumber', 'registration_number', 'registrationno', 'registration_no',
            'rollnumber', 'roll_number', 'rollno', 'roll_no',
            'regno', 'reg_no', 'htno', 'ht_no', 'hallticketno', 'hallticket_number',
            'username', 'student_id', 'studentid', 'student_username', 'studentusername',
            'studentregno', 'student_reg_no', 'studentregnumber', 'student_register_number',
            'user_id', 'userid'
        ];

        $cleanCell = function ($val) {
            $val = trim((string)$val);
            $val = trim($val, "'\" \t\n\r\0\x0B");
            if (preg_match('/^[0-9]+(\.[0-9]+)?[eE]\+[0-9]+$/', $val)) {
                $val = sprintf('%.0f', (float)$val);
            } elseif (preg_match('/^([0-9]+)\.0+$/', $val, $m)) {
                $val = $m[1];
            }
            return $val;
        };

        $rows = [];

        // 1. Fast, high-compatibility CSV parsing if CSV or text
        if (in_array($ext, ['csv', 'txt'])) {
            $handle = @fopen($filePath, 'r');
            if ($handle) {
                $firstLine = fgets($handle);
                if ($firstLine !== false) {
                    $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
                    $delimiters = [',', ';', "\t", '|'];
                    $bestDelim = ',';
                    $maxCount = 0;
                    foreach ($delimiters as $d) {
                        $c = substr_count($firstLine, $d);
                        if ($c > $maxCount) {
                            $maxCount = $c;
                            $bestDelim = $d;
                        }
                    }
                    rewind($handle);
                    while (($data = fgetcsv($handle, 0, $bestDelim)) !== false) {
                        if (!empty($data) && array_filter($data, fn($v) => trim((string)$v) !== '')) {
                            if (empty($rows)) {
                                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$data[0]);
                            }
                            $rows[] = $data;
                        }
                    }
                }
                fclose($handle);
            }
        }

        // 2. PhpSpreadsheet parser (for xlsx, xls, or if CSV parser returned empty)
        if (empty($rows)) {
            try {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($filePath);
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray(null, true, true, false);
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error parsing spreadsheet for students with PhpSpreadsheet: ' . $e->getMessage());
            }
        }

        if (empty($rows)) {
            return [];
        }

        $targetColIndex = null;
        $headerRowIndex = null;

        // Search for header in first 5 rows
        $scanLimit = min(5, count($rows));
        for ($r = 0; $r < $scanLimit; $r++) {
            if (!is_array($rows[$r])) continue;
            foreach ($rows[$r] as $colIdx => $val) {
                $norm = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', (string)$val)));
                if (in_array($norm, $headerAliases, true)) {
                    $targetColIndex = $colIdx;
                    $headerRowIndex = $r;
                    break 2;
                }
            }
        }

        // If no header found, heuristic: choose column with most alphanumeric identifiers
        if ($targetColIndex === null) {
            $colScores = [];
            foreach ($rows as $rIdx => $row) {
                if (!is_array($row)) continue;
                foreach ($row as $cIdx => $cVal) {
                    $cleaned = $cleanCell($cVal);
                    if ($cleaned !== '' && preg_match('/^[a-zA-Z0-9_\-\/]{3,30}$/', $cleaned)) {
                        $colScores[$cIdx] = ($colScores[$cIdx] ?? 0) + 1;
                    }
                }
            }
            if (!empty($colScores)) {
                arsort($colScores);
                $targetColIndex = key($colScores);
            } else {
                $targetColIndex = 0;
            }

            // Check if row 0 looks like a header label
            $firstVal = strtolower(trim((string)($rows[0][$targetColIndex] ?? '')));
            if (preg_match('/(reg|roll|student|id|name|number|code)/i', $firstVal)) {
                $headerRowIndex = 0;
            } else {
                $headerRowIndex = null;
            }
        }

        $startRow = $headerRowIndex !== null ? $headerRowIndex + 1 : 0;

        for ($i = $startRow; $i < count($rows); $i++) {
            if (!is_array($rows[$i])) continue;
            $val = $cleanCell($rows[$i][$targetColIndex] ?? '');
            if ($val === '') {
                foreach ($rows[$i] as $cVal) {
                    $cleaned = $cleanCell($cVal);
                    if ($cleaned !== '') {
                        $val = $cleaned;
                        break;
                    }
                }
            }

            $norm = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $val)));
            if ($val !== '' && !in_array($norm, $headerAliases, true)) {
                $extracted[] = $val;
            }
        }

        return array_values(array_unique($extracted));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $isGlobalAdmin = in_array($user->role, ['sa', 'admin']);

        $request->validate([
            'course_id' => ['required', 'string', function ($attribute, $value, $fail) {
                $target = $this->resolveCourseSelection((string) $value);
                if (!$target['model']) {
                    $fail('Please select a valid assigned course.');
                }
            }],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'required|date',
            'status' => 'required|in:published,draft,closed',
            'type' => 'nullable|in:public,private',
            'one_credit_step_id' => 'nullable|integer',
            'questions' => 'nullable|array',
            'questions.*.type' => 'nullable|in:mcq,code',
            'questions.*.question_text' => 'required_with:questions|string',
            'questions.*.option_a' => 'nullable|string',
            'questions.*.option_b' => 'nullable|string',
            'questions.*.option_c' => 'nullable|string',
            'questions.*.option_d' => 'nullable|string',
            'questions.*.correct_option' => 'nullable|in:A,B,C,D',
            'questions.*.marks' => 'nullable|integer|min:1|max:100',
            'questions.*.explanation' => 'nullable|string',
        ]);

        $targetCourse = $this->resolveCourseSelection((string) $request->course_id);

        // Verify staff access to course (including 1st year faculty policy and one-credit course assignments)
        if (!$targetCourse['model'] || !$this->staffHasCourseAccess($user, $targetCourse['model'])) {
            return redirect()->back()->withInput()->with('error', 'You are not assigned to teach this course.');
        }

        $type = $request->input('type', 'public');
        if (!in_array($type, ['public', 'private'])) {
            $type = 'public';
        }

        $privateStudentIds = [];
        if ($type === 'private') {
            $privateStudentIds = $this->resolvePrivateStudentIds($request);
            if (empty($privateStudentIds)) {
                return redirect()->back()->withInput()->with('error', 'For a Private Assignment, please select cohort students, upload an Excel file of students, or enter register numbers.');
            }
        }

        $resolvedStepId = $this->resolveValidOneCreditStepId(
            $targetCourse['one_credit_course_id'],
            $request->input('one_credit_step_id')
        );

        $assignment = Assignment::create([
            'course_id' => $targetCourse['course_id'],
            'one_credit_course_id' => $targetCourse['one_credit_course_id'],
            'one_credit_step_id' => $resolvedStepId,
            'staff_id' => $user->id,
            'title' => $request->title,
            'description' => $request->description ?: 'Multiple Choice Questions (MCQ) Assignment.',
            'max_marks' => 0,
            'due_date' => $request->due_date,
            'status' => $request->status,
            'type' => $type,
        ]);

        if (!empty($targetCourse['one_credit_course_id'])) {
            CacheService::invalidateOneCreditCourseMaterials($targetCourse['one_credit_course_id']);
        }

        if ($type === 'private' && !empty($privateStudentIds)) {
            $assignment->assignedStudents()->sync($privateStudentIds);
            $targetCourse['model']->enrollments()->syncWithoutDetaching($privateStudentIds);
        }

        if ($request->has('questions') && is_array($request->questions)) {
            $order = 1;
            foreach ($request->questions as $qData) {
                if (!empty($qData['question_text'])) {
                    $qType = $qData['type'] ?? 'mcq';
                    if ($qType === 'code') {
                        $allowedLangs = $qData['allowed_languages'] ?? ['c', 'java', 'python'];
                        if (is_array($allowedLangs)) {
                            $allowedLangs = implode(',', $allowedLangs);
                        }
                        $starterCodes = [
                            'c' => $qData['starter_code_c'] ?? \App\Services\CodeExecutionService::getDefaultStarterCode('c'),
                            'java' => $qData['starter_code_java'] ?? \App\Services\CodeExecutionService::getDefaultStarterCode('java'),
                            'python' => $qData['starter_code_python'] ?? \App\Services\CodeExecutionService::getDefaultStarterCode('python'),
                        ];
                        AssignmentQuestion::create([
                            'assignment_id' => $assignment->id,
                            'question_text' => $qData['question_text'],
                            'type' => 'code',
                            'allowed_languages' => $allowedLangs,
                            'starter_code' => $starterCodes,
                            'test_cases' => $qData['test_cases'] ?? [],
                            'marks' => $qData['marks'] ?? 10,
                            'order' => $order++,
                        ]);
                    } else {
                        AssignmentQuestion::create([
                            'assignment_id' => $assignment->id,
                            'question_text' => $qData['question_text'],
                            'type' => 'mcq',
                            'option_a' => $qData['option_a'] ?? '',
                            'option_b' => $qData['option_b'] ?? '',
                            'option_c' => $qData['option_c'] ?? '',
                            'option_d' => $qData['option_d'] ?? '',
                            'correct_option' => $qData['correct_option'] ?? 'A',
                            'marks' => $qData['marks'] ?? 1,
                            'explanation' => $qData['explanation'] ?? null,
                            'order' => $order++,
                        ]);
                    }
                }
            }
        }

        $assignment->recalculateMaxMarks();

        return redirect()->route('staff.assignments.show', $assignment->id)->with('success', 'MCQ Assignment created successfully.');
    }

    public function bulkUpload(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        $user = Auth::user();
        $isGlobalAdmin = in_array($user->role, ['sa', 'admin']);

        // Check if top-level assignment details were provided in the form
        $formCourseId = $request->input('course_id');
        $formTitle = $request->input('title') ?: $request->input('assignment_title');
        $formDueDate = $request->input('due_date');
        $formDescription = $request->input('description');
        $formStatus = $request->input('status') ?: 'published';
        $type = $request->input('type', 'public');
        if (!in_array($type, ['public', 'private'])) {
            $type = 'public';
        }

        $privateStudentIds = [];
        if ($type === 'private') {
            $privateStudentIds = $this->resolvePrivateStudentIds($request);
            if (empty($privateStudentIds)) {
                return redirect()->back()->withInput()->with('error', 'For a Private Assignment, please select cohort students, upload an Excel file of students, or enter register numbers.');
            }
        }

        $targetAssignmentId = null;

        if ($formCourseId && $formTitle) {
            $targetCourse = $this->resolveCourseSelection((string) $formCourseId);

            // Verify access (including 1st year faculty policy and one-credit course assignments)
            if (!$targetCourse['model'] || !$this->staffHasCourseAccess($user, $targetCourse['model'])) {
                return redirect()->back()->withInput()->with('error', 'You are not assigned to teach this course.');
            }

            $parsedDueDate = $formDueDate ? \Carbon\Carbon::parse($formDueDate) : now()->addDays(7);
            $resolvedStepId = $this->resolveValidOneCreditStepId(
                $targetCourse['one_credit_course_id'],
                $request->input('one_credit_step_id')
            );

            // Create or get the target assignment
            $targetAssignment = Assignment::firstOrCreate(
                [
                    'course_id' => $targetCourse['course_id'],
                    'one_credit_course_id' => $targetCourse['one_credit_course_id'],
                    'title' => $formTitle,
                    'staff_id' => $user->id,
                ],
                [
                    'one_credit_step_id' => $resolvedStepId,
                    'description' => $formDescription ?: 'Multiple Choice Questions (MCQ) Assignment.',
                    'max_marks' => 0,
                    'due_date' => $parsedDueDate,
                    'status' => $formStatus,
                    'type' => $type,
                ]
            );

            if ($resolvedStepId !== null && (int) $targetAssignment->one_credit_step_id !== $resolvedStepId) {
                $targetAssignment->update(['one_credit_step_id' => $resolvedStepId]);
            }

            if (!empty($targetCourse['one_credit_course_id'])) {
                CacheService::invalidateOneCreditCourseMaterials($targetCourse['one_credit_course_id']);
            }

            if ($type === 'private' && !empty($privateStudentIds)) {
                $targetAssignment->update(['type' => 'private']);
                $targetAssignment->assignedStudents()->sync($privateStudentIds);
                $targetCourse['model']->enrollments()->syncWithoutDetaching($privateStudentIds);
            }

            $targetAssignmentId = $targetAssignment->id;
        }

        $tempPath = null;

        // Check if file is provided via Base64 data from browser
        if ($request->filled('file_base64')) {
            $base64Data = $request->input('file_base64');
            if (preg_match('/^data:.*?;base64,/', $base64Data, $match)) {
                $base64Data = substr($base64Data, strlen($match[0]));
            }
            $fileContent = base64_decode($base64Data);
            if ($fileContent === false || empty($fileContent)) {
                return redirect()->back()->withInput()->with('error', 'Failed to read uploaded file data. Please try again.');
            }

            $fileName = $request->input('file_name', 'import.xlsx');
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) ?: 'xlsx';
            if (!in_array($ext, ['xlsx', 'xls', 'csv', 'txt'])) {
                return redirect()->back()->withInput()->with('error', 'Invalid file type (.'.$ext.'). Please upload an Excel (.xlsx, .xls) or CSV (.csv) file.');
            }

            $tempDir = storage_path('app/temp');
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0777, true);
            }
            $tempPath = $tempDir . '/' . uniqid('import_', true) . '.' . $ext;
            file_put_contents($tempPath, $fileContent);
        } else {
            // Standard $_FILES upload
            $file = $request->file('excel_file') ?: $request->file('file');
            if (!$file) {
                return redirect()->back()->withInput()->with('error', 'Please select an Excel or CSV file to upload.');
            }
            if (!$file->isValid()) {
                $errorCode = $file->getError();
                $errorMessage = match ($errorCode) {
                    UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the upload_max_filesize directive in PHP configuration.',
                    UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form.',
                    UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded. Please try uploading again.',
                    UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
                    UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk. Check server permissions.',
                    default => 'File upload failed with error code: ' . $errorCode,
                };
                return redirect()->back()->withInput()->with('error', $errorMessage);
            }

            $extension = strtolower($file->getClientOriginalExtension());
            if (!in_array($extension, ['xlsx', 'xls', 'csv', 'txt'])) {
                return redirect()->back()->withInput()->with('error', 'Invalid file type (.'.$extension.'). Please upload an Excel (.xlsx, .xls) or CSV (.csv) file.');
            }

            $tempDir = storage_path('app/temp');
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0777, true);
            }
            $tempPath = $tempDir . '/' . uniqid('import_', true) . '.' . $extension;
            if (is_uploaded_file($file->getPathname())) {
                move_uploaded_file($file->getPathname(), $tempPath);
            } else {
                copy($file->getPathname(), $tempPath);
            }
        }

        try {
            $import = new AssignmentsImport(Auth::id(), $targetAssignmentId);
            Excel::import($import, $tempPath);

            // Clean up temporary file
            if ($tempPath && file_exists($tempPath)) {
                @unlink($tempPath);
            }

            if ($import->importedCount > 0) {
                $assignmentName = $formTitle ? "into assignment '{$formTitle}'" : "across {$import->createdAssignmentsCount} assignment(s)";
                $message = "Successfully imported {$import->importedCount} MCQ question(s) {$assignmentName}.";
                if (!empty($import->errors)) {
                    $message .= " (" . count($import->errors) . " warning(s)).";
                }
                if ($targetAssignmentId) {
                    return redirect()->route('staff.assignments.show', $targetAssignmentId)
                        ->with('success', $message)
                        ->with('import_errors', $import->errors);
                }
                return redirect()->route('staff.assignments.index')
                    ->with('success', $message)
                    ->with('import_errors', $import->errors);
            } else {
                $errorMessage = 'No MCQ questions could be imported. Please make sure the Excel file has valid columns (question, option_a, option_b, option_c, option_d, correct_option).';
                return redirect()->back()->withInput()
                    ->with('error', $errorMessage)
                    ->with('import_errors', $import->errors);
            }
        } catch (\Exception $e) {
            if ($tempPath && file_exists($tempPath)) {
                @unlink($tempPath);
            }
            return redirect()->back()->withInput()->with('error', 'Error reading Excel file: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new AssignmentTemplateExport(Auth::user()), 'LMS_MCQ_Assignments_Template.xlsx');
    }

    public function show(Assignment $assignment)
    {
        $this->authorizeStaffAccess($assignment);

        $assignment->load([
            'course.department',
            'course.enrollments.profile.program',
            'oneCreditCourse.department',
            'oneCreditCourse.enrollments.profile.program',
            'questions',
            'submissions.student.profile',
            'submissions.answers.question',
            'assignedStudents.profile.program',
        ]);

        if ($assignment->isPrivate()) {
            $enrolledStudents = $assignment->assignedStudents;
        } else {
            $enrolledStudents = $assignment->effective_course?->enrollments ?? collect();
        }
        $submissionsByStudent = $assignment->submissions->keyBy('student_id');
        $totalEnrolled = $enrolledStudents->count();
        $totalSubmitted = $assignment->submissions->count();
        $totalPending = max(0, $totalEnrolled - $totalSubmitted);
        $submissionRate = $totalEnrolled > 0 ? round(($totalSubmitted / $totalEnrolled) * 100) : 0;
        $averageScore = $totalSubmitted > 0 ? round($assignment->submissions->avg('marks_awarded'), 1) : 0;

        return view('staff.assignments.show', compact(
            'assignment',
            'enrolledStudents',
            'submissionsByStudent',
            'totalEnrolled',
            'totalSubmitted',
            'totalPending',
            'submissionRate',
            'averageScore'
        ));
    }

    public function exportResponses(Assignment $assignment)
    {
        $this->authorizeStaffAccess($assignment);

        $assignment->load([
            'course.department',
            'course.enrollments.profile',
            'oneCreditCourse.department',
            'oneCreditCourse.enrollments.profile',
            'questions',
            'submissions.student.profile',
            'submissions.answers.question',
        ]);

        $courseCode = $assignment->effective_course?->code ?? 'Course';
        $filename = 'Assignment_Responses_' . Str::slug($courseCode . '_' . $assignment->title) . '_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new AssignmentResponsesExport($assignment), $filename);
    }

    public function storeQuestion(Request $request, Assignment $assignment)
    {
        $this->authorizeStaffAccess($assignment);

        $type = $request->input('type', 'mcq');

        if ($type === 'code') {
            $request->validate([
                'question_text' => 'required|string',
                'marks' => 'required|integer|min:1|max:100',
                'allowed_languages' => 'nullable|array',
                'starter_code_c' => 'nullable|string',
                'starter_code_java' => 'nullable|string',
                'starter_code_python' => 'nullable|string',
                'test_cases' => 'nullable|array',
            ]);

            $imagePath = $this->processAndStoreQuestionImage($request->file('image'));

            $allowedLangs = $request->input('allowed_languages', ['c', 'java', 'python']);
            if (is_array($allowedLangs)) {
                $allowedLangs = implode(',', $allowedLangs);
            }

            $starterCodes = [
                'c' => $request->input('starter_code_c') ?: \App\Services\CodeExecutionService::getDefaultStarterCode('c'),
                'java' => $request->input('starter_code_java') ?: \App\Services\CodeExecutionService::getDefaultStarterCode('java'),
                'python' => $request->input('starter_code_python') ?: \App\Services\CodeExecutionService::getDefaultStarterCode('python'),
            ];

            $rawTestCases = $request->input('test_cases', []);
            $cleanTestCases = [];
            if (is_array($rawTestCases)) {
                foreach ($rawTestCases as $tc) {
                    if (isset($tc['input']) || isset($tc['expected_output'])) {
                        $cleanTestCases[] = [
                            'input' => (string)($tc['input'] ?? ''),
                            'expected_output' => (string)($tc['expected_output'] ?? ''),
                            'is_hidden' => !empty($tc['is_hidden']),
                        ];
                    }
                }
            }

            $order = $assignment->questions()->count() + 1;

            AssignmentQuestion::create([
                'assignment_id' => $assignment->id,
                'question_text' => $request->question_text,
                'image' => $imagePath,
                'type' => 'code',
                'allowed_languages' => $allowedLangs,
                'starter_code' => $starterCodes,
                'test_cases' => $cleanTestCases,
                'marks' => $request->marks,
                'order' => $order,
            ]);

            $assignment->recalculateMaxMarks();

            return redirect()->route('staff.assignments.show', $assignment->id)->with('success', 'Coding question added successfully.');
        }

        $request->validate([
            'question_text' => 'required|string',
            'option_a' => 'required|string',
            'option_b' => 'required|string',
            'option_c' => 'required|string',
            'option_d' => 'required|string',
            'correct_option' => 'required|in:A,B,C,D',
            'marks' => 'required|integer|min:1|max:100',
            'explanation' => 'nullable|string',
        ]);

        $imagePath = $this->processAndStoreQuestionImage($request->file('image'));

        $order = $assignment->questions()->count() + 1;

        AssignmentQuestion::create([
            'assignment_id' => $assignment->id,
            'question_text' => $request->question_text,
            'image' => $imagePath,
            'type' => 'mcq',
            'option_a' => $request->option_a,
            'option_b' => $request->option_b,
            'option_c' => $request->option_c,
            'option_d' => $request->option_d,
            'correct_option' => $request->correct_option,
            'marks' => $request->marks,
            'explanation' => $request->explanation,
            'order' => $order,
        ]);

        $assignment->recalculateMaxMarks();

        return redirect()->route('staff.assignments.show', $assignment->id)->with('success', 'MCQ question added successfully.');
    }

    public function uploadQuestionImage(Request $request, AssignmentQuestion $question)
    {
        $this->authorizeStaffAccess($question->assignment);

        if (!$request->hasFile('image')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image' => ['Please select a picture file to upload.'],
            ]);
        }

        $storedPath = $this->processAndStoreQuestionImage($request->file('image'));

        if ($question->image && Storage::disk('public')->exists($question->image)) {
            Storage::disk('public')->delete($question->image);
        }

        $question->update(['image' => $storedPath]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Picture attached to question successfully.',
                'image_url' => $question->image_url,
            ]);
        }

        return redirect()->back()->with('success', 'Picture attached to question successfully.');
    }

    /**
     * Process and validate an uploaded question image file.
     * Supports standard image files, JFIF, SVG, WEBP, base64 data URIs, and tiny diagrams.
     */
    protected function processAndStoreQuestionImage($file)
    {
        if (!$file) {
            return null;
        }

        if ($file->getSize() > 10 * 1024 * 1024) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image' => ['The picture size must not exceed 10MB.'],
            ]);
        }

        $path = $file->getRealPath();
        if (!$path || !file_exists($path)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image' => ['The uploaded picture file could not be read.'],
            ]);
        }

        $content = file_get_contents($path);
        $trimmed = trim($content);
        $clientExt = strtolower($file->getClientOriginalExtension());
        $mime = strtolower((string)$file->getMimeType());
        $clientMime = strtolower((string)$file->getClientMimeType());

        $processedBinary = null;
        $finalExt = 'jpg';

        // 1. Check if it is a base64 data URI (e.g. "data:image/jpeg;base64,...")
        if (preg_match('/^data:image\/([a-zA-Z0-9\+\-\.]+);base64,(.+)$/s', $trimmed, $m)) {
            $bin = base64_decode($m[2]);
            if ($bin !== false && strlen($bin) > 0) {
                $processedBinary = $bin;
                $finalExt = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
            }
        }
        // 2. Check if it is a raw base64 string
        elseif (strlen($trimmed) > 50 && preg_match('/^[a-zA-Z0-9+\/=\r\n]+$/', $trimmed)) {
            $bin = base64_decode($trimmed, true);
            if ($bin !== false) {
                $info = @getimagesizefromstring($bin);
                if ($info !== false) {
                    $processedBinary = $bin;
                    $finalExt = image_type_to_extension($info[2], false) ?: 'jpg';
                }
            }
        }
        // 3. SVG vector graphic
        elseif ($clientExt === 'svg' || str_starts_with($mime, 'image/svg') || str_contains($content, '<svg')) {
            if (str_contains($content, '<svg')) {
                $processedBinary = $content;
                $finalExt = 'svg';
            }
        }

        // 4. Standard image MIME or getimagesize or allowed image extension
        if ($processedBinary === null) {
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'jfif', 'ico', 'avif'];
            $isImageMime = str_starts_with($mime, 'image/') || str_starts_with($clientMime, 'image/');
            $hasImageExt = in_array($clientExt, $allowedExts);
            $imageSize = @getimagesize($path);

            if ($isImageMime || $imageSize !== false || $hasImageExt) {
                $processedBinary = $content;
                $finalExt = $clientExt ?: ($imageSize ? image_type_to_extension($imageSize[2], false) : 'jpg');
                if ($finalExt === 'jpeg' || $finalExt === 'jfif') {
                    $finalExt = 'jpg';
                }
            }
        }

        if ($processedBinary === null) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image' => ['The selected file is not a supported picture format. Please upload a JPG, PNG, WEBP, or SVG image.'],
            ]);
        }

        $filename = Str::random(40) . '.' . $finalExt;
        $storedPath = 'assignment_questions/' . $filename;
        Storage::disk('public')->put($storedPath, $processedBinary);

        return $storedPath;
    }

    public function deleteQuestionImage(Request $request, AssignmentQuestion $question)
    {
        $this->authorizeStaffAccess($question->assignment);

        if ($question->image && Storage::disk('public')->exists($question->image)) {
            Storage::disk('public')->delete($question->image);
        }

        $question->update(['image' => null]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Question picture removed successfully.',
            ]);
        }

        return redirect()->back()->with('success', 'Question picture removed successfully.');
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
            $result = $codeExecutor->runTestCases($language, $code, $testCases);
        } else {
            $result = $codeExecutor->execute($language, $code, $stdin);
        }

        return response()->json($result);
    }

    public function destroyQuestion(AssignmentQuestion $question)
    {
        $assignment = $question->assignment;
        $this->authorizeStaffAccess($assignment);

        if ($question->image && Storage::disk('public')->exists($question->image)) {
            Storage::disk('public')->delete($question->image);
        }

        $qText = \Illuminate\Support\Str::limit(strip_tags($question->question_text ?? $question->question ?? ''), 60);
        $assignmentTitle = $assignment->title;
        $courseCode = $assignment->effective_course?->code ?? 'General';
        $deptId = $assignment->effective_course?->department_id ?? null;

        $question->delete();
        $assignment->recalculateMaxMarks();

        \App\Services\ActivityLogger::log(
            'cascade_question_deleted',
            'Assignment Question Deleted',
            'Assignments',
            "Deleted question \"{$qText}\" from assignment \"{$assignmentTitle}\" ({$courseCode}).",
            'warning',
            [
                'department_id' => $deptId,
                'entity_type'   => 'AssignmentQuestion',
                'entity_id'     => $question->id,
                'entity_name'   => $qText,
                'payload'       => [
                    'assignment_id'    => $assignment->id,
                    'assignment_title' => $assignmentTitle,
                    'course_code'      => $courseCode
                ]
            ]
        );

        return redirect()->back()->with('success', 'Question deleted.');
    }

    public function edit(Assignment $assignment)
    {
        $this->authorizeStaffAccess($assignment);

        $user = Auth::user();
        $isGlobalAdmin = in_array($user->role, ['sa', 'admin']);

        $assignedCourses = $this->getStaffEligibleCourses($user);
        if ($assignment->oneCreditCourse) {
            if (!$assignedCourses->contains('select_value', 'occ-' . $assignment->one_credit_course_id)) {
                $occ = $assignment->oneCreditCourse->load('steps');
                $occ->select_value = 'occ-' . $occ->id;
                $occ->is_one_credit = true;
                $occ->regulation = null;
                $assignedCourses->push($occ);
            }
        } elseif ($assignment->course && !$assignedCourses->contains('select_value', (string) $assignment->course_id)) {
            $regular = $assignment->course;
            $regular->select_value = (string) $regular->id;
            $regular->is_one_credit = false;
            $assignedCourses->push($regular);
        }
        $selectedCourseValue = $assignment->one_credit_course_id
            ? 'occ-' . $assignment->one_credit_course_id
            : (string) $assignment->course_id;
        $programs = $this->getStaffEligiblePrograms($user, $assignedCourses);
        $occStepsByCourse = $this->buildOccStepsMap($assignedCourses);
        $assignedStudents = $assignment->assignedStudents()->with('profile.program')->get();
        $assignedStudentIds = $assignedStudents->pluck('id')->toArray();

        return view('staff.assignments.edit', compact('assignment', 'assignedCourses', 'selectedCourseValue', 'programs', 'assignedStudents', 'assignedStudentIds', 'occStepsByCourse'));
    }

    public function update(Request $request, Assignment $assignment)
    {
        $this->authorizeStaffAccess($assignment);

        $user = Auth::user();
        $request->validate([
            'course_id' => ['required', 'string', function ($attribute, $value, $fail) {
                $target = $this->resolveCourseSelection((string) $value);
                if (!$target['model']) {
                    $fail('Please select a valid assigned course.');
                }
            }],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'required|date',
            'status' => 'required|in:published,draft,closed',
            'type' => 'nullable|in:public,private',
            'one_credit_step_id' => 'nullable|integer',
        ]);

        $targetCourse = $this->resolveCourseSelection((string) $request->course_id);
        if (!$targetCourse['model'] || !$this->staffHasCourseAccess($user, $targetCourse['model'])) {
            return redirect()->back()->withInput()->with('error', 'You are not assigned to teach this course.');
        }

        $type = $request->input('type', 'public');
        if (!in_array($type, ['public', 'private'])) {
            $type = 'public';
        }

        $privateStudentIds = [];
        if ($type === 'private') {
            $privateStudentIds = $this->resolvePrivateStudentIds($request);
            if (empty($privateStudentIds) && $assignment->assignedStudents()->count() === 0) {
                return redirect()->back()->withInput()->with('error', 'For a Private Assignment, please select cohort students, upload an Excel file of students, or enter register numbers.');
            }
        }

        $prevOccId = $assignment->one_credit_course_id;
        $resolvedStepId = $targetCourse['one_credit_course_id']
            ? ($request->has('one_credit_step_id')
                ? $this->resolveValidOneCreditStepId($targetCourse['one_credit_course_id'], $request->input('one_credit_step_id'))
                : $assignment->one_credit_step_id)
            : null;

        $assignment->update([
            'course_id' => $targetCourse['course_id'],
            'one_credit_course_id' => $targetCourse['one_credit_course_id'],
            'one_credit_step_id' => $resolvedStepId,
            'title' => $request->title,
            'description' => $request->description,
            'due_date' => $request->due_date,
            'status' => $request->status,
            'type' => $type,
        ]);

        if ($prevOccId) {
            CacheService::invalidateOneCreditCourseMaterials($prevOccId);
        }
        if (!empty($targetCourse['one_credit_course_id']) && (int) $targetCourse['one_credit_course_id'] !== (int) $prevOccId) {
            CacheService::invalidateOneCreditCourseMaterials($targetCourse['one_credit_course_id']);
        }

        if ($type === 'private') {
            if (!empty($privateStudentIds)) {
                $assignment->assignedStudents()->sync($privateStudentIds);
                $targetCourse['model']->enrollments()->syncWithoutDetaching($privateStudentIds);
            }
        } else {
            $assignment->assignedStudents()->detach();
        }

        $assignment->recalculateMaxMarks();

        return redirect()->route('staff.assignments.show', $assignment->id)->with('success', 'MCQ Assignment details updated successfully.');
    }

    public function destroy(Assignment $assignment)
    {
        $this->authorizeStaffAccess($assignment);

        $assignmentTitle = $assignment->title;
        $courseCode = $assignment->effective_course?->code ?? 'General';
        $deptId = $assignment->effective_course?->department_id ?? null;
        $assignmentId = $assignment->id;
        $submissionsCount = $assignment->submissions->count();
        $questionsCount = $assignment->questions->count();
        $answersCount = 0;
        foreach ($assignment->submissions as $sub) {
            $answersCount += $sub->answers->count();
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($assignment) {
            // 1. Delete assignment attachment
            if ($assignment->attachment_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($assignment->attachment_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($assignment->attachment_path);
            }

            // 2. Delete student submissions and their files/answers
            foreach ($assignment->submissions as $sub) {
                if ($sub->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($sub->file_path)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($sub->file_path);
                }
                \App\Models\AssignmentAnswer::where('submission_id', $sub->id)->delete();
                $sub->delete();
            }

            // 3. Delete MCQ questions
            $assignment->questions()->delete();

            // 4. Delete assignment
            $assignment->delete();
        });

        \App\Services\ActivityLogger::log(
            'cascade_assignment_deleted',
            'Assignment & Submissions Deleted',
            'Assignments',
            "Permanently deleted assignment \"{$assignmentTitle}\" ({$courseCode}). Cascaded removals: {$submissionsCount} student submission(s), {$answersCount} answer response(s), and {$questionsCount} question(s).",
            'danger',
            [
                'department_id' => $deptId,
                'entity_type'   => 'Assignment',
                'entity_id'     => $assignmentId,
                'entity_name'   => $assignmentTitle,
                'payload'       => [
                    'assignment_title'    => $assignmentTitle,
                    'course_code'         => $courseCode,
                    'submissions_deleted' => $submissionsCount,
                    'answers_deleted'     => $answersCount,
                    'questions_deleted'   => $questionsCount,
                ]
            ]
        );

        return redirect()->route('staff.assignments.index')->with('success', 'Assignment and all associated questions/submissions deleted successfully.');
    }

    protected function authorizeStaffAccess(Assignment $assignment)
    {
        $user = Auth::user();
        if (in_array($user->role, ['sa', 'admin'])) {
            return true;
        }

        if ($assignment->staff_id === $user->id) {
            return true;
        }

        $courseRef = $assignment->one_credit_course_id
            ? ('occ-' . $assignment->one_credit_course_id)
            : $assignment->course_id;
        if (!$this->staffHasCourseAccess($user, $courseRef)) {
            abort(403, 'Unauthorized action. You are not assigned to this course.');
        }

        return true;
    }

    protected function resolveCourseSelection(?string $rawValue): array
    {
        $rawValue = trim((string) $rawValue);
        if (str_starts_with($rawValue, 'occ-')) {
            $occId = (int) substr($rawValue, 4);
            $occ = $occId > 0 ? OneCreditCourse::with(['department'])->find($occId) : null;
            return [
                'is_one_credit' => true,
                'course_id' => null,
                'one_credit_course_id' => $occ?->id,
                'select_value' => $occ ? ('occ-' . $occ->id) : $rawValue,
                'model' => $occ,
            ];
        }

        $courseId = is_numeric($rawValue) ? (int) $rawValue : null;
        $course = $courseId ? Course::with(['regulation', 'department'])->find($courseId) : null;
        return [
            'is_one_credit' => false,
            'course_id' => $course?->id,
            'one_credit_course_id' => null,
            'select_value' => $course ? (string) $course->id : $rawValue,
            'model' => $course,
        ];
    }

    protected function staffHasCourseAccess(User $user, $course): bool
    {
        if (in_array($user->role, ['sa', 'admin'])) {
            return true;
        }

        if (is_string($course) && str_starts_with($course, 'occ-')) {
            $course = OneCreditCourse::find((int) substr($course, 4));
        } elseif (is_numeric($course)) {
            $course = Course::find($course);
        }

        if (!$course) {
            return false;
        }

        if ($course instanceof OneCreditCourse) {
            return OneCreditCourse::where('id', $course->id)
                ->where('status', 'active')
                ->whereHas('faculty', fn($q) => $q->where('users.id', $user->id))
                ->exists();
        }

        // Direct assignment check
        $hasDirect = Course::where('id', $course->id)
            ->whereHas('staff', fn($q) => $q->where('users.id', $user->id))
            ->exists();

        if ($hasDirect) {
            return true;
        }

        // 1st Year Access: If faculty is assigned to any Year 1 course, they can access all Year 1 courses in their department
        $deptCode = $user->profile?->departments_id;
        if ((int)$course->year === 1 && $deptCode && $course->department_id === $deptCode) {
            $assignedToYear1 = Course::whereHas('staff', fn($q) => $q->where('users.id', $user->id))
                ->where('year', 1)
                ->exists();
            if ($assignedToYear1) {
                return true;
            }
        }

        return false;
    }

    protected function getStaffEligibleCourses(User $user)
    {
        $isSuperAdmin = $user->role === 'sa';
        $isAdmin = $user->role === 'admin';

        $query = Course::query();

        // Strictly only courses that have enrolled students
        $query->whereHas('enrollments');

        if (!$isSuperAdmin) {
            if ($isAdmin) {
                // If admin is assigned to courses, prioritize them; else courses in their department
                if ($user->courses()->exists()) {
                    $query->whereHas('staff', fn($q) => $q->where('users.id', $user->id));
                } elseif ($user->profile?->departments_id) {
                    $query->where('department_id', $user->profile->departments_id);
                }
            } else {
                // Faculty (sta): Courses directly assigned/allocated to this faculty
                // PLUS if faculty is assigned to any 1st Year course, grant access to all 1st Year subjects in their department
                $assignedToYear1 = Course::whereHas('staff', fn($q) => $q->where('users.id', $user->id))
                    ->where('year', 1)
                    ->exists();

                $deptCode = $user->profile?->departments_id;

                $query->where(function ($q) use ($user, $assignedToYear1, $deptCode) {
                    $q->whereHas('staff', fn($sq) => $sq->where('users.id', $user->id));
                    if ($assignedToYear1 && $deptCode) {
                        $q->orWhere(function ($yq) use ($deptCode) {
                            $yq->where('department_id', $deptCode)
                               ->where('year', 1);
                        });
                    }
                });
            }
        }

        $regularCourses = $query->with(['regulation', 'department'])->orderBy('code')->get()->map(function ($course) {
            $course->select_value = (string) $course->id;
            $course->is_one_credit = false;
            return $course;
        });

        $occQuery = OneCreditCourse::where('status', 'active')->with(['department', 'steps'])->orderBy('code');
        if (!$isSuperAdmin) {
            if ($isAdmin) {
                $deptCode = $user->profile?->departments_id;
                if ($deptCode) {
                    $occQuery->where(function ($q) use ($deptCode) {
                        $q->where('department_id', $deptCode)->orWhereNull('department_id');
                    });
                }
            } else {
                $occQuery->whereHas('faculty', fn($q) => $q->where('users.id', $user->id));
            }
        }

        $oneCreditCourses = $occQuery->get()->map(function ($occ) {
            $occ->select_value = 'occ-' . $occ->id;
            $occ->is_one_credit = true;
            $occ->regulation = null;
            return $occ;
        });

        return $regularCourses->concat($oneCreditCourses);
    }

    protected function getStaffEligiblePrograms(User $user, $assignedCourses = null)
    {
        $deptCode = $user->profile?->departments_id;

        // Prioritize faculty's specific department (e.g. IT)
        if ($deptCode) {
            $dept = Department::where('code', $deptCode)->first();
            if ($dept) {
                return Program::where('department_id', $dept->id)->orderBy('name')->get();
            }
        }

        if ($assignedCourses && $assignedCourses->isNotEmpty()) {
            $deptCodes = $assignedCourses->pluck('department_id')->filter()->unique();
            if ($deptCodes->isNotEmpty()) {
                $deptIds = Department::whereIn('code', $deptCodes)->pluck('id');
                if ($deptIds->isNotEmpty()) {
                    return Program::whereIn('department_id', $deptIds)->orderBy('name')->get();
                }
            }
        }

        $schoolCode = $user->profile?->schools_id;
        if ($schoolCode) {
            $deptIds = Department::where('school_id', $schoolCode)->pluck('id');
            if ($deptIds->isNotEmpty()) {
                return Program::whereIn('department_id', $deptIds)->orderBy('name')->get();
            }
        }

        return Program::orderBy('name')->get();
    }

    /**
     * Build a lookup map of One Credit Course steps keyed by `occ-{id}` for assignment forms.
     */
    protected function buildOccStepsMap($assignedCourses): array
    {
        $map = [];
        foreach ($assignedCourses as $course) {
            if (!empty($course->is_one_credit)) {
                $key = $course->select_value ?? ('occ-' . $course->id);
                $steps = $course->steps ? $course->steps->sortBy('step_order')->values() : collect();
                $map[$key] = $steps->map(function ($step, $idx) {
                    return [
                        'id' => (int) $step->id,
                        'step_number' => $idx + 1,
                        'title' => $step->title,
                    ];
                })->values()->all();
            }
        }
        return $map;
    }

    /**
     * Validate and resolve an optional One Credit Course step ID for assignment placement.
     */
    protected function resolveValidOneCreditStepId(?int $oneCreditCourseId, $rawStepId): ?int
    {
        if (empty($oneCreditCourseId) || empty($rawStepId)) {
            return null;
        }
        $stepId = (int) $rawStepId;
        $exists = OneCreditCourseStep::where('one_credit_course_id', $oneCreditCourseId)
            ->where('id', $stepId)
            ->exists();

        return $exists ? $stepId : null;
    }
}
