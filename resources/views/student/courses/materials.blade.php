<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Course Materials - {{ $course->name }} - LMS</title>
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
        @include('partials.top_header')

        <!-- Main Scrollable Content -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 bg-gray-50 dark:bg-[#0D1117]">
            @php
                $courseAssignmentsUrl = route('student.assignments.index', [
                    'course_id' => !empty($isOneCreditCourse) ? ('occ-' . $course->id) : $course->id,
                ]);
            @endphp
            <div class="w-full space-y-6">
                <!-- Back Navigation -->
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <nav class="flex items-center gap-2 text-xs font-semibold text-gray-500 flex-wrap">
                        <a href="{{ route('student.courses.index') }}" class="inline-flex items-center gap-1.5 text-indigo-600 hover:text-indigo-800 bg-white dark:bg-[#151B23] dark:text-indigo-400 dark:border-[#273244] px-3.5 py-1.5 rounded-lg border border-gray-200 shadow-2xs hover:shadow transition-all">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                            <span>Back to My Courses</span>
                        </a>
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-gray-600 hover:text-indigo-700 bg-white dark:bg-[#151B23] dark:text-slate-300 dark:border-[#273244] px-3 py-1.5 rounded-lg border border-gray-200 shadow-2xs hover:shadow transition-all">
                            <span>Dashboard</span>
                        </a>
                    </nav>
                    @if(empty($isOneCreditCourse) || empty($hasCourseStructure))
                    <a href="{{ $courseAssignmentsUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 px-3.5 py-1.5 rounded-lg shadow-2xs transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                        <span>View Assignments</span>
                    </a>
                    @endif
                </div>

                @include('partials.flash_messages')

                <!-- Page Header -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">{{ $course->name }}</h1>
                        @if(!empty($isOneCreditCourse))
                            <p class="text-sm text-purple-700 dark:text-purple-400 font-semibold mt-1">{{ $course->code }} &bull; Value Added Course &bull; {{ $course->credits ?? 1 }} Credit</p>
                        @elseif($course->department_id === 'dep_cs')
                            <p class="text-sm text-blue-600 dark:text-blue-400 font-medium mt-1">{{ $course->code }} &bull; {{ $course->semester ?? 'General Studies' }} &bull; Civil Services Academy</p>
                        @else
                            <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">{{ $course->code }} | Year {{ $course->year }}, Sem {{ $course->semester }}</p>
                        @endif
                    </div>
                </div>

                @php
                    $subfolderCategories = \App\Models\CourseMaterial::buildDivisionCategories($materials, $customDivisions ?? collect());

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
                    $totalMaterialsCount = $materials->count();
                @endphp

                @if(!empty($hasCourseStructure) && isset($courseStepsProgress))
                    @php
                        $totalStepsCount = $courseStepsProgress->count();
                        $completedStepsCount = $courseStepsProgress->where('is_completed', true)->count();
                        $progressPct = $totalStepsCount > 0 ? (int) round(($completedStepsCount / $totalStepsCount) * 100) : 0;
                        $firstActiveStepNum = optional($courseStepsProgress->first(fn($si) => !$si['is_locked'] && !$si['is_completed']))['step_number'] ?? null;
                    @endphp
                    <!-- Step-Wise One Credit Course Learning Structure -->
                    <div class="space-y-4" id="occStudentStepStructure">
                        <div class="bg-white dark:bg-[#151B23] p-5 rounded-2xl border border-indigo-200/80 dark:border-indigo-900/50 shadow-2xs space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-base font-extrabold text-gray-900 dark:text-white">Step-by-Step Course Path</h3>
                                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Click any step below to open its study materials and assessment. Complete each step's assessment to unlock the next step.</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/50">
                                        {{ $completedStepsCount }} / {{ $totalStepsCount }} Completed
                                    </span>
                                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/60">
                                        {{ $totalStepsCount }} {{ Str::plural('Step', $totalStepsCount) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Visual Progress Bar -->
                            <div class="w-full h-2 rounded-full bg-gray-100 dark:bg-[#1C2128] overflow-hidden">
                                <div class="h-full bg-gradient-to-r from-indigo-600 to-emerald-500 rounded-full transition-all duration-300" style="width: {{ $progressPct }}%"></div>
                            </div>

                            <!-- Quick Clickable Step Navigator -->
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                @foreach($courseStepsProgress as $navItem)
                                    @php
                                        $navNum = $navItem['step_number'];
                                        $navLocked = $navItem['is_locked'];
                                        $navDone = $navItem['is_completed'];
                                        $navRawTitle = trim($navItem['step']->title);
                                        $navLabel = preg_match('/^step\s*' . $navNum . '(?:\b|:|\s|-|—)/i', $navRawTitle) ? $navRawTitle : ('Step ' . $navNum . ': ' . $navRawTitle);
                                    @endphp
                                    <button type="button"
                                        onclick="toggleOccStudentStep({{ $navNum }})"
                                        id="occ-step-pill-{{ $navNum }}"
                                        data-step-locked="{{ $navLocked ? '1' : '0' }}"
                                        data-step-done="{{ $navDone ? '1' : '0' }}"
                                        class="occ-step-pill inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold border transition-all cursor-pointer {{ $navLocked ? 'bg-amber-50/70 text-amber-800 border-amber-200 hover:bg-amber-100/80 dark:bg-amber-950/30 dark:text-amber-300 dark:border-amber-800/50' : ($navDone ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/30 dark:text-emerald-300 dark:border-emerald-800/50' : 'bg-indigo-50 text-indigo-800 border-indigo-200 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60') }}">
                                        @if($navDone)
                                            <span class="w-4 h-4 rounded-full bg-emerald-600 text-white text-[10px] flex items-center justify-center">&#10003;</span>
                                        @elseif($navLocked)
                                            <span class="text-[11px]">&#128274;</span>
                                        @else
                                            <span class="w-4 h-4 rounded-full bg-indigo-600 text-white text-[10px] font-extrabold flex items-center justify-center">{{ $navNum }}</span>
                                        @endif
                                        <span>{{ $navLabel }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="space-y-3">
                        @foreach($courseStepsProgress as $stepItem)
                            @php
                                $sModel = $stepItem['step'];
                                $sNum = $stepItem['step_number'];
                                $sLocked = $stepItem['is_locked'];
                                $sDone = $stepItem['is_completed'];
                                $sIsCurrent = ($firstActiveStepNum === $sNum);
                                $sRawTitle = trim($sModel->title);
                                $sDisplayTitle = preg_match('/^step\s*' . $sNum . '(?:\b|:|\s|-|—)/i', $sRawTitle) ? $sRawTitle : ('Step ' . $sNum . ': ' . $sRawTitle);
                                $matCount = $stepItem['materials']->count();
                                $assignCount = $stepItem['assignments']->count();
                            @endphp
                            <div id="occ-step-card-{{ $sNum }}"
                                class="occ-step-card hidden bg-white dark:bg-[#151B23] rounded-2xl border transition-all duration-200 {{ $sLocked ? 'border-amber-200 dark:border-amber-900/50 opacity-95' : ($sDone ? 'border-emerald-200 dark:border-emerald-900/50' : ($sIsCurrent ? 'border-indigo-300 dark:border-indigo-700 ring-1 ring-indigo-500/10' : 'border-indigo-200 dark:border-indigo-800/60')) }} shadow-md overflow-hidden"
                                data-step-order="{{ $sNum }}">

                                <!-- Opened Step Detail Header -->
                                <div id="occ-step-header-{{ $sNum }}"
                                    class="w-full px-5 py-4 {{ $sLocked ? 'bg-amber-50/40 dark:bg-amber-950/20' : ($sDone ? 'bg-emerald-50/40 dark:bg-emerald-950/20' : 'bg-indigo-50/40 dark:bg-indigo-950/20') }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center text-sm font-black shrink-0 shadow-2xs {{ $sLocked ? 'bg-amber-500 text-white' : ($sDone ? 'bg-emerald-600 text-white' : 'bg-indigo-600 text-white') }}">
                                            @if($sDone)
                                                &#10003;
                                            @elseif($sLocked)
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                            @else
                                                {{ $sNum }}
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h4 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white">{{ $sDisplayTitle }}</h4>
                                                @if(!$sLocked)
                                                    <span class="text-[11px] font-semibold text-gray-500 dark:text-slate-400">
                                                        &bull; {{ $matCount }} {{ Str::plural('Material', $matCount) }}
                                                        &bull; {{ $assignCount }} {{ Str::plural('Assessment', $assignCount) }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if($sModel->description)
                                                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5 truncate">{{ $sModel->description }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2.5 shrink-0">
                                        @if($sLocked)
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                                Locked
                                            </span>
                                        @elseif($sDone)
                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                &#10003; Completed
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                                {{ $sIsCurrent ? 'Current Step' : 'Unlocked' }}
                                            </span>
                                        @endif
                                        <button type="button"
                                            onclick="toggleOccStudentStep({{ $sNum }})"
                                            title="Close Step"
                                            class="w-8 h-8 rounded-lg bg-white/90 hover:bg-gray-100 dark:bg-[#1C2128] dark:hover:bg-[#273244] border border-gray-200 dark:border-[#273244] flex items-center justify-center text-gray-600 dark:text-slate-300 shadow-2xs cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Opened Step Content Body -->
                                <div id="occ-step-body-{{ $sNum }}" class="occ-step-body border-t border-gray-100 dark:border-[#273244]">
                                @if($sLocked)
                                    <div class="p-6 text-center bg-gray-50/60 dark:bg-[#0D1117]/40">
                                        <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 border border-amber-200 flex items-center justify-center mx-auto mb-3">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-800 dark:text-white">Step {{ $sNum }} is Locked</p>
                                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-1 max-w-lg mx-auto">
                                            Score <strong>100%</strong> in
                                            <strong>{{ $stepItem['blocking_assignment']?->title ?? 'the previous assessment' }}</strong>
                                            @if($stepItem['blocking_step'])
                                                in <strong>{{ $stepItem['blocking_step']->title }}</strong>
                                            @endif
                                            @php $lockedMatCount = $stepItem['materials']->count(); @endphp
                                            to unlock this step's {{ $lockedMatCount > 0 ? $lockedMatCount . ' material(s)' : $stepItem['divisions']->count() . ' module(s)' }} and assessment(s).
                                        </p>
                                    </div>
                                @else
                                    <div class="p-5 space-y-5 bg-white dark:bg-[#151B23]">
                                        <!-- Study Materials & Whole Divisions -->
                                        @if($stepItem['materials']->isNotEmpty() || $stepItem['divisions']->isNotEmpty())
                                            <div class="space-y-3">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <p class="text-xs font-extrabold uppercase tracking-wider text-gray-500 dark:text-slate-400">Study Materials ({{ $stepItem['materials']->count() }})</p>
                                                    @if($stepItem['divisions']->isNotEmpty())
                                                        <div class="flex flex-wrap gap-1.5">
                                                            @foreach($stepItem['divisions'] as $divName)
                                                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/40">📂 {{ $divName }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                                @if($stepItem['materials']->isNotEmpty())
                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                        @foreach($stepItem['materials'] as $mItem)
                                                            @php
                                                                $isMatFinished = in_array((int) $mItem->id, $completedMaterialIds ?? [], true);
                                                            @endphp
                                                            <div id="occ-mat-item-{{ $mItem->id }}"
                                                                 data-step-num="{{ $sNum }}"
                                                                 data-material-finished="{{ $isMatFinished ? '1' : '0' }}"
                                                                 class="occ-step-mat-item p-3.5 rounded-xl bg-gray-50/80 dark:bg-[#1C2128] border border-gray-200/80 dark:border-[#273244] flex items-center justify-between gap-3">
                                                                <div class="min-w-0">
                                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                                        <p class="text-xs font-bold text-gray-900 dark:text-white truncate">{{ $mItem->title }}</p>
                                                                        <span id="occ-mat-finished-badge-{{ $mItem->id }}" class="{{ $isMatFinished ? '' : 'hidden' }} px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 border border-emerald-200 shrink-0">&#10003; Finished</span>
                                                                    </div>
                                                                    <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-0.5 truncate">
                                                                        <span class="uppercase font-bold text-indigo-600 dark:text-indigo-400">{{ $mItem->platform ?: $mItem->type }}</span>
                                                                        &bull; 📂 {{ $mItem->effective_division }}
                                                                    </p>
                                                                </div>
                                                                <div class="flex items-center gap-1.5 shrink-0">
                                                                    @if($mItem->type === 'link')
                                                                        <a href="{{ $mItem->url_or_path }}" target="_blank"
                                                                           onclick="markOccMaterialFinished({{ $mItem->id }})"
                                                                           class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px]">Open</a>
                                                                    @else
                                                                        <button type="button"
                                                                            data-material-id="{{ $mItem->id }}"
                                                                            data-step-num="{{ $sNum }}"
                                                                            data-view-url="{{ route('materials.view', $mItem->id) }}?embedded=1"
                                                                            data-view-title="{{ $mItem->title }}"
                                                                            onclick="openOccMaterialViewerFromButton(this)"
                                                                            class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px] cursor-pointer">View</button>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <p class="text-xs text-gray-400 italic p-3 rounded-xl bg-gray-50/80 dark:bg-[#1C2128] border border-gray-200/80 dark:border-[#273244]">No materials uploaded in this step yet.</p>
                                                @endif
                                            </div>
                                        @endif

                                        <!-- Assessments for this Step -->
                                        @if($stepItem['assignments']->isNotEmpty())
                                            @php
                                                $allMatDone = !empty($stepItem['all_materials_finished']);
                                                $unfinishedMatCount = (int) ($stepItem['unfinished_materials_count'] ?? 0);
                                            @endphp
                                            <div class="space-y-2.5 pt-3 border-t border-gray-100 dark:border-[#273244]">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <p class="text-xs font-extrabold uppercase tracking-wider text-purple-700 dark:text-purple-300">Step Assessment</p>
                                                    <span id="occ-step-mat-lock-banner-{{ $sNum }}" class="{{ $allMatDone ? 'hidden' : '' }} inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                        Finish all {{ $stepItem['materials']->count() }} study material(s) above (<span id="occ-step-mat-rem-{{ $sNum }}">{{ $unfinishedMatCount }}</span> remaining) to unlock assessment
                                                    </span>
                                                </div>
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                    @foreach($stepItem['assignments'] as $sAssign)
                                                        @php
                                                            $sub = $submissionsByAssignment->get($sAssign->id);
                                                            $subMaxMarks = (float) ($sAssign->max_marks ?: $sAssign->questions->sum('marks'));
                                                            $isSubMastered = $sub && ($subMaxMarks <= 0 || (float) $sub->marks_awarded >= $subMaxMarks);
                                                            $subPct = ($sub && $subMaxMarks > 0) ? (int) round(($sub->marks_awarded / $subMaxMarks) * 100) : 0;
                                                        @endphp
                                                        <div class="p-4 rounded-xl bg-purple-50/50 dark:bg-purple-950/20 border border-purple-200/80 dark:border-purple-800/50 flex items-center justify-between gap-3">
                                                            <div class="min-w-0">
                                                                <h5 class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ $sAssign->title }}</h5>
                                                                <p class="text-[11px] text-gray-500 mt-0.5">
                                                                    {{ $sAssign->questions->count() }} Questions &bull; {{ $sAssign->max_marks }} Marks
                                                                    @if($isSubMastered)
                                                                        &bull; <span class="font-bold text-emerald-700">&#10003; Completed (100%)</span>
                                                                    @elseif($sub)
                                                                        &bull; <span class="font-bold text-amber-700">Last Score: {{ $subPct }}% (100% required to unlock next step)</span>
                                                                    @elseif($sAssign->isPastDue())
                                                                        &bull; <span class="font-semibold text-amber-600">Deadline Passed</span>
                                                                    @endif
                                                                </p>
                                                            </div>
                                                            @if($isSubMastered)
                                                                <button type="button"
                                                                    data-assess-url="{{ route('student.assignments.download', $sAssign->id) }}?embedded=1"
                                                                    data-assess-title="{{ $sAssign->title }}"
                                                                    onclick="openOccAssessmentViewerFromButton(this)"
                                                                    class="px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shrink-0 cursor-pointer">
                                                                    View
                                                                </button>
                                                            @else
                                                                <span class="occ-step-assess-locked-{{ $sNum }} {{ $allMatDone ? 'hidden' : '' }} inline-flex items-center gap-1.5 px-3 py-2 bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold rounded-xl shrink-0">
                                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                                                    Finish Materials First
                                                                </span>
                                                                <a href="{{ route('student.assignments.show', $sAssign->id) }}" class="occ-step-assess-btn-{{ $sNum }} {{ $allMatDone ? '' : 'hidden' }} px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shrink-0">
                                                                    {{ $sub ? 'Re-Attempt Assessment' : 'Start Assessment' }} &rarr;
                                                                </a>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                                </div>
                            </div>
                        @endforeach
                        </div>
                    </div>
                @elseif(!empty($isOneCreditCourse))
                    <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-gray-200 dark:border-[#273244] p-10 text-center shadow-2xs">
                        <div class="w-14 h-14 bg-indigo-50 dark:bg-indigo-950/50 rounded-2xl flex items-center justify-center mx-auto text-indigo-600 dark:text-indigo-400 mb-3 border border-indigo-100 dark:border-indigo-800/50">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
                        </div>
                        <h3 class="text-base font-extrabold text-gray-900 dark:text-white">No Learning Steps Added Yet</h3>
                        <p class="mt-1 text-xs text-gray-500 dark:text-slate-400 max-w-md mx-auto">Your faculty has not set up the step-by-step learning modules for this Value Added Course yet.</p>
                    </div>
                @endif

                @if(empty($isOneCreditCourse))
                <!-- Materials Directory (Full Width & Professional - Regular Curriculum Courses Only) -->
                <div class="course-materials-directory bg-white dark:bg-[#151B23] rounded-2xl shadow-2xs border border-gray-200/90 dark:border-[#273244] overflow-hidden flex flex-col">
                    <div class="course-materials-header px-5 sm:px-6 py-3.5 border-b border-gray-100 dark:border-[#273244] bg-gray-50/80 dark:bg-[#151B23] flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div class="shrink-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-extrabold text-gray-900 dark:text-white tracking-tight">Study Materials Directory</h3>
                                <span id="materialsCountBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/60 transition-all">
                                    {{ $totalMaterialsCount }} Total
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Direct learning access for enrolled students</p>
                        </div>
                        
                        <!-- Sleek Unified Filter Toolbar -->
                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <!-- Live Search Input -->
                            <div class="relative flex-1 sm:w-64 min-w-[170px]">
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
                                    title="Reset all filters">
                                <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                <span>Reset</span>
                            </button>
                        </div>
                    </div>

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
                                <h3 class="text-base font-extrabold text-gray-900 dark:text-white mb-1">No Materials Found</h3>
                                <p class="text-xs sm:text-sm text-gray-500 dark:text-slate-400 max-w-md mx-auto leading-relaxed">
                                    There are currently no learning materials uploaded for this course yet.
                                </p>
                            </div>
                        @else
                            <!-- Layout 1: Segregated Academic Division Sections (Cards View) -->
                            <div id="courseMaterialsCardsWrap" class="space-y-6">
                                @foreach($subfolderCategories as $catKey => $catMeta)
                                @php 
                                    $catItems = $groupedMaterials[$catKey]; 
                                    $catSlug = Str::slug($catKey);
                                @endphp
                                @if($catItems->count() > 0)
                                <div class="subfolder-section bg-white dark:bg-[#151B23] rounded-2xl border {{ $catMeta['border_accent'] }} dark:border-[#273244] shadow-2xs overflow-hidden transition-all duration-200" 
                                     id="subfolder-section-{{ $catSlug }}"
                                     data-folder-key="{{ $catSlug }}">
                                    
                                    <!-- Subfolder Header Banner -->
                                    <div onclick="toggleSubfolder('{{ $catSlug }}')" 
                                         class="px-5 py-4 bg-gray-50/70 dark:bg-[#1C2128] border-b border-gray-100 dark:border-[#273244] flex items-center justify-between cursor-pointer select-none group transition-colors">
                                        <div class="flex items-center gap-3.5 min-w-0">
                                            <div class="w-10 h-10 rounded-xl {{ $catMeta['icon_bg'] }} flex items-center justify-center shadow-2xs shrink-0 group-hover:scale-105 transition-transform text-lg">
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
                                            <div class="subfolder-chevron w-7 h-7 rounded-lg bg-white dark:bg-[#1C2430] border border-gray-200 dark:border-[#273244] flex items-center justify-center text-gray-500 dark:text-slate-400 group-hover:border-indigo-300 group-hover:text-indigo-600 transition-all duration-200 shadow-2xs">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Subfolder Content Grid -->
                                    <div class="subfolder-body p-5 sm:p-6 bg-slate-50/30 dark:bg-[#0D1117]/30">
                                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                                            @foreach($catItems as $material)
                                            @php
                                                $matOpenUrl = $material->type === 'link' ? $material->url_or_path : route('materials.view', $material->id);
                                                $rawExt = strtolower(pathinfo($material->url_or_path, PATHINFO_EXTENSION));
                                            @endphp
                                            <div class="material-card bg-white dark:bg-[#151B23] rounded-2xl border border-gray-200 dark:border-[#273244] shadow-2xs hover:shadow-md hover:border-indigo-200 dark:hover:border-indigo-500/50 transition-all duration-200 flex flex-col group h-full justify-between overflow-hidden"
                                                 data-material-title="{{ strtolower($material->title) }}"
                                                 data-material-type="{{ strtolower($material->type) }}"
                                                 data-material-platform="{{ strtolower($material->platform) }}"
                                                 data-material-division="{{ strtolower($material->effective_division) }}"
                                                 data-material-category="{{ strtolower(($catMeta['name'] ?? '') . ' ' . ($catMeta['short_name'] ?? '') . ' ' . $catSlug . ' ' . $catKey) }}"
                                                 data-material-ext="{{ $rawExt }}"
                                                 data-material-staff="{{ strtolower($material->staff->profile->first_name ?? '') }}"
                                                 data-subfolder="{{ $catSlug }}">
                                                
                                                <div class="p-5 flex-1 relative flex flex-col justify-between">
                                                    <div>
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
                                                                        <div class="h-10 w-10 rounded-xl bg-slate-100 dark:bg-[#1C2430] border border-slate-200/70 dark:border-[#273244] flex items-center justify-center text-slate-500 shadow-2xs group-hover/icon:scale-105 transition-transform">
                                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                                                        </div>
                                                                    @endif
                                                                </a>
                                                                
                                                                @php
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
                                                        </div>

                                                        {{-- Full-width Title: Directly clickable to open material --}}
                                                        <a href="{{ $matOpenUrl }}" target="_blank" class="text-[15px] font-bold text-gray-900 dark:text-white leading-snug break-words tracking-tight group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors hover:underline block" title="Open {{ $material->title }}">
                                                            {{ $material->title }}
                                                        </a>

                                                        {{-- Division Tag Badge & Created By --}}
                                                        <div class="mt-2.5 flex items-center justify-between gap-2 flex-wrap">
                                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $catMeta['badge_class'] }} border shadow-2xs">
                                                                <span>{{ $catMeta['icon'] }}</span>
                                                                <span>{{ $material->effective_division }}</span>
                                                            </span>

                                                            <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-gray-600 dark:text-slate-300 bg-gray-50 dark:bg-[#1C2430] px-2.5 py-1 rounded-lg border border-gray-200/80 dark:border-[#273244]" title="Created By">
                                                                <svg class="w-3 h-3 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                                                <span class="text-gray-400 dark:text-slate-400 font-normal">Created by:</span>
                                                                <span class="font-bold text-gray-800 dark:text-slate-200 truncate max-w-[130px]">{{ trim(($material->staff->profile->first_name ?? '') . ' ' . ($material->staff->profile->last_name ?? '')) ?: ($material->staff->username ?? 'Faculty') }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="bg-gray-50/80 dark:bg-[#1C2430]/70 px-4 py-2.5 border-t border-gray-100 dark:border-[#273244] flex items-center justify-between gap-2">
                                                    @if($material->type === 'link')
                                                        @if($material->platform === 'sharepoint')
                                                            <a href="{{ $material->url_or_path }}" target="_blank" class="flex-1 flex items-center justify-center text-xs font-bold text-teal-600 dark:text-teal-400 hover:text-teal-800 dark:hover:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-950/50 py-1.5 rounded-lg transition-colors gap-1.5">
                                                                Open in SharePoint <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                                            </a>
                                                        @elseif($material->platform === 'onedrive')
                                                            <a href="{{ $material->url_or_path }}" target="_blank" class="flex-1 flex items-center justify-center text-xs font-bold text-[#0078D4] dark:text-sky-400 hover:text-sky-800 dark:hover:text-sky-300 hover:bg-sky-50 dark:hover:bg-sky-950/50 py-1.5 rounded-lg transition-colors gap-1.5">
                                                                Open in OneDrive <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                                            </a>
                                                        @else
                                                            <a href="{{ $material->url_or_path }}" target="_blank" class="flex-1 flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 py-1.5 rounded-lg transition-colors gap-1.5">
                                                                Open Link <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                                            </a>
                                                        @endif
                                                    @else
                                                        <a href="{{ route('materials.view', $material->id) }}" target="_blank" class="flex-1 flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 py-1.5 rounded-lg transition-colors gap-1">
                                                            View <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                                        </a>
                                                        <div class="w-px h-3.5 bg-gray-200 dark:bg-[#273244]"></div>
                                                        <a href="{{ route('materials.download', $material->id) }}" target="_blank" class="flex-1 flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 py-1.5 rounded-lg transition-colors gap-1">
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
                                        <thead class="bg-gray-50/90 dark:bg-[#1C2430] text-[11px] font-bold text-gray-600 dark:text-slate-300 uppercase tracking-wider">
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
                                                    $matCatKey = $material->effective_division;
                                                    $matMeta = $subfolderCategories[$matCatKey] ?? $subfolderCategories['Additional material'];
                                                    $matSlug = Str::slug($matCatKey);
                                                    $detectedExt = $rawExt ?: $material->detected_file_type;
                                                @endphp
                                                <tr class="hover:bg-indigo-50/40 dark:hover:bg-[#1C2430]/50 transition-colors material-table-row"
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
                                                                    <span class="text-[10px] font-semibold {{ $material->platform === 'sharepoint' ? 'text-teal-700 dark:text-teal-300' : ($material->platform === 'onedrive' ? 'text-[#0078D4] dark:text-sky-300' : 'text-gray-400 dark:text-slate-400') }} capitalize">
                                                                        {{ $material->platform === 'sharepoint' ? 'SharePoint' : ($material->platform === 'onedrive' ? 'OneDrive' : ($material->platform ?: $material->type)) }}
                                                                    </span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-extrabold {{ $matMeta['badge_class'] }} border">
                                                            <span>{{ $matMeta['icon'] }}</span>
                                                            <span>{{ $matMeta['short_name'] }}</span>
                                                        </span>
                                                    </td>
                                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                                        @if($material->type === 'link')
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/60">
                                                                🔗 Web Link
                                                            </span>
                                                        @else
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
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
                                                                <a href="{{ route('materials.download', $material->id) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 bg-gray-100 hover:bg-gray-200 dark:bg-[#1C2430] dark:hover:bg-[#273244] text-gray-700 dark:text-slate-200 border border-transparent dark:border-[#273244] rounded-lg text-xs font-bold transition-colors">
                                                                    <span>Download</span>
                                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                                                </a>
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

                        <!-- No Match State for Search / Folder Filter -->
                        <div id="materialsNoMatchState" class="py-14 px-6 text-center bg-white dark:bg-[#151B23] border border-dashed border-gray-200 dark:border-[#273244] rounded-2xl hidden">
                            <div class="mx-auto w-12 h-12 bg-indigo-50 dark:bg-indigo-950/60 text-indigo-500 dark:text-indigo-400 rounded-2xl flex items-center justify-center mb-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">No Matching Learning Materials</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">No learning materials match your current search query or filter selection.</p>
                            <button type="button" onclick="resetAllMaterialFilters()" class="mt-3.5 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 text-xs font-bold rounded-xl transition-colors cursor-pointer border border-transparent dark:border-indigo-800/60">
                                <span>Reset Filters</span>
                            </button>
                        </div>
                    </div>
                </div>
                @endif
            </div>
            
            <footer class="mt-8 border-t border-gray-200 dark:border-[#273244] pt-4 pb-2">
                <p class="text-center text-xs text-gray-500 dark:text-slate-400 font-medium">&copy; {{ date('Y') }} Learning Management System. Powered by <span class="font-semibold text-gray-700 dark:text-slate-300">Technology Development (TD)</span>.</p>
            </footer>
        </main>
    </div>

    <!-- Inline One Credit Course Material Viewer Modal -->
    <div id="occMaterialViewerModal"
         onclick="if(event.target === this) closeOccMaterialViewer()"
         class="fixed inset-0 z-[150] hidden bg-slate-900/70 backdrop-blur-xs p-3 sm:p-6 flex items-center justify-center">
        <div onclick="event.stopPropagation()"
             class="relative w-full max-w-6xl h-[90vh] bg-white dark:bg-[#151B23] rounded-2xl shadow-2xl border border-gray-200 dark:border-[#273244] flex flex-col overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-200 dark:border-[#273244] flex items-center justify-between gap-3 bg-white dark:bg-[#151B23] shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    </span>
                    <h3 id="occMaterialViewerTitle" class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white truncate">Study Material</h3>
                </div>
                <button type="button"
                        onclick="closeOccMaterialViewer()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-[#1C2128] dark:hover:bg-[#273244] text-gray-700 dark:text-slate-200 text-xs font-bold transition-colors cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span>Close</span>
                </button>
            </div>
            <div class="relative flex-1 bg-slate-100 dark:bg-[#0D1117]">
                <div id="occMaterialViewerLoading" class="absolute inset-0 flex flex-col items-center justify-center bg-slate-100 dark:bg-[#0D1117] z-10">
                    <svg class="w-7 h-7 text-indigo-600 animate-spin mb-2" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <p class="text-xs font-semibold text-gray-600 dark:text-slate-300">Loading material...</p>
                </div>
                <iframe id="occMaterialViewerFrame"
                        src=""
                        title="Study Material Preview"
                        onload="document.getElementById('occMaterialViewerLoading')?.classList.add('hidden')"
                        class="w-full h-full border-0 bg-white"></iframe>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div id="passwordModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-gray-900 bg-opacity-50 backdrop-blur-sm transition-opacity">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 overflow-hidden transform transition-all">
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-indigo-50">
                <h3 class="text-lg font-bold text-indigo-900">Change Password</h3>
                <button type="button" id="closePasswordModal" class="text-indigo-400 hover:text-indigo-600 focus:outline-none">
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

    <!-- Scripts -->
    <script>
        if (typeof window.initLMSUI === 'function') {
            window.initLMSUI();
        }
        @if($errors->has('password'))
            if (window.openPwdModal) window.openPwdModal();
        @endif

        // Active Subfolder Filter State
        let activeSubfolderFilter = 'all';

        // Select Subfolder Handler
        window.selectSubfolder = function(folderKey) {
            activeSubfolderFilter = folderKey;

            // Highlight subfolder tab
            document.querySelectorAll('.subfolder-tab-btn').forEach(btn => {
                const target = btn.getAttribute('data-subfolder-target');
                const badge = btn.querySelector('.tab-badge');
                if (target === folderKey) {
                    btn.className = 'subfolder-tab-btn inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all bg-indigo-600 text-white shadow-xs cursor-pointer';
                    if (badge) badge.className = 'tab-badge px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/20 text-white';
                } else {
                    btn.className = 'subfolder-tab-btn inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-700 dark:text-slate-300 hover:text-gray-900 dark:hover:text-white bg-white dark:bg-[#151B23] border border-gray-200 dark:border-[#273244] hover:border-gray-300 dark:hover:border-slate-600 transition-all shadow-2xs cursor-pointer';
                    if (badge) badge.className = 'tab-badge px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 dark:bg-[#1C2430] text-gray-700 dark:text-slate-300 border border-transparent dark:border-[#273244]';
                }
            });

            // If subfolder selected, auto expand and scroll
            if (folderKey !== 'all') {
                const section = document.getElementById('subfolder-section-' + folderKey);
                if (section) {
                    const body = section.querySelector('.subfolder-body');
                    const chevron = section.querySelector('.subfolder-chevron');
                    const toggleText = section.querySelector('.subfolder-toggle-text');
                    if (body) body.classList.remove('hidden');
                    if (chevron) chevron.classList.remove('rotate-180');
                    if (toggleText) toggleText.textContent = 'Collapse';
                }
                allSubfoldersExpanded = true;
                const btnText = document.getElementById('toggleAllSubfoldersText');
                const btnIcon = document.getElementById('toggleAllSubfoldersIcon');
                if (btnText) btnText.textContent = 'Collapse All';
                if (btnIcon) btnIcon.classList.remove('rotate-180');
            } else {
                allSubfoldersExpanded = true;
                const btnText = document.getElementById('toggleAllSubfoldersText');
                const btnIcon = document.getElementById('toggleAllSubfoldersIcon');
                if (btnText) btnText.textContent = 'Collapse All';
                if (btnIcon) btnIcon.classList.remove('rotate-180');
                document.querySelectorAll('.subfolder-section').forEach(sec => {
                    const body = sec.querySelector('.subfolder-body');
                    const chevron = sec.querySelector('.subfolder-chevron');
                    const toggleText = sec.querySelector('.subfolder-toggle-text');
                    if (body) body.classList.remove('hidden');
                    if (chevron) chevron.classList.remove('rotate-180');
                    if (toggleText) toggleText.textContent = 'Collapse';
                });
            }

            window.filterMaterialsLive();
        };

        // Individual Subfolder Toggle (Expand / Collapse)
        window.toggleSubfolder = function(folderKey) {
            const section = document.getElementById('subfolder-section-' + folderKey);
            if (!section) return;
            const body = section.querySelector('.subfolder-body');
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

        // Global Collapse / Expand All Subfolders
        let allSubfoldersExpanded = true;
        window.toggleAllSubfolders = function() {
            allSubfoldersExpanded = !allSubfoldersExpanded;
            const btnText = document.getElementById('toggleAllSubfoldersText');
            const btnIcon = document.getElementById('toggleAllSubfoldersIcon');
            if (btnText) btnText.textContent = allSubfoldersExpanded ? 'Collapse All' : 'Expand All';
            if (btnIcon) {
                if (allSubfoldersExpanded) btnIcon.classList.remove('rotate-180');
                else btnIcon.classList.add('rotate-180');
            }

            document.querySelectorAll('.subfolder-section').forEach(section => {
                const body = section.querySelector('.subfolder-body');
                const chevron = section.querySelector('.subfolder-chevron');
                const toggleText = section.querySelector('.subfolder-toggle-text');
                if (body && chevron && toggleText) {
                    if (allSubfoldersExpanded) {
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
                if (btnCards) btnCards.className = 'px-2.5 py-1 rounded-lg text-xs font-bold transition-all bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/60 cursor-pointer flex items-center gap-1.5';
                if (btnTable) btnTable.className = 'px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white transition-all cursor-pointer flex items-center gap-1.5';
                if (iconCards) iconCards.setAttribute('class', 'w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400');
                if (iconTable) iconTable.setAttribute('class', 'w-3.5 h-3.5 text-gray-400 dark:text-slate-500');

                if (cardsWrap) cardsWrap.classList.remove('hidden');
                if (tableWrap) tableWrap.classList.add('hidden');
                if (collapseBtn) collapseBtn.classList.remove('hidden');
            } else {
                if (btnCards) btnCards.className = 'px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white transition-all cursor-pointer flex items-center gap-1.5';
                if (btnTable) btnTable.className = 'px-2.5 py-1 rounded-lg text-xs font-bold transition-all bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/60 cursor-pointer flex items-center gap-1.5';
                if (iconCards) iconCards.setAttribute('class', 'w-3.5 h-3.5 text-gray-400 dark:text-slate-500');
                if (iconTable) iconTable.setAttribute('class', 'w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400');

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

        // Initialize state on DOMContentLoaded
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.filterMaterialsLive === 'function') {
                window.filterMaterialsLive();
            }
        });

        window.toggleOccStudentStep = function(stepNum, forceOpen = false) {
            const targetCard = document.getElementById('occ-step-card-' + stepNum);
            if (!targetCard) return;

            const isCurrentlyOpen = !targetCard.classList.contains('hidden');
            const shouldOpen = forceOpen ? true : !isCurrentlyOpen;

            // Hide all step detail cards and clear active pill highlight
            document.querySelectorAll('.occ-step-card').forEach(function(card) {
                card.classList.add('hidden');
                card.classList.remove('ring-2', 'ring-indigo-500/30');
            });
            document.querySelectorAll('.occ-step-pill').forEach(function(pill) {
                pill.classList.remove('ring-2', 'ring-indigo-500', 'shadow-sm', 'scale-[1.02]');
            });

            if (shouldOpen) {
                targetCard.classList.remove('hidden');
                targetCard.classList.add('ring-2', 'ring-indigo-500/30');
                const targetPill = document.getElementById('occ-step-pill-' + stepNum);
                if (targetPill) targetPill.classList.add('ring-2', 'ring-indigo-500', 'shadow-sm', 'scale-[1.02]');
                targetCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        };
        window.openOccInPageModal = function(url, title) {
            if (!url) return;

            const modal = document.getElementById('occMaterialViewerModal');
            const titleEl = document.getElementById('occMaterialViewerTitle');
            const frame = document.getElementById('occMaterialViewerFrame');
            const loading = document.getElementById('occMaterialViewerLoading');
            if (!modal || !frame) return;

            if (titleEl) titleEl.textContent = title || 'Preview';
            if (loading) loading.classList.remove('hidden');
            frame.src = url;
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        };

        window.openOccMaterialViewerFromButton = function(btn) {
            if (!btn) return;
            window.openOccInPageModal(
                btn.getAttribute('data-view-url'),
                btn.getAttribute('data-view-title') || 'Study Material'
            );
        };

        window.openOccAssessmentViewerFromButton = function(btn) {
            if (!btn) return;
            window.openOccInPageModal(
                btn.getAttribute('data-assess-url'),
                (btn.getAttribute('data-assess-title') || 'Assessment') + ' — Completed Report'
            );
        };

        const OCC_CSRF_TOKEN = @json(csrf_token());

        window.updateOccStepAssessmentUnlockUI = function(stepNum) {
            if (!stepNum) return;
            const matItems = document.querySelectorAll('.occ-step-mat-item[data-step-num="' + stepNum + '"]');
            let remaining = 0;
            matItems.forEach(function(item) {
                if (item.getAttribute('data-material-finished') !== '1') {
                    remaining++;
                }
            });

            const remSpan = document.getElementById('occ-step-mat-rem-' + stepNum);
            if (remSpan) remSpan.textContent = String(remaining);

            const banner = document.getElementById('occ-step-mat-lock-banner-' + stepNum);
            const lockedEls = document.querySelectorAll('.occ-step-assess-locked-' + stepNum);
            const openEls = document.querySelectorAll('.occ-step-assess-btn-' + stepNum);

            if (remaining === 0) {
                if (banner) banner.classList.add('hidden');
                lockedEls.forEach(function(el) { el.classList.add('hidden'); });
                openEls.forEach(function(el) { el.classList.remove('hidden'); });
            }
        };

        window.markOccMaterialFinished = async function(materialId) {
            if (!materialId) return;

            const item = document.getElementById('occ-mat-item-' + materialId);
            const stepNum = item ? item.getAttribute('data-step-num') : null;

            try {
                const res = await fetch('/materials/' + materialId + '/finish', {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': OCC_CSRF_TOKEN
                    },
                    body: JSON.stringify({})
                });
                if (!res.ok) return;
            } catch (e) {
                return;
            }

            if (item) item.setAttribute('data-material-finished', '1');
            const badge = document.getElementById('occ-mat-finished-badge-' + materialId);
            if (badge) badge.classList.remove('hidden');
            if (stepNum) window.updateOccStepAssessmentUnlockUI(stepNum);
        };

        window.finishOccMaterialViewer = async function(materialId) {
            await window.markOccMaterialFinished(materialId);
            window.closeOccMaterialViewer();
        };

        window.closeOccMaterialViewer = function() {
            const modal = document.getElementById('occMaterialViewerModal');
            const frame = document.getElementById('occMaterialViewerFrame');
            if (modal) modal.classList.add('hidden');
            if (frame) frame.src = '';
            document.body.classList.remove('overflow-hidden');
        };

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('occMaterialViewerModal');
                if (modal && !modal.classList.contains('hidden')) {
                    window.closeOccMaterialViewer();
                }
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
</body>
</html>
