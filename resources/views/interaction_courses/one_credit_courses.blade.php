<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Value Added Courses - Interaction Course - LMS</title>
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/mobile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/main.css') }}?v={{ filemtime(public_path('css/main.css')) }}">
    <script src="{{ asset('js/main.js') }}"></script>
</head>
<body class="h-screen overflow-hidden flex bg-slate-50 text-slate-800">

    @include('partials.sidebar')

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

        @include('partials.top_header')

        <!-- Main Scrollable Content -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 bg-slate-50">
            <div class="max-w-7xl mx-auto space-y-6">

                @include('partials.flash_messages')

                @if($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-2xs space-y-1">
                    <div class="font-bold flex items-center gap-2">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Please fix the following errors:</span>
                    </div>
                    <ul class="list-disc pl-6 text-xs space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <!-- Page Header (Single Line) -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Value Added Courses</h1>

                    <button type="button"
                            onclick="openCreateCourseModal()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-sm rounded-xl shadow-md shadow-indigo-600/20 transition-all cursor-pointer shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        <span>Create Value Added Course</span>
                    </button>
                </div>

                <!-- Summary Cards: Total Courses | Enroll Faculty | Enroll Students -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <!-- Total Courses -->
                    <div id="kpiCardCourses"
                         onclick="switchOccSection('courses')"
                         class="bg-white rounded-2xl border-2 border-indigo-500 ring-2 ring-indigo-100 p-5 shadow-2xs flex items-center justify-between gap-3 transition-all cursor-pointer hover:shadow-md">
                        <div>
                            <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Total Courses</div>
                            <div id="kpiTotalCourses" class="text-3xl font-black text-slate-900 mt-1">{{ $totalCoursesCount }}</div>
                        </div>
                        <span class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        </span>
                    </div>

                    <!-- Enroll Faculty Card -->
                    <div id="kpiCardFaculty"
                         onclick="openFacultySection(null)"
                         class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-center justify-between gap-3 transition-all cursor-pointer hover:border-purple-300 hover:shadow-md">
                        <div>
                            <button type="button"
                                    onclick="event.stopPropagation(); openFacultySection(null)"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold bg-purple-600 hover:bg-purple-700 text-white shadow-xs transition-all cursor-pointer active:scale-95">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                                <span>Enroll Faculty</span>
                            </button>
                        </div>
                        <span class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        </span>
                    </div>

                    <!-- Enroll Students Card -->
                    <div id="kpiCardStudents"
                         onclick="openStudentsSection(null)"
                         class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-center justify-between gap-3 transition-all cursor-pointer hover:border-sky-300 hover:shadow-md">
                        <div>
                            <button type="button"
                                    onclick="event.stopPropagation(); openStudentsSection(null)"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold bg-sky-600 hover:bg-sky-700 text-white shadow-xs transition-all cursor-pointer active:scale-95">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                <span>Enroll Students</span>
                            </button>
                        </div>
                        <span class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                        </span>
                    </div>
                </div>

                @include('partials.occ_pending_requests_banner', ['pendingRequests' => $pendingPublishRequests ?? collect()])

                <!-- ================================================================ -->
                <!-- SECTION 1: VALUE ADDED COURSES DIRECTORY -->
                <!-- ================================================================ -->
                <div id="occSectionCourses" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">

                    <!-- Filter Toolbar -->
                    <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/70 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5 flex-1">
                            <div class="relative flex-1 min-w-[220px] max-w-sm">
                                <input type="text"
                                       id="courseSearchInput"
                                       oninput="filterCoursesTable()"
                                       placeholder="Search by course code or name..."
                                       class="w-full text-xs py-2 pl-8 pr-3 bg-white border border-slate-300 rounded-xl text-slate-900 font-semibold placeholder:text-slate-400 placeholder:font-normal focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>

                            <select id="courseStatusFilter"
                                    onchange="filterCoursesTable()"
                                    class="text-xs py-2 pl-3 pr-8 bg-white border border-slate-300 rounded-xl text-slate-800 font-bold focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 cursor-pointer shadow-2xs">
                                <option value="all">All Statuses</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>

                            <button type="button"
                                    id="courseResetBtn"
                                    onclick="resetCourseFilters()"
                                    class="text-xs font-bold text-slate-500 hover:text-slate-800 px-2.5 py-2 rounded-xl hover:bg-slate-200/60 transition-colors cursor-pointer opacity-40 pointer-events-none">
                                Reset
                            </button>
                        </div>

                        <div class="flex items-center gap-3 shrink-0 flex-wrap">
                            <div class="inline-flex p-1 bg-white rounded-xl border border-slate-200 shadow-2xs">
                                <button type="button" onclick="setOccDirectoryViewMode('cards')" id="occViewBtnCards" class="px-3 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 transition-all cursor-pointer flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                                    <span>Cards</span>
                                </button>
                                <button type="button" onclick="setOccDirectoryViewMode('table')" id="occViewBtnTable" class="px-3 py-1 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition-all cursor-pointer flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                    <span>Table</span>
                                </button>
                            </div>

                            <div id="courseCountSummary" class="text-xs font-semibold text-slate-500 shrink-0">
                                Showing <span class="font-bold text-slate-900">{{ $courses->count() }}</span> of {{ $courses->count() }} {{ Str::plural('course', $courses->count()) }}
                            </div>
                        </div>
                    </div>

                    <!-- Courses Cards Grid (Default - Matches Faculty Value Added Course Cards) -->
                    <div id="coursesCardsWrapper" class="p-5 sm:p-6 bg-slate-50/40">
                        <div id="coursesCardsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                            @forelse($courses as $course)
                                @include('partials.one_credit_course_card', ['occ' => $course, 'showSuperAdminFooter' => true])
                            @empty
                                <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-slate-200">
                                    <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto mb-3 border border-indigo-100">
                                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                    </div>
                                    <h3 class="text-sm font-extrabold text-slate-800">No Value Added Courses Created Yet</h3>
                                    <p class="text-xs text-slate-500 mt-1">Create your first Value Added Course to start enrolling faculty and students.</p>
                                    <button type="button"
                                            onclick="openCreateCourseModal()"
                                            class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer">
                                        <span>+ Create 1st Value Added Course</span>
                                    </button>
                                </div>
                            @endforelse
                        </div>

                        <div id="noMatchCoursesCards" class="hidden py-12 text-center text-xs font-semibold text-slate-500 bg-white rounded-2xl border border-slate-200 mt-4">
                            No courses match your search or filters.
                            <button type="button" onclick="resetCourseFilters()" class="ml-1 text-indigo-600 font-bold hover:underline cursor-pointer">Reset Filters</button>
                        </div>
                    </div>

                    <!-- Courses Table -->
                    <div id="coursesTableWrapper" class="hidden w-full overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200/80 bg-slate-50/75 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                                    <th class="px-6 py-3.5">Value Added Course</th>
                                    <th class="px-4 py-3.5 text-center">Faculty Enrolled</th>
                                    <th class="px-4 py-3.5 text-center">Students Enrolled</th>
                                    <th class="px-6 py-3.5 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white" id="coursesTableBody">
                                @forelse($courses as $course)
                                    <tr class="occ-course-row hover:bg-indigo-50/30 transition-colors"
                                        data-id="{{ $course->id }}"
                                        data-code="{{ strtolower($course->code) }}"
                                        data-name="{{ strtolower($course->name) }}"
                                        data-status="{{ strtolower($course->status) }}">
                                        <!-- 1. Course Code & Course Name -->
                                        <td class="px-6 py-4 text-xs max-w-md">
                                            <div class="min-w-0 space-y-1.5">
                                                <div>
                                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-sm font-black tracking-tight bg-indigo-100/90 text-indigo-900 border border-indigo-200 shadow-2xs leading-snug break-words">
                                                        {{ $course->name }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="inline-block px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-slate-100 text-slate-600 border border-slate-200/80">
                                                        {{ $course->code }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- 2. Faculty Enrolled Count -->
                                        <td class="px-4 py-4 text-xs text-center">
                                            <button type="button"
                                                    onclick="viewCourseEnrolledDetails({{ $course->id }}, 'faculty')"
                                                    title="View enrolled faculty for {{ $course->code }}"
                                                    id="course-faculty-badge-{{ $course->id }}"
                                                    data-count="{{ $course->faculty_count }}"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 transition-colors cursor-pointer">
                                                <span>{{ $course->faculty_count }}</span>
                                                <span>Faculty</span>
                                            </button>
                                        </td>

                                        <!-- 3. Students Enrolled Count -->
                                        <td class="px-4 py-4 text-xs text-center">
                                            <button type="button"
                                                    onclick="viewCourseEnrolledDetails({{ $course->id }}, 'students')"
                                                    title="View enrolled students for {{ $course->code }}"
                                                    id="course-students-badge-{{ $course->id }}"
                                                    data-count="{{ $course->students_count }}"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 transition-colors cursor-pointer">
                                                <span>{{ $course->students_count }}</span>
                                                <span>{{ $course->students_count === 1 ? 'Student' : 'Students' }}</span>
                                            </button>
                                        </td>

                                        <!-- 4. Actions -->
                                        <td class="px-6 py-4 text-xs text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <button type="button"
                                                        onclick="openCourseDetailsModal({{ $course->id }})"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg bg-sky-50 text-sky-600 border border-sky-200 hover:bg-sky-600 hover:text-white transition-colors cursor-pointer"
                                                        title="View Course & Enrollments">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                                </button>

                                                <button type="button"
                                                        onclick="openEditCourseModal({{ json_encode([
                                                            'id' => $course->id,
                                                            'code' => $course->code,
                                                            'name' => $course->name,
                                                            'status' => $course->status,
                                                        ]) }})"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-200 hover:bg-indigo-600 hover:text-white transition-colors cursor-pointer"
                                                        title="Edit Course">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                </button>

                                                <button type="button"
                                                        onclick="openDeleteCourseModal({{ $course->id }}, '{{ addslashes($course->code) }}', '{{ addslashes($course->name) }}', {{ $course->faculty_count }}, {{ $course->students_count }})"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-600 hover:text-white transition-colors cursor-pointer"
                                                        title="Delete Course">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="emptyCoursesRow">
                                        <td colspan="4" class="px-6 py-14 text-center">
                                            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto mb-3 border border-indigo-100">
                                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                            </div>
                                            <h3 class="text-sm font-extrabold text-slate-800">No Value Added Courses Created Yet</h3>
                                            <p class="text-xs text-slate-500 mt-1">Create your first Value Added Course to start enrolling faculty and students.</p>
                                            <button type="button"
                                                    onclick="openCreateCourseModal()"
                                                    class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer">
                                                <span>+ Create 1st Value Added Course</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforelse

                                <tr id="noMatchCoursesRow" class="hidden">
                                    <td colspan="4" class="px-6 py-12 text-center text-xs font-semibold text-slate-500">
                                        No courses match your search or filters.
                                        <button type="button" onclick="resetCourseFilters()" class="ml-1 text-indigo-600 font-bold hover:underline cursor-pointer">Reset Filters</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ================================================================ -->
                <!-- SECTION 2: ENROLL FACULTY (CHOOSE COURSE FIRST -> SEARCH BY NAME & EMP CODE) -->
                <!-- ================================================================ -->
                <div id="occSectionFaculty" class="hidden bg-white rounded-2xl border border-purple-200/80 shadow-2xs overflow-hidden">
                    <!-- Section Header -->
                    <div class="px-6 py-4 bg-gradient-to-r from-purple-700 via-indigo-700 to-indigo-800 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h2 class="text-base sm:text-lg font-extrabold">Enroll Faculty</h2>
                                <span id="facSectionEnrolledCount" class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-white text-purple-700">Select Course</span>
                            </div>
                            <p class="text-xs text-indigo-100 mt-0.5">Choose a Value Added Course first, then search by faculty name or Employee Code to enroll</p>
                        </div>

                        <button type="button"
                                onclick="goBackToPreviousSection()"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition-colors cursor-pointer shrink-0">
                            &larr; Back to Previous
                        </button>
                    </div>

                    @if($courses->isEmpty())
                        <div class="p-12 text-center">
                            <p class="text-sm font-bold text-slate-700">No Value Added Courses Available</p>
                            <p class="text-xs text-slate-500 mt-1">Create a Value Added Course first before enrolling faculty.</p>
                            <button type="button" onclick="openCreateCourseModal()" class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold cursor-pointer">
                                + Create Value Added Course
                            </button>
                        </div>
                    @else
                        <!-- Step 1: Search & Choose Course First -->
                        <div class="p-4 sm:p-5 bg-purple-50/50 border-b border-purple-100 space-y-2.5">
                            <label for="facCourseSearchInput" class="block text-xs font-extrabold uppercase tracking-wider text-purple-900">
                                Step 1: Choose Value Added Course <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="relative">
                                    <input type="text"
                                           id="facCourseSearchInput"
                                           oninput="filterCoursePicker('fac')"
                                           placeholder="Search course by code or name..."
                                           class="w-full text-xs py-2.5 pl-9 pr-3 bg-white text-slate-900 font-semibold rounded-xl border border-purple-200 shadow-2xs focus:ring-2 focus:ring-purple-500 outline-none">
                                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                                <select id="facCourseSelect"
                                        onchange="onFacultyCourseChange()"
                                        class="w-full text-xs py-2.5 pl-3.5 pr-8 bg-white text-slate-900 font-bold rounded-xl border border-purple-200 shadow-2xs focus:ring-2 focus:ring-purple-500 outline-none cursor-pointer">
                                    <option value="">-- Choose a Value Added Course --</option>
                                    @foreach($courses as $c)
                                        <option value="{{ $c->id }}" data-code="{{ strtolower($c->code) }}" data-name="{{ strtolower($c->name) }}">{{ $c->code }} &mdash; {{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div id="facCourseMatchResults" class="hidden flex flex-wrap gap-2 pt-1"></div>
                        </div>

                        <!-- Prompt Before Course Selection -->
                        <div id="facChoosePrompt" class="p-10 text-center">
                            <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                            </div>
                            <p class="text-sm font-extrabold text-slate-800">Choose a Value Added Course First</p>
                            <p class="text-xs text-slate-500 mt-1">Select a course from Step 1 above to search faculty by name or employee code and enroll them.</p>
                        </div>

                        <!-- Step 2: Faculty Search & Enrollment Workspace (Shown after choosing course) -->
                        <div id="facWorkspace" class="hidden">
                            <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                                <div class="relative flex-1 min-w-[240px]">
                                    <input type="text" id="facSearchInput" oninput="debouncedLoadFaculty()" placeholder="Search faculty by name or Employee Code..."
                                           class="w-full text-xs py-2.5 pl-9 pr-3 bg-white border border-slate-300 rounded-xl font-semibold focus:ring-2 focus:ring-purple-500 outline-none">
                                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span id="facMatchInfo" class="text-[11px] text-slate-500 font-semibold"></span>
                                    <button type="button" onclick="enrollSelectedFaculty()" id="enrollSelectedFacultyBtn" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer disabled:opacity-40">
                                        Enroll Selected Faculty
                                    </button>
                                </div>
                            </div>

                            <!-- Feedback Banner -->
                            <div id="facSectionAlert" class="hidden mx-4 mt-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold"></div>

                            <!-- Candidate List -->
                            <div id="facListContainer" class="p-4 space-y-2 max-h-[540px] overflow-y-auto">
                                <div class="text-center py-8 text-xs text-slate-400">Loading faculty...</div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- ================================================================ -->
                <!-- SECTION 3: ENROLL STUDENTS (CHOOSE COURSE FIRST) -->
                <!-- ================================================================ -->
                <div id="occSectionStudents" class="hidden bg-white rounded-2xl border border-sky-200/80 shadow-2xs overflow-hidden">
                    <!-- Section Header -->
                    <div class="px-6 py-4 bg-gradient-to-r from-sky-600 via-blue-700 to-indigo-700 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h2 class="text-base sm:text-lg font-extrabold">Enroll Students</h2>
                                <span id="stuSectionEnrolledCount" class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-white text-blue-700">Select Course</span>
                            </div>
                            <p class="text-xs text-sky-100 mt-0.5">Choose a Value Added Course first to enroll or remove students</p>
                        </div>

                        <button type="button"
                                onclick="goBackToPreviousSection()"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition-colors cursor-pointer shrink-0">
                            &larr; Back to Previous
                        </button>
                    </div>

                    @if($courses->isEmpty())
                        <div class="p-12 text-center">
                            <p class="text-sm font-bold text-slate-700">No Value Added Courses Available</p>
                            <p class="text-xs text-slate-500 mt-1">Create a Value Added Course first before enrolling students.</p>
                            <button type="button" onclick="openCreateCourseModal()" class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold cursor-pointer">
                                + Create Value Added Course
                            </button>
                        </div>
                    @else
                        <!-- Step 1: Search & Choose Course First -->
                        <div class="p-4 sm:p-5 bg-sky-50/50 border-b border-sky-100 space-y-2.5">
                            <label for="stuCourseSearchInput" class="block text-xs font-extrabold uppercase tracking-wider text-sky-900">
                                Step 1: Choose Value Added Course <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="relative">
                                    <input type="text"
                                           id="stuCourseSearchInput"
                                           oninput="filterCoursePicker('stu')"
                                           placeholder="Search course by code or name..."
                                           class="w-full text-xs py-2.5 pl-9 pr-3 bg-white text-slate-900 font-semibold rounded-xl border border-sky-200 shadow-2xs focus:ring-2 focus:ring-sky-500 outline-none">
                                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                                <select id="stuCourseSelect"
                                        onchange="onStudentCourseChange()"
                                        class="w-full text-xs py-2.5 pl-3.5 pr-8 bg-white text-slate-900 font-bold rounded-xl border border-sky-200 shadow-2xs focus:ring-2 focus:ring-sky-500 outline-none cursor-pointer">
                                    <option value="">-- Choose a Value Added Course --</option>
                                    @foreach($courses as $c)
                                        <option value="{{ $c->id }}" data-code="{{ strtolower($c->code) }}" data-name="{{ strtolower($c->name) }}">{{ $c->code }} &mdash; {{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div id="stuCourseMatchResults" class="hidden flex flex-wrap gap-2 pt-1"></div>
                        </div>

                        <!-- Prompt Before Course Selection -->
                        <div id="stuChoosePrompt" class="p-10 text-center">
                            <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                            </div>
                            <p class="text-sm font-extrabold text-slate-800">Choose a Value Added Course First</p>
                            <p class="text-xs text-slate-500 mt-1">Select a course from Step 1 above to search or bulk-enroll students.</p>
                        </div>

                        <!-- Step 2: Student Search & Enrollment Workspace (Shown after choosing course) -->
                        <div id="stuWorkspace" class="hidden">
                            <!-- Mode Selector Buttons -->
                            <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center gap-3">
                                <button type="button" id="stuTabBrowseBtn" onclick="switchStudentPaneTab('browse')"
                                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold bg-blue-600 text-white border-2 border-blue-600 shadow-md shadow-blue-600/20 transition-all cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    <span>Browse &amp; Select Students</span>
                                </button>
                                <button type="button" id="stuTabBulkBtn" onclick="switchStudentPaneTab('bulk')"
                                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold bg-white text-slate-700 border-2 border-slate-300 hover:border-blue-400 hover:bg-blue-50/50 hover:text-blue-700 shadow-2xs transition-all cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                    <span>Bulk Enroll by Register Numbers</span>
                                </button>
                            </div>

                            <!-- Feedback Banner -->
                            <div id="stuSectionAlert" class="hidden mx-4 mt-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold"></div>

                            <!-- TAB 1: Browse & Select -->
                            <div id="stuBrowsePane">
                            <div class="p-4 bg-slate-50 border-b border-slate-200 space-y-3">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <div class="relative flex-1 min-w-[220px]">
                                        <input type="text" id="stuSearchInput" oninput="debouncedLoadStudents()" placeholder="Search by Register No, student name, or email..."
                                               class="w-full text-xs py-2.5 pl-8 pr-3 bg-white border border-slate-300 rounded-xl font-semibold focus:ring-2 focus:ring-blue-500 outline-none">
                                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </div>
                                    <select id="stuDeptFilter" onchange="loadStudentCandidates()" class="text-xs py-2.5 pl-3 pr-7 bg-white border border-slate-300 rounded-xl font-bold max-w-[240px] cursor-pointer">
                                        <option value="all">All Departments</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->code }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="flex items-center gap-3 shrink-0">
                                        <span id="stuMatchInfo" class="text-[11px] text-slate-500 font-semibold"></span>
                                        <button type="button" onclick="enrollSelectedStudents()" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-xs cursor-pointer">
                                            Enroll Selected Students
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div id="stuListContainer" class="p-4 space-y-2 max-h-[540px] overflow-y-auto">
                                <div class="text-center py-8 text-xs text-slate-400">Select a course to view students...</div>
                            </div>
                        </div>

                        <!-- TAB 2: Bulk Enroll (Excel Upload + Paste Register Numbers) -->
                        <div id="stuBulkPane" class="hidden p-6 space-y-6">
                            <!-- 2-Step Excel Sample Download + Upload -->
                            <div class="rounded-2xl border-2 border-sky-200 bg-gradient-to-br from-sky-50/80 via-white to-blue-50/50 p-5 sm:p-6 space-y-5">
                                <!-- Step 1: Download Sample -->
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-sky-200/70">
                                    <div class="flex items-start gap-3">
                                        <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white font-black text-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">1</span>
                                        <div>
                                            <h3 class="text-sm font-extrabold text-slate-900">Download Sample Excel Template</h3>
                                            <p class="text-xs text-slate-600 mt-0.5">This Excel file has only one column (<code class="px-1.5 py-0.5 bg-sky-50 rounded border border-sky-200 font-mono text-[11px] font-bold text-sky-800">register_number</code>). Fill in student register numbers and save it.</p>
                                        </div>
                                    </div>
                                    <a href="{{ route('interaction.one_credit_courses.students.sample_excel') }}"
                                       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-emerald-600/20 transition-all shrink-0 active:scale-95">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                        <span>Download Sample Excel (.xlsx)</span>
                                    </a>
                                </div>

                                <!-- Step 2: Select File & Upload -->
                                <div class="space-y-3">
                                    <div class="flex items-start gap-3">
                                        <span class="w-7 h-7 rounded-lg bg-blue-600 text-white font-black text-xs flex items-center justify-center shrink-0 mt-0.5 shadow-xs">2</span>
                                        <div>
                                            <h3 class="text-sm font-extrabold text-slate-900">Upload Filled Excel &amp; Enroll Students</h3>
                                            <p class="text-xs text-slate-600 mt-0.5">Choose your filled <span class="font-semibold text-slate-800">.xlsx</span>, <span class="font-semibold text-slate-800">.xls</span>, or <span class="font-semibold text-slate-800">.csv</span> file and click upload to enroll all matching students into the selected course.</p>
                                        </div>
                                    </div>

                                    <input type="file"
                                           id="bulkStudentExcelInput"
                                           accept=".xlsx,.xls,.csv"
                                           onchange="onBulkExcelFileSelected(this)"
                                           class="hidden">

                                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pl-0 sm:pl-10">
                                        <div onclick="document.getElementById('bulkStudentExcelInput').click()"
                                             class="flex-1 flex items-center justify-between gap-3 px-4 py-2.5 bg-white hover:bg-sky-50/60 border-2 border-dashed border-sky-300 hover:border-blue-500 rounded-xl transition-colors cursor-pointer">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-600 text-white text-xs font-bold shrink-0">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                    <span>Choose File</span>
                                                </span>
                                                <span id="bulkExcelFileLabel" class="text-xs font-semibold text-slate-500 truncate">No Excel file chosen yet (.xlsx, .xls, .csv)</span>
                                            </div>
                                            <button type="button"
                                                    id="bulkExcelClearBtn"
                                                    onclick="event.stopPropagation(); clearBulkExcelSelection()"
                                                    class="hidden px-2 py-1 rounded-md text-[11px] font-bold text-rose-600 hover:bg-rose-50 cursor-pointer shrink-0">
                                                Clear
                                            </button>
                                        </div>

                                        <button type="button"
                                                id="bulkExcelUploadBtn"
                                                onclick="submitBulkExcelEnrollment()"
                                                class="inline-flex items-center justify-center gap-2 px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-blue-600/20 transition-all cursor-pointer shrink-0 active:scale-95 disabled:opacity-60">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                            <span id="bulkExcelUploadBtnText">Upload &amp; Enroll Students</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Prominent Excel Upload Status / Result Card -->
                            <div id="stuBulkResultBox" class="hidden rounded-2xl border-2 p-5 space-y-4"></div>
                        </div>
                        </div>
                    @endif
                </div>

                <!-- ================================================================ -->
                <!-- SECTION 4: ENROLLED FACULTY / STUDENTS DETAILS VIEW (ON PAGE) -->
                <!-- ================================================================ -->
                <div id="occSectionEnrolledDetails" class="hidden bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <div id="enrolledViewHeader" class="px-6 py-4 bg-gradient-to-r from-purple-700 via-indigo-700 to-indigo-800 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span id="enrolledViewCourseCode" class="px-2.5 py-0.5 rounded-lg text-[11px] font-mono font-bold bg-white/20 text-white border border-white/30"></span>
                                <h2 id="enrolledViewTitle" class="text-base sm:text-lg font-extrabold truncate">Enrolled Faculty Details</h2>
                                <span id="enrolledViewCountPill" class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-white text-purple-700">0 Enrolled</span>
                            </div>
                            <p id="enrolledViewCourseName" class="text-xs text-indigo-100 mt-0.5 truncate"></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            <button type="button"
                                    id="enrolledViewRemoveAllBtn"
                                    onclick="confirmRemoveAllEnrolledMembers()"
                                    class="hidden px-3.5 py-2 rounded-xl text-xs font-extrabold bg-rose-500 hover:bg-rose-600 text-white shadow-xs transition-colors cursor-pointer">
                                Remove All Faculty
                            </button>
                            <button type="button"
                                    id="enrolledViewAddMoreBtn"
                                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold bg-white text-slate-900 hover:bg-slate-100 shadow-xs transition-colors cursor-pointer">
                                + Enroll Faculty
                            </button>
                            <button type="button"
                                    onclick="goBackToPreviousSection()"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition-colors cursor-pointer">
                                &larr; Back to Previous
                            </button>
                        </div>
                    </div>

                    <!-- Search Bar inside Enrolled Members -->
                    <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                        <div class="relative flex-1 min-w-[220px] max-w-md">
                            <input type="text"
                                   id="enrolledViewSearchInput"
                                   oninput="renderEnrolledDetailsTable()"
                                   placeholder="Search by ID, name, department, or email..."
                                   class="w-full text-xs py-2.5 pl-9 pr-3 bg-white border border-slate-300 rounded-xl font-semibold focus:ring-2 focus:ring-indigo-500 outline-none">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <div id="enrolledViewSummary" class="text-xs font-semibold text-slate-500"></div>
                    </div>

                    <!-- Alert Banner -->
                    <div id="enrolledViewAlert" class="hidden mx-4 mt-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold"></div>

                    <!-- Table -->
                    <div class="w-full overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead id="enrolledViewTableHead"></thead>
                            <tbody id="enrolledViewTableBody" class="divide-y divide-slate-100 bg-white"></tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- ==================================================================== -->
    <!-- MODAL: CREATE VALUE ADDED COURSE -->
    <!-- ==================================================================== -->
    <div id="createCourseModal"
         onclick="if(event.target === this) closeOccModal('createCourseModal')"
         class="fixed inset-0 z-[150] hidden overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-4 sm:p-6 flex items-center justify-center">
        <div onclick="event.stopPropagation()"
             class="relative w-full max-w-xl my-auto bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-600 via-indigo-700 to-blue-700 text-white flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold">Create Value Added Course</h3>
                    <p class="text-xs text-indigo-100 mt-0.5">Add a new Value Added Course (Super Admin only)</p>
                </div>
                <button type="button" onclick="closeOccModal('createCourseModal')" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/25 flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('interaction.one_credit_courses.store') }}" class="p-6 space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Course Code <span class="text-rose-500">*</span></label>
                        <input type="text" name="code" required placeholder="e.g. OCC-101" value="{{ old('code') }}"
                               class="w-full px-3.5 py-2.5 text-sm font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:bg-white outline-none uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Credits</label>
                        <div class="w-full px-3.5 py-2.5 text-sm font-bold text-indigo-700 bg-indigo-50/70 border border-indigo-200 rounded-xl">
                            1 Credit
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Course Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="e.g. Industry Interaction on Generative AI" value="{{ old('name') }}"
                           class="w-full px-3.5 py-2.5 text-sm font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:bg-white outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Status <span class="text-rose-500">*</span></label>
                    <select name="status" class="w-full px-3.5 py-2.5 text-sm font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:bg-white outline-none">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" onclick="closeOccModal('createCourseModal')" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-600/20 cursor-pointer">Save Value Added Course</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================================================================== -->
    <!-- MODAL: EDIT VALUE ADDED COURSE -->
    <!-- ==================================================================== -->
    <div id="editCourseModal"
         onclick="if(event.target === this) closeOccModal('editCourseModal')"
         class="fixed inset-0 z-[150] hidden overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-4 sm:p-6 flex items-center justify-center">
        <div onclick="event.stopPropagation()"
             class="relative w-full max-w-xl my-auto bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-600 via-indigo-700 to-blue-700 text-white flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold">Edit Value Added Course</h3>
                    <p class="text-xs text-indigo-100 mt-0.5">Update course information</p>
                </div>
                <button type="button" onclick="closeOccModal('editCourseModal')" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/25 flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form id="editCourseForm" method="POST" action="" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Course Code <span class="text-rose-500">*</span></label>
                        <input type="text" id="editCode" name="code" required class="w-full px-3.5 py-2.5 text-sm font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:bg-white outline-none uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Credits</label>
                        <div class="w-full px-3.5 py-2.5 text-sm font-bold text-indigo-700 bg-indigo-50/70 border border-indigo-200 rounded-xl">
                            1 Credit
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Course Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="editName" name="name" required class="w-full px-3.5 py-2.5 text-sm font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:bg-white outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Status <span class="text-rose-500">*</span></label>
                    <select id="editStatus" name="status" class="w-full px-3.5 py-2.5 text-sm font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:bg-white outline-none">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" onclick="closeOccModal('editCourseModal')" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-600/20 cursor-pointer">Update Course</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================================================================== -->
    <!-- MODAL: DELETE VALUE ADDED COURSE -->
    <!-- ==================================================================== -->
    <div id="deleteCourseModal"
         onclick="if(event.target === this) closeOccModal('deleteCourseModal')"
         class="fixed inset-0 z-[160] hidden overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-4 sm:p-6 flex items-center justify-center">
        <div onclick="event.stopPropagation()"
             class="relative w-full max-w-md my-auto bg-white rounded-3xl shadow-2xl border border-slate-100 p-6 text-center">
            <div id="deleteCourseIconWrap" class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <h3 id="deleteCourseTitle" class="text-lg font-extrabold text-slate-900">Delete Value Added Course?</h3>
            <p id="deleteCourseLabel" class="text-sm font-bold text-indigo-700 mt-1"></p>
            <div id="deleteCourseBlockedBox" class="hidden mt-3 rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-left">
                <p id="deleteCourseBlockedCounts" class="text-xs font-extrabold text-amber-900"></p>
                <p id="deleteCourseBlockedHint" class="text-xs text-amber-800 mt-1 leading-relaxed"></p>
            </div>
            <p id="deleteCourseImpact" class="text-xs text-slate-500 mt-2 leading-relaxed"></p>

            <form id="deleteCourseForm" method="POST" action="" class="mt-5 flex items-center justify-center gap-3">
                @csrf
                @method('DELETE')
                <button type="button" id="deleteCourseCancelBtn" onclick="closeOccModal('deleteCourseModal')" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">Cancel</button>
                <button type="submit" id="deleteCourseConfirmBtn" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md shadow-rose-600/20 cursor-pointer">Yes, Delete</button>
            </form>
        </div>
    </div>

    <!-- ==================================================================== -->
    <!-- MODAL: CONFIRM REMOVE ENROLLED FACULTY / STUDENT -->
    <!-- ==================================================================== -->
    <div id="confirmRemoveEnrollmentModal"
         onclick="if(event.target === this) closeOccModal('confirmRemoveEnrollmentModal')"
         class="fixed inset-0 z-[165] hidden overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-4 sm:p-6 flex items-center justify-center">
        <div onclick="event.stopPropagation()"
             class="relative w-full max-w-md my-auto bg-white rounded-3xl shadow-2xl border border-slate-100 p-6 text-center">
            <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <h3 id="confirmRemoveTitle" class="text-lg font-extrabold text-slate-900">Remove from Course?</h3>
            <p id="confirmRemoveMemberLabel" class="text-sm font-bold text-indigo-700 mt-1"></p>
            <p id="confirmRemoveImpact" class="text-xs text-slate-500 mt-2 leading-relaxed"></p>

            <div class="mt-5 flex items-center justify-center gap-3">
                <button type="button" onclick="closeOccModal('confirmRemoveEnrollmentModal')" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">Cancel</button>
                <button type="button" id="confirmRemoveBtn" onclick="executeConfirmedRemoval()" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md shadow-rose-600/20 cursor-pointer">Yes, Remove</button>
            </div>
        </div>
    </div>

    <!-- ==================================================================== -->
    <!-- MODAL: COURSE DETAILS INSPECTOR -->
    <!-- ==================================================================== -->
    <div id="courseDetailsModal"
         onclick="if(event.target === this) closeOccModal('courseDetailsModal')"
         class="fixed inset-0 z-[150] hidden overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-4 sm:p-6 flex items-center justify-center">
        <div onclick="event.stopPropagation()"
             class="relative w-full max-w-3xl my-auto bg-white rounded-3xl shadow-2xl border border-slate-100 flex flex-col overflow-hidden max-h-[90vh]">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-600 via-indigo-700 to-purple-700 text-white flex items-center justify-between shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 id="detCourseName" class="text-base sm:text-lg font-black truncate">Course Details</h3>
                        <span id="detCourseCode" class="px-2.5 py-0.5 rounded-lg text-[11px] font-mono font-bold bg-white/20 text-white border border-white/30"></span>
                        <span id="detCourseStatus" class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-white text-indigo-700">Active</span>
                    </div>
                    <p id="detCourseMeta" class="text-xs text-indigo-100 mt-0.5 truncate"></p>
                </div>
                <button type="button" onclick="closeOccModal('courseDetailsModal')" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/25 flex items-center justify-center cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Enrolled Faculty Card -->
                    <div class="bg-purple-50/50 border border-purple-100 rounded-2xl p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase text-purple-800">Enrolled Faculty (<span id="detFacCount">0</span>)</span>
                        </div>
                        <div id="detFacList" class="space-y-2 max-h-56 overflow-y-auto text-xs"></div>
                    </div>

                    <!-- Enrolled Students Card -->
                    <div class="bg-sky-50/50 border border-sky-100 rounded-2xl p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase text-sky-800">Enrolled Students (<span id="detStuCount">0</span>)</span>
                        </div>
                        <div id="detStuList" class="space-y-2 max-h-56 overflow-y-auto text-xs"></div>
                    </div>
                </div>
            </div>

            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end shrink-0">
                <button type="button" onclick="closeOccModal('courseDetailsModal')" class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold cursor-pointer">Close</button>
            </div>
        </div>
    </div>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        let activeOccSection = 'courses';
        let previousOccSection = 'courses';
        let currentFacultyCourseId = null;
        let currentStudentCourseId = null;
        let facDebounceTimer = null;
        let stuDebounceTimer = null;

        function openOccModal(id) {
            const el = document.getElementById(id);
            if (el) {
                el.classList.remove('hidden');
                el.style.display = 'flex';
            }
        }

        function closeOccModal(id) {
            const el = document.getElementById(id);
            if (el) {
                el.classList.add('hidden');
                el.style.display = 'none';
            }
        }

        function openCreateCourseModal() {
            openOccModal('createCourseModal');
        }

        function openEditCourseModal(course) {
            document.getElementById('editCourseForm').action = `/interaction-course/one-credit-courses/${course.id}`;
            document.getElementById('editCode').value = course.code || '';
            document.getElementById('editName').value = course.name || '';
            document.getElementById('editStatus').value = course.status || 'active';
            openOccModal('editCourseModal');
        }

        function openDeleteCourseModal(id, code, name, facultyCount, studentsCount) {
            const facBadge = document.getElementById(`course-faculty-badge-${id}`);
            const stuBadge = document.getElementById(`course-students-badge-${id}`);
            const liveFacultyCount = facBadge && facBadge.dataset.count !== undefined
                ? parseInt(facBadge.dataset.count, 10)
                : Number(facultyCount || 0);
            const liveStudentsCount = stuBadge && stuBadge.dataset.count !== undefined
                ? parseInt(stuBadge.dataset.count, 10)
                : Number(studentsCount || 0);

            const form = document.getElementById('deleteCourseForm');
            const iconWrap = document.getElementById('deleteCourseIconWrap');
            const titleEl = document.getElementById('deleteCourseTitle');
            const labelEl = document.getElementById('deleteCourseLabel');
            const blockedBox = document.getElementById('deleteCourseBlockedBox');
            const blockedCounts = document.getElementById('deleteCourseBlockedCounts');
            const blockedHint = document.getElementById('deleteCourseBlockedHint');
            const impactEl = document.getElementById('deleteCourseImpact');
            const cancelBtn = document.getElementById('deleteCourseCancelBtn');
            const confirmBtn = document.getElementById('deleteCourseConfirmBtn');

            labelEl.innerText = `${code} — ${name}`;

            if (liveFacultyCount > 0 || liveStudentsCount > 0) {
                form.action = '';
                iconWrap.className = 'w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center mx-auto mb-4';
                titleEl.innerText = 'Cannot Delete Course';

                const parts = [];
                if (liveFacultyCount > 0) {
                    parts.push(`${liveFacultyCount} faculty ${liveFacultyCount === 1 ? 'member' : 'members'}`);
                }
                if (liveStudentsCount > 0) {
                    parts.push(`${liveStudentsCount} ${liveStudentsCount === 1 ? 'student' : 'students'}`);
                }
                const targetText = liveFacultyCount > 0 && liveStudentsCount > 0
                    ? 'faculty and students'
                    : (liveFacultyCount > 0 ? 'faculty' : 'students');

                blockedCounts.innerText = `Currently enrolled: ${parts.join(' and ')}.`;
                blockedHint.innerText = `This course cannot be deleted while ${targetText} are enrolled. Please unenroll all ${targetText} first before deleting this course.`;
                blockedBox.classList.remove('hidden');
                impactEl.classList.add('hidden');
                impactEl.innerText = '';

                confirmBtn.disabled = true;
                confirmBtn.classList.add('hidden');
                cancelBtn.innerText = 'Got It';
            } else {
                form.action = `/interaction-course/one-credit-courses/${id}`;
                iconWrap.className = 'w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center mx-auto mb-4';
                titleEl.innerText = 'Delete Value Added Course?';
                blockedBox.classList.add('hidden');
                impactEl.classList.remove('hidden');
                impactEl.innerText = 'No faculty or students are currently enrolled. This action will permanently remove the course.';

                confirmBtn.disabled = false;
                confirmBtn.classList.remove('hidden');
                cancelBtn.innerText = 'Cancel';
            }

            openOccModal('deleteCourseModal');
        }

        // ==========================================
        // SECTION SWITCHER (COURSES / FACULTY / STUDENTS)
        // ==========================================
        function switchOccSection(section) {
            if (activeOccSection && activeOccSection !== section) {
                previousOccSection = activeOccSection;
            }
            activeOccSection = section;

            const sections = {
                courses: document.getElementById('occSectionCourses'),
                faculty: document.getElementById('occSectionFaculty'),
                students: document.getElementById('occSectionStudents'),
                enrolledView: document.getElementById('occSectionEnrolledDetails'),
            };
            const kpiCards = {
                courses: document.getElementById('kpiCardCourses'),
                faculty: document.getElementById('kpiCardFaculty'),
                students: document.getElementById('kpiCardStudents'),
            };

            Object.entries(sections).forEach(([key, el]) => {
                if (el) el.classList.toggle('hidden', key !== section);
            });

            if (kpiCards.courses) {
                kpiCards.courses.className = section === 'courses'
                    ? 'bg-white rounded-2xl border-2 border-indigo-500 ring-2 ring-indigo-100 p-5 shadow-2xs flex items-center justify-between gap-3 transition-all cursor-pointer hover:shadow-md'
                    : 'bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-center justify-between gap-3 transition-all cursor-pointer hover:border-indigo-300 hover:shadow-md';
            }
            if (kpiCards.faculty) {
                kpiCards.faculty.className = section === 'faculty'
                    ? 'bg-white rounded-2xl border-2 border-purple-500 ring-2 ring-purple-100 p-5 shadow-2xs flex items-center justify-between gap-3 transition-all cursor-pointer hover:shadow-md'
                    : 'bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-center justify-between gap-3 transition-all cursor-pointer hover:border-purple-300 hover:shadow-md';
            }
            if (kpiCards.students) {
                kpiCards.students.className = section === 'students'
                    ? 'bg-white rounded-2xl border-2 border-sky-500 ring-2 ring-sky-100 p-5 shadow-2xs flex items-center justify-between gap-3 transition-all cursor-pointer hover:shadow-md'
                    : 'bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex items-center justify-between gap-3 transition-all cursor-pointer hover:border-sky-300 hover:shadow-md';
            }

            if (section === 'faculty' && currentFacultyCourseId) {
                loadFacultyCandidates();
            } else if (section === 'students' && currentStudentCourseId) {
                loadStudentCandidates();
            }
        }

        function goBackToPreviousSection() {
            const target = (previousOccSection && previousOccSection !== activeOccSection) ? previousOccSection : 'courses';
            switchOccSection(target);
        }

        function filterCoursePicker(prefix) {
            const searchInput = document.getElementById(`${prefix}CourseSearchInput`);
            const select = document.getElementById(`${prefix}CourseSelect`);
            const matchBox = document.getElementById(`${prefix}CourseMatchResults`);
            if (!select) return;

            const query = (searchInput?.value || '').trim().toLowerCase();
            const currentVal = select.value;
            const matches = [];
            let firstOption = null;

            Array.from(select.options).forEach(opt => {
                if (!opt.value) {
                    firstOption = opt;
                    opt.hidden = false;
                    return;
                }
                const code = (opt.dataset.code || '').toLowerCase();
                const name = (opt.dataset.name || '').toLowerCase();
                const isMatch = !query || code.includes(query) || name.includes(query);
                opt.hidden = !isMatch;
                if (isMatch) {
                    matches.push({ id: opt.value, label: opt.textContent });
                }
            });

            if (firstOption) {
                firstOption.textContent = query
                    ? `-- ${matches.length} Matching ${matches.length === 1 ? 'Course' : 'Courses'} --`
                    : '-- Choose a Value Added Course --';
            }

            if (currentVal && select.selectedOptions[0]?.hidden) {
                select.value = '';
                if (prefix === 'fac') {
                    onFacultyCourseChange();
                } else {
                    onStudentCourseChange();
                }
            }

            if (!matchBox) return;
            if (!query) {
                matchBox.innerHTML = '';
                matchBox.classList.add('hidden');
                return;
            }

            matchBox.classList.remove('hidden');
            if (!matches.length) {
                matchBox.innerHTML = '<span class="text-xs font-semibold text-rose-600">No course matches your search.</span>';
                return;
            }

            const btnTheme = prefix === 'fac'
                ? 'bg-white hover:bg-purple-600 hover:text-white text-purple-800 border-purple-200'
                : 'bg-white hover:bg-sky-600 hover:text-white text-sky-800 border-sky-200';

            matchBox.innerHTML = matches.slice(0, 8).map(m => `
                <button type="button"
                        onclick="selectCourseFromSearch('${prefix}', '${m.id}')"
                        class="px-3 py-1.5 rounded-lg border text-xs font-bold shadow-2xs transition-colors cursor-pointer ${btnTheme}">
                    ${escapeHtml(m.label)}
                </button>
            `).join('');
        }

        function selectCourseFromSearch(prefix, courseId) {
            const select = document.getElementById(`${prefix}CourseSelect`);
            const matchBox = document.getElementById(`${prefix}CourseMatchResults`);
            if (select) {
                select.value = String(courseId);
                if (prefix === 'fac') {
                    onFacultyCourseChange();
                } else {
                    onStudentCourseChange();
                }
            }
            if (matchBox) matchBox.classList.add('hidden');
        }

        function openFacultySection(courseId) {
            const courseSearch = document.getElementById('facCourseSearchInput');
            if (courseSearch) courseSearch.value = '';
            filterCoursePicker('fac');
            const select = document.getElementById('facCourseSelect');
            if (select) {
                select.value = courseId ? String(courseId) : '';
                currentFacultyCourseId = select.value || null;
            } else {
                currentFacultyCourseId = courseId ? String(courseId) : null;
            }
            const alertBox = document.getElementById('facSectionAlert');
            if (alertBox) alertBox.classList.add('hidden');
            const searchInput = document.getElementById('facSearchInput');
            if (searchInput) searchInput.value = '';
            const statusFilter = document.getElementById('facStatusFilter');
            if (statusFilter) statusFilter.value = 'all';
            syncFacultyWorkspaceState();
            switchOccSection('faculty');
        }

        function openStudentsSection(courseId) {
            const courseSearch = document.getElementById('stuCourseSearchInput');
            if (courseSearch) courseSearch.value = '';
            filterCoursePicker('stu');
            const select = document.getElementById('stuCourseSelect');
            if (select) {
                select.value = courseId ? String(courseId) : '';
                currentStudentCourseId = select.value || null;
            } else {
                currentStudentCourseId = courseId ? String(courseId) : null;
            }
            const alertBox = document.getElementById('stuSectionAlert');
            if (alertBox) alertBox.classList.add('hidden');
            const bulkResultBox = document.getElementById('stuBulkResultBox');
            if (bulkResultBox) bulkResultBox.classList.add('hidden');
            const searchInput = document.getElementById('stuSearchInput');
            if (searchInput) searchInput.value = '';
            const statusFilter = document.getElementById('stuStatusFilter');
            if (statusFilter) statusFilter.value = 'all';
            syncStudentWorkspaceState();
            switchOccSection('students');
        }

        function syncFacultyWorkspaceState() {
            const hasCourse = Boolean(currentFacultyCourseId);
            const prompt = document.getElementById('facChoosePrompt');
            const workspace = document.getElementById('facWorkspace');
            const countPill = document.getElementById('facSectionEnrolledCount');
            if (prompt) prompt.classList.toggle('hidden', hasCourse);
            if (workspace) workspace.classList.toggle('hidden', !hasCourse);
            if (!hasCourse && countPill) countPill.innerText = 'Select Course';
        }

        function syncStudentWorkspaceState() {
            const hasCourse = Boolean(currentStudentCourseId);
            const prompt = document.getElementById('stuChoosePrompt');
            const workspace = document.getElementById('stuWorkspace');
            const countPill = document.getElementById('stuSectionEnrolledCount');
            if (prompt) prompt.classList.toggle('hidden', hasCourse);
            if (workspace) workspace.classList.toggle('hidden', !hasCourse);
            if (!hasCourse && countPill) countPill.innerText = 'Select Course';
        }

        function onFacultyCourseChange() {
            currentFacultyCourseId = document.getElementById('facCourseSelect')?.value || null;
            const alertBox = document.getElementById('facSectionAlert');
            if (alertBox) alertBox.classList.add('hidden');
            syncFacultyWorkspaceState();
            if (currentFacultyCourseId) {
                loadFacultyCandidates();
                document.getElementById('facSearchInput')?.focus();
            }
        }

        function onStudentCourseChange() {
            currentStudentCourseId = document.getElementById('stuCourseSelect')?.value || null;
            const alertBox = document.getElementById('stuSectionAlert');
            if (alertBox) alertBox.classList.add('hidden');
            const bulkResultBox = document.getElementById('stuBulkResultBox');
            if (bulkResultBox) bulkResultBox.classList.add('hidden');
            syncStudentWorkspaceState();
            if (currentStudentCourseId) {
                loadStudentCandidates();
            }
        }

        // ==========================================
        // COURSES CARDS & TABLE VIEW + FILTERING
        // ==========================================
        function setOccDirectoryViewMode(mode) {
            const cardsWrap = document.getElementById('coursesCardsWrapper');
            const tableWrap = document.getElementById('coursesTableWrapper');
            const btnCards = document.getElementById('occViewBtnCards');
            const btnTable = document.getElementById('occViewBtnTable');
            const isCards = mode !== 'table';

            if (cardsWrap) cardsWrap.classList.toggle('hidden', !isCards);
            if (tableWrap) tableWrap.classList.toggle('hidden', isCards);

            const activeCls = 'px-3 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 transition-all cursor-pointer flex items-center gap-1.5';
            const inactiveCls = 'px-3 py-1 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 border border-transparent transition-all cursor-pointer flex items-center gap-1.5';
            if (btnCards) btnCards.className = isCards ? activeCls : inactiveCls;
            if (btnTable) btnTable.className = !isCards ? activeCls : inactiveCls;
        }

        function filterCoursesTable() {
            const search = (document.getElementById('courseSearchInput')?.value || '').trim().toLowerCase();
            const status = (document.getElementById('courseStatusFilter')?.value || 'all').toLowerCase();
            const rows = document.querySelectorAll('.occ-course-row');
            const cards = document.querySelectorAll('.occ-course-card');
            const total = Math.max(rows.length, cards.length);
            let visible = 0;

            const matchesFilter = (el) => {
                const matchSearch = !search || (el.dataset.code || '').includes(search) || (el.dataset.name || '').includes(search);
                const matchStatus = status === 'all' || (el.dataset.status || '') === status;
                return matchSearch && matchStatus;
            };

            rows.forEach(row => {
                const ok = matchesFilter(row);
                row.style.display = ok ? '' : 'none';
                if (ok) visible++;
            });

            let visibleCards = 0;
            cards.forEach(card => {
                const ok = matchesFilter(card);
                card.style.display = ok ? '' : 'none';
                if (ok) visibleCards++;
            });
            if (cards.length > 0) visible = visibleCards;

            const noMatch = document.getElementById('noMatchCoursesRow');
            if (noMatch) noMatch.classList.toggle('hidden', visible > 0 || total === 0);
            const noMatchCards = document.getElementById('noMatchCoursesCards');
            if (noMatchCards) noMatchCards.classList.toggle('hidden', visibleCards > 0 || total === 0);

            const resetBtn = document.getElementById('courseResetBtn');
            const active = search.length > 0 || status !== 'all';
            if (resetBtn) {
                resetBtn.classList.toggle('opacity-40', !active);
                resetBtn.classList.toggle('pointer-events-none', !active);
            }

            const summary = document.getElementById('courseCountSummary');
            if (summary) {
                const unit = total === 1 ? 'course' : 'courses';
                summary.innerHTML = `Showing <span class="font-bold text-slate-900">${visible}</span> of ${total} ${unit}`;
            }
        }

        function resetCourseFilters() {
            document.getElementById('courseSearchInput').value = '';
            document.getElementById('courseStatusFilter').value = 'all';
            filterCoursesTable();
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function showSectionAlert(id, message, isError = false) {
            const box = document.getElementById(id);
            if (!box) return;
            box.innerText = message;
            box.className = 'mx-4 mt-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold ' +
                (isError ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200');
            box.classList.remove('hidden');
        }

        function updateFacultyCounts(courseId, courseCount, distinctCount) {
            const badge = document.getElementById(`course-faculty-badge-${courseId}`);
            if (badge) {
                badge.dataset.count = courseCount;
                badge.innerHTML = `<span>${courseCount}</span><span>Faculty</span>`;
            }
            const cardBadge = document.getElementById(`course-card-faculty-badge-${courseId}`);
            if (cardBadge) {
                cardBadge.innerHTML = `<span>${courseCount}</span><span>Faculty</span>`;
            }
            const sBadge = document.getElementById('facSectionEnrolledCount');
            if (sBadge) sBadge.innerText = `${courseCount} Enrolled`;
            if (typeof distinctCount === 'number') {
                const kpi = document.getElementById('kpiTotalFaculty');
                if (kpi) kpi.innerText = distinctCount;
            }
        }

        function updateStudentCounts(courseId, courseCount, distinctCount) {
            const badge = document.getElementById(`course-students-badge-${courseId}`);
            if (badge) {
                badge.dataset.count = courseCount;
                badge.innerHTML = `<span>${courseCount}</span><span>${courseCount === 1 ? 'Student' : 'Students'}</span>`;
            }
            const cardCount = document.getElementById(`course-card-students-count-${courseId}`);
            if (cardCount) {
                cardCount.innerText = String(courseCount);
            }
            const sBadge = document.getElementById('stuSectionEnrolledCount');
            if (sBadge) sBadge.innerText = `${courseCount} Enrolled`;
            if (typeof distinctCount === 'number') {
                const kpi = document.getElementById('kpiTotalStudents');
                if (kpi) kpi.innerText = distinctCount;
            }
        }

        // ==========================================
        // ENROLL FACULTY SECTION HANDLERS
        // ==========================================
        function debouncedLoadFaculty() {
            clearTimeout(facDebounceTimer);
            facDebounceTimer = setTimeout(loadFacultyCandidates, 220);
        }

        async function loadFacultyCandidates() {
            if (!currentFacultyCourseId) return;
            const search = encodeURIComponent(document.getElementById('facSearchInput')?.value.trim() || '');
            const container = document.getElementById('facListContainer');
            if (!container) return;

            try {
                const res = await fetch(`/interaction-course/one-credit-courses/${currentFacultyCourseId}/faculty?search=${search}&department_id=all&status=all`);
                const data = await res.json();
                updateFacultyCounts(currentFacultyCourseId, data.enrolled_count, data.distinct_faculty_count);
                document.getElementById('facMatchInfo').innerText = `Showing ${data.items.length} of ${data.total_matched} faculty`;

                if (!data.items.length) {
                    container.innerHTML = '<div class="text-center py-8 text-xs text-slate-400 font-semibold">No faculty found matching your filters.</div>';
                    return;
                }

                container.innerHTML = data.items.map(f => `
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl border ${f.is_enrolled ? 'bg-purple-50/60 border-purple-200' : 'bg-white border-slate-200'}">
                        <div class="flex items-center gap-3 min-w-0">
                            ${f.is_enrolled
                                ? '<span class="w-4 h-4 rounded bg-purple-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0">&#10003;</span>'
                                : `<input type="checkbox" class="fac-candidate-chk rounded border-slate-300 text-purple-600 focus:ring-purple-500 shrink-0" value="${f.id}">`
                            }
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-extrabold text-slate-900">${escapeHtml(f.name)}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px] font-bold">${escapeHtml(f.username)}</span>
                                </div>
                                <div class="text-[11px] text-slate-500 truncate">${escapeHtml(f.designation)} &bull; ${escapeHtml(f.department)}</div>
                            </div>
                        </div>
                        <div class="shrink-0">
                            ${f.is_enrolled
                                ? `<button type="button" onclick="confirmRemoveEnrollment(this)" data-source="facultySection" data-member-id="${f.id}" data-member-type="faculty" data-member-label="${escapeHtml(f.username + ' — ' + f.name)}" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 text-[11px] font-bold transition-colors cursor-pointer">Remove</button>`
                                : `<button type="button" onclick="enrollSingleFaculty(${f.id})" class="px-2.5 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-[11px] font-bold transition-colors cursor-pointer">Enroll</button>`
                            }
                        </div>
                    </div>
                `).join('');
            } catch (e) {
                container.innerHTML = '<div class="text-center py-8 text-xs text-rose-500 font-semibold">Failed to load faculty list.</div>';
            }
        }

        function toggleSelectAllFaculty(checked) {
            document.querySelectorAll('.fac-candidate-chk').forEach(cb => cb.checked = checked);
        }

        async function enrollSingleFaculty(facultyId) {
            await submitFacultyEnrollment([facultyId]);
        }

        async function enrollSelectedFaculty() {
            const ids = Array.from(document.querySelectorAll('.fac-candidate-chk:checked')).map(cb => parseInt(cb.value));
            if (!ids.length) {
                showSectionAlert('facSectionAlert', 'Please select at least one faculty member.', true);
                return;
            }
            await submitFacultyEnrollment(ids);
        }

        async function submitFacultyEnrollment(facultyIds) {
            try {
                const res = await fetch(`/interaction-course/one-credit-courses/${currentFacultyCourseId}/faculty/enroll`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ faculty_ids: facultyIds })
                });
                const data = await res.json();
                showSectionAlert('facSectionAlert', data.message || 'Faculty updated.', !res.ok || !data.success);
                if (res.ok && data.success) {
                    updateFacultyCounts(currentFacultyCourseId, data.enrolled_count, data.distinct_faculty_count);
                    await loadFacultyCandidates();
                }
            } catch (e) {
                showSectionAlert('facSectionAlert', 'Network error while enrolling faculty.', true);
            }
        }

        async function unenrollSingleFaculty(facultyId) {
            try {
                const res = await fetch(`/interaction-course/one-credit-courses/${currentFacultyCourseId}/faculty/${facultyId}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                });
                const data = await res.json();
                showSectionAlert('facSectionAlert', data.message || 'Faculty removed.', !res.ok || !data.success);
                if (res.ok && data.success) {
                    updateFacultyCounts(currentFacultyCourseId, data.enrolled_count, data.distinct_faculty_count);
                    await loadFacultyCandidates();
                }
            } catch (e) {
                showSectionAlert('facSectionAlert', 'Network error while removing faculty.', true);
            }
        }

        // ==========================================
        // ENROLL STUDENTS SECTION HANDLERS
        // ==========================================
        function switchStudentPaneTab(tab) {
            const browsePane = document.getElementById('stuBrowsePane');
            const bulkPane = document.getElementById('stuBulkPane');
            const browseBtn = document.getElementById('stuTabBrowseBtn');
            const bulkBtn = document.getElementById('stuTabBulkBtn');
            const activeCls = 'inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold bg-blue-600 text-white border-2 border-blue-600 shadow-md shadow-blue-600/20 transition-all cursor-pointer';
            const inactiveCls = 'inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold bg-white text-slate-700 border-2 border-slate-300 hover:border-blue-400 hover:bg-blue-50/50 hover:text-blue-700 shadow-2xs transition-all cursor-pointer';

            if (tab === 'bulk') {
                browsePane.classList.add('hidden');
                bulkPane.classList.remove('hidden');
                bulkBtn.className = activeCls;
                browseBtn.className = inactiveCls;
            } else {
                bulkPane.classList.add('hidden');
                browsePane.classList.remove('hidden');
                browseBtn.className = activeCls;
                bulkBtn.className = inactiveCls;
            }
        }

        function onBulkExcelFileSelected(input) {
            const label = document.getElementById('bulkExcelFileLabel');
            const clearBtn = document.getElementById('bulkExcelClearBtn');
            const file = input?.files?.[0];
            if (file) {
                if (label) {
                    label.innerText = file.name;
                    label.className = 'text-xs font-extrabold text-slate-900 truncate';
                }
                if (clearBtn) clearBtn.classList.remove('hidden');
            } else {
                clearBulkExcelSelection(false);
            }
        }

        function clearBulkExcelSelection(resetInput = true) {
            const input = document.getElementById('bulkStudentExcelInput');
            const label = document.getElementById('bulkExcelFileLabel');
            const clearBtn = document.getElementById('bulkExcelClearBtn');
            if (resetInput && input) input.value = '';
            if (label) {
                label.innerText = 'No Excel file chosen yet (.xlsx, .xls, .csv)';
                label.className = 'text-xs font-semibold text-slate-500 truncate';
            }
            if (clearBtn) clearBtn.classList.add('hidden');
        }

        function debouncedLoadStudents() {
            clearTimeout(stuDebounceTimer);
            stuDebounceTimer = setTimeout(loadStudentCandidates, 250);
        }

        async function loadStudentCandidates() {
            if (!currentStudentCourseId) return;
            const search = encodeURIComponent(document.getElementById('stuSearchInput')?.value.trim() || '');
            const dept = encodeURIComponent(document.getElementById('stuDeptFilter')?.value || 'all');
            const container = document.getElementById('stuListContainer');
            if (!container) return;

            try {
                const res = await fetch(`/interaction-course/one-credit-courses/${currentStudentCourseId}/students?search=${search}&department_id=${dept}&year=all&status=all`);
                const data = await res.json();
                updateStudentCounts(currentStudentCourseId, data.enrolled_count, data.distinct_students_count);
                document.getElementById('stuMatchInfo').innerText = `Showing ${data.items.length} of ${data.total_matched} students`;

                if (!data.items.length) {
                    container.innerHTML = '<div class="text-center py-8 text-xs text-slate-400 font-semibold">No students found matching your filters.</div>';
                    return;
                }

                container.innerHTML = data.items.map(s => `
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl border ${s.is_enrolled ? 'bg-sky-50/60 border-sky-200' : 'bg-white border-slate-200'}">
                        <div class="flex items-center gap-3 min-w-0">
                            ${s.is_enrolled
                                ? '<span class="w-4 h-4 rounded bg-sky-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0">&#10003;</span>'
                                : `<input type="checkbox" class="stu-candidate-chk rounded border-slate-300 text-blue-600 focus:ring-blue-500 shrink-0" value="${s.id}">`
                            }
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-mono text-[10px] font-bold">${escapeHtml(s.username)}</span>
                                    <span class="text-xs font-extrabold text-slate-900">${escapeHtml(s.name)}</span>
                                </div>
                                <div class="text-[11px] text-slate-500 truncate">${escapeHtml(s.department)}</div>
                            </div>
                        </div>
                        <div class="shrink-0">
                            ${s.is_enrolled
                                ? `<button type="button" onclick="confirmRemoveEnrollment(this)" data-source="studentSection" data-member-id="${s.id}" data-member-type="students" data-member-label="${escapeHtml(s.username + ' — ' + s.name)}" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 text-[11px] font-bold transition-colors cursor-pointer">Remove</button>`
                                : `<button type="button" onclick="enrollSingleStudent(${s.id})" class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold transition-colors cursor-pointer">Enroll</button>`
                            }
                        </div>
                    </div>
                `).join('');
            } catch (e) {
                container.innerHTML = '<div class="text-center py-8 text-xs text-rose-500 font-semibold">Failed to load students.</div>';
            }
        }

        function toggleSelectAllStudents(checked) {
            document.querySelectorAll('.stu-candidate-chk').forEach(cb => cb.checked = checked);
        }

        async function enrollSingleStudent(studentId) {
            await submitStudentEnrollment([studentId]);
        }

        async function enrollSelectedStudents() {
            const ids = Array.from(document.querySelectorAll('.stu-candidate-chk:checked')).map(cb => parseInt(cb.value));
            if (!ids.length) {
                showSectionAlert('stuSectionAlert', 'Please select at least one student.', true);
                return;
            }
            await submitStudentEnrollment(ids);
        }

        async function submitStudentEnrollment(studentIds) {
            try {
                const res = await fetch(`/interaction-course/one-credit-courses/${currentStudentCourseId}/students/enroll`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ student_ids: studentIds })
                });
                const data = await res.json();
                showSectionAlert('stuSectionAlert', data.message || 'Students updated.', !res.ok || !data.success);
                if (res.ok && data.success) {
                    updateStudentCounts(currentStudentCourseId, data.enrolled_count, data.distinct_students_count);
                    await loadStudentCandidates();
                }
            } catch (e) {
                showSectionAlert('stuSectionAlert', 'Network error while enrolling students.', true);
            }
        }

        function renderBulkExcelResult(resOk, data) {
            const box = document.getElementById('stuBulkResultBox');
            const alertBox = document.getElementById('stuSectionAlert');
            if (alertBox) alertBox.classList.add('hidden');
            const bulkResultBox = document.getElementById('stuBulkResultBox');
            if (bulkResultBox) bulkResultBox.classList.add('hidden');
            if (!box) return;

            const statusType = (!resOk || !data?.success)
                ? 'error'
                : (data.status_type || (data.not_found?.length ? 'partial' : 'success'));

            const themeMap = {
                success: {
                    wrapper: 'rounded-2xl border-2 border-emerald-300 bg-emerald-50/70 p-5 space-y-4',
                    badge: 'bg-emerald-600 text-white',
                    title: 'Enrollment Successful',
                    titleCls: 'text-emerald-900',
                    icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>',
                },
                partial: {
                    wrapper: 'rounded-2xl border-2 border-amber-300 bg-amber-50/70 p-5 space-y-4',
                    badge: 'bg-amber-600 text-white',
                    title: 'Partial Success — Some Register Numbers Failed',
                    titleCls: 'text-amber-900',
                    icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>',
                },
                warning: {
                    wrapper: 'rounded-2xl border-2 border-sky-300 bg-sky-50/70 p-5 space-y-4',
                    badge: 'bg-sky-600 text-white',
                    title: 'Already Enrolled',
                    titleCls: 'text-sky-900',
                    icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>',
                },
                error: {
                    wrapper: 'rounded-2xl border-2 border-rose-300 bg-rose-50/80 p-5 space-y-4',
                    badge: 'bg-rose-600 text-white',
                    title: 'Enrollment Failed',
                    titleCls: 'text-rose-900',
                    icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>',
                },
            };

            const theme = themeMap[statusType] || themeMap.error;
            box.className = theme.wrapper;

            const hasStats = typeof data?.total_uploaded === 'number';
            const notFound = Array.isArray(data?.not_found) ? data.not_found : [];
            const enrolledList = Array.isArray(data?.enrolled_list) ? data.enrolled_list : [];

            const statsHtml = hasStats ? `
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div class="bg-white rounded-xl border border-slate-200 px-3 py-2">
                        <div class="text-[10px] font-extrabold uppercase text-slate-400">Total in Excel</div>
                        <div class="text-lg font-black text-slate-900">${data.total_uploaded}</div>
                    </div>
                    <div class="bg-white rounded-xl border border-emerald-200 px-3 py-2">
                        <div class="text-[10px] font-extrabold uppercase text-emerald-600">Newly Enrolled</div>
                        <div class="text-lg font-black text-emerald-700">${data.newly_enrolled ?? 0}</div>
                    </div>
                    <div class="bg-white rounded-xl border border-sky-200 px-3 py-2">
                        <div class="text-[10px] font-extrabold uppercase text-sky-600">Already Enrolled</div>
                        <div class="text-lg font-black text-sky-700">${data.already_enrolled_count ?? 0}</div>
                    </div>
                    <div class="bg-white rounded-xl border border-rose-200 px-3 py-2">
                        <div class="text-[10px] font-extrabold uppercase text-rose-600">Failed / Not Found</div>
                        <div class="text-lg font-black text-rose-700">${data.not_found_count ?? notFound.length}</div>
                    </div>
                </div>` : '';

            const newlyEnrolledTotal = data?.newly_enrolled ?? enrolledList.length;
            const moreEnrolled = newlyEnrolledTotal > enrolledList.length ? newlyEnrolledTotal - enrolledList.length : 0;
            const enrolledHtml = enrolledList.length ? `
                <div class="bg-white rounded-xl border border-emerald-200 p-3.5 space-y-2">
                    <div class="text-xs font-extrabold text-emerald-800">Enrolled Students (${newlyEnrolledTotal})</div>
                    <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto">
                        ${enrolledList.map(s => `<span class="px-2 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-800"><span class="font-mono">${escapeHtml(s.username)}</span> &mdash; ${escapeHtml(s.name)}</span>`).join('')}
                        ${moreEnrolled > 0 ? `<span class="px-2 py-1 rounded-lg bg-slate-100 border border-slate-200 text-[11px] font-bold text-slate-700">+ ${moreEnrolled} more student(s) enrolled</span>` : ''}
                    </div>
                </div>` : '';

            const notFoundTotal = data?.not_found_count ?? notFound.length;
            const moreNotFound = notFoundTotal > notFound.length ? notFoundTotal - notFound.length : 0;
            const notFoundHtml = notFoundTotal ? `
                <div class="bg-white rounded-xl border border-rose-200 p-3.5 space-y-2">
                    <div class="text-xs font-extrabold text-rose-800">Failed — Register Numbers Not Found in Student Database (${notFoundTotal})</div>
                    <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto">
                        ${notFound.map(reg => `<span class="px-2 py-0.5 rounded-md bg-rose-50 border border-rose-200 font-mono text-[11px] font-bold text-rose-700">${escapeHtml(reg)}</span>`).join('')}
                        ${moreNotFound > 0 ? `<span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-bold text-slate-700">+ ${moreNotFound} more not found</span>` : ''}
                    </div>
                </div>` : '';

            box.innerHTML = `
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="w-8 h-8 rounded-xl ${theme.badge} flex items-center justify-center shrink-0 shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">${theme.icon}</svg>
                        </span>
                        <div>
                            <div class="text-sm font-black ${theme.titleCls}">${theme.title}</div>
                            <p class="text-xs font-semibold text-slate-700 mt-0.5">${escapeHtml(data?.message || 'Unable to process Excel upload.')}</p>
                        </div>
                    </div>
                    <button type="button" onclick="document.getElementById('stuBulkResultBox').classList.add('hidden')" class="text-xs font-bold text-slate-500 hover:text-slate-800 px-2 py-1 rounded-lg hover:bg-white/70 cursor-pointer shrink-0">&times; Dismiss</button>
                </div>
                ${statsHtml}
                ${enrolledHtml}
                ${notFoundHtml}
            `;

            box.classList.remove('hidden');
            box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        async function handleBulkEnrollResponse(res, data) {
            renderBulkExcelResult(res.ok, data);
            if (res.ok && data?.success) {
                updateStudentCounts(currentStudentCourseId, data.enrolled_count, data.distinct_students_count);
                await loadStudentCandidates();
            }
        }

        async function submitBulkExcelEnrollment() {
            const fileInput = document.getElementById('bulkStudentExcelInput');
            const file = fileInput?.files?.[0];
            if (!currentStudentCourseId) {
                renderBulkExcelResult(false, { success: false, message: 'Please choose a Value Added Course first in Step 1.' });
                return;
            }
            if (!file) {
                renderBulkExcelResult(false, { success: false, message: 'Please choose an Excel or CSV file first before clicking Upload & Enroll Students.' });
                return;
            }

            const btn = document.getElementById('bulkExcelUploadBtn');
            const btnText = document.getElementById('bulkExcelUploadBtnText');

            try {
                if (btn) btn.disabled = true;
                if (btnText) btnText.innerText = 'Uploading & Enrolling...';
                const fileBase64 = await new Promise((resolve, reject) => {
                    const reader = new FileReader();
                    reader.onload = () => resolve(reader.result);
                    reader.onerror = () => reject(new Error('Failed to read selected file.'));
                    reader.readAsDataURL(file);
                });

                const CHUNK_SIZE = 12000;
                const endpoint = `/interaction-course/one-credit-courses/${currentStudentCourseId}/students/bulk-excel`;
                const reqHeaders = {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                };

                let res = null;
                let data = null;

                if (fileBase64.length <= CHUNK_SIZE) {
                    res = await fetch(endpoint, {
                        method: 'POST',
                        headers: reqHeaders,
                        body: JSON.stringify({
                            file_base64: fileBase64,
                            file_name: file.name
                        })
                    });
                    try {
                        data = await res.json();
                    } catch (parseErr) {
                        data = { success: false, message: `Server returned an unexpected response (HTTP ${res.status}).` };
                    }
                } else {
                    const totalChunks = Math.ceil(fileBase64.length / CHUNK_SIZE);
                    const uploadId = `occ_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;

                    for (let i = 0; i < totalChunks; i++) {
                        if (btnText) {
                            btnText.innerText = i === totalChunks - 1
                                ? 'Processing & Enrolling...'
                                : `Uploading (${i + 1}/${totalChunks})...`;
                        }
                        const chunkData = fileBase64.slice(i * CHUNK_SIZE, (i + 1) * CHUNK_SIZE);
                        res = await fetch(endpoint, {
                            method: 'POST',
                            headers: reqHeaders,
                            body: JSON.stringify({
                                upload_id: uploadId,
                                chunk_index: i,
                                total_chunks: totalChunks,
                                chunk_data: chunkData,
                                file_name: file.name
                            })
                        });
                        try {
                            data = await res.json();
                        } catch (parseErr) {
                            data = { success: false, message: `Server returned an unexpected response (HTTP ${res.status}).` };
                            break;
                        }
                        if (!res.ok || !data?.success) {
                            break;
                        }
                    }
                }

                await handleBulkEnrollResponse(res, data);
                if (res.ok && data?.success) {
                    clearBulkExcelSelection(true);
                }
            } catch (e) {
                renderBulkExcelResult(false, { success: false, message: 'Network or file read error while uploading Excel. Please try again.' });
            } finally {
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerText = 'Upload & Enroll Students';
            }
        }

        async function unenrollSingleStudent(studentId) {
            try {
                const res = await fetch(`/interaction-course/one-credit-courses/${currentStudentCourseId}/students/${studentId}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                });
                const data = await res.json();
                showSectionAlert('stuSectionAlert', data.message || 'Student removed.', !res.ok || !data.success);
                if (res.ok && data.success) {
                    updateStudentCounts(currentStudentCourseId, data.enrolled_count, data.distinct_students_count);
                    await loadStudentCandidates();
                }
            } catch (e) {
                showSectionAlert('stuSectionAlert', 'Network error while removing student.', true);
            }
        }

        // ==========================================
        // COURSE DETAILS INSPECTOR MODAL
        // ==========================================
        async function openCourseDetailsModal(courseId) {
            openOccModal('courseDetailsModal');
            document.getElementById('detFacList').innerHTML = '<div class="text-slate-400">Loading...</div>';
            document.getElementById('detStuList').innerHTML = '<div class="text-slate-400">Loading...</div>';

            try {
                const res = await fetch(`/interaction-course/one-credit-courses/${courseId}/details`);
                const data = await res.json();
                document.getElementById('detCourseName').innerText = data.name;
                document.getElementById('detCourseCode').innerText = data.code;
                document.getElementById('detCourseStatus').innerText = data.status;
                document.getElementById('detCourseMeta').innerText = `${data.credits} Credit • Interaction Course`;

                document.getElementById('detFacCount').innerText = data.faculty_count;
                document.getElementById('detStuCount').innerText = data.students_count;

                document.getElementById('detFacList').innerHTML = data.faculty.length
                    ? data.faculty.map(f => `<div class="p-2 bg-white rounded-xl border border-purple-100"><div class="font-bold text-slate-900">${escapeHtml(f.name)}</div><div class="text-[11px] text-slate-500">${escapeHtml(f.username)} &bull; ${escapeHtml(f.department)}</div></div>`).join('')
                    : '<div class="text-slate-400 italic">No faculty enrolled yet.</div>';

                document.getElementById('detStuList').innerHTML = data.students.length
                    ? data.students.map(s => `<div class="p-2 bg-white rounded-xl border border-sky-100"><div class="font-bold text-slate-900">${escapeHtml(s.username)} — ${escapeHtml(s.name)}</div><div class="text-[11px] text-slate-500">${escapeHtml(s.department)}</div></div>`).join('')
                    : '<div class="text-slate-400 italic">No students enrolled yet.</div>';
            } catch (e) {
                document.getElementById('detFacList').innerHTML = '<div class="text-rose-500">Failed to load details.</div>';
                document.getElementById('detStuList').innerHTML = '';
            }
        }

        // ==========================================
        // ON-PAGE ENROLLED FACULTY / STUDENTS VIEWER
        // ==========================================
        let enrolledViewState = { courseId: null, type: 'faculty', course: null, items: [] };

        async function viewCourseEnrolledDetails(courseId, type) {
            enrolledViewState.courseId = courseId;
            enrolledViewState.type = type;
            enrolledViewState.items = [];

            const alertBox = document.getElementById('enrolledViewAlert');
            if (alertBox) alertBox.classList.add('hidden');
            const searchInput = document.getElementById('enrolledViewSearchInput');
            if (searchInput) searchInput.value = '';

            const isFaculty = type === 'faculty';
            const header = document.getElementById('enrolledViewHeader');
            const titleEl = document.getElementById('enrolledViewTitle');
            const countPill = document.getElementById('enrolledViewCountPill');
            const addMoreBtn = document.getElementById('enrolledViewAddMoreBtn');
            const removeAllBtn = document.getElementById('enrolledViewRemoveAllBtn');
            const tbody = document.getElementById('enrolledViewTableBody');

            if (header) {
                header.className = isFaculty
                    ? 'px-6 py-4 bg-gradient-to-r from-purple-700 via-indigo-700 to-indigo-800 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4'
                    : 'px-6 py-4 bg-gradient-to-r from-sky-600 via-blue-700 to-indigo-700 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4';
            }
            if (titleEl) titleEl.innerText = isFaculty ? 'Enrolled Faculty Details' : 'Enrolled Students Details';
            if (countPill) {
                countPill.className = isFaculty
                    ? 'px-2.5 py-0.5 rounded-full text-[11px] font-black bg-white text-purple-700'
                    : 'px-2.5 py-0.5 rounded-full text-[11px] font-black bg-white text-blue-700';
                countPill.innerText = 'Loading...';
            }
            if (addMoreBtn) {
                addMoreBtn.innerText = isFaculty ? '+ Enroll Faculty' : '+ Enroll Students';
                addMoreBtn.onclick = () => isFaculty ? openFacultySection(courseId) : openStudentsSection(courseId);
            }
            if (removeAllBtn) {
                removeAllBtn.innerText = isFaculty ? 'Remove All Faculty' : 'Remove All Students';
                removeAllBtn.classList.add('hidden');
            }
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-10 text-center text-xs text-slate-400 font-semibold">Loading enrolled details...</td></tr>';
            }

            switchOccSection('enrolledView');

            try {
                const res = await fetch(`/interaction-course/one-credit-courses/${courseId}/details`);
                const data = await res.json();
                enrolledViewState.course = data;
                enrolledViewState.items = isFaculty ? (data.faculty || []) : (data.students || []);

                document.getElementById('enrolledViewCourseCode').innerText = data.code || '';
                document.getElementById('enrolledViewCourseName').innerText = data.name || '';
                if (countPill) {
                    const cnt = enrolledViewState.items.length;
                    countPill.innerText = isFaculty
                        ? `${cnt} Faculty`
                        : `${cnt} ${cnt === 1 ? 'Student' : 'Students'}`;
                }
                updateEnrolledViewRemoveAllButton();

                renderEnrolledDetailsTable();
            } catch (e) {
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-10 text-center text-xs text-rose-500 font-semibold">Failed to load details. Please try again.</td></tr>';
                }
            }
        }

        function renderEnrolledDetailsTable() {
            const isFaculty = enrolledViewState.type === 'faculty';
            const query = (document.getElementById('enrolledViewSearchInput')?.value || '').trim().toLowerCase();
            const items = enrolledViewState.items || [];
            const filtered = items.filter(item => {
                if (!query) return true;
                return [item.username, item.name, item.department, item.designation, item.email, item.phone]
                    .some(v => String(v || '').toLowerCase().includes(query));
            });

            const thead = document.getElementById('enrolledViewTableHead');
            const tbody = document.getElementById('enrolledViewTableBody');
            const summary = document.getElementById('enrolledViewSummary');

            if (thead) {
                thead.innerHTML = isFaculty
                    ? `<tr class="border-b border-slate-200/80 bg-slate-50/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                           <th class="px-5 py-3">#</th>
                           <th class="px-4 py-3">Employee Code</th>
                           <th class="px-4 py-3">Faculty Name</th>
                           <th class="px-4 py-3">Designation</th>
                           <th class="px-4 py-3">Department</th>
                           <th class="px-4 py-3">Contact</th>
                           <th class="px-5 py-3 text-center">Action</th>
                       </tr>`
                    : `<tr class="border-b border-slate-200/80 bg-slate-50/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                           <th class="px-5 py-3">#</th>
                           <th class="px-4 py-3">Register No.</th>
                           <th class="px-4 py-3">Student Name</th>
                           <th class="px-4 py-3">Department</th>
                           <th class="px-4 py-3">Contact</th>
                           <th class="px-5 py-3 text-center">Action</th>
                       </tr>`;
            }

            if (summary) {
                const label = isFaculty ? 'faculty' : (items.length === 1 ? 'student' : 'students');
                summary.innerHTML = `Showing <span class="font-bold text-slate-900">${filtered.length}</span> of ${items.length} ${label}`;
            }

            if (!tbody) return;

            if (!items.length) {
                tbody.innerHTML = `<tr><td colspan="7" class="px-6 py-12 text-center text-xs text-slate-500 font-semibold">
                    ${isFaculty ? 'No faculty enrolled in this course yet.' : 'No students enrolled in this course yet.'}
                </td></tr>`;
                return;
            }

            if (!filtered.length) {
                tbody.innerHTML = `<tr><td colspan="7" class="px-6 py-10 text-center text-xs text-slate-500 font-semibold">No matching records found.</td></tr>`;
                return;
            }

            tbody.innerHTML = filtered.map((item, idx) => {
                const contactLines = [
                    item.email ? `<div class="text-slate-700">${escapeHtml(item.email)}</div>` : '',
                    item.phone ? `<div class="text-[11px] text-slate-500">${escapeHtml(item.phone)}</div>` : '',
                ].filter(Boolean).join('') || '<span class="text-slate-400">-</span>';

                if (isFaculty) {
                    return `
                        <tr class="hover:bg-purple-50/30 transition-colors text-xs">
                            <td class="px-5 py-3.5 font-bold text-slate-400">${idx + 1}</td>
                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 font-mono font-bold text-[11px]">${escapeHtml(item.username)}</span>
                            </td>
                            <td class="px-4 py-3.5 font-extrabold text-slate-900">${escapeHtml(item.name)}</td>
                            <td class="px-4 py-3.5 text-slate-600 font-medium">${escapeHtml(item.designation || 'Faculty')}</td>
                            <td class="px-4 py-3.5 text-slate-700 font-semibold">${escapeHtml(item.department || 'N/A')}</td>
                            <td class="px-4 py-3.5">${contactLines}</td>
                            <td class="px-5 py-3.5 text-center">
                                <button type="button"
                                        onclick="confirmRemoveEnrollment(this)"
                                        data-source="enrolledView"
                                        data-member-id="${item.id}"
                                        data-member-type="faculty"
                                        data-member-label="${escapeHtml(item.username + ' — ' + item.name)}"
                                        class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 text-[11px] font-bold transition-colors cursor-pointer">
                                    Remove
                                </button>
                            </td>
                        </tr>`;
                }

                return `
                    <tr class="hover:bg-sky-50/30 transition-colors text-xs">
                        <td class="px-5 py-3.5 font-bold text-slate-400">${idx + 1}</td>
                        <td class="px-4 py-3.5">
                            <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 font-mono font-bold text-[11px]">${escapeHtml(item.username)}</span>
                        </td>
                        <td class="px-4 py-3.5 font-extrabold text-slate-900">${escapeHtml(item.name)}</td>
                        <td class="px-4 py-3.5 text-slate-700 font-semibold">${escapeHtml(item.department || 'N/A')}</td>
                        <td class="px-4 py-3.5">${contactLines}</td>
                        <td class="px-5 py-3.5 text-center">
                            <button type="button"
                                    onclick="confirmRemoveEnrollment(this)"
                                    data-source="enrolledView"
                                    data-member-id="${item.id}"
                                    data-member-type="students"
                                    data-member-label="${escapeHtml(item.username + ' — ' + item.name)}"
                                    class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 text-[11px] font-bold transition-colors cursor-pointer">
                                Remove
                            </button>
                        </td>
                    </tr>`;
            }).join('');
        }

        let pendingRemovalState = null;

        function confirmRemoveEnrollment(btn) {
            const source = btn.dataset.source;
            const memberId = btn.dataset.memberId;
            const type = btn.dataset.memberType;
            const label = btn.dataset.memberLabel || '';

            let courseId = null;
            let courseLabel = 'this course';
            if (source === 'enrolledView') {
                courseId = enrolledViewState.courseId;
                if (enrolledViewState.course) {
                    courseLabel = `${enrolledViewState.course.code} — ${enrolledViewState.course.name}`;
                }
            } else if (source === 'facultySection') {
                courseId = currentFacultyCourseId;
                const sel = document.getElementById('facCourseSelect');
                if (sel && sel.selectedIndex >= 0) courseLabel = sel.options[sel.selectedIndex].textContent;
            } else if (source === 'studentSection') {
                courseId = currentStudentCourseId;
                const sel = document.getElementById('stuCourseSelect');
                if (sel && sel.selectedIndex >= 0) courseLabel = sel.options[sel.selectedIndex].textContent;
            }

            if (!courseId || !memberId) return;

            pendingRemovalState = { source, memberId, type, courseId };
            const isFaculty = type === 'faculty';
            document.getElementById('confirmRemoveTitle').innerText = isFaculty
                ? 'Remove Faculty from Course?'
                : 'Remove Student from Course?';
            document.getElementById('confirmRemoveMemberLabel').innerText = label;
            document.getElementById('confirmRemoveImpact').innerText = isFaculty
                ? `Are you sure you want to remove this faculty member from ${courseLabel}?`
                : `Are you sure you want to remove this student from ${courseLabel}?`;

            openOccModal('confirmRemoveEnrollmentModal');
        }

        function updateEnrolledViewRemoveAllButton() {
            const btn = document.getElementById('enrolledViewRemoveAllBtn');
            if (!btn) return;
            const cnt = (enrolledViewState.items || []).length;
            const isFaculty = enrolledViewState.type === 'faculty';
            btn.innerText = isFaculty ? 'Remove All Faculty' : 'Remove All Students';
            if (cnt > 0) {
                btn.classList.remove('hidden');
            } else {
                btn.classList.add('hidden');
            }
        }

        function confirmRemoveAllEnrolledMembers() {
            const { courseId, type, course, items } = enrolledViewState;
            const count = (items || []).length;
            if (!courseId || count === 0) return;

            const isFaculty = type === 'faculty';
            const courseLabel = course ? `${course.code} — ${course.name}` : 'this course';

            pendingRemovalState = { source: 'enrolledViewAll', memberId: null, type, courseId };
            document.getElementById('confirmRemoveTitle').innerText = isFaculty
                ? 'Remove All Faculty from Course?'
                : 'Remove All Students from Course?';
            document.getElementById('confirmRemoveMemberLabel').innerText = isFaculty
                ? `All ${count} Faculty Member(s)`
                : `All ${count} Enrolled Student(s)`;
            document.getElementById('confirmRemoveImpact').innerText = isFaculty
                ? `Are you sure you want to remove all ${count} faculty member(s) from ${courseLabel}?`
                : `Are you sure you want to remove all ${count} student(s) from ${courseLabel}?`;

            openOccModal('confirmRemoveEnrollmentModal');
        }

        async function executeConfirmedRemoval() {
            if (!pendingRemovalState) return;
            const { source, memberId } = pendingRemovalState;
            const btn = document.getElementById('confirmRemoveBtn');
            if (btn) btn.disabled = true;

            try {
                if (source === 'enrolledViewAll') {
                    await removeAllEnrolledMembersFromView();
                } else if (source === 'enrolledView') {
                    await removeEnrolledMemberFromView(memberId);
                } else if (source === 'facultySection') {
                    await unenrollSingleFaculty(memberId);
                } else if (source === 'studentSection') {
                    await unenrollSingleStudent(memberId);
                }
            } finally {
                if (btn) btn.disabled = false;
                pendingRemovalState = null;
                closeOccModal('confirmRemoveEnrollmentModal');
            }
        }

        async function removeAllEnrolledMembersFromView() {
            const { courseId, type } = enrolledViewState;
            if (!courseId) return;
            const isFaculty = type === 'faculty';
            const endpoint = isFaculty
                ? `/interaction-course/one-credit-courses/${courseId}/faculty`
                : `/interaction-course/one-credit-courses/${courseId}/students`;

            try {
                const res = await fetch(endpoint, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                });
                const data = await res.json();
                showSectionAlert('enrolledViewAlert', data.message || 'Removed all.', !res.ok || !data.success);
                if (res.ok && data.success) {
                    enrolledViewState.items = [];
                    const countPill = document.getElementById('enrolledViewCountPill');
                    if (countPill) {
                        countPill.innerText = isFaculty ? '0 Faculty' : '0 Students';
                    }
                    updateEnrolledViewRemoveAllButton();
                    if (isFaculty) {
                        updateFacultyCounts(courseId, data.enrolled_count, data.distinct_faculty_count);
                    } else {
                        updateStudentCounts(courseId, data.enrolled_count, data.distinct_students_count);
                    }
                    renderEnrolledDetailsTable();
                }
            } catch (e) {
                showSectionAlert('enrolledViewAlert', 'Network error while removing members.', true);
            }
        }

        async function removeEnrolledMemberFromView(memberId) {
            const { courseId, type } = enrolledViewState;
            if (!courseId) return;
            const isFaculty = type === 'faculty';
            const endpoint = isFaculty
                ? `/interaction-course/one-credit-courses/${courseId}/faculty/${memberId}`
                : `/interaction-course/one-credit-courses/${courseId}/students/${memberId}`;

            try {
                const res = await fetch(endpoint, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                });
                const data = await res.json();
                showSectionAlert('enrolledViewAlert', data.message || 'Removed.', !res.ok || !data.success);
                if (res.ok && data.success) {
                    enrolledViewState.items = enrolledViewState.items.filter(i => Number(i.id) !== Number(memberId));
                    const countPill = document.getElementById('enrolledViewCountPill');
                    if (countPill) {
                        countPill.innerText = isFaculty
                            ? `${data.enrolled_count} Faculty`
                            : `${data.enrolled_count} ${data.enrolled_count === 1 ? 'Student' : 'Students'}`;
                    }
                    if (isFaculty) {
                        updateFacultyCounts(courseId, data.enrolled_count, data.distinct_faculty_count);
                    } else {
                        updateStudentCounts(courseId, data.enrolled_count, data.distinct_students_count);
                    }
                    updateEnrolledViewRemoveAllButton();
                    renderEnrolledDetailsTable();
                }
            } catch (e) {
                showSectionAlert('enrolledViewAlert', 'Network error while removing member.', true);
            }
        }
    </script>

    @include('partials.occ_publish_review_modal')
</body>
</html>
