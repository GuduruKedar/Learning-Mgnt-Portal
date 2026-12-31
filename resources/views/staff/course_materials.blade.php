<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $course->name }} ({{ $course->code }}) - LMS Faculty Portal</title>
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/mobile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/main.css') }}?v={{ filemtime(public_path('css/main.css')) }}">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="{{ asset('js/main.js') }}"></script>
</head>
<body class="h-screen overflow-hidden flex bg-gray-50 text-gray-800">

    @include('partials.sidebar')

    <!-- Main Content wrapper -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <!-- Top Header -->
        <!-- Top Header -->
        @include('partials.top_header')

        <!-- Main Scrollable Content -->
        <main class="flex-1 overflow-y-auto px-4 sm:px-6 lg:px-8 py-6 bg-gray-50">
            @php
                $isOneCreditCourse = $isOneCreditCourse ?? false;
                $materialStoreRoute = $isOneCreditCourse
                    ? route('staff.one_credit_courses.materials.store', $course->id)
                    : route('staff.courses.materials.store', $course->id);
                $divisionStoreRoute = $isOneCreditCourse
                    ? route('staff.one_credit_courses.divisions.store', $course->id)
                    : route('staff.courses.divisions.store', $course->id);
                $createAssignmentRoute = $isOneCreditCourse
                    ? route('staff.assignments.create', ['one_credit_course_id' => $course->id])
                    : route('staff.assignments.create', ['course_id' => $course->id]);
                $subfolderCategories = \App\Models\CourseMaterial::buildDivisionCategories($materials, $customDivisions ?? collect());
                $occStepLabelByStepId = [];
                $occDivisionStepLabelMap = [];
                if ($isOneCreditCourse && isset($courseSteps)) {
                    foreach ($courseSteps as $stIdx => $stObj) {
                        $stNum = $stIdx + 1;
                        $rawStTitle = trim($stObj->title);
                        $cleanStLabel = preg_match('/^step\s*' . $stNum . '(?:\b|:|\s|-|—)/i', $rawStTitle)
                            ? $rawStTitle
                            : ('Step ' . $stNum . ': ' . $rawStTitle);
                        $occStepLabelByStepId[(int) $stObj->id] = $cleanStLabel;
                        foreach ($stObj->divisions as $sDiv) {
                            $occDivisionStepLabelMap[mb_strtolower(trim($sDiv->division_name))] = $cleanStLabel;
                        }
                    }
                }
            @endphp
            <div class="w-full space-y-6">

                <!-- Breadcrumbs & Quick Navigation -->
                <div class="flex items-center justify-between gap-4 flex-wrap">
                    <nav class="flex items-center gap-2 text-xs font-semibold text-gray-500">
                        @if(Auth::user()->role === 'sa' && $isOneCreditCourse)
                            <a href="{{ route('interaction.one_credit_courses.index') }}" class="inline-flex items-center gap-1.5 text-indigo-600 hover:text-indigo-800 bg-white px-3 py-1.5 rounded-lg border border-gray-200 shadow-2xs hover:shadow transition-all">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                                <span>Back to Value Added Courses</span>
                            </a>
                        @elseif(Auth::user()->role === 'admin' || Auth::user()->role === 'sa')
                            <a href="{{ route('academic.courses') }}" class="inline-flex items-center gap-1.5 text-indigo-600 hover:text-indigo-800 bg-white px-3 py-1.5 rounded-lg border border-gray-200 shadow-2xs hover:shadow transition-all">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                                <span>Back to Course List</span>
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-indigo-600 hover:text-indigo-800 bg-white px-3 py-1.5 rounded-lg border border-gray-200 shadow-2xs hover:shadow transition-all">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                                <span>Back to Dashboard</span>
                            </a>
                        @endif
                        <span class="text-gray-300">/</span>
                        <span class="text-gray-700 font-bold">{{ $course->code }}</span>
                        <span class="text-gray-300">&bull;</span>
                        <span class="text-gray-600 truncate max-w-xs">{{ $course->name }}</span>
                    </nav>

                    <div class="flex items-center gap-2">
                        @if(Auth::user()->role === 'sa' && $isOneCreditCourse)
                            <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-purple-50 text-purple-700 border border-purple-200 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                                Super Admin Value Added Course Hub
                            </span>
                        @elseif(Auth::user()->role === 'admin' || Auth::user()->role === 'sa')
                            <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                Coordinator Course Hub (All Faculty Materials)
                            </span>
                        @else
                            <span class="text-xs font-bold px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Assigned Course Hub
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Course Details Banner -->
                <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-gray-200/90 dark:border-[#273244] shadow-2xs p-6 sm:p-7 relative overflow-hidden">
                    <div class="relative space-y-3">
                        <!-- Course Metadata Badges -->
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-extrabold font-mono bg-indigo-600 text-white tracking-wider shadow-2xs">
                                {{ $course->code }}
                            </span>

                            @if($isOneCreditCourse)
                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800/60">
                                    Value Added Course
                                </span>
                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                                    {{ $course->credits ?? 1 }} Credit
                                </span>
                                @if(!empty($course->is_visible_to_students) && ($course->visibility_request_status ?? 'none') === 'pending')
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                                        Visible to Students &bull; Hide Pending Approval
                                    </span>
                                @elseif(!empty($course->is_visible_to_students))
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                                        Visible to Students
                                    </span>
                                @elseif(($course->visibility_request_status ?? 'none') === 'pending')
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/60">
                                        Pending Super Admin Approval
                                    </span>
                                @elseif(($course->visibility_request_status ?? 'none') === 'rejected')
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60">
                                        Hidden (Request Declined)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                                        Hidden from Students
                                    </span>
                                @endif
                                @if(!empty($course->academic_year) || !empty($course->semester))
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                                        <svg class="w-3.5 h-3.5 mr-1.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        {{ $course->academic_year ?: 'Open Program' }} &bull; Semester {{ $course->semester ?? 1 }}
                                    </span>
                                @endif
                            @else
                                @if($course->regulation)
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800/60">
                                        <svg class="w-3.5 h-3.5 mr-1.5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                        {{ $course->regulation->name }}
                                    </span>
                                @endif

                                <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                                    <svg class="w-3.5 h-3.5 mr-1.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    Year {{ $course->year ?? 1 }} &bull; Semester {{ $course->semester ?? 1 }}
                                </span>
                            @endif
                        </div>

                        <!-- Course Title & Department -->
                        <div>
                            <h1 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                                {{ $course->name }}
                            </h1>
                            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs sm:text-sm text-gray-600 dark:text-slate-400 font-medium">
                                @if($course->department)
                                    <span class="inline-flex items-center gap-1.5 text-gray-700 dark:text-slate-300 font-semibold">
                                        <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                        {{ $course->department->name }}
                                    </span>
                                @endif
                                @if($course->department && $course->department->school)
                                    <span class="text-gray-300 dark:text-slate-600">&bull;</span>
                                    <span class="inline-flex items-center gap-1.5 text-gray-500 dark:text-slate-400">
                                        <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path></svg>
                                        {{ $course->department->school->name }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Interactive Metric Cards Grid -->
                @php $courseSteps = $courseSteps ?? collect(); @endphp
                <div class="grid grid-cols-1 {{ $isOneCreditCourse ? 'md:grid-cols-4' : 'md:grid-cols-3' }} gap-4">
                    <!-- Course Materials Card -->
                    <button type="button" onclick="switchCourseTab('materials')" id="metric-card-materials" class="flex items-center gap-4 p-4 sm:p-5 rounded-2xl bg-white dark:bg-[#151B23] border border-gray-200 dark:border-[#273244] transition-all duration-200 text-left cursor-pointer group shadow-2xs hover:shadow course-metric-card">
                        <div class="w-12 h-12 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 shadow-2xs transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Course Materials</p>
                            <div class="mt-1 flex items-baseline gap-1.5 flex-wrap">
                                <span class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white leading-none stat-number">{{ $totalMaterialsCount }}</span>
                                <span class="text-xs font-medium text-gray-500 dark:text-slate-400 stat-subtext">({{ $filesCount }} files &bull; {{ $linksCount }} links)</span>
                            </div>
                        </div>
                    </button>

                    <!-- Assessments Metric Card -->
                    <button type="button" onclick="switchCourseTab('assignments')" id="metric-card-assignments" class="flex items-center gap-4 p-4 sm:p-5 rounded-2xl bg-white dark:bg-[#151B23] border border-gray-200 dark:border-[#273244] transition-all duration-200 text-left cursor-pointer group shadow-2xs hover:shadow course-metric-card">
                        <div class="w-12 h-12 rounded-xl bg-purple-50 dark:bg-purple-950/60 border border-purple-100 dark:border-purple-800/50 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 shadow-2xs transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-purple-600 dark:text-purple-400">Assessments</p>
                            <div class="mt-1 flex items-baseline gap-1.5 flex-wrap">
                                <span class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white leading-none stat-number">{{ $totalAssignmentsCount }}</span>
                                <span class="text-xs font-medium text-gray-500 dark:text-slate-400 stat-subtext">({{ $activeAssignmentsCount }} active)</span>
                            </div>
                        </div>
                    </button>

                    @if($isOneCreditCourse)
                    <!-- Course Structure (Steps) Metric Card -->
                    <button type="button" onclick="switchCourseTab('structure')" id="metric-card-structure" class="flex items-center gap-4 p-4 sm:p-5 rounded-2xl bg-white dark:bg-[#151B23] border border-gray-200 dark:border-[#273244] transition-all duration-200 text-left cursor-pointer group shadow-2xs hover:shadow course-metric-card">
                        <div class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-950/60 border border-amber-100 dark:border-amber-800/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 shadow-2xs transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-amber-600 dark:text-amber-400">Course Structure</p>
                            <div class="mt-1 flex items-baseline gap-1.5 flex-wrap">
                                <span class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white leading-none stat-number">{{ $courseSteps->count() }}</span>
                                <span class="text-xs font-medium text-gray-500 dark:text-slate-400 stat-subtext">Learning steps</span>
                            </div>
                        </div>
                    </button>
                    @endif

                    <!-- Students Metric Card -->
                    <button type="button" onclick="switchCourseTab('overview')" id="metric-card-overview" class="flex items-center gap-4 p-4 sm:p-5 rounded-2xl bg-white dark:bg-[#151B23] border border-gray-200 dark:border-[#273244] transition-all duration-200 text-left cursor-pointer group shadow-2xs hover:shadow course-metric-card">
                        <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-100 dark:border-emerald-800/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 shadow-2xs transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Enrolled Students</p>
                            <div class="mt-1 flex items-baseline gap-1.5 flex-wrap">
                                <span class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white leading-none stat-number">{{ $enrolledStudentsCount }}</span>
                                <span class="text-xs font-medium text-gray-500 dark:text-slate-400 stat-subtext">Active learners</span>
                            </div>
                        </div>
                    </button>
                </div>

                @if(session('success'))
                    <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl flex items-center shadow-xs">
                        <svg class="w-5 h-5 mr-3 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <p class="text-sm font-semibold">{{ session('success') }}</p>
                    </div>
                @endif
                
                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl shadow-xs">
                        <ul class="list-disc pl-5 text-sm space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- ========================================================= -->
                <!-- TAB PANEL 1: LEARNING MATERIALS                           -->
                <!-- ========================================================= -->
                <div id="course-panel-materials" role="tabpanel" aria-labelledby="course-tab-btn-materials" class="space-y-6">
                    
                    <!-- Materials Directory (Full Width & Professional) -->
                    <div class="course-materials-directory bg-white dark:bg-[#151B23] rounded-2xl shadow-2xs border border-gray-200/90 dark:border-[#273244] overflow-hidden flex flex-col">
                        <div class="course-materials-header px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-[#273244] bg-gray-50/80 dark:bg-[#151B23] flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-extrabold text-gray-900 dark:text-white tracking-tight">Learning Materials Directory</h3>
                                    <span id="materialsCountBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/60 transition-all">
                                        {{ $totalMaterialsCount }} Total
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Direct learning access for faculty and enrolled students</p>
                            </div>
                            
                            <!-- Live Search, Filter & Manage Materials Action Button -->
                            <div class="flex items-center flex-wrap sm:flex-nowrap gap-2 w-full lg:w-auto justify-start lg:justify-end">
                                <!-- Live Search Input -->
                                <div class="relative flex-1 sm:w-60 min-w-[160px]">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 dark:text-slate-500">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </div>
                                    <input type="text" 
                                           id="materialsSearchInput" 
                                           oninput="filterMaterialsLive()" 
                                           placeholder="Search title, format, division..." 
                                           class="h-10 block w-full pl-9 pr-8 border border-gray-200 dark:border-[#273244] hover:border-gray-300 dark:hover:border-slate-600 rounded-xl text-xs bg-white dark:bg-[#1C2430] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all shadow-2xs">
                                    <button type="button" 
                                            id="materialsSearchClearBtn" 
                                            onclick="clearMaterialsSearch()" 
                                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 dark:text-slate-400 hover:text-gray-600 dark:hover:text-slate-200 hidden cursor-pointer" 
                                            title="Clear Search">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                </div>

                                <!-- Live Type Filter Dropdown (Custom styled pill) -->
                                <div class="relative shrink-0">
                                    <select id="materialsTypeSelect" 
                                            onchange="filterMaterialsLive()" 
                                            style="-webkit-appearance: none; -moz-appearance: none; appearance: none; background-image: none;"
                                            class="h-10 appearance-none pl-3 pr-8 border border-gray-200 dark:border-[#273244] hover:border-gray-300 dark:hover:border-slate-600 bg-white dark:bg-[#1C2430] rounded-xl text-xs font-semibold text-gray-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all shadow-2xs cursor-pointer">
                                        <option value="">All Types</option>
                                        <option value="file">📄 Files</option>
                                        <option value="link">🔗 Links</option>
                                    </select>
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 dark:text-slate-400">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                    </div>
                                </div>

                                <!-- Reset Filters Button -->
                                <button type="button" 
                                        id="materialsResetFilterBtn" 
                                        onclick="resetAllMaterialFilters()" 
                                        class="hidden h-10 shrink-0 inline-flex items-center gap-1.5 px-3 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-rose-600 dark:text-rose-400 border border-rose-200/80 dark:border-rose-800/60 rounded-xl text-xs font-bold transition-all shadow-2xs cursor-pointer" 
                                        title="Reset Filters">
                                    <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                    <span>Reset</span>
                                </button>

                                <!-- Manage Materials Trigger Button -->
                                <button type="button" onclick="openManageMaterialsModal()" class="manage-materials-btn h-10 shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white text-xs sm:text-sm font-bold rounded-xl shadow-md hover:shadow-lg transition-all transform hover:-translate-y-0.5 cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                    <span class="whitespace-nowrap font-bold">Manage Materials</span>
                                </button>
                            </div>
                        </div>

                        @php
                            $groupedMaterials = [];
                            foreach ($subfolderCategories as $k => $c) {
                                $groupedMaterials[$k] = collect();
                            }
                            foreach ($materials as $mat) {
                                $cat = $mat->effective_division;
                                if (!isset($groupedMaterials[$cat])) {
                                    $groupedMaterials['Additional material']->push($mat);
                                } else {
                                    $groupedMaterials[$cat]->push($mat);
                                }
                            }
                        @endphp

                        <!-- Sub-Folder Navigation Bar (Segregation Tabs) -->
                        <div class="px-5 sm:px-6 py-3 bg-slate-50/80 dark:bg-[#1C2430]/70 border-b border-gray-200/80 dark:border-[#273244] flex items-center justify-between gap-3 overflow-x-auto no-scrollbar">
                            <div class="flex items-center gap-2 shrink-0" id="subfolderTabsContainer">
                                <button type="button" 
                                    onclick="selectSubfolder('all')" 
                                    id="subfolder-tab-all"
                                    data-subfolder-target="all"
                                    class="subfolder-tab-btn inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all bg-indigo-600 text-white shadow-2xs cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
                                    <span>All Divisions</span>
                                    <span class="tab-badge px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/20 text-white">{{ $totalMaterialsCount }}</span>
                                </button>

                                @foreach($subfolderCategories as $catKey => $catMeta)
                                    @php 
                                        $catCount = $groupedMaterials[$catKey]->count(); 
                                        $catSlug = Str::slug($catKey);
                                    @endphp
                                    @if($catCount > 0)
                                    <button type="button" 
                                        onclick="selectSubfolder('{{ $catSlug }}')" 
                                        id="subfolder-tab-{{ $catSlug }}"
                                        data-subfolder-target="{{ $catSlug }}"
                                        class="subfolder-tab-btn inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-700 dark:text-slate-300 hover:text-gray-900 dark:hover:text-white bg-white dark:bg-[#151B23] border border-gray-200 dark:border-[#273244] hover:border-gray-300 dark:hover:border-slate-600 transition-all shadow-2xs cursor-pointer">
                                        <span class="text-xs">{{ $catMeta['icon'] }}</span>
                                        <span>{{ $catMeta['short_name'] }}</span>
                                        <span class="tab-badge px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 dark:bg-[#1C2430] text-gray-700 dark:text-slate-300 border border-transparent dark:border-[#273244]">{{ $catCount }}</span>
                                    </button>
                                    @endif
                                @endforeach
                            </div>

                            <div class="flex items-center gap-2 shrink-0 flex-wrap sm:flex-nowrap">
                                <!-- Cards vs Table Layout Switcher -->
                                <div class="inline-flex p-1 bg-white dark:bg-[#151B23] rounded-xl border border-gray-200 dark:border-[#273244] shadow-2xs">
                                    <button type="button" onclick="setCourseMaterialsLayout('cards')" id="course-mat-btn-cards" class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/60 cursor-pointer flex items-center gap-1.5" title="Cards View">
                                        <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                                        <span>Cards</span>
                                    </button>
                                    <button type="button" onclick="setCourseMaterialsLayout('table')" id="course-mat-btn-table" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white transition-all cursor-pointer flex items-center gap-1.5" title="Table View">
                                        <svg class="w-3.5 h-3.5 text-gray-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                        <span>Table</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="p-5 sm:p-6 bg-gray-50/50 dark:bg-[#0D1117]/60 flex-1 space-y-6" id="materialsCardsContainer">
                            @if($totalMaterialsCount === 0)
                                <div class="py-16 px-6 text-center bg-white dark:bg-[#151B23] border border-gray-100 dark:border-[#273244] rounded-2xl shadow-2xs">
                                    <div class="mx-auto w-16 h-16 bg-gradient-to-tr from-indigo-100 to-indigo-50 dark:from-indigo-950/60 dark:to-indigo-900/40 text-indigo-600 dark:text-indigo-400 rounded-2xl flex items-center justify-center mb-4 ring-8 ring-indigo-50/60 dark:ring-indigo-950/40 shadow-xs">
                                        <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                                    </div>
                                    <h3 class="text-base font-extrabold text-gray-900 dark:text-white mb-1">No Materials Uploaded Yet</h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-slate-400 max-w-md mx-auto leading-relaxed">
                                        Publish course objectives, syllabus documents, PPTs, lecture notes, lab manuals, question banks, or study videos for your students.
                                    </p>
                                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                                        <button type="button" onclick="openManageMaterialsModal()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                            <span>Manage / Add Material</span>
                                        </button>
                                    </div>
                                </div>
                            @else
                                <!-- Layout 1: Segregated Academic Division Sections (Cards View) -->
                                <div id="courseMaterialsCardsWrap" class="space-y-6">
                                    {{-- Segregated Academic Division Sections --}}
                                    @foreach($subfolderCategories as $catKey => $catMeta)
                                    @php 
                                        $catItems = $groupedMaterials[$catKey]; 
                                        $catSlug = Str::slug($catKey);
                                    @endphp
                                    @if($catItems->count() > 0)
                                    <div class="subfolder-section bg-white dark:bg-[#151B23] rounded-2xl border border-gray-200 dark:border-[#273244] shadow-2xs overflow-hidden transition-all duration-200" 
                                         id="subfolder-section-{{ $catSlug }}"
                                         data-folder-key="{{ $catSlug }}">
                                        
                                        <!-- Subfolder Header Banner -->
                                        <div onclick="toggleSubfolder('{{ $catSlug }}')" 
                                             class="px-5 py-4 bg-gray-50/70 dark:bg-[#1C2128] border-b border-gray-100 dark:border-[#273244] flex items-center justify-between cursor-pointer select-none group transition-colors">
                                            <div class="flex items-center gap-3.5 min-w-0">
                                                <div class="w-10 h-10 rounded-xl {{ $catMeta['icon_bg'] }} dark:bg-[#273244] dark:border-[#384457] flex items-center justify-center text-lg shadow-2xs shrink-0 group-hover:scale-105 transition-transform">
                                                    <span>{{ $catMeta['icon'] }}</span>
                                                </div>

                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <h4 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white tracking-tight truncate">{{ $catMeta['name'] }}</h4>
                                                        <span class="subfolder-count-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $catMeta['badge_class'] }} transition-all">
                                                            {{ $catItems->count() }} {{ $catItems->count() === 1 ? 'Material' : 'Materials' }}
                                                        </span>
                                                    </div>
                                                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5 truncate">{{ $catMeta['description'] }}</p>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-2.5 shrink-0 ml-3">
                                                <span class="subfolder-toggle-text text-xs font-semibold text-gray-400 dark:text-slate-400 hidden md:inline">Collapse</span>
                                                <div class="subfolder-chevron w-7 h-7 rounded-lg bg-white dark:bg-[#273244] border border-gray-200 dark:border-[#384457] flex items-center justify-center text-gray-500 dark:text-slate-300 group-hover:border-indigo-300 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-all duration-200 shadow-2xs">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Subfolder Grid Content -->
                                        <div class="subfolder-content-body p-5 sm:p-6 bg-slate-50/30 dark:bg-[#151B23]">
                                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                                                @foreach($catItems as $material)
                                                <div class="material-card bg-white dark:bg-[#1C2128] rounded-2xl border border-gray-200 dark:border-[#273244] shadow-2xs hover:shadow-md hover:border-indigo-200 dark:hover:border-indigo-500/50 transition-all duration-200 flex flex-col group h-full justify-between overflow-hidden"
                                                     data-material-title="{{ strtolower($material->title) }}"
                                                     data-material-type="{{ strtolower($material->type) }}"
                                                     data-material-platform="{{ strtolower($material->platform) }}"
                                                     data-material-division="{{ strtolower($material->effective_division) }}"
                                                     data-material-category="{{ strtolower(($catMeta['name'] ?? '') . ' ' . ($catMeta['short_name'] ?? '') . ' ' . $catSlug . ' ' . $catKey) }}"
                                                     data-material-ext="{{ strtolower(pathinfo($material->url_or_path, PATHINFO_EXTENSION)) }}"
                                                     data-material-staff="{{ strtolower($material->staff->profile->first_name ?? '') }}"
                                                     data-subfolder="{{ $catSlug }}">
                                                    <div class="p-5 flex-1 relative flex flex-col justify-between">
                                                        <div>
                                                            {{-- Top Row: Format Icon + Platform Badge + Action/Delete --}}
                                                            @php
                                                                $canDeleteMaterial = Auth::user()->role === 'sa'
                                                                     || (Auth::user()->role === 'admin' && (!Auth::user()->profile || Auth::user()->profile->departments_id === $course->department_id))
                                                                     || ($isOneCreditCourse ? ($course->faculty && $course->faculty->contains(Auth::id())) : ($course->staff && $course->staff->contains(Auth::id())))
                                                                     || $material->staff_id === Auth::id();
                                                                $matDelUrl = route('staff.courses.materials.destroy', $material->id);
                                                                $matOpenUrl = $material->type === 'link' ? $material->url_or_path : route('materials.view', $material->id);
                                                                $allocData = [
                                                                    'id' => $material->id,
                                                                    'title' => $material->title,
                                                                    'division' => $material->effective_division,
                                                                    'platform' => $material->platform,
                                                                    'type' => $material->type,
                                                                    'step_id' => $material->one_credit_step_id,
                                                                    'updateUrl' => route('staff.courses.materials.update', $material->id)
                                                                ];
                                                                $matStepLabel = null;
                                                                if ($isOneCreditCourse) {
                                                                    if (!empty($material->one_credit_step_id) && isset($occStepLabelByStepId[(int) $material->one_credit_step_id])) {
                                                                        $matStepLabel = $occStepLabelByStepId[(int) $material->one_credit_step_id];
                                                                    } else {
                                                                        $divKeyLower = mb_strtolower(\App\Models\CourseMaterial::resolveDivisionName($material->effective_division) ?? '');
                                                                        $matStepLabel = $occDivisionStepLabelMap[$divKeyLower] ?? null;
                                                                    }
                                                                }
                                                            @endphp

                                                            <div class="flex items-center justify-between gap-3 mb-3.5">
                                                                <div class="flex items-center gap-2.5 min-w-0">
                                                                    <a href="{{ $matOpenUrl }}" target="_blank" class="shrink-0 group/icon block" title="Open {{ $material->title }}">
                                                                        @if($material->platform === 'youtube')
                                                                            <div class="h-10 w-10 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-100 dark:border-red-900/50 flex items-center justify-center text-red-600 dark:text-red-400 shadow-2xs group-hover/icon:scale-105 transition-transform" title="YouTube Video">
                                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                                            </div>
                                                                        @elseif($material->platform === 'sharepoint')
                                                                            <div class="h-10 w-10 rounded-xl bg-teal-50 dark:bg-teal-950/40 border border-teal-200/80 dark:border-teal-800/60 flex items-center justify-center text-[#038387] dark:text-teal-400 shadow-2xs group-hover/icon:scale-105 transition-transform" title="Microsoft SharePoint">
                                                                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                                                                                    <path d="M12.5 3A4.5 4.5 0 0 0 8 7.5c0 .32.03.63.1.93A5.5 5.5 0 0 0 4 13.5 5.5 5.5 0 0 0 9.5 19H12v-2H9.5A3.5 3.5 0 0 1 6 13.5 3.5 3.5 0 0 1 9.5 10c.34 0 .67.05.98.15.5-1.85 2.18-3.15 4.02-3.15 2.1 0 3.86 1.5 4.2 3.5H19a3 3 0 0 1 3 3 3 3 0 0 1-3 3h-3v2h3a5 5 0 0 0 5-5c0-2.45-1.76-4.5-4.14-4.92A4.5 4.5 0 0 0 12.5 3zM10 13v8l6-4z"/>
                                                                                </svg>
                                                                            </div>
                                                                        @elseif($material->platform === 'onedrive')
                                                                            <div class="h-10 w-10 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200/80 dark:border-sky-800/60 flex items-center justify-center text-[#0078D4] dark:text-sky-400 shadow-2xs group-hover/icon:scale-105 transition-transform" title="Microsoft OneDrive">
                                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"></path></svg>
                                                                            </div>
                                                                        @elseif($material->platform === 'drive')
                                                                            <div class="h-10 w-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-100 dark:border-blue-900/50 flex items-center justify-center text-blue-600 dark:text-blue-400 shadow-2xs group-hover/icon:scale-105 transition-transform" title="Google Drive">
                                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"></path></svg>
                                                                            </div>
                                                                        @elseif($material->platform === 'pdf' || $material->detected_file_type === 'pdf')
                                                                            <div class="h-10 w-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-100 dark:border-rose-900/50 flex items-center justify-center text-rose-600 dark:text-rose-400 shadow-2xs group-hover/icon:scale-105 transition-transform">
                                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                                                            </div>
                                                                        @elseif($material->platform === 'word' || $material->detected_file_type === 'docx')
                                                                            <div class="h-10 w-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-100 dark:border-blue-900/50 flex items-center justify-center text-blue-600 dark:text-blue-400 shadow-2xs group-hover/icon:scale-105 transition-transform">
                                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                                            </div>
                                                                        @elseif($material->platform === 'excel' || $material->detected_file_type === 'xlsx')
                                                                            <div class="h-10 w-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-100 dark:border-emerald-900/50 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shadow-2xs group-hover/icon:scale-105 transition-transform">
                                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                                                            </div>
                                                                        @elseif($material->platform === 'ppt' || $material->detected_file_type === 'pptx')
                                                                            <div class="h-10 w-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-100 dark:border-amber-900/50 flex items-center justify-center text-amber-600 dark:text-amber-400 shadow-2xs group-hover/icon:scale-105 transition-transform">
                                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                                                                            </div>
                                                                        @elseif($material->platform === 'txt')
                                                                            <div class="h-10 w-10 rounded-xl bg-cyan-50 dark:bg-cyan-950/40 border border-cyan-100 dark:border-cyan-900/50 flex items-center justify-center text-cyan-600 dark:text-cyan-400 shadow-2xs group-hover/icon:scale-105 transition-transform">
                                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                                            </div>
                                                                        @else
                                                                            <div class="h-10 w-10 rounded-xl bg-slate-100 dark:bg-[#161B22] border border-slate-200/70 dark:border-[#273244] flex items-center justify-center text-slate-500 shadow-2xs group-hover/icon:scale-105 transition-transform">
                                                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                                                            </div>
                                                                        @endif
                                                                    </a>
                                                                    
                                                                    @php
                                                                        $rawExt = strtolower(pathinfo($material->url_or_path, PATHINFO_EXTENSION));
                                                                        $detectedExt = $rawExt ?: $material->detected_file_type;
                                                                    @endphp
                                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                                        @if($detectedExt)
                                                                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-extrabold uppercase font-mono tracking-wider {{ in_array($detectedExt, ['ppt','pptx','pps']) ? 'bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800' : (in_array($detectedExt, ['xls','xlsx','csv']) ? 'bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800' : ($detectedExt === 'pdf' ? 'bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800' : (in_array($detectedExt, ['doc','docx']) ? 'bg-blue-100 text-blue-800 border border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800' : 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'))) }}">
                                                                                .{{ $detectedExt }}
                                                                            </span>
                                                                        @endif
                                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-semibold {{ $material->platform === 'sharepoint' ? 'text-teal-700 dark:text-teal-300 bg-teal-50 dark:bg-teal-950/40 border border-teal-200 dark:border-teal-800' : ($material->platform === 'onedrive' ? 'text-[#0078D4] dark:text-sky-300 bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800' : 'text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-[#1C2128] border border-slate-200 dark:border-[#273244]') }} capitalize">
                                                                            {{ $material->platform === 'sharepoint' ? 'SharePoint' : ($material->platform === 'onedrive' ? 'OneDrive' : ($material->platform ?: $material->type)) }}
                                                                        </span>
                                                                        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-gray-500 dark:text-slate-400" title="Uploaded by {{ trim(($material->staff->profile->first_name ?? '') . ' ' . ($material->staff->profile->last_name ?? '')) ?: ($material->staff->username ?? 'Faculty') }}">
                                                                            <svg class="w-3.5 h-3.5 text-gray-400 dark:text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                                                            <span class="truncate max-w-[130px]">{{ trim(($material->staff->profile->first_name ?? '') . ' ' . ($material->staff->profile->last_name ?? '')) ?: ($material->staff->username ?? 'Faculty') }}</span>
                                                                        </span>
                                                                    </div>
                                                                </div>

                                                                @if($canDeleteMaterial)
                                                                <div class="shrink-0 flex items-center gap-1.5 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity">
                                                                    <button type="button" 
                                                                        data-material='@json($allocData)'
                                                                        onclick="openAllocateDivisionModal(JSON.parse(this.getAttribute('data-material')))"
                                                                        class="w-8 h-8 flex items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-200 hover:bg-indigo-600 hover:text-white hover:border-indigo-600 transition-all duration-200 shadow-2xs hover:shadow-xs cursor-pointer" 
                                                                        title="Allocate / Change Division">
                                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                                    </button>

                                                                    <button type="button" 
                                                                        onclick="openUniversalDeleteModal({
                                                                            title: 'Delete Course Material',
                                                                            subtitle: 'Confirm learning material removal',
                                                                            itemName: '{{ addslashes($material->title) }}',
                                                                            itemCode: '{{ strtoupper($material->type) }}',
                                                                            itemBadge: '{{ ucfirst($material->platform ?: 'Material') }}',
                                                                            itemMeta: 'Course: {{ addslashes($course->code) }} - {{ addslashes($course->name) }}',
                                                                            cascadeItems: [
                                                                                { title: 'Material Type', count: '{{ ucfirst($material->type) }} Resource', icon: 'file' },
                                                                                { title: 'Storage Status', count: '{{ $material->type === 'file' ? 'Local File Deleted' : 'URL Removed' }}', icon: 'material' }
                                                                            ],
                                                                            warningTitle: 'Delete {{ addslashes($material->title) }}?',
                                                                            warningBody: 'Are you sure you want to permanently delete this learning resource from {{ addslashes($course->code) }}? If it is a file, it will be deleted from the server storage.',
                                                                            deleteUrl: '{{ $matDelUrl }}',
                                                                            submitBtnText: 'Yes, Delete Material'
                                                                        })"
                                                                        class="w-8 h-8 flex items-center justify-center rounded-xl bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-600 hover:text-white hover:border-rose-600 transition-all duration-200 shadow-2xs hover:shadow-xs cursor-pointer" 
                                                                        title="Delete Material">
                                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                                    </button>
                                                                </div>
                                                                @endif
                                                            </div>

                                                            {{-- Full-width Title: Directly clickable to open material --}}
                                                            <a href="{{ $matOpenUrl }}" target="_blank" class="text-[15px] font-bold text-gray-900 dark:text-white leading-snug break-words tracking-tight group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors hover:underline block" title="Open {{ $material->title }}">
                                                                {{ $material->title }}
                                                            </a>

                                                            {{-- Division Tag / Quick Allocate Badge & Created By --}}
                                                            <div class="mt-2.5 flex items-center justify-between gap-2 flex-wrap">
                                                                @if($canDeleteMaterial)
                                                                    <button type="button"
                                                                        data-material='@json($allocData)'
                                                                        onclick="openAllocateDivisionModal(JSON.parse(this.getAttribute('data-material')))"
                                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $catMeta['badge_class'] }} border hover:opacity-90 hover:scale-[1.02] transition-all cursor-pointer shadow-2xs"
                                                                        title="Click to allocate / relocate division">
                                                                        <span>{{ $catMeta['icon'] }}</span>
                                                                        <span>{{ $material->effective_division }}</span>
                                                                        <svg class="w-3 h-3 opacity-60 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                                    </button>
                                                                @else
                                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $catMeta['badge_class'] }} border shadow-2xs">
                                                                        <span>{{ $catMeta['icon'] }}</span>
                                                                        <span>{{ $material->effective_division }}</span>
                                                                    </span>
                                                                @endif

                                                                <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-gray-600 dark:text-slate-300 bg-gray-50 dark:bg-[#1C2128] px-2.5 py-1 rounded-lg border border-gray-200/80 dark:border-[#273244]" title="Created By">
                                                                    <svg class="w-3 h-3 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                                                    <span class="text-gray-400 dark:text-slate-400 font-normal">Created by:</span>
                                                                    <span class="font-bold text-gray-800 dark:text-slate-200 truncate max-w-[130px]">{{ trim(($material->staff->profile->first_name ?? '') . ' ' . ($material->staff->profile->last_name ?? '')) ?: ($material->staff->username ?? 'Faculty') }}</span>
                                                                </div>
                                                            </div>
                                                            @if($isOneCreditCourse)
                                                                <div class="mt-2">
                                                                    @if($matStepLabel)
                                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-extrabold bg-indigo-600 text-white shadow-2xs" title="Learning Step Assignment">
                                                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
                                                                            <span>In {{ $matStepLabel }}</span>
                                                                        </span>
                                                                    @else
                                                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60" title="Not assigned to any Learning Step yet">
                                                                            <span>Not in any Step</span>
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="bg-gray-50/80 dark:bg-[#161B22] px-4 py-2.5 border-t border-gray-100 dark:border-[#273244] flex items-center justify-between gap-2">
                                                        @if($material->type === 'link')
                                                            @if($material->platform === 'sharepoint')
                                                                <a href="{{ $material->url_or_path }}" target="_blank" class="flex-1 flex items-center justify-center text-xs font-bold text-teal-600 dark:text-teal-400 hover:text-teal-800 dark:hover:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-950/40 py-1.5 rounded-lg transition-colors gap-1.5">
                                                                    Open in SharePoint <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                                                </a>
                                                            @elseif($material->platform === 'onedrive')
                                                                <a href="{{ $material->url_or_path }}" target="_blank" class="flex-1 flex items-center justify-center text-xs font-bold text-[#0078D4] dark:text-sky-400 hover:text-sky-800 dark:hover:text-sky-300 hover:bg-sky-50 dark:hover:bg-sky-950/40 py-1.5 rounded-lg transition-colors gap-1.5">
                                                                    Open in OneDrive <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                                                </a>
                                                            @else
                                                                <a href="{{ $material->url_or_path }}" target="_blank" class="flex-1 flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 py-1.5 rounded-lg transition-colors gap-1.5">
                                                                    Open Link <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                                                </a>
                                                            @endif
                                                        @else
                                                            <a href="{{ route('materials.view', $material->id) }}" target="_blank" class="flex-1 flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 py-1.5 rounded-lg transition-colors gap-1">
                                                                View <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                                            </a>
                                                            <div class="w-px h-3.5 bg-gray-200 dark:bg-[#273244]"></div>
                                                            <a href="{{ route('materials.download', $material->id) }}" target="_blank" class="flex-1 flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 py-1.5 rounded-lg transition-colors gap-1">
                                                                Download <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                @endforeach
                            </div>

                                <!-- Layout 2: Structured Tabular Directory (Table View) -->
                                <div id="courseMaterialsTableWrap" class="hidden overflow-hidden bg-white dark:bg-[#151B23] rounded-2xl border border-gray-200 dark:border-[#273244] shadow-2xs">
                                    <div class="overflow-x-auto">
                                        <table class="w-full divide-y divide-gray-200 dark:divide-[#273244] text-left">
                                            <thead class="bg-gray-50/90 dark:bg-[#1C2128] text-[11px] font-bold text-gray-600 dark:text-slate-300 uppercase tracking-wider">
                                                <tr>
                                                    <th class="px-5 py-3.5">Material Title & Format</th>
                                                    <th class="px-5 py-3.5">Division / Section</th>
                                                    <th class="px-5 py-3.5">Type</th>
                                                    <th class="px-5 py-3.5">Created By</th>
                                                    <th class="px-5 py-3.5 text-center">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-100 dark:divide-[#273244] bg-white dark:bg-[#151B23] text-xs">
                                                @foreach($materials as $material)
                                                    @php
                                                        $rawExt = strtolower(pathinfo($material->url_or_path, PATHINFO_EXTENSION));
                                                        $detectedExt = $rawExt ?: $material->detected_file_type;
                                                        $matCatKey = $material->effective_division;
                                                        $matMeta = $subfolderCategories[$matCatKey] ?? $subfolderCategories['Additional material'];
                                                        $matSlug = Str::slug($matCatKey);
                                                        $canDeleteMaterial = Auth::user()->role === 'sa'
                                                             || (Auth::user()->role === 'admin' && (!Auth::user()->profile || Auth::user()->profile->departments_id === $course->department_id))
                                                             || ($isOneCreditCourse ? ($course->faculty && $course->faculty->contains(Auth::id())) : ($course->staff && $course->staff->contains(Auth::id())))
                                                             || $material->staff_id === Auth::id();
                                                        $matDelUrl = route('staff.courses.materials.destroy', $material->id);
                                                        $allocData = [
                                                            'id' => $material->id,
                                                            'title' => $material->title,
                                                            'division' => $material->effective_division,
                                                            'platform' => $material->platform,
                                                            'type' => $material->type,
                                                            'step_id' => $material->one_credit_step_id,
                                                            'updateUrl' => route('staff.courses.materials.update', $material->id)
                                                        ];
                                                        $tableMatStepLabel = null;
                                                        if ($isOneCreditCourse) {
                                                            if (!empty($material->one_credit_step_id) && isset($occStepLabelByStepId[(int) $material->one_credit_step_id])) {
                                                                $tableMatStepLabel = $occStepLabelByStepId[(int) $material->one_credit_step_id];
                                                            } else {
                                                                $divKeyLower = mb_strtolower(\App\Models\CourseMaterial::resolveDivisionName($material->effective_division) ?? '');
                                                                $tableMatStepLabel = $occDivisionStepLabelMap[$divKeyLower] ?? null;
                                                            }
                                                        }
                                                    @endphp
                                                    <tr class="hover:bg-indigo-50/40 dark:hover:bg-[#1C2128]/60 transition-colors material-table-row"
                                                        data-material-title="{{ strtolower($material->title) }}"
                                                        data-material-type="{{ strtolower($material->type) }}"
                                                        data-material-platform="{{ strtolower($material->platform) }}"
                                                        data-material-division="{{ strtolower($material->effective_division) }}"
                                                        data-material-category="{{ strtolower(($matMeta['name'] ?? '') . ' ' . ($matMeta['short_name'] ?? '') . ' ' . $matSlug . ' ' . $matCatKey) }}"
                                                        data-material-ext="{{ $detectedExt }}"
                                                        data-material-staff="{{ strtolower($material->staff->profile->first_name ?? '') }}"
                                                        data-subfolder="{{ $matSlug }}">
                                                        <td class="px-5 py-3.5">
                                                            <div class="flex items-center gap-3">
                                                                <div class="shrink-0">
                                                                    @if($material->platform === 'youtube')
                                                                        <div class="h-8 w-8 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-100 dark:border-red-900/50 flex items-center justify-center text-red-600 dark:text-red-400" title="YouTube Video">
                                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                                        </div>
                                                                    @elseif($material->platform === 'sharepoint')
                                                                        <div class="h-8 w-8 rounded-lg bg-teal-50 dark:bg-teal-950/40 border border-teal-200/80 dark:border-teal-800/60 flex items-center justify-center text-[#038387] dark:text-teal-400" title="Microsoft SharePoint">
                                                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                                                                <path d="M12.5 3A4.5 4.5 0 0 0 8 7.5c0 .32.03.63.1.93A5.5 5.5 0 0 0 4 13.5 5.5 5.5 0 0 0 9.5 19H12v-2H9.5A3.5 3.5 0 0 1 6 13.5 3.5 3.5 0 0 1 9.5 10c.34 0 .67.05.98.15.5-1.85 2.18-3.15 4.02-3.15 2.1 0 3.86 1.5 4.2 3.5H19a3 3 0 0 1 3 3 3 3 0 0 1-3 3h-3v2h3a5 5 0 0 0 5-5c0-2.45-1.76-4.5-4.14-4.92A4.5 4.5 0 0 0 12.5 3zM10 13v8l6-4z"/>
                                                                            </svg>
                                                                        </div>
                                                                    @elseif($material->platform === 'onedrive')
                                                                        <div class="h-8 w-8 rounded-lg bg-sky-50 dark:bg-sky-950/40 border border-sky-200/80 dark:border-sky-800/60 flex items-center justify-center text-[#0078D4] dark:text-sky-400" title="Microsoft OneDrive">
                                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"></path></svg>
                                                                        </div>
                                                                    @elseif($material->platform === 'pdf' || $detectedExt === 'pdf')
                                                                        <div class="h-8 w-8 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-100 dark:border-rose-900/50 flex items-center justify-center text-rose-600 dark:text-rose-400">
                                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                                                        </div>
                                                                    @elseif(in_array($detectedExt, ['ppt','pptx']))
                                                                        <div class="h-8 w-8 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-100 dark:border-amber-900/50 flex items-center justify-center text-amber-600 dark:text-amber-400">
                                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                                                                        </div>
                                                                    @else
                                                                        <div class="h-8 w-8 rounded-lg bg-blue-50 dark:bg-blue-950/40 border border-blue-100 dark:border-blue-900/50 flex items-center justify-center text-blue-600 dark:text-blue-400">
                                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                                                        </div>
                                                                    @endif
                                                                </div>
                                                                <div class="min-w-0">
                                                                    <a href="{{ $material->type === 'link' ? $material->url_or_path : route('materials.view', $material->id) }}" target="_blank" class="font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 hover:underline transition-colors break-words block" title="Open {{ $material->title }}">
                                                                        {{ $material->title }}
                                                                    </a>
                                                                    <div class="flex items-center gap-1.5 mt-0.5">
                                                                        @if($detectedExt)
                                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase {{ in_array($detectedExt, ['ppt','pptx','pps']) ? 'bg-amber-100 text-amber-800' : (in_array($detectedExt, ['xls','xlsx','csv']) ? 'bg-emerald-100 text-emerald-800' : ($detectedExt === 'pdf' ? 'bg-rose-100 text-rose-800' : (in_array($detectedExt, ['doc','docx']) ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700'))) }}">
                                                                                .{{ $detectedExt }}
                                                                            </span>
                                                                        @endif
                                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $material->platform === 'sharepoint' ? 'text-teal-700 bg-teal-50 border border-teal-200' : ($material->platform === 'onedrive' ? 'text-[#0078D4] bg-sky-50 border border-sky-200' : 'text-slate-600 bg-slate-50 border border-slate-200') }} capitalize">
                                                                            {{ $material->platform === 'sharepoint' ? 'SharePoint' : ($material->platform === 'onedrive' ? 'OneDrive' : ($material->platform ?: $material->type)) }}
                                                                        </span>
                                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-bold uppercase bg-slate-100 dark:bg-[#1C2128] text-slate-700 dark:text-slate-300 border border-transparent dark:border-[#273244]">
                                                                            {{ $rawExt ? '.' . $rawExt : ($material->platform ?: $material->type) }}
                                                                        </span>
                                                                        <span class="text-[10px] text-gray-400 dark:text-slate-400 capitalize">{{ $material->platform ?: $material->type }}</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                                            @if($canDeleteMaterial)
                                                                <button type="button"
                                                                    data-material='@json($allocData)'
                                                                    onclick="openAllocateDivisionModal(JSON.parse(this.getAttribute('data-material')))"
                                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-extrabold {{ $matMeta['badge_class'] }} border hover:opacity-85 hover:scale-[1.02] transition-all cursor-pointer shadow-2xs"
                                                                    title="Click to allocate / change division">
                                                                    <span>{{ $matMeta['icon'] }}</span>
                                                                    <span>{{ $matMeta['short_name'] }}</span>
                                                                    <svg class="w-3 h-3 opacity-50 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                                </button>
                                                            @else
                                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-extrabold {{ $matMeta['badge_class'] }} border">
                                                                    <span>{{ $matMeta['icon'] }}</span>
                                                                    <span>{{ $matMeta['short_name'] }}</span>
                                                                </span>
                                                            @endif
                                                            @if($isOneCreditCourse)
                                                                <div class="mt-1">
                                                                    @if($tableMatStepLabel)
                                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-indigo-600 text-white">
                                                                            <span>In {{ $tableMatStepLabel }}</span>
                                                                        </span>
                                                                    @else
                                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                                            <span>Not in any Step</span>
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            @endif
                                                        </td>
                                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                                            @if($material->type === 'link')
                                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/40">
                                                                    🔗 Web Link
                                                                </span>
                                                            @else
                                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/40">
                                                                    📄 File Resource
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td class="px-5 py-3.5 whitespace-nowrap text-gray-700 dark:text-slate-300">
                                                            <div class="flex items-center gap-2">
                                                                <div class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 flex items-center justify-center text-[10px] font-bold border border-indigo-200 dark:border-indigo-800/60 shrink-0">
                                                                    {{ strtoupper(substr($material->staff->profile->first_name ?? ($material->staff->username ?? 'F'), 0, 1)) }}
                                                                </div>
                                                                <span class="font-semibold text-gray-800 dark:text-slate-200">
                                                                    {{ trim(($material->staff->profile->first_name ?? '') . ' ' . ($material->staff->profile->last_name ?? '')) ?: ($material->staff->username ?? 'Faculty') }}
                                                                </span>
                                                            </div>
                                                        </td>
                                                        <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                                            <div class="flex items-center justify-center gap-1.5">
                                                                @if($material->type === 'link')
                                                                    <a href="{{ $material->url_or_path }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition-colors shadow-2xs">
                                                                        <span>Open</span>
                                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                                                    </a>
                                                                @else
                                                                    <a href="{{ route('materials.view', $material->id) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition-colors shadow-2xs">
                                                                        <span>View</span>
                                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                                                    </a>
                                                                    <a href="{{ route('materials.download', $material->id) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 bg-gray-100 hover:bg-gray-200 dark:bg-[#273244] dark:hover:bg-[#384457] text-gray-700 dark:text-slate-200 border border-transparent dark:border-[#384457] rounded-lg text-xs font-bold transition-colors">
                                                                        <span>Download</span>
                                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                                                    </a>
                                                                @endif

                                                                @if($canDeleteMaterial)
                                                                    <button type="button"
                                                                        data-material='@json($allocData)'
                                                                        onclick="openAllocateDivisionModal(JSON.parse(this.getAttribute('data-material')))"
                                                                        class="w-7 h-7 flex items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-200 hover:bg-indigo-600 hover:text-white transition-colors cursor-pointer shadow-2xs"
                                                                        title="Allocate / Edit Division">
                                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                                                    </button>

                                                                    <button type="button"
                                                                        onclick="openUniversalDeleteModal({
                                                                            title: 'Delete Course Material',
                                                                            subtitle: 'Confirm learning material removal',
                                                                            itemName: '{{ addslashes($material->title) }}',
                                                                            itemCode: '{{ strtoupper($material->type) }}',
                                                                            itemBadge: '{{ ucfirst($material->platform ?: 'Material') }}',
                                                                            itemMeta: 'Course: {{ addslashes($course->code) }} - {{ addslashes($course->name) }}',
                                                                            cascadeItems: [
                                                                                { title: 'Material Type', count: '{{ ucfirst($material->type) }} Resource', icon: 'file' },
                                                                                { title: 'Storage Status', count: '{{ $material->type === 'file' ? 'Local File Deleted' : 'URL Removed' }}', icon: 'material' }
                                                                            ],
                                                                            warningTitle: 'Delete {{ addslashes($material->title) }}?',
                                                                            warningBody: 'Are you sure you want to permanently delete this learning resource from {{ addslashes($course->code) }}? If it is a file, it will be deleted from the server storage.',
                                                                            deleteUrl: '{{ $matDelUrl }}',
                                                                            submitBtnText: 'Yes, Delete Material'
                                                                        })"
                                                                        class="w-7 h-7 flex items-center justify-center rounded-lg bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-600 hover:text-white transition-colors cursor-pointer"
                                                                        title="Delete">
                                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                                    </button>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            <!-- Dynamic No Matches Empty State for Live Search/Filter -->
                            <div id="materialsNoMatchState" class="py-14 px-6 text-center bg-white border border-dashed border-gray-200 rounded-2xl hidden">
                                <div class="mx-auto w-12 h-12 bg-indigo-50 text-indigo-500 rounded-2xl flex items-center justify-center mb-3">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                                <h3 class="text-sm font-bold text-gray-900">No Matching Learning Materials</h3>
                                <p class="text-xs text-gray-500 mt-1">No learning materials match your current search, type filter, or selected sub-folder.</p>
                                <button type="button" onclick="resetAllMaterialFilters()" class="mt-3.5 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                    <span>Reset Filters</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- TAB PANEL 2: ASSIGNMENTS & ASSESSMENTS                    -->
                <!-- ========================================================= -->
                <!-- TAB PANEL 2: COURSE ASSIGNMENTS & QUIZZES                  -->
                <!-- ========================================================= -->
                <div id="course-panel-assignments" role="tabpanel" aria-labelledby="course-tab-btn-assignments" class="hidden space-y-6">
                    <div class="bg-white dark:bg-[#151B23] p-4 sm:p-5 rounded-2xl shadow-sm border border-gray-100 dark:border-[#273244] flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Course Assignments & Quizzes</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">Manage, evaluate submissions, and publish assessments for {{ $course->name }}</p>
                        </div>
                        <a href="{{ $createAssignmentRoute }}" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-xs text-xs font-bold transition-all transform hover:-translate-y-0.5">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Create New Assignment
                        </a>
                    </div>

                    @if($assignments->isEmpty())
                        <div class="bg-white dark:bg-[#151B23] rounded-2xl shadow-sm border border-gray-100 dark:border-[#273244] p-12 text-center">
                            <div class="w-16 h-16 bg-purple-50 dark:bg-purple-950/60 rounded-2xl flex items-center justify-center mx-auto text-purple-600 dark:text-purple-400 mb-4">
                                <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white">No Assignments For This Course</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-slate-400 max-w-sm mx-auto">Create MCQ assessments, questions, or assignments to evaluate student progress.</p>
                            <div class="mt-6">
                                <a href="{{ $createAssignmentRoute }}" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition-all">
                                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    Create First Assignment
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                            @foreach($assignments as $assignment)
                                <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-gray-200/80 dark:border-[#273244] shadow-sm hover:shadow-md hover:border-purple-300 dark:hover:border-purple-600/60 transition-all flex flex-col justify-between overflow-hidden">
                                    <div class="h-1.5 bg-gradient-to-r from-purple-500 to-indigo-600"></div>

                                    <div class="p-6 flex-1 flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between gap-2 mb-3">
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold font-mono bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border border-purple-200/80 dark:border-purple-800/60 shadow-2xs">
                                                    {{ $course->code }}
                                                </span>
                                                @if($assignment->due_date)
                                                    <span class="inline-flex items-center text-xs font-medium {{ $assignment->isPastDue() ? 'text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-950/60 border border-red-200 dark:border-red-900/50' : 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/60' }} px-2.5 py-0.5 rounded-full">
                                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                                        Due: {{ $assignment->due_date->format('M d, Y') }}
                                                    </span>
                                                @endif
                                            </div>

                                            <h3 class="text-base font-bold text-gray-900 dark:text-white leading-snug mb-1">
                                                {{ $assignment->title }}
                                            </h3>

                                            @if($isOneCreditCourse)
                                                @php
                                                    $assignStepLabel = !empty($assignment->one_credit_step_id)
                                                        ? ($occStepLabelByStepId[(int) $assignment->one_credit_step_id] ?? null)
                                                        : null;
                                                @endphp
                                                <div class="mt-1.5 mb-2">
                                                    @if($assignStepLabel)
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-extrabold bg-indigo-600 text-white shadow-2xs" title="Learning Step Assignment">
                                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
                                                            <span>In {{ $assignStepLabel }}</span>
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60" title="Not assigned to any Learning Step yet">
                                                            <span>Not in any Step</span>
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif

                                            @if($assignment->description)
                                                <p class="text-xs text-gray-600 dark:text-slate-300 line-clamp-2 mt-2 mb-4 bg-gray-50 dark:bg-[#1C2128] p-2.5 rounded-lg border border-gray-100 dark:border-[#273244]">
                                                    {{ $assignment->description }}
                                                </p>
                                            @endif
                                        </div>

                                        <!-- Metrics Row -->
                                        <div class="grid grid-cols-3 gap-2 pt-3 border-t border-gray-100 dark:border-[#273244] text-center mt-3">
                                            <div class="p-2 rounded-xl bg-gray-50 dark:bg-[#1C2128]">
                                                <p class="text-sm font-black text-gray-900 dark:text-white">{{ $assignment->max_marks }}</p>
                                                <p class="text-[10px] uppercase font-bold text-gray-400 dark:text-slate-400">Max Marks</p>
                                            </div>
                                            <div class="p-2 rounded-xl bg-gray-50 dark:bg-[#1C2128]">
                                                <p class="text-sm font-black text-gray-900 dark:text-white">{{ $assignment->questions->count() }}</p>
                                                <p class="text-[10px] uppercase font-bold text-gray-400 dark:text-slate-400">Questions</p>
                                            </div>
                                            <div class="p-2 rounded-xl bg-purple-50 dark:bg-purple-950/50 border border-purple-100 dark:border-purple-900/50">
                                                <p class="text-sm font-black text-purple-700 dark:text-purple-300">{{ $assignment->submissions_count }}</p>
                                                <p class="text-[10px] uppercase font-bold text-purple-500 dark:text-purple-400">Submitted</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Card Actions -->
                                    <div class="bg-gray-50/80 dark:bg-[#1C2128] px-5 py-3 border-t border-gray-100 dark:border-[#273244] flex items-center justify-between gap-2">
                                        <a href="{{ route('staff.assignments.show', $assignment->id) }}" class="flex-1 inline-flex justify-center items-center px-3 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl shadow-2xs text-xs font-bold transition-colors">
                                            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                            View / Grade
                                        </a>
                                        <a href="{{ route('staff.assignments.edit', $assignment->id) }}" class="inline-flex justify-center items-center px-3 py-2 bg-white dark:bg-[#151B23] border border-gray-300 dark:border-[#273244] hover:bg-gray-50 dark:hover:bg-[#273244] text-gray-700 dark:text-slate-300 rounded-xl text-xs font-semibold transition-colors" title="Edit Assignment">
                                            <svg class="w-3.5 h-3.5 text-gray-600 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if($isOneCreditCourse)
                <!-- ========================================================= -->
                <!-- TAB PANEL 2B: ONE CREDIT COURSE STEP-WISE STRUCTURE       -->
                <!-- ========================================================= -->
                <div id="course-panel-structure" role="tabpanel" class="hidden space-y-6">
                    <div class="bg-white dark:bg-[#151B23] p-5 rounded-2xl shadow-sm border border-gray-100 dark:border-[#273244] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div>
                            <h3 class="text-base font-extrabold text-gray-900 dark:text-white">Step-Wise Learning Structure</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Group materials/modules and assessments into each step. Students unlock Step N+1 only after finishing Step N's materials and scoring 100% on its assessment(s).</p>
                        </div>
                        <button type="button" onclick="openStepStructureModal()" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-xs text-xs font-bold transition-all cursor-pointer shrink-0">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Add Learning Step
                        </button>
                    </div>

                    @if($courseSteps->isEmpty())
                        <div class="bg-white dark:bg-[#151B23] rounded-2xl shadow-sm border border-gray-100 dark:border-[#273244] p-12 text-center">
                            <div class="w-16 h-16 bg-amber-50 dark:bg-amber-950/60 rounded-2xl flex items-center justify-center mx-auto text-amber-600 dark:text-amber-400 mb-4">
                                <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white">No Course Steps Configured Yet</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-slate-400 max-w-md mx-auto">Create Step 1 (e.g., 2–3 divisions + Quiz 1) and Step 2 (next 2–3 divisions + Quiz 2). Students will only see Step 2 materials and assignments after completing Step 1's assignment.</p>
                            <div class="mt-6">
                                <button type="button" onclick="openStepStructureModal()" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition-all cursor-pointer">
                                    Create Step 1
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach($courseSteps as $stepIdx => $step)
                                @php
                                    $stepPayload = [
                                        'id' => $step->id,
                                        'title' => $step->title,
                                        'description' => $step->description ?? '',
                                        'material_ids' => $step->materials->pluck('id')->values()->all(),
                                        'divisions' => $step->divisions->pluck('division_name')->values()->all(),
                                        'assignment_ids' => $step->assignments->pluck('id')->values()->all(),
                                        'updateUrl' => route('staff.one_credit_courses.steps.update', [$course->id, $step->id]),
                                    ];
                                @endphp
                                <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-gray-200 dark:border-[#273244] shadow-2xs overflow-hidden">
                                    <div class="px-5 py-4 bg-slate-50/80 dark:bg-[#1C2128] border-b border-gray-100 dark:border-[#273244] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="px-3 py-1 rounded-lg text-xs font-extrabold bg-indigo-600 text-white shrink-0">
                                                Step {{ $stepIdx + 1 }}
                                            </span>
                                            <div class="min-w-0">
                                                <h4 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white truncate">{{ $step->title }}</h4>
                                                @if($step->description)
                                                    <p class="text-xs text-gray-500 dark:text-slate-400 truncate">{{ $step->description }}</p>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1.5 flex-wrap shrink-0">
                                            <button type="button"
                                                data-step='@json($stepPayload)'
                                                onclick="openStepStructureModal(JSON.parse(this.getAttribute('data-step')))"
                                                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 transition-colors cursor-pointer">
                                                Edit Structure
                                            </button>
                                            <form method="POST" action="{{ route('staff.one_credit_courses.steps.destroy', [$course->id, $step->id]) }}" onsubmit="return confirm('Remove Step {{ $stepIdx + 1 }}? Its materials and assignments will remain in the course.');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 transition-colors cursor-pointer">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <!-- Study Materials & Divisions in this Step -->
                                        <div class="p-4 rounded-xl bg-gray-50/80 dark:bg-[#1C2128] border border-gray-100 dark:border-[#273244] space-y-3">
                                            <div>
                                                <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-500 dark:text-slate-400 mb-2">
                                                    Study Materials ({{ $step->materials->count() }})
                                                </p>
                                                @if($step->materials->isEmpty())
                                                    <p class="text-xs text-gray-400 italic">No individual study materials assigned yet.</p>
                                                @else
                                                    <div class="flex flex-col gap-1.5">
                                                        @foreach($step->materials as $sMat)
                                                            @php
                                                                $sMatOpenUrl = $sMat->type === 'link' ? $sMat->url_or_path : route('materials.view', $sMat->id);
                                                                $canDelStepMat = Auth::user()->role === 'sa'
                                                                    || Auth::user()->role === 'admin'
                                                                    || ($course->faculty && $course->faculty->contains(Auth::id()))
                                                                    || $sMat->staff_id === Auth::id();
                                                                $sMatDelUrl = route('staff.courses.materials.destroy', $sMat->id);
                                                            @endphp
                                                            <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-white dark:bg-[#151B23] border border-gray-200 dark:border-[#273244] hover:border-indigo-400 hover:bg-indigo-50/30 dark:hover:bg-indigo-950/20 text-xs shadow-2xs transition-colors">
                                                                <a href="{{ $sMatOpenUrl }}" target="_blank" rel="noopener noreferrer" title="Open {{ $sMat->title }} in new tab"
                                                                   class="flex items-center justify-between gap-2 min-w-0 flex-1 group">
                                                                    <span class="font-bold text-gray-800 dark:text-slate-200 group-hover:text-indigo-700 dark:group-hover:text-indigo-300 truncate">📄 {{ $sMat->title }}</span>
                                                                    <div class="flex items-center gap-1 shrink-0">
                                                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-[#273244] text-slate-600 dark:text-slate-300 uppercase">{{ $sMat->platform ?: $sMat->type }}</span>
                                                                        <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300">{{ $sMat->effective_division }}</span>
                                                                    </div>
                                                                </a>
                                                                @if($canDelStepMat)
                                                                    <button type="button"
                                                                        onclick="openUniversalDeleteModal({
                                                                            title: 'Delete Course Material',
                                                                            subtitle: 'Confirm learning material removal',
                                                                            itemName: '{{ addslashes($sMat->title) }}',
                                                                            itemCode: '{{ strtoupper($sMat->type) }}',
                                                                            itemBadge: '{{ ucfirst($sMat->platform ?: 'Material') }}',
                                                                            itemMeta: 'Course: {{ addslashes($course->code) }} - {{ addslashes($course->name) }}',
                                                                            cascadeItems: [
                                                                                { title: 'Material Type', count: '{{ ucfirst($sMat->type) }} Resource', icon: 'file' },
                                                                                { title: 'Storage Status', count: '{{ $sMat->type === 'file' ? 'Local File Deleted' : 'URL Removed' }}', icon: 'material' }
                                                                            ],
                                                                            warningTitle: 'Delete {{ addslashes($sMat->title) }}?',
                                                                            warningBody: 'Are you sure you want to permanently delete this learning resource from {{ addslashes($course->code) }}? If it is a file, it will be deleted from the server storage.',
                                                                            deleteUrl: '{{ $sMatDelUrl }}',
                                                                            submitBtnText: 'Yes, Delete Material'
                                                                        })"
                                                                        class="w-7 h-7 flex items-center justify-center rounded-lg bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-600 hover:text-white hover:border-rose-600 transition-colors cursor-pointer shrink-0"
                                                                        title="Delete Material">
                                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                                    </button>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                            @if($step->divisions->isNotEmpty())
                                                <div class="pt-2 border-t border-gray-200/70 dark:border-[#273244]">
                                                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-500 dark:text-slate-400 mb-1.5">
                                                        Whole Divisions ({{ $step->divisions->count() }})
                                                    </p>
                                                    <div class="flex flex-wrap gap-2">
                                                        @foreach($step->divisions as $sDiv)
                                                            @php $divMatCount = isset($groupedMaterials[$sDiv->division_name]) ? $groupedMaterials[$sDiv->division_name]->count() : 0; @endphp
                                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-white dark:bg-[#151B23] text-gray-800 dark:text-slate-200 border border-gray-200 dark:border-[#273244] shadow-2xs">
                                                                <span>📂 {{ $sDiv->division_name }}</span>
                                                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300">{{ $divMatCount }}</span>
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </div>

                                        <!-- Assessments in this Step -->
                                        <div class="p-4 rounded-xl bg-purple-50/50 dark:bg-purple-950/20 border border-purple-100 dark:border-purple-900/40">
                                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-purple-700 dark:text-purple-300 mb-2">
                                                Required Assessment to Unlock Next Step ({{ $step->assignments->count() }})
                                            </p>
                                            @if($step->assignments->isEmpty())
                                                <p class="text-xs text-gray-500 italic">No assessment assigned (materials-only step; next step stays unlocked).</p>
                                            @else
                                                <div class="space-y-2">
                                                    @foreach($step->assignments as $sAssign)
                                                        @php
                                                            $qCount = $sAssign->questions_count ?? $sAssign->questions->count();
                                                            $subCount = $sAssign->submissions_count ?? 0;
                                                            $statusColors = match($sAssign->status) {
                                                                'published' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/50',
                                                                'closed' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/50',
                                                                default => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/50',
                                                            };
                                                        @endphp
                                                        <div class="px-3.5 py-2.5 rounded-xl bg-white dark:bg-[#151B23] border border-purple-200/80 dark:border-purple-800/50 text-xs space-y-1.5 select-text">
                                                            <div class="flex items-center justify-between gap-2">
                                                                <span class="font-bold text-gray-900 dark:text-white truncate">{{ $sAssign->title }}</span>
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 {{ $statusColors }}">
                                                                    {{ ucfirst($sAssign->status ?? 'published') }}
                                                                </span>
                                                            </div>
                                                            <div class="flex items-center gap-2 flex-wrap text-[11px] text-gray-500 dark:text-slate-400">
                                                                <span><strong class="text-gray-700 dark:text-slate-200">{{ $qCount }}</strong> {{ Str::plural('Question', $qCount) }}</span>
                                                                <span>&bull;</span>
                                                                <span><strong class="text-gray-700 dark:text-slate-200">{{ $sAssign->max_marks ?? 0 }}</strong> {{ Str::plural('Mark', $sAssign->max_marks ?? 0) }}</span>
                                                                <span>&bull;</span>
                                                                <span><strong class="text-gray-700 dark:text-slate-200">{{ $subCount }}</strong> {{ Str::plural('Submission', $subCount) }}</span>
                                                                @if($sAssign->due_date)
                                                                    <span>&bull;</span>
                                                                    <span>Due {{ $sAssign->due_date->format('M d, Y h:i A') }}</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                @endif

                <!-- ========================================================= -->
                <!-- TAB PANEL 3: COURSE OVERVIEW & ENROLLED STUDENTS           -->
                <!-- ========================================================= -->
                <div id="course-panel-overview" role="tabpanel" aria-labelledby="course-tab-btn-overview" class="hidden space-y-6">
                    
                    <!-- Course Academic Info Banner -->
                    <div class="bg-white dark:bg-[#151B23] rounded-2xl shadow-sm border border-gray-100 dark:border-[#273244] p-5 sm:p-6">
                        <div class="flex items-center gap-2.5 pb-4 mb-4 border-b border-gray-100 dark:border-[#273244]">
                            <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Academic Course Information</h3>
                                <p class="text-xs text-gray-500 dark:text-slate-400">Official curriculum, department, and semester specifications</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 {{ $isOneCreditCourse ? 'sm:grid-cols-3' : 'sm:grid-cols-4' }} gap-4">
                            <div class="bg-gray-50/70 dark:bg-[#1C2128] p-3.5 rounded-xl border border-gray-100 dark:border-[#273244]">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-400">Course Code & Name</p>
                                <p class="font-bold text-gray-900 dark:text-white text-sm mt-1 flex items-center gap-1.5 flex-wrap">
                                    <span class="font-mono text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/60 px-1.5 py-0.5 rounded text-xs border border-indigo-100 dark:border-indigo-800/60">{{ $course->code }}</span>
                                    <span>{{ $course->name }}</span>
                                </p>
                            </div>

                            <div class="bg-gray-50/70 dark:bg-[#1C2128] p-3.5 rounded-xl border border-gray-100 dark:border-[#273244]">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-400">Department</p>
                                <p class="font-bold text-gray-900 dark:text-white text-sm mt-1 truncate" title="{{ $course->department->name ?? 'N/A' }}">
                                    {{ $course->department->name ?? 'N/A' }}
                                </p>
                            </div>

                            @if($isOneCreditCourse)
                                <div class="bg-gray-50/70 dark:bg-[#1C2128] p-3.5 rounded-xl border border-gray-100 dark:border-[#273244]">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-400">Course Category</p>
                                    <p class="font-bold text-gray-900 dark:text-white text-sm mt-1">
                                        Value Added Course <span class="text-xs text-purple-600 dark:text-purple-400 font-semibold">({{ $course->credits ?? 1 }} Credit)</span>
                                    </p>
                                </div>
                            @else
                                <div class="bg-gray-50/70 dark:bg-[#1C2128] p-3.5 rounded-xl border border-gray-100 dark:border-[#273244]">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-400">Regulation & Curriculum</p>
                                    <p class="font-bold text-gray-900 dark:text-white text-sm mt-1">
                                        Regulation {{ $course->regulation->code ?? 'Standard' }}
                                        @if($course->regulation && $course->regulation->curriculum)
                                            <span class="text-xs text-gray-500 dark:text-slate-400 font-medium">({{ $course->regulation->curriculum }})</span>
                                        @endif
                                    </p>
                                </div>

                                <div class="bg-gray-50/70 dark:bg-[#1C2128] p-3.5 rounded-xl border border-gray-100 dark:border-[#273244]">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-400">Semester & Year</p>
                                    <p class="font-bold text-gray-900 dark:text-white text-sm mt-1">
                                        Year {{ $course->year ?? 1 }}, Semester {{ $course->semester ?? 1 }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Enrolled Students List Card (Full Width) -->
                    <div class="bg-white dark:bg-[#151B23] rounded-2xl shadow-sm border border-gray-100 dark:border-[#273244] overflow-hidden">
                        @if(!empty($isOneCreditCourse))
                        @php
                            $visReqStatus = $course->visibility_request_status ?? 'none';
                            $visReqAction = $course->visibility_request_action ?? ($course->is_visible_to_students ? 'hide' : 'show');
                            $isPendingVis = $visReqStatus === 'pending';
                            $isPendingHideVis = $isPendingVis && $visReqAction === 'hide';
                            $isPendingShowVis = $isPendingVis && $visReqAction !== 'hide';
                            $isRejectedVis = $visReqStatus === 'rejected';
                            $isSaViewer = Auth::user()->role === 'sa';
                            $visBannerBg = $isPendingVis
                                ? ($isPendingHideVis ? 'bg-amber-50/90 dark:bg-amber-950/25' : 'bg-indigo-50/80 dark:bg-indigo-950/20')
                                : ($isRejectedVis
                                    ? 'bg-rose-50/80 dark:bg-rose-950/20'
                                    : (!empty($course->is_visible_to_students) ? 'bg-emerald-50/70 dark:bg-emerald-950/20' : 'bg-amber-50/80 dark:bg-amber-950/20'));
                        @endphp
                        <div class="px-5 py-4 border-b border-gray-100 dark:border-[#273244] {{ $visBannerBg }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start sm:items-center gap-3 min-w-0">
                                @if($isPendingHideVis)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold shrink-0 bg-amber-100 text-amber-900 border border-amber-300">
                                        <span class="w-2 h-2 rounded-full bg-amber-600 animate-pulse"></span>
                                        Hide Pending Approval
                                    </span>
                                    <div class="text-xs font-medium text-amber-950 dark:text-amber-200">
                                        @if($isSaViewer)
                                            Faculty requested to hide this course from enrolled students. Review and accept to hide it.
                                        @else
                                            This course is still visible to students. Hide request sent to Super Admin{{ $course->visibility_requested_at ? ' (' . $course->visibility_requested_at->diffForHumans() . ')' : '' }}.
                                        @endif
                                    </div>
                                @elseif($isPendingShowVis)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold shrink-0 bg-indigo-100 text-indigo-800 border border-indigo-200">
                                        <span class="w-2 h-2 rounded-full bg-indigo-600 animate-pulse"></span>
                                        Pending Super Admin Approval
                                    </span>
                                    <div class="text-xs font-medium text-indigo-900 dark:text-indigo-200">
                                        @if($isSaViewer)
                                            Faculty requested to show this course to enrolled students. Review the course steps and accept to publish.
                                        @else
                                            Show request sent to Super Admin{{ $course->visibility_requested_at ? ' (' . $course->visibility_requested_at->diffForHumans() . ')' : '' }}. Students will see this course once Super Admin accepts.
                                        @endif
                                    </div>
                                @elseif(!empty($course->is_visible_to_students) && $isRejectedVis)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold shrink-0 bg-rose-100 text-rose-800 border border-rose-200">
                                        <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                                        Visible &bull; Hide Request Declined
                                    </span>
                                    <div class="text-xs font-medium text-rose-900 dark:text-rose-200">
                                        {{ $course->visibility_review_note ?: 'Super Admin declined the request to hide this course. It remains visible to enrolled students.' }}
                                    </div>
                                @elseif(!empty($course->is_visible_to_students))
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold shrink-0 bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                        Visible to Students
                                    </span>
                                    <div class="text-xs font-medium text-emerald-900 dark:text-emerald-200">
                                        <span>This course is approved and visible to all enrolled students.</span>
                                        @if(!empty($course->visibility_review_note))
                                            <span class="block mt-0.5 font-semibold">Super Admin Note: {{ $course->visibility_review_note }}</span>
                                        @endif
                                    </div>
                                @elseif($isRejectedVis)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold shrink-0 bg-rose-100 text-rose-800 border border-rose-200">
                                        <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                                        Declined by Super Admin
                                    </span>
                                    <div class="text-xs font-medium text-rose-900 dark:text-rose-200">
                                        {{ $course->visibility_review_note ?: 'Super Admin declined the previous request. Review your step content and click Show to Students to re-request.' }}
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold shrink-0 bg-amber-100 text-amber-800 border border-amber-200">
                                        <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                                        Hidden from Students
                                    </span>
                                    <p class="text-xs font-medium text-amber-900 dark:text-amber-200">
                                        @if($isSaViewer)
                                            Enrolled students cannot see this course yet. Review the steps or click Show to Students to publish.
                                        @else
                                            Enrolled students cannot see this course yet. After fixing the content in the steps, click Show to Students to send a publish request to Super Admin.
                                        @endif
                                    </p>
                                @endif
                            </div>

                            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                                @if($isSaViewer && $isPendingVis)
                                    <form id="occSaApproveInlineForm" method="POST" action="{{ route('interaction.one_credit_courses.visibility_approve', $course->id) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="note" id="occSaApproveInlineNote" value="">
                                        <button type="button"
                                                onclick="openOccSaInlineDecisionModal('approve')"
                                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-extrabold {{ $isPendingHideVis ? 'bg-amber-600 hover:bg-amber-700 shadow-amber-600/20' : 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-600/20' }} text-white shadow-sm transition-all cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                            <span>{{ $isPendingHideVis ? 'Accept & Hide from Students' : 'Accept & Show to Students' }}</span>
                                        </button>
                                    </form>
                                    <form id="occSaRejectInlineForm" method="POST" action="{{ route('interaction.one_credit_courses.visibility_reject', $course->id) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="note" id="occSaRejectInlineNote" value="">
                                        <button type="button"
                                                onclick="openOccSaInlineDecisionModal('reject')"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 transition-colors cursor-pointer">
                                            <span>Decline</span>
                                        </button>
                                    </form>
                                @else
                                    <form id="occToggleVisibilityForm" method="POST" action="{{ route('staff.one_credit_courses.toggle_visibility', $course->id) }}" class="shrink-0">
                                        @csrf
                                        @if($isPendingVis)
                                            <input type="hidden" name="action" value="cancel">
                                            <button type="button"
                                                    onclick="openOccVisibilityConfirmModal()"
                                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-white hover:bg-rose-50 text-slate-700 hover:text-rose-700 border border-slate-300 transition-colors cursor-pointer">
                                                <span>{{ $isPendingHideVis ? 'Cancel Hide Request' : 'Cancel Show Request' }}</span>
                                            </button>
                                        @elseif(!empty($course->is_visible_to_students))
                                            <button type="button"
                                                    onclick="openOccVisibilityConfirmModal()"
                                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-white hover:bg-amber-50 text-amber-800 border border-amber-300 shadow-2xs transition-colors cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                                                <span>Hide from Students</span>
                                            </button>
                                        @else
                                            <button type="button"
                                                    onclick="openOccVisibilityConfirmModal()"
                                                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm shadow-emerald-600/20 transition-all cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                                <span>Show to Students</span>
                                            </button>
                                        @endif
                                    </form>
                                @endif
                            </div>
                        </div>
                        @endif
                        <!-- Table Card Header -->
                        <div class="p-5 border-b border-gray-100 dark:border-[#273244] bg-gray-50/70 dark:bg-[#1C2128] flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Enrolled Students</h3>
                                        <span id="enrolledCountBadge" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                                            {{ $course->enrollments->count() }} {{ Str::plural('Student', $course->enrollments->count()) }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Students actively registered and participating in this course</p>
                                </div>
                            </div>
                            <div class="relative w-full sm:w-72">
                                <input type="text" id="studentSearchInput" oninput="filterEnrolledStudents(this.value)" placeholder="Search by name, roll no, email..." class="w-full pl-9 pr-3 py-2 text-xs bg-white dark:bg-[#151B23] border border-gray-300 dark:border-[#273244] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none transition-shadow shadow-xs font-medium">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 dark:text-slate-500">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                            </div>
                        </div>

                        <!-- Table -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead>
                                    <tr class="bg-gray-50/80 dark:bg-[#1C2128] text-[11px] uppercase tracking-wider font-bold text-gray-500 dark:text-slate-400 border-b border-gray-200 dark:border-[#273244]">
                                        <th class="py-3.5 px-4 text-center w-12">#</th>
                                        <th class="py-3.5 px-4">Student Name</th>
                                        <th class="py-3.5 px-4">Roll Number / ID</th>
                                        <th class="py-3.5 px-4">Department / Program</th>
                                        <th class="py-3.5 px-4">Email Address</th>
                                        <th class="py-3.5 px-4">Contact</th>
                                        <th class="py-3.5 px-4 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-[#273244]" id="studentsTableBody">
                                    @forelse($course->enrollments as $index => $student)
                                    @php
                                        $firstName = $student->profile->first_name ?? '';
                                        $lastName = $student->profile->last_name ?? '';
                                        $fullName = trim($firstName . ' ' . $lastName);
                                        if (empty($fullName)) {
                                            $fullName = $student->username;
                                        }
                                        $email = $student->email ?: ($student->profile->email ?? null);
                                        $phone = $student->profile->phone ?? null;
                                        $deptName = $student->profile->department->name ?? ($student->profile->departments_id ?? ($course->department->name ?? '—'));
                                        $programName = $student->profile->program->name ?? ($student->profile->programs_id ?? null);
                                    @endphp
                                    <tr class="student-row hover:bg-indigo-50/40 dark:hover:bg-indigo-950/20 transition-colors" data-student-search="{{ strtolower($fullName . ' ' . $student->username . ' ' . ($email ?? '') . ' ' . ($deptName ?? '') . ' ' . ($phone ?? '')) }}">
                                        <td class="py-3.5 px-4 text-center font-mono text-xs text-gray-400 dark:text-slate-500 font-semibold student-index">
                                            {{ $index + 1 }}
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-indigo-500 to-indigo-600 text-white flex items-center justify-center text-xs font-bold shadow-xs shrink-0">
                                                    {{ substr($firstName ?: ($student->username ?: 'S'), 0, 1) }}
                                                </div>
                                                <div>
                                                    <span class="font-bold text-gray-900 dark:text-white block leading-tight">{{ $fullName }}</span>
                                                    <span class="text-[11px] text-gray-400 dark:text-slate-500 sm:hidden font-mono">{{ $student->username }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono font-bold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700">
                                                {{ $student->username }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-xs">
                                            <p class="font-medium text-gray-800 dark:text-slate-200">{{ $deptName }}</p>
                                            @if($programName)
                                                <p class="text-[11px] text-gray-400 dark:text-slate-400">{{ $programName }}</p>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-xs">
                                            @if($email)
                                                <a href="mailto:{{ $email }}" class="inline-flex items-center gap-1.5 text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:underline">
                                                    <svg class="w-3.5 h-3.5 text-gray-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                                    {{ $email }}
                                                </a>
                                            @else
                                                <span class="text-gray-400 dark:text-slate-500 italic">Not specified</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-xs text-gray-600 dark:text-slate-300">
                                            @if($phone)
                                                <span class="font-mono">{{ $phone }}</span>
                                            @else
                                                <span class="text-gray-400 dark:text-slate-500">—</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-center">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 shadow-2xs">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                Active
                                            </span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="py-12 text-center text-gray-400 dark:text-slate-500">
                                            <div class="w-12 h-12 rounded-full bg-gray-100 dark:bg-[#1C2128] flex items-center justify-center mx-auto mb-3 text-gray-400 dark:text-slate-500">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                            </div>
                                            <p class="text-sm font-semibold text-gray-600 dark:text-slate-300">No Students Enrolled</p>
                                            <p class="text-xs text-gray-400 dark:text-slate-500 mt-1">There are currently no students registered for this course.</p>
                                        </td>
                                    </tr>
                                    @endforelse

                                    <!-- Filter No-Match State -->
                                    <tr id="no-students-matched-row" style="display: none;">
                                        <td colspan="7" class="py-10 text-center text-gray-500 dark:text-slate-400">
                                            <div class="w-10 h-10 rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center mx-auto mb-2 font-bold text-sm">
                                                !
                                            </div>
                                            <p class="text-xs font-semibold text-gray-700 dark:text-slate-200">No matching students found</p>
                                            <p class="text-[11px] text-gray-400 dark:text-slate-500 mt-0.5">Try searching with a different name or roll number.</p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
            
            <footer class="mt-8 border-t border-gray-200 dark:border-[#273244] pt-4 pb-2">
                <p class="text-center text-xs text-gray-500 dark:text-slate-400 font-medium">&copy; {{ date('Y') }} Learning Management System. Powered by <span class="font-semibold text-gray-700 dark:text-slate-200">Technology Development (TD)</span>.</p>
            </footer>
        </main>
    </div>

    <!-- Manage Materials Modal -->
    <div id="manageMaterialsModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-gray-900/70 backdrop-blur-sm p-4 overflow-y-auto transition-opacity" aria-labelledby="manageMaterialsModalTitle" aria-modal="true">
        <div class="bg-white dark:bg-[#151B23] rounded-2xl shadow-2xl w-full max-w-xl overflow-hidden border border-gray-100 dark:border-[#273244] transform transition-all my-8" role="dialog">
            <!-- Modal Header -->
            <div class="modal-header px-6 py-5 sm:py-6 border-b border-gray-100 dark:border-[#273244] bg-slate-50/80 dark:bg-[#1C2128] flex justify-between items-center">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-xs shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    </div>
                    <div>
                        <h3 id="manageMaterialsModalTitle" class="text-base sm:text-lg font-bold text-gray-900 dark:text-white leading-tight">Manage Course Materials</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400 font-medium mt-1">{{ $course->code }} &bull; {{ $course->name }}</p>
                    </div>
                </div>
                <button type="button" onclick="closeManageMaterialsModal()" class="w-9 h-9 rounded-xl text-gray-400 dark:text-slate-400 hover:text-gray-600 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-[#273244] flex items-center justify-center transition-colors focus:outline-none cursor-pointer" aria-label="Close modal">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Segmented Switcher Controls (Link vs File) -->
            <div class="p-4 bg-gray-50/50 dark:bg-[#151B23] border-b border-gray-100 dark:border-[#273244]">
                <div class="modal-tab-track grid grid-cols-2 gap-2 p-1.5 bg-gray-200/70 dark:bg-[#0D1117] rounded-xl border border-transparent dark:border-[#273244]">
                    <button type="button" id="tab-link-btn" class="modal-tab-btn flex items-center justify-center gap-2 py-2.5 px-4 text-xs sm:text-sm font-bold rounded-lg transition-all shadow-xs bg-white dark:bg-[#273244] text-indigo-700 dark:text-indigo-300 border border-gray-200/50 dark:border-[#384457] cursor-pointer">
                        <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                        <span>Web Link</span>
                    </button>
                    <button type="button" id="tab-file-btn" class="modal-tab-btn flex items-center justify-center gap-2 py-2.5 px-4 text-xs sm:text-sm font-semibold rounded-lg transition-all text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white hover:bg-white/50 dark:hover:bg-[#161B22] border border-transparent cursor-pointer">
                        <svg class="w-4 h-4 text-gray-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                        <span>Upload File</span>
                    </button>
                </div>
            </div>

            <div class="p-6">
                <!-- Add Link Form -->
                <div id="tab-link-content" class="block">
                    <form action="{{ $materialStoreRoute }}" method="POST">
                        @csrf
                        <input type="hidden" name="type" value="link">
                        <input type="hidden" name="return_tab" class="material-return-tab" value="">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-1.5">Material Title <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 dark:text-slate-500">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </div>
                                    <input type="text" name="title" value="{{ old('type') === 'link' ? old('title') : '' }}" placeholder="e.g., Lecture 1 Video / Unit 1 Notes" class="w-full pl-9 pr-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error('title') border-red-500 @enderror transition-all font-medium" required>
                                </div>
                                @if(old('type') === 'link')
                                    @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                @endif
                            </div>

                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300">Material Division / Section <span class="text-red-500">*</span></label>
                                    <button type="button" onclick="toggleDivisionCreator('link')" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 transition-colors cursor-pointer">
                                        <span>+ Create Division</span>
                                    </button>
                                </div>
                                <select name="division" id="link-division-select" onchange="handleDivisionSelectChange(this, 'link')" class="course-division-select w-full px-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error('division') border-red-500 @enderror transition-all font-medium" required>
                                    <option value="">Select Division</option>
                                    @foreach($subfolderCategories as $divKey => $divMeta)
                                        <option value="{{ $divKey }}" {{ old('type') === 'link' && (old('division') == $divKey || (!old('division') && $divKey === 'Additional material')) ? 'selected' : '' }}>{{ $divMeta['icon'] }} {{ $divKey }}</option>
                                    @endforeach
                                    <option value="__create_new__">+ Create New Division...</option>
                                </select>
                                <div id="link-division-creator" class="hidden mt-2.5 p-3 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/60 space-y-2">
                                    <label class="block text-[11px] font-bold text-indigo-900 dark:text-indigo-200">New Division Name</label>
                                    <div class="flex items-center gap-2">
                                        <input type="text" id="link-custom-division-input" name="custom_division" maxlength="100" placeholder="e.g., Unit 1, Module 2, Workshop Day 1" class="flex-1 px-3 py-2 text-xs border border-indigo-200 dark:border-indigo-800 bg-white dark:bg-[#151B23] text-gray-900 dark:text-white rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                        <button type="button" onclick="saveCustomCourseDivision('link')" id="link-save-division-btn" class="px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition-colors cursor-pointer shrink-0">Create &amp; Select</button>
                                        <button type="button" onclick="toggleDivisionCreator('link', false)" class="px-2.5 py-2 bg-white dark:bg-[#1C2128] text-gray-600 dark:text-slate-300 border border-gray-200 dark:border-[#273244] text-xs font-semibold rounded-lg hover:bg-gray-50 cursor-pointer shrink-0">Cancel</button>
                                    </div>
                                    <p id="link-division-feedback" class="hidden text-[11px] font-semibold"></p>
                                </div>
                                @if(old('type') === 'link')
                                    @error('division') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-1.5">Platform / Source <span class="text-red-500">*</span></label>
                                <select name="platform" id="link-platform-select" class="w-full px-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error('platform') border-red-500 @enderror transition-all font-medium" required>
                                    <option value="onedrive" {{ old('platform') == 'onedrive' || !old('platform') ? 'selected' : '' }}>☁️ Microsoft OneDrive (Vignan University)</option>
                                    <option value="sharepoint" {{ old('type') === 'link' && old('platform') == 'sharepoint' ? 'selected' : '' }}>🏢 Microsoft SharePoint</option>
                                    <option value="drive" {{ old('type') === 'link' && old('platform') == 'drive' ? 'selected' : '' }}>📁 Google Drive Folder / File</option>
                                    <option value="Reference Portal" {{ old('type') === 'link' && old('platform') == 'Reference Portal' ? 'selected' : '' }}>🌐 Reference Portal / Academic Roadmap</option>
                                    <option value="website" {{ old('type') === 'link' && old('platform') == 'website' ? 'selected' : '' }}>🔗 External Website / Documentation</option>
                                </select>
                                @if(old('type') === 'link')
                                    @error('platform') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                @endif
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-1.5">OneDrive Link URL <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 dark:text-slate-500">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                                    </div>
                                    <input type="url" name="url" id="link-url-input" value="{{ old('type') === 'link' ? old('url') : '' }}" placeholder="https://vignanuniversityorg-my.sharepoint.com/..." class="w-full pl-9 pr-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error('url') border-red-500 @enderror transition-all font-medium" required>
                                </div>
                                <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-1 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span>Must be an official Vignan University OneDrive link (<span class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">https://vignanuniversityorg-my.sharepoint.com/...</span>).</span>
                                </p>
                                @if(old('type') === 'link')
                                    @error('url') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                @endif

                                <!-- Dynamic Live URL Detection Card (OneDrive / SharePoint / Office Docs / Video) -->
                                <div id="link-detection-banner" class="hidden mt-2.5 p-3 rounded-xl border transition-all text-xs flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span id="link-detection-icon" class="text-lg shrink-0">☁️</span>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <p id="link-detection-title" class="font-bold truncate"></p>
                                                <span id="link-detection-badge" class="px-1.5 py-0.5 rounded font-mono font-bold text-[10px] uppercase"></span>
                                            </div>
                                            <p id="link-detection-sub" class="text-[11px] opacity-80 mt-0.5 truncate"></p>
                                        </div>
                                    </div>
                                    <span id="link-auto-allocated" class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-md"></span>
                                </div>
                            </div>
                            @if($isOneCreditCourse && $courseSteps->isNotEmpty())
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-1.5">Assign to Learning Step <span class="text-gray-400 font-normal normal-case">(Optional)</span></label>
                                <select id="link-step-select" name="one_credit_step_id" class="no-tomselect w-full px-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all font-medium">
                                    <option value="">-- Not assigned to a specific Step --</option>
                                    @foreach($courseSteps as $stIdx => $stOpt)
                                        @php $stLabel = preg_match('/^step\s*' . ($stIdx + 1) . '(?:\b|:|\s|-|—)/i', trim($stOpt->title)) ? trim($stOpt->title) : 'Step ' . ($stIdx + 1) . ': ' . trim($stOpt->title); @endphp
                                        <option value="{{ $stOpt->id }}" {{ old('type') === 'link' && (string) old('one_credit_step_id') === (string) $stOpt->id ? 'selected' : '' }}>{{ $stLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            <div class="pt-4 border-t border-gray-100 dark:border-[#273244] flex items-center justify-end gap-2.5">
                                <button type="button" onclick="closeManageMaterialsModal()" class="px-4 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 dark:text-slate-300 bg-white dark:bg-[#1C2128] border border-gray-300 dark:border-[#273244] rounded-xl hover:bg-gray-50 dark:hover:bg-[#273244] transition-colors focus:outline-none cursor-pointer">Cancel</button>
                                <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold py-2.5 px-5 rounded-xl shadow-xs hover:shadow transition-all cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    <span>Save Link Material</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Upload File Form -->
                <div id="tab-file-content" class="hidden">
                    <form action="{{ $materialStoreRoute }}" method="POST" enctype="multipart/form-data" id="course-material-upload-form">
                        @csrf
                        <input type="hidden" name="type" value="file">
                        <input type="hidden" name="return_tab" class="material-return-tab" value="">
                        <input type="hidden" name="file_base64" id="file_base64">
                        <input type="hidden" name="file_name" id="file_name">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-1.5">Document Title <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 dark:text-slate-500">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    </div>
                                    <input type="text" name="title" value="{{ old('type') === 'file' ? old('title') : '' }}" placeholder="e.g., Unit 1 Lecture Presentation" class="w-full pl-9 pr-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error('title') border-red-500 @enderror transition-all font-medium" required>
                                </div>
                                @if(old('type') === 'file')
                                    @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                @endif
                            </div>
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300">Material Division / Section <span class="text-red-500">*</span></label>
                                    <button type="button" onclick="toggleDivisionCreator('file')" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 transition-colors cursor-pointer">
                                        <span>+ Create Division</span>
                                    </button>
                                </div>
                                <select name="division" id="file-division-select" onchange="handleDivisionSelectChange(this, 'file')" class="course-division-select w-full px-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error('division') border-red-500 @enderror transition-all font-medium" required>
                                    <option value="">Select Division</option>
                                    @foreach($subfolderCategories as $divKey => $divMeta)
                                        <option value="{{ $divKey }}" {{ old('type') === 'file' && (old('division') == $divKey || (!old('division') && $divKey === 'Additional material')) ? 'selected' : '' }}>{{ $divMeta['icon'] }} {{ $divKey }}</option>
                                    @endforeach
                                    <option value="__create_new__">+ Create New Division...</option>
                                </select>
                                <div id="file-division-creator" class="hidden mt-2.5 p-3 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/60 space-y-2">
                                    <label class="block text-[11px] font-bold text-indigo-900 dark:text-indigo-200">New Division Name</label>
                                    <div class="flex items-center gap-2">
                                        <input type="text" id="file-custom-division-input" name="custom_division" maxlength="100" placeholder="e.g., Unit 1, Module 2, Workshop Day 1" class="flex-1 px-3 py-2 text-xs border border-indigo-200 dark:border-indigo-800 bg-white dark:bg-[#151B23] text-gray-900 dark:text-white rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                        <button type="button" onclick="saveCustomCourseDivision('file')" id="file-save-division-btn" class="px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition-colors cursor-pointer shrink-0">Create &amp; Select</button>
                                        <button type="button" onclick="toggleDivisionCreator('file', false)" class="px-2.5 py-2 bg-white dark:bg-[#1C2128] text-gray-600 dark:text-slate-300 border border-gray-200 dark:border-[#273244] text-xs font-semibold rounded-lg hover:bg-gray-50 cursor-pointer shrink-0">Cancel</button>
                                    </div>
                                    <p id="file-division-feedback" class="hidden text-[11px] font-semibold"></p>
                                </div>
                                @if(old('type') === 'file')
                                    @error('division') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                @endif
                            </div>
                            @if($isOneCreditCourse && $courseSteps->isNotEmpty())
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-1.5">Assign to Learning Step <span class="text-gray-400 font-normal normal-case">(Optional)</span></label>
                                <select id="file-step-select" name="one_credit_step_id" class="no-tomselect w-full px-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all font-medium">
                                    <option value="">-- Not assigned to a specific Step --</option>
                                    @foreach($courseSteps as $stIdx => $stOpt)
                                        @php $stLabel = preg_match('/^step\s*' . ($stIdx + 1) . '(?:\b|:|\s|-|—)/i', trim($stOpt->title)) ? trim($stOpt->title) : 'Step ' . ($stIdx + 1) . ': ' . trim($stOpt->title); @endphp
                                        <option value="{{ $stOpt->id }}" {{ old('type') === 'file' && (string) old('one_credit_step_id') === (string) $stOpt->id ? 'selected' : '' }}>{{ $stLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            <input type="hidden" name="platform" id="file-type-select" value="{{ old('type') === 'file' ? old('platform', '') : '' }}">
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300">Choose File <span class="text-red-500">*</span></label>
                                    <span class="text-[11px] font-semibold text-gray-400 dark:text-slate-500">Max 25MB</span>
                                </div>
                                
                                <div id="file-dropzone-container" class="border-2 border-dashed border-gray-300 dark:border-[#273244] hover:border-indigo-400 dark:hover:border-indigo-500/70 rounded-2xl p-5 text-center bg-gray-50/50 dark:bg-[#1C2128]/50 hover:bg-indigo-50/30 dark:hover:bg-indigo-950/20 transition-all cursor-pointer relative group">
                                    <div class="flex flex-col items-center justify-center">
                                        <div id="file-icon-preview" class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mb-2 shadow-2xs border border-indigo-100 dark:border-indigo-800/50 transition-transform">
                                            <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                                        </div>
                                        <p id="file-select-title" class="text-xs font-bold text-gray-700 dark:text-slate-200 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">Click to select document</p>
                                        <p id="file-select-subtitle" class="text-[10px] text-gray-400 dark:text-slate-500 mt-0.5">Supports PDF, DOCX, PPTX, XLSX, TXT, CSV, ZIP (Max 25MB)</p>
                                    </div>
                                    <input type="file" name="file" id="file-upload-input" accept=".pdf,.doc,.docx,.ppt,.pptx,.pps,.ppsx,.xls,.xlsx,.csv,.txt,.zip,.rar,.png,.jpg,.jpeg,.webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                </div>

                                <!-- Dynamic In-Modal File Size Error Alert Banner -->
                                <div id="file-size-error-banner" class="hidden mt-3 p-3.5 bg-red-50 dark:bg-red-950/40 border-2 border-red-200 dark:border-red-900/50 rounded-xl flex items-start gap-3 text-red-800 dark:text-red-300 transition-all shadow-2xs">
                                    <div class="w-7 h-7 rounded-lg bg-red-100 dark:bg-red-900/50 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-bold text-red-900 dark:text-red-200" id="file-size-error-title">File Size Exceeds 25MB Limit</p>
                                        <p class="text-[11px] font-medium text-red-700 dark:text-red-300 mt-0.5 leading-relaxed" id="file-size-error-msg">The selected file exceeds the maximum allowed limit of 25MB. Please choose a smaller file.</p>
                                    </div>
                                    <button type="button" onclick="dismissFileSizeError()" class="text-red-400 hover:text-red-700 dark:hover:text-red-200 p-1 rounded-md transition-colors cursor-pointer" title="Dismiss">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                </div>

                                @if(old('type') === 'file')
                                    @error('file')
                                        <div class="mt-3 p-3 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900/50 rounded-xl flex items-center gap-2 text-xs text-red-700 dark:text-red-300 font-semibold">
                                            <svg class="w-4 h-4 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            <span>{{ $message }}</span>
                                        </div>
                                    @enderror
                                @endif
                            </div>
                            <div class="pt-4 border-t border-gray-100 dark:border-[#273244] flex items-center justify-end gap-2.5">
                                <button type="button" onclick="closeManageMaterialsModal()" class="px-4 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 dark:text-slate-300 bg-white dark:bg-[#1C2128] border border-gray-300 dark:border-[#273244] rounded-xl hover:bg-gray-50 dark:hover:bg-[#273244] transition-colors focus:outline-none cursor-pointer">Cancel</button>
                                <button type="submit" id="submit-upload-btn" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold py-2.5 px-5 rounded-xl shadow-xs hover:shadow transition-all cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                    <span>Upload Document</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div id="passwordModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-gray-900 bg-opacity-50 backdrop-blur-sm transition-opacity">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 overflow-hidden transform transition-all">
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-indigo-50">
                <h3 class="text-lg font-bold text-indigo-900">Change Password</h3>
                <button type="button" id="closePasswordModal" class="text-indigo-400 hover:text-indigo-600 focus:outline-none" aria-label="Close Password Modal">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="p-6">
                <form action="{{ route('password.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                            <input type="password" name="password" placeholder="Enter new password" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                            @error('password')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                            <input type="password" name="password_confirmation" placeholder="Confirm new password" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" id="cancelPasswordModal" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">Cancel</button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 shadow-sm">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Allocate / Edit Division Modal -->
    <div id="allocateDivisionModal" class="fixed inset-0 z-[110] hidden flex items-center justify-center bg-gray-900/70 backdrop-blur-sm p-4 overflow-y-auto transition-opacity" aria-labelledby="allocateDivisionModalTitle" aria-modal="true">
        <div class="bg-white dark:bg-[#151B23] rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden border border-gray-100 dark:border-[#273244] transform transition-all my-8" role="dialog">
            <!-- Modal Header -->
            <div class="modal-header px-6 py-5 sm:py-6 border-b border-gray-100 dark:border-[#273244] bg-slate-50/80 dark:bg-[#1C2128] flex justify-between items-center">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-xs shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    </div>
                    <div>
                        <h3 id="allocateDivisionModalTitle" class="text-base sm:text-lg font-bold text-gray-900 dark:text-white leading-tight">Allocate / Reallocate Material</h3>
                        <p id="allocate-material-subtitle" class="text-xs text-gray-500 dark:text-slate-400 font-medium mt-1">Assign or update the division section for this material</p>
                    </div>
                </div>
                <button type="button" onclick="closeAllocateDivisionModal()" class="w-9 h-9 rounded-xl text-gray-400 dark:text-slate-400 hover:text-gray-600 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-[#273244] flex items-center justify-center transition-colors focus:outline-none cursor-pointer" aria-label="Close modal">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Modal Body Form -->
            <form id="allocateDivisionForm" method="POST" action="">
                @csrf
                @method('PUT')
                <input type="hidden" id="allocate-material-id" name="id" value="">

                <div class="p-6 space-y-4">
                    <!-- Material Title Input -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-1.5">Material Title <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 dark:text-slate-500">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            </div>
                            <input type="text" id="allocate-title-input" name="title" class="w-full pl-9 pr-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all font-medium" required>
                        </div>
                    </div>

                    <!-- Material Division Select -->
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300">Material Division / Section <span class="text-red-500">*</span></label>
                            <button type="button" onclick="toggleDivisionCreator('allocate')" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 transition-colors cursor-pointer">
                                <span>+ Create Division</span>
                            </button>
                        </div>
                        <select id="allocate-division-select" name="division" onchange="handleDivisionSelectChange(this, 'allocate')" class="course-division-select w-full px-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all font-medium shadow-2xs" required>
                            <option value="">-- Select Division --</option>
                            @foreach($subfolderCategories as $divKey => $divMeta)
                                <option value="{{ $divKey }}">{{ $divMeta['icon'] }} {{ $divKey }}</option>
                            @endforeach
                            <option value="__create_new__">+ Create New Division...</option>
                        </select>
                        <div id="allocate-division-creator" class="hidden mt-2.5 p-3 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/60 space-y-2">
                            <label class="block text-[11px] font-bold text-indigo-900 dark:text-indigo-200">New Division Name</label>
                            <div class="flex items-center gap-2">
                                <input type="text" id="allocate-custom-division-input" name="custom_division" maxlength="100" placeholder="e.g., Unit 1, Module 2, Workshop Day 1" class="flex-1 px-3 py-2 text-xs border border-indigo-200 dark:border-indigo-800 bg-white dark:bg-[#151B23] text-gray-900 dark:text-white rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                <button type="button" onclick="saveCustomCourseDivision('allocate')" id="allocate-save-division-btn" class="px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition-colors cursor-pointer shrink-0">Create &amp; Select</button>
                                <button type="button" onclick="toggleDivisionCreator('allocate', false)" class="px-2.5 py-2 bg-white dark:bg-[#1C2128] text-gray-600 dark:text-slate-300 border border-gray-200 dark:border-[#273244] text-xs font-semibold rounded-lg hover:bg-gray-50 cursor-pointer shrink-0">Cancel</button>
                            </div>
                            <p id="allocate-division-feedback" class="hidden text-[11px] font-semibold"></p>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-1">Select a predefined or custom division so students and faculty can find this resource organized properly.</p>
                    </div>

                    <!-- Platform / Source Selection (Optional) -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-1.5">Platform / Format</label>
                        <input type="text" id="allocate-platform-select" name="platform" placeholder="e.g. pdf, ppt, youtube, website" class="w-full px-3 py-2 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-gray-50/50 dark:bg-[#1C2128] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all font-medium">
                    </div>

                    @if($isOneCreditCourse && $courseSteps->isNotEmpty())
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-1.5">Learning Step Assignment</label>
                        <select id="allocate-step-select" name="one_credit_step_id" class="no-tomselect w-full px-3 py-2.5 text-xs sm:text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all font-medium shadow-2xs">
                            <option value="">-- Not assigned to a specific Step --</option>
                            @foreach($courseSteps as $stIdx => $stOpt)
                                @php $stLabel = preg_match('/^step\s*' . ($stIdx + 1) . '(?:\b|:|\s|-|—)/i', trim($stOpt->title)) ? trim($stOpt->title) : 'Step ' . ($stIdx + 1) . ': ' . trim($stOpt->title); @endphp
                                <option value="{{ $stOpt->id }}">{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="pt-4 border-t border-gray-100 dark:border-[#273244] flex items-center justify-end gap-2.5">
                        <button type="button" onclick="closeAllocateDivisionModal()" class="px-4 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 dark:text-slate-300 bg-white dark:bg-[#1C2128] border border-gray-300 dark:border-[#273244] rounded-xl hover:bg-gray-50 dark:hover:bg-[#273244] focus:outline-none transition-colors cursor-pointer">Cancel</button>
                        <button type="submit" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold py-2.5 px-5 rounded-xl shadow-xs hover:shadow transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>Save Allocation</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Custom Division Creator (Shared across Link, File, and Allocate modals)
        window.addDivisionOptionToAllSelects = function(divisionName) {
            if (!divisionName) return;
            document.querySelectorAll('.course-division-select').forEach(sel => {
                const exists = Array.from(sel.options).some(opt => opt.value.toLowerCase() === divisionName.toLowerCase());
                if (!exists) {
                    const opt = document.createElement('option');
                    opt.value = divisionName;
                    opt.textContent = '📂 ' + divisionName;
                    const createNewOpt = Array.from(sel.options).find(o => o.value === '__create_new__');
                    if (createNewOpt) {
                        sel.insertBefore(opt, createNewOpt);
                    } else {
                        sel.appendChild(opt);
                    }
                }
            });
        };

        window.toggleDivisionCreator = function(scope, forceShow = null) {
            const box = document.getElementById(scope + '-division-creator');
            const input = document.getElementById(scope + '-custom-division-input');
            const select = document.getElementById(scope + '-division-select');
            const feedback = document.getElementById(scope + '-division-feedback');
            if (!box || !input || !select) return;

            const shouldShow = forceShow !== null ? forceShow : box.classList.contains('hidden');
            if (shouldShow) {
                box.dataset.prevValue = select.value && select.value !== '__create_new__' ? select.value : '';
                box.classList.remove('hidden');
                if (feedback) {
                    feedback.classList.add('hidden');
                    feedback.textContent = '';
                }
                setTimeout(() => input.focus(), 40);
            } else {
                box.classList.add('hidden');
                input.required = false;
                if (select.value === '__create_new__') {
                    select.value = box.dataset.prevValue || '';
                }
            }
        };

        window.handleDivisionSelectChange = function(selectEl, scope) {
            const box = document.getElementById(scope + '-division-creator');
            const input = document.getElementById(scope + '-custom-division-input');
            if (selectEl.value === '__create_new__') {
                window.toggleDivisionCreator(scope, true);
                if (input) input.required = true;
            } else if (box && !box.classList.contains('hidden')) {
                box.dataset.prevValue = selectEl.value;
                box.classList.add('hidden');
                if (input) input.required = false;
            }
        };

        window.saveCustomCourseDivision = async function(scope) {
            const input = document.getElementById(scope + '-custom-division-input');
            const select = document.getElementById(scope + '-division-select');
            const btn = document.getElementById(scope + '-save-division-btn');
            const feedback = document.getElementById(scope + '-division-feedback');
            const box = document.getElementById(scope + '-division-creator');
            if (!input || !select || !btn) return;

            const name = input.value.trim();
            if (!name) {
                if (feedback) {
                    feedback.textContent = 'Please enter a division name.';
                    feedback.className = 'text-[11px] font-semibold text-rose-600';
                    feedback.classList.remove('hidden');
                }
                input.focus();
                return;
            }

            const origText = btn.innerText;
            btn.disabled = true;
            btn.innerText = 'Saving...';

            try {
                const res = await fetch(@json($divisionStoreRoute), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                    },
                    body: JSON.stringify({ name }),
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Unable to create division.');
                }

                window.addDivisionOptionToAllSelects(data.name);
                select.value = data.name;
                input.value = '';
                input.required = false;
                if (box) box.dataset.prevValue = data.name;
                if (feedback) {
                    feedback.textContent = data.message || `Division "${data.name}" created and selected.`;
                    feedback.className = 'text-[11px] font-semibold text-emerald-700 dark:text-emerald-300';
                    feedback.classList.remove('hidden');
                }
                setTimeout(() => {
                    if (box) box.classList.add('hidden');
                }, 900);
            } catch (err) {
                if (feedback) {
                    feedback.textContent = err.message || 'Failed to create division.';
                    feedback.className = 'text-[11px] font-semibold text-rose-600';
                    feedback.classList.remove('hidden');
                }
            } finally {
                btn.disabled = false;
                btn.innerText = origText;
            }
        };

        ['link', 'file', 'allocate'].forEach(scope => {
            document.getElementById(scope + '-custom-division-input')?.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    window.saveCustomCourseDivision(scope);
                }
            });
        });

        // Allocate Division Modal Open / Close Handlers
        window.openAllocateDivisionModal = function(data) {
            const modal = document.getElementById('allocateDivisionModal');
            const form = document.getElementById('allocateDivisionForm');
            const titleInput = document.getElementById('allocate-title-input');
            const divisionSelect = document.getElementById('allocate-division-select');
            const platformInput = document.getElementById('allocate-platform-select');
            const stepSelect = document.getElementById('allocate-step-select');
            const idInput = document.getElementById('allocate-material-id');
            const subtitleEl = document.getElementById('allocate-material-subtitle');

            if (!modal || !form) return;

            if (data.updateUrl) {
                form.action = data.updateUrl;
            }
            if (idInput && data.id) idInput.value = data.id;
            if (titleInput && data.title) titleInput.value = data.title;
            window.toggleDivisionCreator('allocate', false);
            if (divisionSelect && data.division) {
                window.addDivisionOptionToAllSelects(data.division);
                divisionSelect.value = data.division;
            }
            if (platformInput) platformInput.value = data.platform || '';
            if (stepSelect) stepSelect.value = data.step_id ? String(data.step_id) : '';
            if (subtitleEl) {
                subtitleEl.textContent = `Type: ${(data.type || 'Material').toUpperCase()} • Format: ${data.platform || 'Standard'}`;
            }

            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            setTimeout(() => {
                if (divisionSelect) divisionSelect.focus();
            }, 50);
        };

        window.closeAllocateDivisionModal = function() {
            const modal = document.getElementById('allocateDivisionModal');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        };

        // Close Allocate Modal on backdrop click
        document.getElementById('allocateDivisionModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                window.closeAllocateDivisionModal();
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.closeAllocateDivisionModal();
                window.closeManageMaterialsModal();
            }
        });

        // Manage Materials Modal Open / Close Handlers
        window.openManageMaterialsModal = function(initialTab = null, preselectedStepId = null, returnToStructure = false, stepLabel = null) {
            const modal = document.getElementById('manageMaterialsModal');
            const titleEl = document.getElementById('manageMaterialsModalTitle');
            if (modal) {
                if (initialTab === 'file') {
                    document.getElementById('tab-file-btn')?.click();
                } else if (initialTab === 'link') {
                    document.getElementById('tab-link-btn')?.click();
                }
                const stepVal = preselectedStepId ? String(preselectedStepId) : '';
                const linkStepSel = document.getElementById('link-step-select');
                const fileStepSel = document.getElementById('file-step-select');
                if (linkStepSel) linkStepSel.value = stepVal;
                if (fileStepSel) fileStepSel.value = stepVal;
                document.querySelectorAll('.material-return-tab').forEach(inp => {
                    inp.value = returnToStructure ? 'structure' : '';
                });
                if (titleEl) {
                    titleEl.textContent = (preselectedStepId && stepLabel)
                        ? `Add Content to ${stepLabel}`
                        : 'Manage Course Materials';
                }
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        };

        window.closeManageMaterialsModal = function() {
            const modal = document.getElementById('manageMaterialsModal');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        };

        // Close on backdrop click
        document.getElementById('manageMaterialsModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                window.closeManageMaterialsModal();
            }
        });

        @if($errors->has('title') || $errors->has('platform') || $errors->has('url') || $errors->has('file') || old('type') || session('error'))
            window.addEventListener('DOMContentLoaded', function() {
                window.openManageMaterialsModal();
                @if($errors->has('file') || old('type') === 'file' || (session('error') && (str_contains(session('error'), 'file') || str_contains(session('error'), '25MB'))))
                    const fileBtn = document.getElementById('tab-file-btn');
                    if (fileBtn) fileBtn.click();
                @endif
            });
        @endif

        if (typeof window.initLMSUI === 'function') {
            window.initLMSUI();
        }
        @if($errors->has('password'))
            if (window.openPwdModal) window.openPwdModal();
        @endif

        // Cooperative Tab Switcher (Materials, Assignments, Structure, Overview)
        window.switchCourseTab = function(tabKey) {
            const panels = {
                materials: document.getElementById('course-panel-materials'),
                assignments: document.getElementById('course-panel-assignments'),
                structure: document.getElementById('course-panel-structure'),
                overview: document.getElementById('course-panel-overview')
            };

            const metricCards = {
                materials: document.getElementById('metric-card-materials'),
                assignments: document.getElementById('metric-card-assignments'),
                structure: document.getElementById('metric-card-structure'),
                overview: document.getElementById('metric-card-overview')
            };

            Object.keys(panels).forEach(key => {
                if (key === tabKey) {
                    if (panels[key]) panels[key].classList.remove('hidden');
                    if (metricCards[key]) {
                        metricCards[key].classList.add('is-active-tab');
                    }
                    window.history.replaceState(null, null, '#' + key);
                } else {
                    if (panels[key]) panels[key].classList.add('hidden');
                    if (metricCards[key]) {
                        metricCards[key].classList.remove('is-active-tab');
                    }
                }
            });
        };

        // Sub-Folder State & Quick Selection
        let activeSubfolderFilter = 'all';

        window.selectSubfolder = function(catKey) {
            activeSubfolderFilter = catKey;
            
            // Update Tab Active Styles
            document.querySelectorAll('.subfolder-tab-btn').forEach(btn => {
                const targetCat = btn.getAttribute('data-subfolder-target');
                const badge = btn.querySelector('.tab-badge');
                if (targetCat === catKey) {
                    btn.className = 'subfolder-tab-btn inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all bg-indigo-600 text-white shadow-xs cursor-pointer';
                    if (badge) badge.className = 'tab-badge px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/20 text-white';
                } else {
                    btn.className = 'subfolder-tab-btn inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-700 hover:text-gray-900 bg-white border border-gray-200 hover:border-gray-300 transition-all shadow-2xs cursor-pointer';
                    if (badge) badge.className = 'tab-badge px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-700';
                }
            });

            // Automatically open / expand the selected section directly!
            if (catKey !== 'all') {
                const section = document.getElementById('subfolder-section-' + catKey);
                if (section) {
                    const body = section.querySelector('.subfolder-content-body');
                    const chevron = section.querySelector('.subfolder-chevron');
                    const toggleText = section.querySelector('.subfolder-toggle-text');
                    if (body) body.classList.remove('hidden');
                    if (chevron) chevron.classList.remove('rotate-180');
                    if (toggleText) toggleText.textContent = 'Collapse';
                }
                allFoldersExpanded = true;
                const btnText = document.getElementById('toggleAllSubfoldersText');
                const btnIcon = document.getElementById('toggleAllSubfoldersIcon');
                if (btnText) btnText.textContent = 'Collapse All';
                if (btnIcon) btnIcon.classList.remove('rotate-180');
            } else {
                allFoldersExpanded = true;
                const btnText = document.getElementById('toggleAllSubfoldersText');
                const btnIcon = document.getElementById('toggleAllSubfoldersIcon');
                if (btnText) btnText.textContent = 'Collapse All';
                if (btnIcon) btnIcon.classList.remove('rotate-180');
                document.querySelectorAll('.subfolder-section').forEach(section => {
                    const body = section.querySelector('.subfolder-content-body');
                    const chevron = section.querySelector('.subfolder-chevron');
                    const toggleText = section.querySelector('.subfolder-toggle-text');
                    if (body) body.classList.remove('hidden');
                    if (chevron) chevron.classList.remove('rotate-180');
                    if (toggleText) toggleText.textContent = 'Collapse';
                });
            }

            window.filterMaterialsLive();
        };

        window.toggleSubfolder = function(catKey) {
            const section = document.getElementById('subfolder-section-' + catKey);
            if (!section) return;
            const body = section.querySelector('.subfolder-content-body');
            const chevron = section.querySelector('.subfolder-chevron');
            const toggleText = section.querySelector('.subfolder-toggle-text');
            
            if (body.classList.contains('hidden')) {
                body.classList.remove('hidden');
                if (chevron) chevron.classList.remove('rotate-180');
                if (toggleText) toggleText.textContent = 'Collapse';
            } else {
                body.classList.add('hidden');
                if (chevron) chevron.classList.add('rotate-180');
                if (toggleText) toggleText.textContent = 'Expand';
            }
        };

        let allFoldersExpanded = true;
        window.toggleAllSubfolders = function() {
            allFoldersExpanded = !allFoldersExpanded;
            const btnText = document.getElementById('toggleAllSubfoldersText');
            const btnIcon = document.getElementById('toggleAllSubfoldersIcon');
            if (btnText) btnText.textContent = allFoldersExpanded ? 'Collapse All' : 'Expand All';
            if (btnIcon) {
                if (allFoldersExpanded) btnIcon.classList.remove('rotate-180');
                else btnIcon.classList.add('rotate-180');
            }

            document.querySelectorAll('.subfolder-section').forEach(section => {
                const body = section.querySelector('.subfolder-content-body');
                const chevron = section.querySelector('.subfolder-chevron');
                const toggleText = section.querySelector('.subfolder-toggle-text');
                if (body && chevron && toggleText) {
                    if (allFoldersExpanded) {
                        body.classList.remove('hidden');
                        chevron.classList.remove('rotate-180');
                        toggleText.textContent = 'Collapse';
                    } else {
                        body.classList.add('hidden');
                        chevron.classList.add('rotate-180');
                        toggleText.textContent = 'Expand';
                    }
                }
            });
        };

        // Course Materials Layout State (Cards vs Table)
        let currentCourseMaterialsLayout = 'cards';

        window.setCourseMaterialsLayout = function(layout) {
            currentCourseMaterialsLayout = layout;
            const btnCards = document.getElementById('course-mat-btn-cards');
            const btnTable = document.getElementById('course-mat-btn-table');
            const cardsWrap = document.getElementById('courseMaterialsCardsWrap');
            const tableWrap = document.getElementById('courseMaterialsTableWrap');
            const collapseBtn = document.getElementById('toggleAllSubfoldersBtn');
            const iconCards = btnCards?.querySelector('svg');
            const iconTable = btnTable?.querySelector('svg');

            if (layout === 'cards') {
                if (btnCards) btnCards.className = 'px-2.5 py-1 rounded-lg text-xs font-bold transition-all bg-indigo-50 text-indigo-700 border border-indigo-200 cursor-pointer flex items-center gap-1.5';
                if (btnTable) btnTable.className = 'px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition-all cursor-pointer flex items-center gap-1.5';
                if (iconCards) iconCards.setAttribute('class', 'w-3.5 h-3.5 text-indigo-600');
                if (iconTable) iconTable.setAttribute('class', 'w-3.5 h-3.5 text-gray-400');

                if (cardsWrap) cardsWrap.classList.remove('hidden');
                if (tableWrap) tableWrap.classList.add('hidden');
                if (collapseBtn) collapseBtn.classList.remove('hidden');
            } else {
                if (btnCards) btnCards.className = 'px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-600 hover:text-gray-900 transition-all cursor-pointer flex items-center gap-1.5';
                if (btnTable) btnTable.className = 'px-2.5 py-1 rounded-lg text-xs font-bold transition-all bg-indigo-50 text-indigo-700 border border-indigo-200 cursor-pointer flex items-center gap-1.5';
                if (iconCards) iconCards.setAttribute('class', 'w-3.5 h-3.5 text-gray-400');
                if (iconTable) iconTable.setAttribute('class', 'w-3.5 h-3.5 text-indigo-600');

                if (cardsWrap) cardsWrap.classList.add('hidden');
                if (tableWrap) tableWrap.classList.remove('hidden');
                if (collapseBtn) collapseBtn.classList.add('hidden');
            }

            window.filterMaterialsLive();
        };

        // Live Real-Time Course Materials Filter
        window.filterMaterialsLive = function() {
            const searchInput = document.getElementById('materialsSearchInput');
            const typeSelect = document.getElementById('materialsTypeSelect');
            const clearBtn = document.getElementById('materialsSearchClearBtn');
            const resetBtn = document.getElementById('materialsResetFilterBtn');
            const noMatchBox = document.getElementById('materialsNoMatchState');
            const countBadge = document.getElementById('materialsCountBadge');

            const searchQuery = (searchInput?.value || '').toLowerCase().trim();
            const selectedType = (typeSelect?.value || '').toLowerCase().trim();

            if (clearBtn) {
                if (searchQuery.length > 0) {
                    clearBtn.classList.remove('hidden');
                } else {
                    clearBtn.classList.add('hidden');
                }
            }

            if (resetBtn) {
                if (searchQuery.length > 0 || selectedType !== '' || activeSubfolderFilter !== 'all') {
                    resetBtn.classList.remove('hidden');
                } else {
                    resetBtn.classList.add('hidden');
                }
            }

            const cards = document.querySelectorAll('.material-card');
            let overallVisibleCount = 0;
            const totalCount = cards.length;

            // 1. Filter each individual card
            cards.forEach(card => {
                const title = card.getAttribute('data-material-title') || '';
                const type = card.getAttribute('data-material-type') || '';
                const platform = card.getAttribute('data-material-platform') || '';
                const staff = card.getAttribute('data-material-staff') || '';
                const cardFolder = card.getAttribute('data-subfolder') || '';
                const division = card.getAttribute('data-material-division') || '';
                const category = card.getAttribute('data-material-category') || '';
                const ext = card.getAttribute('data-material-ext') || '';

                const matchesSearch = searchQuery === '' || 
                                      title.includes(searchQuery) || 
                                      platform.includes(searchQuery) || 
                                      division.includes(searchQuery) || 
                                      category.includes(searchQuery) || 
                                      ext.includes(searchQuery) || 
                                      staff.includes(searchQuery);

                const matchesType = selectedType === '' || type === selectedType;
                const matchesFolder = (activeSubfolderFilter === 'all') || (cardFolder === activeSubfolderFilter);

                if (matchesSearch && matchesType && matchesFolder) {
                    card.style.display = '';
                    overallVisibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            // Filter each table row
            document.querySelectorAll('.material-table-row').forEach(row => {
                const title = row.getAttribute('data-material-title') || '';
                const type = row.getAttribute('data-material-type') || '';
                const platform = row.getAttribute('data-material-platform') || '';
                const staff = row.getAttribute('data-material-staff') || '';
                const cardFolder = row.getAttribute('data-subfolder') || '';
                const division = row.getAttribute('data-material-division') || '';
                const category = row.getAttribute('data-material-category') || '';
                const ext = row.getAttribute('data-material-ext') || '';

                const matchesSearch = searchQuery === '' || 
                                      title.includes(searchQuery) || 
                                      platform.includes(searchQuery) || 
                                      division.includes(searchQuery) || 
                                      category.includes(searchQuery) || 
                                      ext.includes(searchQuery) || 
                                      staff.includes(searchQuery);

                const matchesType = selectedType === '' || type === selectedType;
                const matchesFolder = (activeSubfolderFilter === 'all') || (cardFolder === activeSubfolderFilter);

                if (matchesSearch && matchesType && matchesFolder) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });

            // 2. Update each subfolder section visibility and badge
            document.querySelectorAll('.subfolder-section').forEach(section => {
                const sectionFolderKey = section.getAttribute('data-folder-key');
                if (activeSubfolderFilter !== 'all' && activeSubfolderFilter !== sectionFolderKey) {
                    section.style.display = 'none';
                    return;
                }

                const sectionCards = section.querySelectorAll('.material-card');
                let sectionVisibleCount = 0;
                sectionCards.forEach(c => {
                    if (c.style.display !== 'none') sectionVisibleCount++;
                });

                const badgeEl = section.querySelector('.subfolder-count-badge');
                if (badgeEl) {
                    if (searchQuery !== '' || selectedType !== '') {
                        badgeEl.textContent = `${sectionVisibleCount} of ${sectionCards.length} Shown`;
                    } else {
                        badgeEl.textContent = `${sectionCards.length} ${sectionCards.length === 1 ? 'Material' : 'Materials'}`;
                    }
                }

                if (sectionVisibleCount > 0) {
                    section.style.display = '';
                } else {
                    section.style.display = 'none';
                }
            });

            if (noMatchBox) {
                if (overallVisibleCount === 0 && totalCount > 0) {
                    noMatchBox.classList.remove('hidden');
                } else {
                    noMatchBox.classList.add('hidden');
                }
            }

            if (countBadge) {
                if (searchQuery !== '' || selectedType !== '' || activeSubfolderFilter !== 'all') {
                    countBadge.textContent = `${overallVisibleCount} of ${totalCount} Shown`;
                } else {
                    countBadge.textContent = `${totalCount} Total`;
                }
            }
        };

        window.clearMaterialsSearch = function() {
            const searchInput = document.getElementById('materialsSearchInput');
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            window.filterMaterialsLive();
        };

        window.resetAllMaterialFilters = function() {
            const searchInput = document.getElementById('materialsSearchInput');
            const typeSelect = document.getElementById('materialsTypeSelect');
            if (searchInput) searchInput.value = '';
            if (typeSelect) typeSelect.value = '';
            window.selectSubfolder('all');
        };

        // Enrolled Students Filter
        window.filterEnrolledStudents = function(query) {
            const cleanQuery = (query || '').toLowerCase().trim();
            const rows = document.querySelectorAll('.student-row');
            const noMatchRow = document.getElementById('no-students-matched-row');
            const badge = document.getElementById('enrolledCountBadge');
            let visibleCount = 0;

            rows.forEach((row) => {
                const searchData = (row.getAttribute('data-student-search') || '').toLowerCase();
                const isMatch = cleanQuery === '' || searchData.includes(cleanQuery);
                row.style.display = isMatch ? '' : 'none';
                if (isMatch) {
                    visibleCount++;
                    const indexEl = row.querySelector('.student-index');
                    if (indexEl) indexEl.textContent = visibleCount;
                }
            });

            if (noMatchRow) {
                noMatchRow.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
            }

            if (badge) {
                if (cleanQuery !== '') {
                    badge.textContent = `${visibleCount} of ${rows.length} Shown`;
                } else {
                    badge.textContent = `${rows.length} ${rows.length === 1 ? 'Student' : 'Students'}`;
                }
            }
        };

        // Tab switching logic for material upload forms (Add Link vs Upload Document)
        const tabLinkBtn = document.getElementById('tab-link-btn');
        const tabFileBtn = document.getElementById('tab-file-btn');
        const tabLinkContent = document.getElementById('tab-link-content');
        const tabFileContent = document.getElementById('tab-file-content');

        if(tabLinkBtn && tabFileBtn) {
            const setUploadModalTab = (activeType) => {
                const isLink = activeType === 'link';
                
                // Link Tab
                tabLinkBtn.className = isLink 
                    ? 'modal-tab-btn flex items-center justify-center gap-2 py-2.5 px-4 text-xs sm:text-sm font-bold rounded-lg transition-all shadow-xs bg-white dark:bg-[#273244] text-indigo-700 dark:text-indigo-300 border border-gray-200/50 dark:border-[#384457] cursor-pointer'
                    : 'modal-tab-btn flex items-center justify-center gap-2 py-2.5 px-4 text-xs sm:text-sm font-semibold rounded-lg transition-all text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white hover:bg-white/50 dark:hover:bg-[#161B22] border border-transparent cursor-pointer';
                const linkSvg = tabLinkBtn.querySelector('svg');
                if (linkSvg) linkSvg.setAttribute('class', isLink ? 'w-4 h-4 text-indigo-600 dark:text-indigo-400' : 'w-4 h-4 text-gray-500 dark:text-slate-400');

                // File Tab
                tabFileBtn.className = !isLink 
                    ? 'modal-tab-btn flex items-center justify-center gap-2 py-2.5 px-4 text-xs sm:text-sm font-bold rounded-lg transition-all shadow-xs bg-white dark:bg-[#273244] text-indigo-700 dark:text-indigo-300 border border-gray-200/50 dark:border-[#384457] cursor-pointer'
                    : 'modal-tab-btn flex items-center justify-center gap-2 py-2.5 px-4 text-xs sm:text-sm font-semibold rounded-lg transition-all text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white hover:bg-white/50 dark:hover:bg-[#161B22] border border-transparent cursor-pointer';
                const fileSvg = tabFileBtn.querySelector('svg');
                if (fileSvg) fileSvg.setAttribute('class', !isLink ? 'w-4 h-4 text-indigo-600 dark:text-indigo-400' : 'w-4 h-4 text-gray-500 dark:text-slate-400');

                if (isLink) {
                    tabFileContent?.classList.add('hidden');
                    tabFileContent?.classList.remove('block');
                    tabLinkContent?.classList.add('block');
                    tabLinkContent?.classList.remove('hidden');
                } else {
                    tabLinkContent?.classList.add('hidden');
                    tabLinkContent?.classList.remove('block');
                    tabFileContent?.classList.add('block');
                    tabFileContent?.classList.remove('hidden');
                }
            };

            tabLinkBtn.addEventListener('click', () => setUploadModalTab('link'));
            tabFileBtn.addEventListener('click', () => setUploadModalTab('file'));
            
            @if(old('type') === 'file')
                setUploadModalTab('file');
            @else
                setUploadModalTab('link');
            @endif
        }

        // OneDrive, SharePoint, Google Drive, YouTube, & Document Type Real-time Link Inspector
        const linkUrlInput = document.getElementById('link-url-input');
        const linkPlatformSelect = document.getElementById('link-platform-select');
        const linkDivisionSelect = document.getElementById('link-division-select');
        const linkDetectionBanner = document.getElementById('link-detection-banner');
        const linkDetectionIcon = document.getElementById('link-detection-icon');
        const linkDetectionTitle = document.getElementById('link-detection-title');
        const linkDetectionBadge = document.getElementById('link-detection-badge');
        const linkDetectionSub = document.getElementById('link-detection-sub');
        const linkAutoAllocated = document.getElementById('link-auto-allocated');

        function inspectMaterialLinkUrl(rawVal) {
            if (!rawVal || !rawVal.trim() || !linkDetectionBanner) {
                if (linkDetectionBanner) linkDetectionBanner.classList.add('hidden');
                return;
            }

            const val = rawVal.trim();
            let decoded = val;
            try { decoded = decodeURIComponent(val); } catch (e) {}

            let host = '';
            try {
                const parsed = new URL(val);
                host = (parsed.hostname || '').toLowerCase();
            } catch(e) {
                if (val.includes('sharepoint.com')) host = 'sharepoint.com';
                else if (val.includes('onedrive.live.com') || val.includes('1drv.ms')) host = 'onedrive.live.com';
                else if (val.includes('drive.google.com')) host = 'drive.google.com';
                else if (val.includes('youtube.com') || val.includes('youtu.be')) host = 'youtube.com';
            }

            let platform = null;
            let platformName = '';
            let platformColor = 'indigo';
            let platformIcon = '🔗';

            if (host.includes('youtube.com') || host.includes('youtu.be')) {
                platform = 'youtube';
                platformName = 'YouTube';
                platformColor = 'red';
                platformIcon = '▶️';
            } else if (host.includes('drive.google.com')) {
                platform = 'drive';
                platformName = 'Google Drive';
                platformColor = 'blue';
                platformIcon = '📁';
            } else if (host.includes('onedrive.live.com') || host.includes('1drv.ms') || host.includes('-my.sharepoint.com')) {
                platform = 'onedrive';
                platformName = 'Microsoft OneDrive';
                platformColor = 'sky';
                platformIcon = '☁️';
            } else if (host.includes('sharepoint.com')) {
                platform = 'sharepoint';
                platformName = 'Microsoft SharePoint';
                platformColor = 'teal';
                platformIcon = '🏢';
            }

            // File type detection from Microsoft 365 URL tokens (:p:, :w:, :x:, :b:, :v:) or file extensions
            let fileType = null;
            let fileTypeName = '';
            let suggestedDiv = null;

            if (/(?::[pP]:|\/p\/|\.pptx?(?:$|[?&#]))/i.test(decoded)) {
                fileType = 'PPTX';
                fileTypeName = 'PowerPoint Presentation';
                suggestedDiv = 'PPTs';
            } else if (/(?::[wW]:|\/w\/|\.docx?(?:$|[?&#]))/i.test(decoded)) {
                fileType = 'DOCX';
                fileTypeName = 'Word Document';
                suggestedDiv = 'Lecture notes';
            } else if (/(?::[xX]:|\/x\/|\.xlsx?(?:$|[?&#]))/i.test(decoded)) {
                fileType = 'XLSX';
                fileTypeName = 'Excel Spreadsheet';
                suggestedDiv = 'Additional material';
            } else if (/(?::[bB]:|\/b\/|\.pdf(?:$|[?&#]))/i.test(decoded)) {
                fileType = 'PDF';
                fileTypeName = 'PDF Document';
                suggestedDiv = 'Lecture notes';
            } else if (/(?::[vV]:|\/v\/|\.mp4(?:$|[?&#]))/i.test(decoded) || host.includes('stream.office.com')) {
                fileType = 'VIDEO';
                fileTypeName = 'Video Recording';
                suggestedDiv = 'Videos';
            }

            if (!platform && !fileType) {
                linkDetectionBanner.classList.add('hidden');
                return;
            }

            const isVignanOneDrive = /^https:\/\/vignanuniversityorg-my\.sharepoint\.com(\/.*)?$/i.test(val);

            // Auto-select platform in dropdown if detected
            if (platform && linkPlatformSelect) {
                linkPlatformSelect.value = platform;
            }

            // Auto-select division if detected and user hasn't chosen one yet or has Additional material
            if (suggestedDiv && linkDivisionSelect && (!linkDivisionSelect.value || linkDivisionSelect.value === 'Additional material')) {
                linkDivisionSelect.value = suggestedDiv;
            }

            if (!isVignanOneDrive) {
                linkDetectionBanner.className = 'mt-2.5 p-3 rounded-xl border text-xs flex items-center justify-between gap-3 transition-all bg-amber-50/90 dark:bg-amber-950/40 border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200';
                linkDetectionIcon.textContent = '⚠️';
                linkDetectionTitle.textContent = (platformName || 'External Resource') + ' (Non-Organization)';
                linkDetectionBadge.classList.add('hidden');
                linkDetectionSub.textContent = 'Required: Official Vignan University OneDrive (https://vignanuniversityorg-my.sharepoint.com/...).';
                linkAutoAllocated.textContent = 'Requires Vignan URL';
                linkAutoAllocated.className = 'shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-md bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-200';
                linkAutoAllocated.classList.remove('hidden');
                linkDetectionBanner.classList.remove('hidden');
                return;
            }

            // Render live detection banner
            linkDetectionBanner.className = `mt-2.5 p-3 rounded-xl border text-xs flex items-center justify-between gap-3 transition-all ${
                platformColor === 'teal' ? 'bg-teal-50/90 dark:bg-teal-950/40 border-teal-200 dark:border-teal-800 text-teal-900 dark:text-teal-200' :
                platformColor === 'sky' ? 'bg-sky-50/90 dark:bg-sky-950/40 border-sky-200 dark:border-sky-800 text-sky-900 dark:text-sky-200' :
                'bg-emerald-50/90 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200'
            }`;

            linkDetectionIcon.textContent = '☁️';
            linkDetectionTitle.textContent = 'Vignan University OneDrive' + (fileTypeName ? ` • ${fileTypeName}` : '');
            
            if (fileType) {
                linkDetectionBadge.textContent = '.' + fileType;
                linkDetectionBadge.className = `px-1.5 py-0.5 rounded font-mono font-bold text-[10px] uppercase ${
                    fileType === 'PPTX' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' :
                    fileType === 'DOCX' ? 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' :
                    fileType === 'XLSX' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' :
                    fileType === 'PDF' ? 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300' :
                    'bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-300'
                }`;
                linkDetectionBadge.classList.remove('hidden');
            } else {
                linkDetectionBadge.classList.add('hidden');
            }

            linkDetectionSub.textContent = `Source platform verified. Link ready for students & faculty access.`;
            
            if (suggestedDiv) {
                linkAutoAllocated.textContent = `Mapped to: ${suggestedDiv}`;
                linkAutoAllocated.className = `shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-md ${
                    platformColor === 'teal' ? 'bg-teal-200/70 text-teal-900 dark:bg-teal-900 dark:text-teal-200' :
                    platformColor === 'sky' ? 'bg-sky-200/70 text-sky-900 dark:bg-sky-900 dark:text-sky-200' :
                    'bg-indigo-200/70 text-indigo-900 dark:bg-indigo-900 dark:text-indigo-200'
                }`;
                linkAutoAllocated.classList.remove('hidden');
            } else {
                linkAutoAllocated.classList.add('hidden');
            }

            linkDetectionBanner.classList.remove('hidden');
        }

        if (linkUrlInput) {
            linkUrlInput.addEventListener('input', function() {
                inspectMaterialLinkUrl(this.value);
            });
            linkUrlInput.addEventListener('paste', function(e) {
                setTimeout(() => inspectMaterialLinkUrl(this.value), 50);
            });
            if (linkUrlInput.value) {
                inspectMaterialLinkUrl(linkUrlInput.value);
            }
        }

        // File type detection, size validation, and icon preview
        const fileInput = document.getElementById('file-upload-input');
        const fileTypeSelect = document.getElementById('file-type-select');
        const fileIconPreview = document.getElementById('file-icon-preview');
        const fileBase64Input = document.getElementById('file_base64');
        const fileNameInput = document.getElementById('file_name');
        const fileDropzone = document.getElementById('file-dropzone-container');
        const fileSelectTitle = document.getElementById('file-select-title');
        const fileSelectSubtitle = document.getElementById('file-select-subtitle');
        const fileSizeErrorBanner = document.getElementById('file-size-error-banner');
        const fileSizeErrorTitle = document.getElementById('file-size-error-title');
        const fileSizeErrorMsg = document.getElementById('file-size-error-msg');
        const uploadForm = document.getElementById('course-material-upload-form');

        window.dismissFileSizeError = function() {
            if (fileSizeErrorBanner) fileSizeErrorBanner.classList.add('hidden');
            if (fileDropzone) {
                fileDropzone.classList.remove('border-red-400', 'bg-red-50/40', 'ring-2', 'ring-red-300');
                fileDropzone.classList.add('border-gray-300', 'bg-gray-50/50');
            }
        };

        function resetFileSelectionState() {
            if (fileInput) fileInput.value = '';
            if (fileBase64Input) fileBase64Input.value = '';
            if (fileNameInput) fileNameInput.value = '';
            if (fileSelectTitle) {
                fileSelectTitle.textContent = 'Click to select document';
                fileSelectTitle.className = 'text-xs font-bold text-gray-700 dark:text-slate-200 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors';
            }
            if (fileSelectSubtitle) {
                fileSelectSubtitle.textContent = 'Supports PDF, DOCX, PPTX, XLSX, CSV, ZIP (Max 25MB)';
                fileSelectSubtitle.className = 'text-[10px] text-gray-400 dark:text-slate-500 mt-0.5';
            }
            if (fileIconPreview) {
                fileIconPreview.innerHTML = '<svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>';
                fileIconPreview.className = 'w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mb-2 shadow-2xs border border-indigo-100 dark:border-indigo-800/50 transition-transform';
            }
        }

        let isFileReaderBusy = false;

        function processSelectedFile(file) {
            if (!file) {
                resetFileSelectionState();
                window.dismissFileSizeError();
                return;
            }

            // Strict 25MB Check (26,214,400 bytes)
            const maxBytes = 25 * 1024 * 1024;
            if (file.size > maxBytes) {
                const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                resetFileSelectionState();

                if (fileSizeErrorTitle) {
                    fileSizeErrorTitle.textContent = `File Size (${fileSizeMB} MB) Exceeds 25MB Limit`;
                }
                if (fileSizeErrorMsg) {
                    fileSizeErrorMsg.innerHTML = `The selected file <span class="font-bold text-red-900 dark:text-red-300 break-all">"${file.name}"</span> is <span class="font-bold text-red-900 dark:text-red-300">${fileSizeMB} MB</span>. Maximum allowed file size is <span class="font-bold text-red-900 dark:text-red-300">25 MB</span>. Please choose a smaller file.`;
                }
                if (fileSizeErrorBanner) {
                    fileSizeErrorBanner.classList.remove('hidden');
                }
                if (fileDropzone) {
                    fileDropzone.classList.remove('border-gray-300', 'bg-gray-50/50', 'hover:border-indigo-400');
                    fileDropzone.classList.add('border-red-400', 'bg-red-50/40', 'ring-2', 'ring-red-300');
                }
                return;
            }

            // File size valid (<= 25MB)
            window.dismissFileSizeError();
            if (fileNameInput) fileNameInput.value = file.name;

            const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
            if (fileSelectTitle) {
                fileSelectTitle.textContent = file.name;
                fileSelectTitle.className = 'text-xs font-bold text-indigo-700 dark:text-indigo-300 truncate max-w-[280px] sm:max-w-md';
            }
            if (fileSelectSubtitle) {
                fileSelectSubtitle.textContent = `File Size: ${fileSizeMB} MB • Reading file into buffer...`;
                fileSelectSubtitle.className = 'text-[11px] font-semibold text-amber-600 dark:text-amber-400 mt-0.5 animate-pulse';
            }

            const filename = file.name.toLowerCase();
            let type = '';
            let iconSvg = '';

            if (filename.endsWith('.pdf')) {
                type = 'pdf';
                iconSvg = '<svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>';
            } else if (filename.endsWith('.doc') || filename.endsWith('.docx')) {
                type = 'word';
                iconSvg = '<svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>';
            } else if (filename.endsWith('.xls') || filename.endsWith('.xlsx') || filename.endsWith('.csv')) {
                type = 'excel';
                iconSvg = '<svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>';
            } else if (filename.endsWith('.ppt') || filename.endsWith('.pptx') || filename.endsWith('.pps') || filename.endsWith('.ppsx')) {
                type = 'ppt';
                iconSvg = '<svg class="w-6 h-6 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>';
            } else if (filename.endsWith('.txt')) {
                type = 'txt';
                iconSvg = '<svg class="w-6 h-6 text-cyan-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>';
            }

            if (type && fileTypeSelect) {
                fileTypeSelect.value = type;
            }
            
            if (fileIconPreview) {
                if (iconSvg) {
                    fileIconPreview.innerHTML = iconSvg;
                } else {
                    fileIconPreview.innerHTML = '<svg class="w-6 h-6 text-gray-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>';
                }
                fileIconPreview.classList.remove('hidden');
                fileIconPreview.classList.add('flex');
            }

            // Immediately convert selected file to Base64 to bypass server temp folder locks
            isFileReaderBusy = true;
            const reader = new FileReader();
            reader.onload = function(evt) {
                isFileReaderBusy = false;
                if (fileBase64Input) {
                    fileBase64Input.value = evt.target.result;
                }
                if (fileSelectSubtitle) {
                    fileSelectSubtitle.textContent = `File Size: ${fileSizeMB} MB • Ready to upload ✓`;
                    fileSelectSubtitle.className = 'text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 mt-0.5';
                }
            };
            reader.onerror = function() {
                isFileReaderBusy = false;
                if (fileBase64Input) fileBase64Input.value = '';
                if (fileSelectSubtitle) {
                    fileSelectSubtitle.textContent = `File Size: ${fileSizeMB} MB • Ready (multipart mode)`;
                    fileSelectSubtitle.className = 'text-[11px] font-semibold text-indigo-600 mt-0.5';
                }
            };
            reader.readAsDataURL(file);
        }

        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files && e.target.files[0] ? e.target.files[0] : null;
                processSelectedFile(file);
            });
        }

        // Drag & Drop handlers on dropzone
        if (fileDropzone) {
            ['dragenter', 'dragover'].forEach(eventName => {
                fileDropzone.addEventListener(eventName, function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    fileDropzone.classList.remove('border-gray-300', 'bg-gray-50/50');
                    fileDropzone.classList.add('border-indigo-500', 'bg-indigo-50/70', 'ring-2', 'ring-indigo-300');
                });
            });

            ['dragleave', 'dragend'].forEach(eventName => {
                fileDropzone.addEventListener(eventName, function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    fileDropzone.classList.remove('border-indigo-500', 'bg-indigo-50/70', 'ring-2', 'ring-indigo-300');
                    fileDropzone.classList.add('border-gray-300', 'bg-gray-50/50');
                });
            });

            fileDropzone.addEventListener('drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
                fileDropzone.classList.remove('border-indigo-500', 'bg-indigo-50/70', 'ring-2', 'ring-indigo-300');
                fileDropzone.classList.add('border-gray-300', 'bg-gray-50/50');

                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                    const droppedFile = e.dataTransfer.files[0];
                    if (fileInput) {
                        fileInput.files = e.dataTransfer.files;
                    }
                    processSelectedFile(droppedFile);
                }
            });
        }

        // Intercept form submit: handle base64 encoding, size limits, and loading state
        if (uploadForm) {
            uploadForm.addEventListener('submit', function(e) {
                const file = fileInput && fileInput.files ? fileInput.files[0] : null;
                const hasBase64 = fileBase64Input && fileBase64Input.value && fileBase64Input.value.length > 50;

                // Validate that a file is picked
                if (!file && !hasBase64) {
                    e.preventDefault();
                    if (fileSizeErrorTitle) fileSizeErrorTitle.textContent = 'Please Select a File';
                    if (fileSizeErrorMsg) fileSizeErrorMsg.textContent = 'Choose or drag & drop a learning material document before uploading.';
                    if (fileSizeErrorBanner) fileSizeErrorBanner.classList.remove('hidden');
                    return false;
                }

                const maxBytes = 25 * 1024 * 1024;
                if (file && file.size > maxBytes) {
                    e.preventDefault();
                    const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                    if (fileSizeErrorTitle) {
                        fileSizeErrorTitle.textContent = `File Size (${fileSizeMB} MB) Exceeds 25MB Limit`;
                    }
                    if (fileSizeErrorMsg) {
                        fileSizeErrorMsg.innerHTML = `The selected file <span class="font-bold text-red-900 break-all">"${file.name}"</span> is <span class="font-bold text-red-900">${fileSizeMB} MB</span>. Maximum allowed file size is <span class="font-bold text-red-900">25 MB</span>. Please select a smaller file.`;
                    }
                    if (fileSizeErrorBanner) {
                        fileSizeErrorBanner.classList.remove('hidden');
                    }
                    return false;
                }

                const submitBtn = document.getElementById('submit-upload-btn');

                // If FileReader is still reading the file in the background
                if (isFileReaderBusy && file) {
                    e.preventDefault();
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                        submitBtn.innerHTML = '<svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><span>Preparing Document...</span>';
                    }

                    const fallbackReader = new FileReader();
                    fallbackReader.onload = function(evt) {
                        if (fileBase64Input) fileBase64Input.value = evt.target.result;
                        if (fileNameInput) fileNameInput.value = file.name;
                        if (fileInput) fileInput.removeAttribute('name'); // Prevent duplicate binary upload
                        uploadForm.submit();
                    };
                    fallbackReader.onerror = function() {
                        uploadForm.submit(); // Submit as standard multipart fallback
                    };
                    fallbackReader.readAsDataURL(file);
                    return false;
                }

                // If Base64 data is ready, remove multipart name to prevent server temp folder bottlenecks
                if (hasBase64 && fileInput) {
                    fileInput.removeAttribute('name');
                }

                // Show active animated loading spinner on button
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
                    submitBtn.innerHTML = '<svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><span>Uploading Document...</span>';
                }

                return true;
            });
        }

        // On Load Hash / Query Routing (#materials, #assignments, #overview or ?tab=...)
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tabParam = urlParams.get('tab');
            const hash = window.location.hash.replace('#', '');
            const targetTab = tabParam || hash;

            if (targetTab === 'assignments') {
                window.switchCourseTab('assignments');
            } else if (targetTab === 'structure' && document.getElementById('course-panel-structure')) {
                window.switchCourseTab('structure');
            } else if (targetTab === 'overview' || targetTab === 'students') {
                window.switchCourseTab('overview');
            } else {
                window.switchCourseTab('materials');
            }
        });

        window.addEventListener('hashchange', function() {
            const hash = window.location.hash.replace('#', '');
            if (hash === 'assignments' || hash === 'overview' || hash === 'materials' || (hash === 'structure' && document.getElementById('course-panel-structure'))) {
                window.switchCourseTab(hash);
            }
        });
    </script>

    @if($isOneCreditCourse)
    @php
        $divisionStepOwners = [];
        $materialStepOwners = [];
        foreach ($courseSteps as $sIdx => $sItem) {
            foreach ($sItem->divisions as $sDiv) {
                $divisionStepOwners[mb_strtolower($sDiv->division_name)] = ['step_id' => $sItem->id, 'step_num' => $sIdx + 1, 'title' => $sItem->title];
            }
            foreach ($sItem->materials as $sMat) {
                $materialStepOwners[(int) $sMat->id] = ['step_id' => $sItem->id, 'step_num' => $sIdx + 1, 'title' => $sItem->title];
            }
        }
        $assignmentStepOwners = [];
        foreach ($courseSteps as $sIdx => $sItem) {
            foreach ($sItem->assignments as $sAssign) {
                $assignmentStepOwners[$sAssign->id] = ['step_id' => $sItem->id, 'step_num' => $sIdx + 1, 'title' => $sItem->title];
            }
        }
    @endphp
    <!-- Create / Edit Course Structure Step Modal -->
    <div id="stepStructureModal" class="fixed inset-0 z-[120] hidden flex items-center justify-center bg-gray-900/70 backdrop-blur-sm p-4 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="bg-white dark:bg-[#151B23] rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden border border-gray-100 dark:border-[#273244] my-8">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-[#273244] bg-slate-50/80 dark:bg-[#1C2128] flex justify-between items-center">
                <div>
                    <h3 id="stepStructureModalTitle" class="text-base font-extrabold text-gray-900 dark:text-white">Add Learning Step</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Edit the step title and manage materials &amp; assessments inside this step.</p>
                </div>
                <button type="button" onclick="closeStepStructureModal()" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center cursor-pointer">&times;</button>
            </div>
            <form id="stepStructureForm" method="POST" action="{{ route('staff.one_credit_courses.steps.store', $course->id) }}">
                @csrf
                <input type="hidden" name="_method" id="stepFormMethod" value="POST">
                <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-1.5">Step Title <span class="text-red-500">*</span></label>
                        <input type="text" id="step-title-input" name="title" placeholder="e.g., Step 1: Modules 1 & 2" required class="w-full px-3 py-2.5 text-sm border border-gray-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-gray-900 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-2">Content in This Step (Study Materials)</label>
                        @if($materials->isEmpty())
                            <p class="text-xs text-gray-400 italic p-3 rounded-xl bg-gray-50 dark:bg-[#1C2128] border border-gray-200 dark:border-[#273244]">No study materials uploaded yet. Upload PPTs, PDFs, Lab Manuals, or Links first.</p>
                        @else
                            <div id="step-mats-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-56 overflow-y-auto p-3 rounded-xl bg-gray-50/70 dark:bg-[#1C2128] border border-gray-200 dark:border-[#273244]">
                                @foreach($materials as $mOpt)
                                    @php $mOwner = $materialStepOwners[(int) $mOpt->id] ?? null; @endphp
                                    <label class="step-mat-card flex items-start gap-2.5 p-2.5 rounded-xl bg-white dark:bg-[#151B23] border border-gray-200/80 dark:border-[#273244] cursor-pointer hover:border-indigo-300 transition-colors">
                                        <input type="checkbox" name="material_ids[]" value="{{ $mOpt->id }}" class="step-mat-checkbox mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="min-w-0 flex-1">
                                            @php
                                                $divBadgeIcon = $subfolderCategories[$mOpt->effective_division]['icon'] ?? '📂';
                                            @endphp
                                            <span class="block text-xs font-bold text-gray-800 dark:text-slate-200 truncate">{{ $mOpt->title }}</span>
                                            <span class="mt-1 flex items-center gap-1.5 flex-wrap">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-[#273244] text-slate-700 dark:text-slate-300 uppercase">
                                                    {{ $mOpt->platform ?: $mOpt->type }}
                                                </span>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-100/80 dark:bg-indigo-950/70 text-indigo-800 dark:text-indigo-200 border border-indigo-200 dark:border-indigo-800/60">
                                                    <span>{{ $divBadgeIcon }}</span>
                                                    <span>{{ $mOpt->effective_division }}</span>
                                                </span>
                                            </span>
                                            <span class="step-mat-status {{ $mOwner ? 'block' : 'hidden' }} text-[10px] font-semibold mt-0.5 text-indigo-600"
                                                data-owner-step-id="{{ $mOwner ? $mOwner['step_id'] : '' }}"
                                                data-owner-step-num="{{ $mOwner ? $mOwner['step_num'] : '' }}">
                                                {{ $mOwner ? ('In Step ' . $mOwner['step_num']) : '' }}
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                                <p id="step-mats-empty-notice" class="hidden sm:col-span-2 text-xs text-gray-400 italic py-2 text-center">No study materials assigned to this step yet.</p>
                            </div>
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-slate-300 mb-2">Assessment(s) in This Step</label>
                        @if($assignments->isEmpty())
                            <p class="text-xs text-gray-400 italic p-3 rounded-xl bg-gray-50 border border-gray-200">No assessments created in this course yet. You can create assessments and attach them later.</p>
                        @else
                            <div id="step-assigns-grid" class="space-y-2 max-h-44 overflow-y-auto p-3 rounded-xl bg-gray-50 dark:bg-[#1C2128] border border-gray-200 dark:border-[#273244]">
                                @foreach($assignments as $assignOpt)
                                    @php $assignOwner = $assignmentStepOwners[$assignOpt->id] ?? null; @endphp
                                    <label class="step-assign-card flex items-start gap-2.5 p-2.5 rounded-xl bg-white dark:bg-[#151B23] border border-gray-200/80 dark:border-[#273244] text-xs cursor-pointer hover:border-purple-300 transition-colors">
                                        <input type="checkbox" name="assignment_ids[]" value="{{ $assignOpt->id }}" class="step-assign-checkbox mt-0.5 rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                                        <div class="min-w-0 flex-1">
                                            <div class="font-bold text-gray-900 dark:text-white truncate">{{ $assignOpt->title }}</div>
                                            <div class="step-assign-status {{ $assignOwner ? 'block' : 'hidden' }} text-[10px] font-semibold mt-0.5 text-amber-700 dark:text-amber-400"
                                                data-owner-step-id="{{ $assignOwner ? $assignOwner['step_id'] : '' }}"
                                                data-owner-step-num="{{ $assignOwner ? $assignOwner['step_num'] : '' }}">
                                                {{ $assignOwner ? ('In Step ' . $assignOwner['step_num']) : '' }}
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                                <p id="step-assigns-empty-notice" class="hidden text-xs text-gray-400 italic py-2 text-center">No assessments assigned to this step yet.</p>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-100 dark:border-[#273244] bg-gray-50/70 dark:bg-[#1C2128] flex justify-end gap-2.5">
                    <button type="button" onclick="closeStepStructureModal()" class="px-4 py-2 text-xs font-semibold text-gray-700 dark:text-slate-300 bg-white dark:bg-[#151B23] border border-gray-300 dark:border-[#273244] rounded-xl cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs cursor-pointer">Save Step Structure</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        window.currentEditingStepId = null;

        window.refreshStepModalItemBadges = function() {
            const activeStepId = window.currentEditingStepId ? String(window.currentEditingStepId) : null;

            const syncCardGroup = function(cardSel, chkSel, statusSel, checkedClasses, emptyNoticeId, baseClass) {
                let visibleCount = 0;
                const isEditing = activeStepId !== null;
                document.querySelectorAll(cardSel).forEach(card => {
                    const chk = card.querySelector(chkSel);
                    const badge = card.querySelector(statusSel);
                    const ownerId = badge?.getAttribute('data-owner-step-id') || '';
                    const shouldHide = isEditing ? (ownerId !== activeStepId) : (ownerId !== '');

                    if (shouldHide) {
                        card.classList.add('hidden');
                        if (chk) chk.checked = false;
                        return;
                    }

                    card.classList.remove('hidden');
                    visibleCount++;

                    if (chk && chk.checked) {
                        card.classList.add(...checkedClasses);
                        if (badge) {
                            badge.textContent = '✓ In this Step';
                            badge.className = `${baseClass} block font-bold mt-0.5 text-emerald-700 dark:text-emerald-400`;
                        }
                    } else {
                        card.classList.remove(...checkedClasses);
                        if (badge) {
                            if (ownerId === activeStepId && activeStepId !== null) {
                                badge.textContent = 'Unchecked (will be removed on save)';
                                badge.className = `${baseClass} block font-semibold mt-0.5 text-gray-400`;
                            } else {
                                badge.textContent = '';
                                badge.className = `${baseClass} hidden`;
                            }
                        }
                    }
                });

                const emptyEl = document.getElementById(emptyNoticeId);
                if (emptyEl) emptyEl.classList.toggle('hidden', visibleCount > 0);
            };

            syncCardGroup(
                '.step-mat-card',
                '.step-mat-checkbox',
                '.step-mat-status',
                ['border-indigo-300', 'bg-indigo-50/30'],
                'step-mats-empty-notice',
                'step-mat-status text-[10px]'
            );

            syncCardGroup(
                '.step-assign-card',
                '.step-assign-checkbox',
                '.step-assign-status',
                ['border-purple-300', 'bg-purple-50/30'],
                'step-assigns-empty-notice',
                'step-assign-status text-[10px]'
            );
        };

        document.querySelectorAll('.step-mat-checkbox, .step-assign-checkbox').forEach(chk => {
            chk.addEventListener('change', window.refreshStepModalItemBadges);
        });

        window.openStepStructureModal = function(stepData = null) {
            const modal = document.getElementById('stepStructureModal');
            const form = document.getElementById('stepStructureForm');
            const methodInput = document.getElementById('stepFormMethod');
            const titleEl = document.getElementById('stepStructureModalTitle');
            const titleInput = document.getElementById('step-title-input');
            if (!modal || !form) return;

            document.querySelectorAll('.step-mat-checkbox').forEach(chk => { chk.checked = false; });
            document.querySelectorAll('.step-assign-checkbox').forEach(chk => { chk.checked = false; });

            if (stepData) {
                window.currentEditingStepId = stepData.id || null;
                titleEl.textContent = 'Edit Learning Step';
                form.action = stepData.updateUrl;
                methodInput.value = 'PUT';
                titleInput.value = stepData.title || '';
                const matSet = new Set((stepData.material_ids || []).map(id => String(id)));
                document.querySelectorAll('.step-mat-checkbox').forEach(chk => {
                    if (matSet.has(String(chk.value))) chk.checked = true;
                });
                const assignSet = new Set((stepData.assignment_ids || []).map(id => String(id)));
                document.querySelectorAll('.step-assign-checkbox').forEach(chk => {
                    if (assignSet.has(String(chk.value))) chk.checked = true;
                });
            } else {
                window.currentEditingStepId = null;
                titleEl.textContent = 'Add Learning Step';
                form.action = @json(route('staff.one_credit_courses.steps.store', $course->id));
                methodInput.value = 'POST';
                titleInput.value = 'Step {{ $courseSteps->count() + 1 }}';
            }

            window.refreshStepModalItemBadges();
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            setTimeout(() => titleInput.focus(), 40);
        };

        window.closeStepStructureModal = function() {
            const modal = document.getElementById('stepStructureModal');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        };

        window.openOccVisibilityConfirmModal = function() {
            const modal = document.getElementById('occVisibilityConfirmModal');
            if (modal) {
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        };

        window.closeOccVisibilityConfirmModal = function() {
            const modal = document.getElementById('occVisibilityConfirmModal');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        };

        window.submitOccVisibilityForm = function() {
            const btn = document.getElementById('occVisibilityConfirmSubmitBtn');
            if (btn) btn.disabled = true;
            document.getElementById('occToggleVisibilityForm')?.submit();
        };

        let activeSaInlineDecision = null;
        window.openOccSaInlineDecisionModal = function(decision) {
            activeSaInlineDecision = decision;
            const modal = document.getElementById('occSaInlineDecisionModal');
            const badge = document.getElementById('occSaInlineBadge');
            const title = document.getElementById('occSaInlineTitle');
            const body = document.getElementById('occSaInlineBody');
            const submitBtn = document.getElementById('occSaInlineSubmitBtn');
            const noteInput = document.getElementById('occSaInlineNoteInput');
            if (!modal) return;
            if (noteInput) noteInput.value = '';
            const isHide = @json(($course->visibility_request_action ?? ($course->is_visible_to_students ? 'hide' : 'show')) === 'hide');

            if (decision === 'approve') {
                badge.className = isHide
                    ? 'inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800 border border-amber-200'
                    : 'inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200';
                badge.innerText = isHide ? 'Accept Hide Request' : 'Accept Show Request';
                title.innerText = isHide ? 'Accept & Hide Course from Students?' : 'Accept & Show Course to Students?';
                body.innerText = isHide
                    ? 'Students will no longer see this course once hidden. The requesting faculty member will be notified.'
                    : 'Enrolled students will immediately see this course and its steps. The requesting faculty member will be notified.';
                submitBtn.className = isHide
                    ? 'px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-extrabold shadow-md cursor-pointer disabled:opacity-60'
                    : 'px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow-md cursor-pointer disabled:opacity-60';
                submitBtn.innerText = isHide ? 'Yes, Accept & Hide' : 'Yes, Accept & Show';
            } else {
                badge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-rose-100 text-rose-800 border border-rose-200';
                badge.innerText = isHide ? 'Decline Hide Request' : 'Decline Show Request';
                title.innerText = isHide ? 'Decline Hide Request?' : 'Decline Show Request?';
                body.innerText = 'The course will keep its current visibility and the requesting faculty member will be notified.';
                submitBtn.className = 'px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold shadow-md cursor-pointer disabled:opacity-60';
                submitBtn.innerText = 'Yes, Decline Request';
            }
            submitBtn.disabled = false;
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        };

        window.closeOccSaInlineDecisionModal = function() {
            const modal = document.getElementById('occSaInlineDecisionModal');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
            activeSaInlineDecision = null;
        };

        window.submitOccSaInlineDecision = function() {
            const btn = document.getElementById('occSaInlineSubmitBtn');
            const note = document.getElementById('occSaInlineNoteInput')?.value.trim() || '';
            if (btn) btn.disabled = true;
            if (activeSaInlineDecision === 'approve') {
                const n = document.getElementById('occSaApproveInlineNote');
                if (n) n.value = note;
                document.getElementById('occSaApproveInlineForm')?.submit();
            } else if (activeSaInlineDecision === 'reject') {
                const n = document.getElementById('occSaRejectInlineNote');
                if (n) n.value = note;
                document.getElementById('occSaRejectInlineForm')?.submit();
            }
        };

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const saInlineModal = document.getElementById('occSaInlineDecisionModal');
                if (saInlineModal && !saInlineModal.classList.contains('hidden')) {
                    window.closeOccSaInlineDecisionModal();
                    return;
                }
                const visModal = document.getElementById('occVisibilityConfirmModal');
                if (visModal && !visModal.classList.contains('hidden')) {
                    window.closeOccVisibilityConfirmModal();
                }
            }
        });
    </script>

    <!-- Student Visibility Confirmation Popup Modal -->
    <div id="occVisibilityConfirmModal"
         onclick="if(event.target === this) closeOccVisibilityConfirmModal()"
         class="fixed inset-0 z-[150] hidden overflow-y-auto bg-slate-900/65 backdrop-blur-xs p-4 sm:p-6 flex items-center justify-center">
        <div onclick="event.stopPropagation()"
             class="relative w-full max-w-md my-auto bg-white dark:bg-[#151B23] rounded-3xl shadow-2xl border border-slate-100 dark:border-[#273244] p-6 sm:p-7 text-center">
            @php
                $modalIsSa = Auth::user()->role === 'sa';
                $modalReqStatus = $course->visibility_request_status ?? 'none';
                $modalIsPending = $modalReqStatus === 'pending';
                $modalIsHidePending = $modalIsPending && (($course->visibility_request_action ?? ($course->is_visible_to_students ? 'hide' : 'show')) === 'hide');
            @endphp
            @if($modalIsPending && !$modalIsSa)
                <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-200 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-200">
                    Cancel Visibility Request
                </span>
                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mt-3">Cancel Request to Super Admin?</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-2 leading-relaxed">
                    Are you sure you want to withdraw your {{ $modalIsHidePending ? 'Hide-from-Students' : 'Show-to-Students' }} request for <strong>{{ $course->code }} &mdash; {{ $course->name }}</strong>?
                </p>
                <div class="mt-6 flex items-center justify-center gap-3">
                    <button type="button" onclick="closeOccVisibilityConfirmModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">
                        Keep Request
                    </button>
                    <button type="button" id="occVisibilityConfirmSubmitBtn" onclick="submitOccVisibilityForm()" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-rose-600/20 cursor-pointer disabled:opacity-60">
                        Yes, Cancel Request
                    </button>
                </div>
            @elseif(!empty($course->is_visible_to_students) && !$modalIsSa)
                <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800 border border-amber-200">
                    Send Hide Request
                </span>
                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mt-3">Request Super Admin to Hide Course?</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-2 leading-relaxed">
                    Sending this request lets Super Admin review hiding <strong>{{ $course->code }} &mdash; {{ $course->name }}</strong>. Enrolled students will keep seeing this course until Super Admin accepts your hide request.
                </p>
                <div class="mt-6 flex items-center justify-center gap-3">
                    <button type="button" onclick="closeOccVisibilityConfirmModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" id="occVisibilityConfirmSubmitBtn" onclick="submitOccVisibilityForm()" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-amber-600/20 cursor-pointer disabled:opacity-60">
                        Yes, Send Hide Request to Super Admin
                    </button>
                </div>
            @elseif(!empty($course->is_visible_to_students))
                <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800 border border-amber-200">
                    Hide Course from Students
                </span>
                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mt-3">Hide Course from Students?</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-2 leading-relaxed">
                    Are you sure you want to hide <strong>{{ $course->code }} &mdash; {{ $course->name }}</strong> from enrolled students? They will not be able to see or access this course until you show it again.
                </p>
                <div class="mt-6 flex items-center justify-center gap-3">
                    <button type="button" onclick="closeOccVisibilityConfirmModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" id="occVisibilityConfirmSubmitBtn" onclick="submitOccVisibilityForm()" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-amber-600/20 cursor-pointer disabled:opacity-60">
                        Yes, Hide from Students
                    </button>
                </div>
            @elseif(!$modalIsSa)
                <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-200 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-200">
                    Send Publish Request
                </span>
                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mt-3">Request Super Admin Approval?</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-2 leading-relaxed">
                    Sending this request lets Super Admin review <strong>{{ $course->code }} &mdash; {{ $course->name }}</strong> (steps, materials, and assessments). Once Super Admin accepts, it will become visible to all <strong>{{ $enrolledStudentsCount }}</strong> enrolled {{ Str::plural('student', $enrolledStudentsCount) }}.
                </p>
                <div class="mt-6 flex items-center justify-center gap-3">
                    <button type="button" onclick="closeOccVisibilityConfirmModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" id="occVisibilityConfirmSubmitBtn" onclick="submitOccVisibilityForm()" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-indigo-600/20 cursor-pointer disabled:opacity-60">
                        Yes, Send Request to Super Admin
                    </button>
                </div>
            @else
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    Publish Course to Students
                </span>
                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mt-3">Show Course to Students?</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-2 leading-relaxed">
                    Are you sure you want to make <strong>{{ $course->code }} &mdash; {{ $course->name }}</strong> visible to all <strong>{{ $enrolledStudentsCount }}</strong> enrolled {{ Str::plural('student', $enrolledStudentsCount) }}? Students will immediately see the course and its steps.
                </p>
                <div class="mt-6 flex items-center justify-center gap-3">
                    <button type="button" onclick="closeOccVisibilityConfirmModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" id="occVisibilityConfirmSubmitBtn" onclick="submitOccVisibilityForm()" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-emerald-600/20 cursor-pointer disabled:opacity-60">
                        Yes, Show to Students
                    </button>
                </div>
            @endif
        </div>
    </div>

    <!-- Super Admin Inline Accept / Decline Confirmation Modal -->
    <div id="occSaInlineDecisionModal"
         onclick="if(event.target === this) closeOccSaInlineDecisionModal()"
         class="fixed inset-0 z-[155] hidden overflow-y-auto bg-slate-900/65 backdrop-blur-xs p-4 sm:p-6 flex items-center justify-center">
        <div onclick="event.stopPropagation()"
             class="relative w-full max-w-md my-auto bg-white dark:bg-[#151B23] rounded-3xl shadow-2xl border border-slate-100 dark:border-[#273244] p-6 sm:p-7 text-center">
            <span id="occSaInlineBadge" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold"></span>
            <h3 id="occSaInlineTitle" class="text-lg font-extrabold text-slate-900 dark:text-white mt-3"></h3>
            <p id="occSaInlineBody" class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-2 leading-relaxed"></p>
            <input type="text"
                   id="occSaInlineNoteInput"
                   maxlength="500"
                   placeholder="Optional note for requesting faculty..."
                   class="w-full mt-4 px-3.5 py-2 text-xs border border-slate-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-slate-800 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 outline-none">
            <div class="mt-6 flex items-center justify-center gap-3">
                <button type="button" onclick="closeOccSaInlineDecisionModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">
                    Cancel
                </button>
                <button type="button" id="occSaInlineSubmitBtn" onclick="submitOccSaInlineDecision()" class="px-5 py-2.5 text-white rounded-xl text-xs font-extrabold cursor-pointer">
                    Confirm
                </button>
            </div>
        </div>
    </div>
    @endif
</body>
</html>
