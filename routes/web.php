<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [LoginController::class, 'showLogin'])->name('login');
Route::get('/login', fn() => redirect()->route('login'));
Route::post('/authenticate', [LoginController::class, 'login'])->name('authenticate');
Route::get('/authenticate', fn() => redirect()->route('login'));
Route::post('/forgot-password', [LoginController::class, 'forgotPassword'])->name('password.forgot');
Route::get('/sms/test-vsat', [\App\Http\Controllers\SmsController::class, 'sendVsat'])->name('sms.test.vsat');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::get('/logout', [LoginController::class, 'logout'])->name('logout.get');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/session/heartbeat', [\App\Http\Controllers\ActivityLogController::class, 'heartbeat'])->name('session.heartbeat');
    Route::get('/users/check-email', [\App\Http\Controllers\StaffController::class, 'checkEmail'])->name('users.check_email');

    // Course Materials Hub & CRUD (Staff, Coordinator, Super Admin)
    Route::middleware('role:sta,admin,sa')->group(function () {
        Route::get('/staff/courses/{course}', [\App\Http\Controllers\CourseMaterialController::class, 'index'])->name('staff.courses.materials');
        Route::post('/staff/courses/{course}/materials', [\App\Http\Controllers\CourseMaterialController::class, 'store'])->name('staff.courses.materials.store');
        Route::post('/staff/courses/{course}/divisions', [\App\Http\Controllers\CourseMaterialController::class, 'storeDivision'])->name('staff.courses.divisions.store');
        Route::get('/staff/one-credit-courses/{course}', [\App\Http\Controllers\CourseMaterialController::class, 'oneCreditCourseHub'])->name('staff.one_credit_courses.materials');
        Route::post('/staff/one-credit-courses/{course}/materials', [\App\Http\Controllers\CourseMaterialController::class, 'storeOneCreditMaterial'])->name('staff.one_credit_courses.materials.store');
        Route::post('/staff/one-credit-courses/{course}/divisions', [\App\Http\Controllers\CourseMaterialController::class, 'storeOneCreditDivision'])->name('staff.one_credit_courses.divisions.store');
        Route::post('/staff/one-credit-courses/{course}/steps', [\App\Http\Controllers\CourseMaterialController::class, 'storeOneCreditStep'])->name('staff.one_credit_courses.steps.store');
        Route::put('/staff/one-credit-courses/{course}/steps/{step}', [\App\Http\Controllers\CourseMaterialController::class, 'updateOneCreditStep'])->name('staff.one_credit_courses.steps.update');
        Route::delete('/staff/one-credit-courses/{course}/steps/{step}', [\App\Http\Controllers\CourseMaterialController::class, 'destroyOneCreditStep'])->name('staff.one_credit_courses.steps.destroy');
        Route::post('/staff/one-credit-courses/{course}/toggle-visibility', [\App\Http\Controllers\CourseMaterialController::class, 'toggleOneCreditVisibility'])->name('staff.one_credit_courses.toggle_visibility');
        Route::post('/staff/one-credit-courses/{course}/dismiss-visibility-decision', [\App\Http\Controllers\CourseMaterialController::class, 'dismissOneCreditVisibilityDecision'])->name('staff.one_credit_courses.dismiss_visibility_decision');
        Route::post('/staff/materials/analyze-url', [\App\Http\Controllers\CourseMaterialController::class, 'analyzeUrlApi'])->name('staff.materials.analyze_url');
        Route::put('/staff/materials/{material}', [\App\Http\Controllers\CourseMaterialController::class, 'update'])->name('staff.courses.materials.update');
        Route::delete('/staff/materials/{material}', [\App\Http\Controllers\CourseMaterialController::class, 'destroy'])->name('staff.courses.materials.destroy');
    });

    // Staff & Academic Admins (My Courses & Assignments)
    Route::middleware('role:sta,admin,sa')->group(function () {
        Route::get('/staff/courses', [\App\Http\Controllers\CourseMaterialController::class, 'myCourses'])->name('staff.courses.index');

        // Staff Assignments
        Route::get('/staff/assignments', [\App\Http\Controllers\StaffAssignmentController::class, 'index'])->name('staff.assignments.index');
        Route::get('/staff/assignments/template', [\App\Http\Controllers\StaffAssignmentController::class, 'downloadTemplate'])->name('staff.assignments.template');
        Route::get('/staff/assignments/students-template', [\App\Http\Controllers\StaffAssignmentController::class, 'downloadStudentTemplate'])->name('staff.assignments.students.template');
        Route::get('/staff/courses/{course}/cohort-students', [\App\Http\Controllers\StaffAssignmentController::class, 'getCourseCohortStudents'])->name('staff.courses.cohort-students');
        Route::post('/staff/assignments/parse-students', [\App\Http\Controllers\StaffAssignmentController::class, 'parseStudentsExcel'])->name('staff.assignments.parse-students');
        Route::post('/staff/assignments/match-students', [\App\Http\Controllers\StaffAssignmentController::class, 'matchStudents'])->name('staff.assignments.match-students');
        Route::get('/staff/assignments/create', [\App\Http\Controllers\StaffAssignmentController::class, 'create'])->name('staff.assignments.create');
        Route::post('/staff/assignments', [\App\Http\Controllers\StaffAssignmentController::class, 'store'])->name('staff.assignments.store');
        Route::post('/staff/assignments/bulk-upload', [\App\Http\Controllers\StaffAssignmentController::class, 'bulkUpload'])->name('staff.assignments.bulk');
        Route::get('/staff/assignments/{assignment}', [\App\Http\Controllers\StaffAssignmentController::class, 'show'])->name('staff.assignments.show');
        Route::get('/staff/assignments/{assignment}/export-responses', [\App\Http\Controllers\StaffAssignmentController::class, 'exportResponses'])->name('staff.assignments.export');
        Route::get('/staff/assignments/{assignment}/edit', [\App\Http\Controllers\StaffAssignmentController::class, 'edit'])->name('staff.assignments.edit');
        Route::put('/staff/assignments/{assignment}', [\App\Http\Controllers\StaffAssignmentController::class, 'update'])->name('staff.assignments.update');
        Route::delete('/staff/assignments/{assignment}', [\App\Http\Controllers\StaffAssignmentController::class, 'destroy'])->name('staff.assignments.destroy');
        Route::post('/staff/assignments/{assignment}/questions', [\App\Http\Controllers\StaffAssignmentController::class, 'storeQuestion'])->name('staff.assignments.questions.store');
        Route::delete('/staff/assignments/questions/{question}', [\App\Http\Controllers\StaffAssignmentController::class, 'destroyQuestion'])->name('staff.assignments.questions.destroy');
        Route::post('/staff/assignments/questions/{question}/image', [\App\Http\Controllers\StaffAssignmentController::class, 'uploadQuestionImage'])->name('staff.assignments.questions.image.upload');
        Route::delete('/staff/assignments/questions/{question}/image', [\App\Http\Controllers\StaffAssignmentController::class, 'deleteQuestionImage'])->name('staff.assignments.questions.image.delete');
        Route::post('/staff/assignments/run-code', [\App\Http\Controllers\StaffAssignmentController::class, 'runCode'])->name('staff.assignments.run-code');
    });
    
    // ==========================================
    // 1. Super Admin, Admin & SSH Admin Analytics Routes (Role: sa, admin, ssh_admin)
    // ==========================================
    Route::middleware('role:sa,admin,ssh_admin')->group(function () {
        Route::get('/coordinators/check-email', [\App\Http\Controllers\CoordinatorController::class, 'checkEmail'])->name('coordinators.check_email');
        Route::resource('coordinators', \App\Http\Controllers\CoordinatorController::class);
        Route::get('/department-coordinators', [\App\Http\Controllers\CoordinatorController::class, 'departmentCoordinators'])->name('coordinators.departments_list');
        
        Route::get('/enrollment-insights', [\App\Http\Controllers\AcademicController::class, 'enrollmentInsights'])->name('academic.enrollment_insights');
        
        // Activity & Audit Log Monitoring Dashboard
        Route::get('/activity-logs', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('activity_logs.index');
        Route::get('/activity-logs/export', [\App\Http\Controllers\ActivityLogController::class, 'export'])->name('activity_logs.export');
        Route::get('/activity-logs/{id}', [\App\Http\Controllers\ActivityLogController::class, 'show'])->name('activity_logs.show');

        // Dynamic Schools & Departments Management (Super Admin & SSH Admin only)
        Route::middleware('role:sa,ssh_admin')->group(function () {
            Route::get('/academic/departments-schools', [\App\Http\Controllers\SchoolDepartmentController::class, 'index'])->name('academic.departments.index');
            Route::post('/academic/schools', [\App\Http\Controllers\SchoolDepartmentController::class, 'storeSchool'])->name('academic.schools.store');
            Route::put('/academic/schools/{id}', [\App\Http\Controllers\SchoolDepartmentController::class, 'updateSchool'])->name('academic.schools.update');
            Route::delete('/academic/schools/{id}', [\App\Http\Controllers\SchoolDepartmentController::class, 'destroySchool'])->name('academic.schools.destroy');
            Route::post('/academic/departments', [\App\Http\Controllers\SchoolDepartmentController::class, 'storeDepartment'])->name('academic.departments.store');
            Route::put('/academic/departments/{id}', [\App\Http\Controllers\SchoolDepartmentController::class, 'updateDepartment'])->name('academic.departments.update');
            Route::delete('/academic/departments/{id}', [\App\Http\Controllers\SchoolDepartmentController::class, 'destroyDepartment'])->name('academic.departments.destroy');
            Route::post('/academic/programs', [\App\Http\Controllers\SchoolDepartmentController::class, 'storeProgram'])->name('academic.programs.store');
            Route::put('/academic/programs/{id}', [\App\Http\Controllers\SchoolDepartmentController::class, 'updateProgram'])->name('academic.programs.update');
            Route::delete('/academic/programs/{id}', [\App\Http\Controllers\SchoolDepartmentController::class, 'destroyProgram'])->name('academic.programs.destroy');

            // Dynamic Register Number Parser Mappings & Live Testing
            Route::post('/academic/dynamic-mappings', [\App\Http\Controllers\SchoolDepartmentController::class, 'storeDynamicMapping'])->name('academic.dynamic_mappings.store');
            Route::delete('/academic/dynamic-mappings', [\App\Http\Controllers\SchoolDepartmentController::class, 'destroyDynamicMapping'])->name('academic.dynamic_mappings.destroy');
            Route::get('/academic/test-register-number', [\App\Http\Controllers\SchoolDepartmentController::class, 'testRegisterNumber'])->name('academic.register_number.test');
        });
    });

    // ==========================================
    // Interaction Course Routes (Super Admin Only: Role sa)
    // ==========================================
    Route::middleware('role:sa')->group(function () {
        Route::get('/interaction-course/one-credit-courses', [\App\Http\Controllers\InteractionCourseController::class, 'oneCreditCourses'])->name('interaction.one_credit_courses.index');
        Route::post('/interaction-course/one-credit-courses', [\App\Http\Controllers\InteractionCourseController::class, 'storeOneCreditCourse'])->name('interaction.one_credit_courses.store');
        Route::put('/interaction-course/one-credit-courses/{id}', [\App\Http\Controllers\InteractionCourseController::class, 'updateOneCreditCourse'])->name('interaction.one_credit_courses.update');
        Route::delete('/interaction-course/one-credit-courses/{id}', [\App\Http\Controllers\InteractionCourseController::class, 'destroyOneCreditCourse'])->name('interaction.one_credit_courses.destroy');
        Route::get('/interaction-course/one-credit-courses/{id}/details', [\App\Http\Controllers\InteractionCourseController::class, 'courseDetails'])->name('interaction.one_credit_courses.details');
        Route::get('/interaction-course/one-credit-courses/{id}/publish-review', [\App\Http\Controllers\InteractionCourseController::class, 'publishReviewDetails'])->name('interaction.one_credit_courses.publish_review');
        Route::post('/interaction-course/one-credit-courses/{id}/visibility-approve', [\App\Http\Controllers\InteractionCourseController::class, 'approveVisibility'])->name('interaction.one_credit_courses.visibility_approve');
        Route::post('/interaction-course/one-credit-courses/{id}/visibility-reject', [\App\Http\Controllers\InteractionCourseController::class, 'rejectVisibility'])->name('interaction.one_credit_courses.visibility_reject');

        // Faculty Enrollment (Super Admin Only)
        Route::get('/interaction-course/one-credit-courses/{id}/faculty', [\App\Http\Controllers\InteractionCourseController::class, 'fetchFacultyCandidates'])->name('interaction.one_credit_courses.faculty.list');
        Route::post('/interaction-course/one-credit-courses/{id}/faculty/enroll', [\App\Http\Controllers\InteractionCourseController::class, 'enrollFaculty'])->name('interaction.one_credit_courses.faculty.enroll');
        Route::delete('/interaction-course/one-credit-courses/{id}/faculty/{facultyId}', [\App\Http\Controllers\InteractionCourseController::class, 'unenrollFaculty'])->name('interaction.one_credit_courses.faculty.unenroll');
        Route::delete('/interaction-course/one-credit-courses/{id}/faculty', [\App\Http\Controllers\InteractionCourseController::class, 'unenrollAllFaculty'])->name('interaction.one_credit_courses.faculty.unenroll_all');

        // Student Enrollment (Super Admin Only)
        Route::get('/interaction-course/one-credit-courses/students/sample-excel', [\App\Http\Controllers\InteractionCourseController::class, 'downloadStudentSampleExcel'])->name('interaction.one_credit_courses.students.sample_excel');
        Route::get('/interaction-course/one-credit-courses/{id}/students', [\App\Http\Controllers\InteractionCourseController::class, 'fetchStudentCandidates'])->name('interaction.one_credit_courses.students.list');
        Route::post('/interaction-course/one-credit-courses/{id}/students/enroll', [\App\Http\Controllers\InteractionCourseController::class, 'enrollStudents'])->name('interaction.one_credit_courses.students.enroll');
        Route::post('/interaction-course/one-credit-courses/{id}/students/bulk-regno', [\App\Http\Controllers\InteractionCourseController::class, 'bulkEnrollStudentsByRegNo'])->name('interaction.one_credit_courses.students.bulk_regno');
        Route::post('/interaction-course/one-credit-courses/{id}/students/bulk-excel', [\App\Http\Controllers\InteractionCourseController::class, 'bulkEnrollStudentsByExcel'])->name('interaction.one_credit_courses.students.bulk_excel');
        Route::delete('/interaction-course/one-credit-courses/{id}/students/{studentId}', [\App\Http\Controllers\InteractionCourseController::class, 'unenrollStudent'])->name('interaction.one_credit_courses.students.unenroll');
        Route::delete('/interaction-course/one-credit-courses/{id}/students', [\App\Http\Controllers\InteractionCourseController::class, 'unenrollAllStudents'])->name('interaction.one_credit_courses.students.unenroll_all');
    });

    // Faculty Read-Only View for Assigned One Credit Courses
    Route::middleware('role:sta')->group(function () {
        Route::get('/faculty/one-credit-courses/{id}/students', [\App\Http\Controllers\InteractionCourseController::class, 'facultyEnrolledStudents'])->name('faculty.one_credit_courses.students');
    });

    // ==========================================
    // Civil Services Admin Routes (Role: civil_admin, sa)
    // ==========================================
    Route::middleware('role:sa,civil_admin')->group(function () {
        Route::get('/civil-services/students', [\App\Http\Controllers\CivilAdminController::class, 'index'])->name('civil.students.index');
        Route::get('/civil-services/students/create', [\App\Http\Controllers\CivilAdminController::class, 'create'])->name('civil.students.create');
        Route::post('/civil-services/students', [\App\Http\Controllers\CivilAdminController::class, 'store'])->name('civil.students.store');
        Route::post('/civil-services/students/enroll-existing', [\App\Http\Controllers\CivilAdminController::class, 'enrollExisting'])->name('civil.students.enroll_existing');
        Route::delete('/civil-services/students/{id}/unenroll', [\App\Http\Controllers\CivilAdminController::class, 'unenroll'])->name('civil.students.unenroll');

        // Civil Services Courses & Modules (No Regulations Needed)
        Route::get('/civil-services/courses', [\App\Http\Controllers\CivilCourseController::class, 'index'])->name('civil.courses.index');
        Route::post('/civil-services/courses', [\App\Http\Controllers\CivilCourseController::class, 'store'])->name('civil.courses.store');
        Route::put('/civil-services/courses/{course}', [\App\Http\Controllers\CivilCourseController::class, 'update'])->name('civil.courses.update');
        Route::delete('/civil-services/courses/{course}', [\App\Http\Controllers\CivilCourseController::class, 'destroy'])->name('civil.courses.destroy');
        Route::get('/civil-services/courses/{course}/modules', [\App\Http\Controllers\CivilCourseController::class, 'modules'])->name('civil.courses.modules');
        Route::post('/civil-services/courses/{course}/modules', [\App\Http\Controllers\CivilCourseController::class, 'storeModule'])->name('civil.courses.modules.store');
        Route::delete('/civil-services/courses/{course}/modules/{material}', [\App\Http\Controllers\CivilCourseController::class, 'destroyModule'])->name('civil.courses.modules.destroy');
    });

    // ==========================================
    // SSH Department (Sciences & Humanities / First Year) Routes (Role: ssh_admin, sa)
    // ==========================================
    Route::middleware('role:sa,ssh_admin')->group(function () {
        Route::get('/ssh/dashboard', [\App\Http\Controllers\SshAdminController::class, 'index'])->name('ssh.dashboard');
        
        // 1st Year Students Lifecycle & Bulk Upload
        Route::get('/ssh/students', [\App\Http\Controllers\SshAdminController::class, 'students'])->name('ssh.students.index');
        Route::get('/ssh/students/template', [\App\Http\Controllers\SshAdminController::class, 'downloadStudentTemplate'])->name('ssh.students.template');
        Route::post('/ssh/students/bulk-upload', [\App\Http\Controllers\SshAdminController::class, 'bulkUploadStudents'])->name('ssh.students.bulk');
        Route::get('/ssh/students/create', [\App\Http\Controllers\SshAdminController::class, 'createStudent'])->name('ssh.students.create');
        Route::post('/ssh/students', [\App\Http\Controllers\SshAdminController::class, 'storeStudent'])->name('ssh.students.store');
        Route::get('/ssh/students/{id}/edit', [\App\Http\Controllers\SshAdminController::class, 'editStudent'])->name('ssh.students.edit');
        Route::put('/ssh/students/{id}', [\App\Http\Controllers\SshAdminController::class, 'updateStudent'])->name('ssh.students.update');
        Route::delete('/ssh/students/{id}', [\App\Http\Controllers\SshAdminController::class, 'destroyStudent'])->name('ssh.students.destroy');
        Route::get('/ssh/students-export', [\App\Http\Controllers\SshAdminController::class, 'exportStudents'])->name('ssh.students.export');

        // 1st Year Foundational Courses
        Route::get('/ssh/courses', [\App\Http\Controllers\SshAdminController::class, 'courses'])->name('ssh.courses.index');
        Route::get('/ssh/courses/create', [\App\Http\Controllers\SshAdminController::class, 'createCourse'])->name('ssh.courses.create');
        Route::post('/ssh/courses', [\App\Http\Controllers\SshAdminController::class, 'storeCourse'])->name('ssh.courses.store');
        Route::get('/ssh/courses/{id}/edit', [\App\Http\Controllers\SshAdminController::class, 'editCourse'])->name('ssh.courses.edit');
        Route::put('/ssh/courses/{id}', [\App\Http\Controllers\SshAdminController::class, 'updateCourse'])->name('ssh.courses.update');
        Route::delete('/ssh/courses/{id}', [\App\Http\Controllers\SshAdminController::class, 'destroyCourse'])->name('ssh.courses.destroy');

        // 1st Year Course Allocations
        Route::get('/ssh/course-allocations', [\App\Http\Controllers\SshAdminController::class, 'courseAllocations'])->name('ssh.courses.allocations');
        Route::post('/ssh/courses/{course}/allocate', [\App\Http\Controllers\SshAdminController::class, 'allocateStaff'])->name('ssh.courses.allocate');
        Route::delete('/ssh/courses/{course}/allocate/{staff}', [\App\Http\Controllers\SshAdminController::class, 'unallocateStaff'])->name('ssh.courses.unallocate');

        // S&H Faculty & Staff Management
        Route::get('/ssh/staff', [\App\Http\Controllers\SshAdminController::class, 'staff'])->name('ssh.staff.index');
        Route::get('/ssh/staff/create', [\App\Http\Controllers\SshAdminController::class, 'createStaff'])->name('ssh.staff.create');
        Route::post('/ssh/staff', [\App\Http\Controllers\SshAdminController::class, 'storeStaff'])->name('ssh.staff.store');
        Route::get('/ssh/staff/{id}/edit', [\App\Http\Controllers\SshAdminController::class, 'editStaff'])->name('ssh.staff.edit');
        Route::put('/ssh/staff/{id}', [\App\Http\Controllers\SshAdminController::class, 'updateStaff'])->name('ssh.staff.update');
        Route::delete('/ssh/staff/{id}', [\App\Http\Controllers\SshAdminController::class, 'destroyStaff'])->name('ssh.staff.destroy');

        // 1st Year Learning Materials & Assessments Oversight
        Route::get('/ssh/materials', [\App\Http\Controllers\SshAdminController::class, 'materials'])->name('ssh.materials.index');
        Route::post('/ssh/materials', [\App\Http\Controllers\SshAdminController::class, 'storeMaterial'])->name('ssh.materials.store');
        Route::delete('/ssh/materials/{id}', [\App\Http\Controllers\SshAdminController::class, 'destroyMaterial'])->name('ssh.materials.destroy');

        Route::get('/ssh/assignments', [\App\Http\Controllers\SshAdminController::class, 'assignments'])->name('ssh.assignments.index');
        Route::get('/ssh/assignments/create', [\App\Http\Controllers\SshAdminController::class, 'createAssignment'])->name('ssh.assignments.create');
        Route::post('/ssh/assignments', [\App\Http\Controllers\SshAdminController::class, 'storeAssignment'])->name('ssh.assignments.store');
        Route::delete('/ssh/assignments/{id}', [\App\Http\Controllers\SshAdminController::class, 'destroyAssignment'])->name('ssh.assignments.destroy');
        Route::get('/ssh/assignments/{id}/submissions', [\App\Http\Controllers\SshAdminController::class, 'assignmentSubmissions'])->name('ssh.assignments.submissions');
    });

    // ==========================================
    // 2. Admin Routes (Role: admin, sa, ssh_admin for shared utilities)
    // Includes inherited permissions from Super Admin
    // ==========================================
    Route::middleware('role:sa,admin,ssh_admin,civil_admin')->group(function () {
        Route::get('/schools/{school}/departments', [\App\Http\Controllers\CoordinatorController::class, 'getDepartments'])->name('schools.departments');
        Route::get('/departments/{department}/programs', [\App\Http\Controllers\CoordinatorController::class, 'getPrograms'])->name('departments.programs');
        Route::get('/departments/{department}/suggested-username', [\App\Http\Controllers\CoordinatorController::class, 'getSuggestedUsername'])->name('departments.suggested_username');
        
        // Admins and SAs have full CRUD on Students (destroy handled in controller)
        Route::resource('students', \App\Http\Controllers\StudentController::class)->except(['index', 'show']);

        // Reset User Password
        Route::post('/users/{id}/reset-password', [\App\Http\Controllers\DashboardController::class, 'resetUserPassword'])->name('users.reset-password');
        Route::post('/coordinator/reset-password-by-username', [\App\Http\Controllers\DashboardController::class, 'resetUserPasswordByUsername'])->name('coordinator.reset-password-by-username');

        // Bulk Upload Routes
        Route::post('/bulk-upload', [\App\Http\Controllers\BulkUploadController::class, 'store'])->name('bulk-upload.store');
        Route::get('/upload-history', [\App\Http\Controllers\BulkUploadController::class, 'history'])->name('bulk-upload.history');
        Route::get('/bulk-upload/progress', [\App\Http\Controllers\BulkUploadController::class, 'progress'])->name('bulk-upload.progress');
        Route::get('/bulk-upload/template', [\App\Http\Controllers\BulkUploadController::class, 'downloadTemplate'])->name('bulk-upload.template');
        Route::get('/bulk-upload/{id}/errors-excel', [\App\Http\Controllers\BulkUploadController::class, 'downloadErrorsExcel'])->name('bulk-upload.errors.excel');
        Route::get('/bulk-upload/{id}/errors-word', [\App\Http\Controllers\BulkUploadController::class, 'downloadErrorsWord'])->name('bulk-upload.errors.word');
        
        // Academic Management
        Route::get('/regulations', [\App\Http\Controllers\AcademicController::class, 'regulations'])->name('academic.regulations');
        Route::post('/regulations', [\App\Http\Controllers\AcademicController::class, 'storeRegulation'])->name('academic.regulations.store');
        Route::put('/regulations/{id}', [\App\Http\Controllers\AcademicController::class, 'updateRegulation'])->name('academic.regulations.update');
        Route::delete('/regulations/{id}', [\App\Http\Controllers\AcademicController::class, 'destroyRegulation'])->name('academic.regulations.destroy');
        
        Route::get('/courses', [\App\Http\Controllers\AcademicController::class, 'courses'])->name('academic.courses');
        Route::get('/courses/create', [\App\Http\Controllers\AcademicController::class, 'createCourse'])->name('academic.courses.create');
        Route::post('/courses', [\App\Http\Controllers\AcademicController::class, 'storeCourse'])->name('academic.courses.store');
        Route::get('/courses/{id}/edit', [\App\Http\Controllers\AcademicController::class, 'editCourse'])->name('academic.courses.edit');
        Route::put('/courses/{id}', [\App\Http\Controllers\AcademicController::class, 'updateCourse'])->name('academic.courses.update');
        Route::delete('/courses/{id}', [\App\Http\Controllers\AcademicController::class, 'destroyCourse'])->name('academic.courses.destroy');
        
        Route::get('/courses/allocations', [\App\Http\Controllers\AcademicController::class, 'courseAllocations'])->name('academic.courses.allocations');
        Route::post('/courses/{course}/allocate', [\App\Http\Controllers\AcademicController::class, 'allocateStaff'])->name('academic.courses.allocate');
        Route::delete('/courses/{course}/allocate/{staff}', [\App\Http\Controllers\AcademicController::class, 'unallocateStaff'])->name('academic.courses.unallocate');
        
        // Cohort Student Course Enrollment
        Route::get('/cohort-enrollment', [\App\Http\Controllers\CohortController::class, 'index'])->name('academic.cohorts');
        Route::post('/cohort-enrollment/enroll', [\App\Http\Controllers\CohortController::class, 'enroll'])->name('academic.cohorts.enroll');
        Route::post('/cohort-enrollment/unenroll', [\App\Http\Controllers\CohortController::class, 'unenroll'])->name('academic.cohorts.unenroll');
        
        Route::resource('staff', \App\Http\Controllers\StaffController::class);
    });

    // ==========================================
    // 3. Staff Routes (Role: sta)
    // Includes inherited permissions from Super Admin and Admin
    // ==========================================
    Route::middleware('role:sa,admin,sta')->group(function () {
        // Staff can only View Students
        // Note: Defined AFTER Admin routes to prevent wildcard conflicts on resource routes!
        Route::resource('students', \App\Http\Controllers\StudentController::class)->only(['index', 'show']);
    });

    // ==========================================
    // 4. Student Routes (Role: stu)
    // Includes inherited permissions from all above roles
    // ==========================================
    Route::middleware('role:sa,admin,sta,stu')->group(function () {
        // Student specific routes
        Route::middleware('role:stu')->group(function () {
            Route::get('/student/enroll', [\App\Http\Controllers\StudentEnrollmentController::class, 'create'])->name('student.enrollment.create');
            Route::post('/student/enroll', [\App\Http\Controllers\StudentEnrollmentController::class, 'store'])->name('student.enrollment.store');
            Route::get('/student/enroll/courses', [\App\Http\Controllers\StudentEnrollmentController::class, 'fetchCourses'])->name('student.enrollment.fetchCourses');
            
            Route::get('/student/my-courses', [\App\Http\Controllers\StudentEnrollmentController::class, 'myCourses'])->name('student.courses.index');
            Route::get('/student/my-courses/{course}/materials', [\App\Http\Controllers\StudentEnrollmentController::class, 'courseMaterials'])->name('student.courses.materials');
            Route::get('/student/one-credit-courses/{course}/materials', [\App\Http\Controllers\StudentEnrollmentController::class, 'oneCreditCourseMaterials'])->name('student.one_credit_courses.materials');

            // Student Assignments
            Route::get('/student/assignments', [\App\Http\Controllers\StudentAssignmentController::class, 'index'])->name('student.assignments.index');
            Route::get('/student/assignments/{assignment}', [\App\Http\Controllers\StudentAssignmentController::class, 'show'])->name('student.assignments.show');
            Route::get('/student/assignments/{assignment}/download', [\App\Http\Controllers\StudentAssignmentController::class, 'downloadReport'])->name('student.assignments.download');
            Route::post('/student/assignments/{assignment}/submit', [\App\Http\Controllers\StudentAssignmentController::class, 'submit'])->name('student.assignments.submit');
            Route::post('/student/assignments/run-code', [\App\Http\Controllers\StudentAssignmentController::class, 'runCode'])->name('student.assignments.run-code');
        });
    });

    // ==========================================
    // Global Authenticated Routes (All Roles)
    // ==========================================
    Route::get('/profile', [DashboardController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile', [DashboardController::class, 'updateProfile'])->name('profile.update');
    Route::get('/password', [DashboardController::class, 'editPassword'])->name('password.edit');
    Route::put('/password', [DashboardController::class, 'updatePassword'])->name('password.update');

    // Material Access & Direct Streaming Routes
    Route::get('/materials/{material}/view', [\App\Http\Controllers\CourseMaterialController::class, 'viewFile'])->name('materials.view');
    Route::get('/materials/{material}/raw', [\App\Http\Controllers\CourseMaterialController::class, 'rawFile'])->name('materials.raw');
    Route::get('/materials/{material}/download', [\App\Http\Controllers\CourseMaterialController::class, 'downloadFile'])->name('materials.download');
    Route::post('/materials/{material}/finish', [\App\Http\Controllers\CourseMaterialController::class, 'finishMaterial'])->name('materials.finish');
    Route::get('/storage/{path}', [\App\Http\Controllers\CourseMaterialController::class, 'serveStorage'])->where('path', '.*')->name('storage.serve');
});

// Student Portal User Manual & Documentation Routes (Public & Authenticated)
Route::get('/student-manual', [\App\Http\Controllers\StudentManualController::class, 'show'])->name('student.manual.show');
Route::get('/student-manual/download-pdf', [\App\Http\Controllers\StudentManualController::class, 'downloadPdf'])->name('student.manual.download_pdf');
Route::get('/student-manual/download', [\App\Http\Controllers\StudentManualController::class, 'downloadMarkdown'])->name('student.manual.download');
Route::get('/student-manual/download-html', [\App\Http\Controllers\StudentManualController::class, 'downloadHtml'])->name('student.manual.download_html');

// Maintenance Mode Preview Route
Route::get('/maintenance-preview', function () {
    return response()->view('errors.503', [], 503);
})->name('maintenance.preview');

// Error Reporting Route
Route::post('/report-error', [\App\Http\Controllers\ErrorReportController::class, 'report'])->name('error.report');

// Webhook Error Trigger Route
Route::post('/webhook/error-report', [\App\Http\Controllers\ErrorReportController::class, 'handleWebhook'])->name('webhook.error.report');

// 500 Error Preview Route
Route::get('/500-preview', function () {
    abort(500, 'Simulated test 500 error for verification');
})->name('errors.500.preview');

// Welcome Email Preview Route
Route::get('/preview/welcome-email', function (\Illuminate\Http\Request $request) {
    $username = $request->query('username', '221FA04001');
    $name = $request->query('name', 'John Doe');
    $email = $request->query('email', 'john.doe@vignan.ac.in');
    $password = $request->query('password', 'Student#963');

    $user = new \App\Models\User(['username' => $username]);
    $profile = new \App\Models\Profile([
        'first_name' => $name,
        'email' => $email,
        'designation' => 'Student (CSE)',
    ]);
    return new \App\Mail\UserWelcomeMail($user, $password, $profile);
})->name('email.welcome.preview');

// Password Reset Email Preview Route
Route::get('/preview/password-reset-email', function (\Illuminate\Http\Request $request) {
    $username = $request->query('username', '221FA04001');
    $name = $request->query('name', 'John Doe');
    $email = $request->query('email', 'john.doe@vignan.ac.in');
    $password = $request->query('password', 'Student#' . rand(1000, 9999));

    $user = new \App\Models\User(['username' => $username]);
    $profile = new \App\Models\Profile([
        'first_name' => $name,
        'email' => $email,
        'designation' => 'Student (CSE)',
    ]);
    return new \App\Mail\UserPasswordResetMail($user, $password, $profile);
})->name('email.password-reset.preview');

// Test Dispatch Password Reset Email Endpoint
Route::get('/mail/test-password-reset', function (\Illuminate\Http\Request $request) {
    $targetEmail = $request->query('email') ?: env('ADMIN_ALERT_EMAIL', 'web@vignan.ac.in');
    $sampleUsername = $request->query('username', '221FA04001');
    $samplePassword = $request->query('password', 'Student#' . rand(1000, 9999));

    $user = new \App\Models\User(['username' => $sampleUsername]);
    $profile = new \App\Models\Profile([
        'first_name' => $request->query('name', 'Sample Student'),
        'email' => $targetEmail,
        'phone' => '9440151948',
        'designation' => 'Student (CSE)',
    ]);

    try {
        \Illuminate\Support\Facades\Mail::to($targetEmail)->send(new \App\Mail\UserPasswordResetMail($user, $samplePassword, $profile));
        return response()->json([
            'success' => true,
            'message' => "Example password reset email template dispatched successfully to {$targetEmail}.",
            'details' => [
                'recipient' => $targetEmail,
                'username' => $sampleUsername,
                'temporary_password' => $samplePassword,
                'mailer' => config('mail.default'),
            ],
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to dispatch email: ' . $e->getMessage(),
        ], 500);
    }
})->name('mail.test.password-reset');



