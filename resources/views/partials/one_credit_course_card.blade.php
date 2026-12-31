@php
    $showSuperAdminFooter = $showSuperAdminFooter ?? false;
    $isCardInactive = ($occ->status ?? 'active') !== 'active';
    $editPayload = [
        'id' => $occ->id,
        'code' => $occ->code,
        'name' => $occ->name,
        'status' => $occ->status,
    ];
@endphp
<div class="occ-course-card group bg-white dark:bg-[#151B23] rounded-xl border border-slate-200/80 dark:border-[#273244] hover:border-indigo-300 dark:hover:border-indigo-700 shadow-[0_1px_3px_rgba(0,0,0,0.04)] hover:shadow-md transition-all duration-200 flex flex-col justify-between overflow-hidden"
     data-id="{{ $occ->id }}"
     data-code="{{ strtolower($occ->code) }}"
     data-name="{{ strtolower($occ->name) }}"
     data-status="{{ strtolower($occ->status ?? 'active') }}">
    <div class="h-0.5 bg-slate-200 dark:bg-slate-800 group-hover:bg-indigo-600 transition-colors duration-200"></div>

    <div class="p-5 flex-1 flex flex-col justify-between">
        <div>
            <!-- Badges Header (Code + Value Added Course Label on Left | Credit on Right) -->
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                    <a href="{{ route('staff.one_credit_courses.materials', $occ->id) }}" class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold font-mono tracking-wide bg-indigo-50/80 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 hover:bg-indigo-100 transition-colors">
                        {{ $occ->code }}
                    </a>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-purple-50 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 border border-purple-200/80 dark:border-purple-800">
                        Value Added Course
                    </span>
                    @if($isCardInactive)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                            Inactive
                        </span>
                    @endif
                </div>

                <span class="inline-flex items-center text-[11px] font-bold text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 px-2 py-0.5 rounded-md shrink-0">
                    {{ $occ->credits ?? 1 }} Credit
                </span>
            </div>

            <!-- Course Name (Clickable link to course hub) -->
            <h3 class="text-base font-bold text-slate-900 dark:text-white leading-snug tracking-tight mb-2">
                <a href="{{ route('staff.one_credit_courses.materials', $occ->id) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors flex items-center justify-between group-hover:text-indigo-600 dark:group-hover:text-indigo-400">
                    <span>{{ $occ->name }}</span>
                    <svg class="w-4 h-4 text-slate-300 dark:text-slate-600 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 group-hover:translate-x-0.5 transition-all shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </a>
            </h3>

            <!-- Course Metadata -->
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 font-normal flex-wrap mb-4">
                @if($occ->department)
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        {{ $occ->department->name }}
                    </span>
                    <span class="text-slate-300 dark:text-slate-700">&bull;</span>
                @endif
                <span>Value Added Course</span>
                <span class="text-slate-300 dark:text-slate-700">&bull;</span>
                @php
                    $cardReqStatus = $occ->visibility_request_status ?? 'none';
                    $cardReqAction = $occ->visibility_request_action ?? ($occ->is_visible_to_students ? 'hide' : 'show');
                    $cardIsHideReq = $cardReqAction === 'hide';
                @endphp
                @if($occ->is_visible_to_students && $cardReqStatus === 'pending')
                    <span id="occ-card-vis-status-{{ $occ->id }}" class="font-semibold text-amber-600 dark:text-amber-400">Visible &bull; Hide Pending Approval</span>
                @elseif($occ->is_visible_to_students && $cardReqStatus === 'rejected')
                    <span id="occ-card-vis-status-{{ $occ->id }}" class="font-semibold text-emerald-600 dark:text-emerald-400">Visible &bull; Hide Declined</span>
                @elseif($occ->is_visible_to_students)
                    <span id="occ-card-vis-status-{{ $occ->id }}" class="font-semibold text-emerald-600 dark:text-emerald-400">Visible to Students</span>
                @elseif($cardReqStatus === 'pending')
                    <span id="occ-card-vis-status-{{ $occ->id }}" class="font-semibold text-indigo-600 dark:text-indigo-400">Pending Super Admin Approval</span>
                @elseif($cardReqStatus === 'rejected')
                    <span id="occ-card-vis-status-{{ $occ->id }}" class="font-semibold text-rose-600 dark:text-rose-400">Hidden (Show Declined)</span>
                @else
                    <span id="occ-card-vis-status-{{ $occ->id }}" class="font-semibold text-amber-600 dark:text-amber-400">Hidden from Students</span>
                @endif
            </div>

            @if(Auth::check() && Auth::user()->role === 'sa' && $cardReqStatus === 'pending')
                <div id="occ-card-review-wrap-{{ $occ->id }}" class="mb-3">
                    <button type="button"
                            onclick="openOccPublishReviewModal({{ $occ->id }})"
                            class="w-full py-1.5 px-3 rounded-lg text-xs font-extrabold {{ $cardIsHideReq ? 'bg-amber-600 hover:bg-amber-700' : 'bg-indigo-600 hover:bg-indigo-700' }} text-white shadow-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        <span>{{ $cardIsHideReq ? 'Review Hide Request' : 'Review Show Request' }}</span>
                    </button>
                </div>
            @endif

            <!-- Clean Minimalist Key Metrics Grid -->
            <div class="grid grid-cols-3 divide-x divide-slate-100 dark:divide-slate-800 bg-slate-50/70 dark:bg-slate-800/40 rounded-lg p-2 border border-slate-100 dark:border-slate-800 text-center mb-4">
                <a href="{{ route('staff.one_credit_courses.materials', $occ->id) }}#materials" class="p-1 rounded hover:bg-white dark:hover:bg-slate-800/80 transition-colors block group/metric" title="View materials uploaded">
                    <span class="block text-base font-extrabold text-slate-800 dark:text-slate-200 group-hover/metric:text-emerald-600 dark:group-hover/metric:text-emerald-400 transition-colors">{{ $occ->materials_count ?? 0 }}</span>
                    <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block mt-0.5">Materials</span>
                </a>
                <a href="{{ route('staff.one_credit_courses.materials', $occ->id) }}#assignments" class="p-1 rounded hover:bg-white dark:hover:bg-slate-800/80 transition-colors block group/metric" title="View assessments given">
                    <span class="block text-base font-extrabold text-slate-800 dark:text-slate-200 group-hover/metric:text-indigo-600 dark:group-hover/metric:text-indigo-400 transition-colors">{{ $occ->assignments_count ?? 0 }}</span>
                    <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block mt-0.5">Assessments</span>
                </a>
                <a href="{{ route('staff.one_credit_courses.materials', $occ->id) }}#overview" class="p-1 rounded hover:bg-white dark:hover:bg-slate-800/80 transition-colors block group/metric" title="View students enrolled & visibility">
                    <span id="course-card-students-count-{{ $occ->id }}" class="block text-base font-extrabold text-slate-800 dark:text-slate-200 group-hover/metric:text-slate-900 dark:group-hover/metric:text-white transition-colors">{{ $occ->students_count ?? 0 }}</span>
                    <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider block mt-0.5">Students</span>
                </a>
            </div>
        </div>

        <!-- Primary Action Buttons -->
        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
            <a href="{{ route('staff.one_credit_courses.materials', $occ->id) }}#materials" class="flex-1 text-center py-2 px-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/60 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700/80 rounded-lg transition-colors flex items-center justify-center gap-1.5 shadow-2xs">
                <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                Materials
            </a>
            <a href="{{ route('staff.one_credit_courses.materials', $occ->id) }}#assignments" class="flex-1 text-center py-2 px-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/60 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700/80 rounded-lg transition-colors flex items-center justify-center gap-1.5 shadow-2xs">
                <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                Assessments
            </a>
        </div>

        @if($showSuperAdminFooter)
        <div class="mt-2.5 pt-2.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                <a href="{{ route('staff.one_credit_courses.materials', $occ->id) }}#structure"
                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80 transition-colors"
                   title="Configure Course Steps & Content">
                    <svg class="w-3 h-3 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
                    <span>Steps ({{ $occ->steps_count ?? 0 }})</span>
                </a>

                <button type="button"
                        onclick="viewCourseEnrolledDetails({{ $occ->id }}, 'faculty')"
                        id="course-card-faculty-badge-{{ $occ->id }}"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200/80 transition-colors cursor-pointer"
                        title="View enrolled faculty for {{ $occ->code }}">
                    <span>{{ $occ->faculty_count ?? 0 }}</span>
                    <span>Faculty</span>
                </button>
            </div>

            <div class="flex items-center gap-1 shrink-0">
                <button type="button"
                        onclick="openCourseDetailsModal({{ $occ->id }})"
                        class="w-7 h-7 flex items-center justify-center rounded-lg bg-sky-50 text-sky-600 border border-sky-200 hover:bg-sky-600 hover:text-white transition-colors cursor-pointer"
                        title="View Course & Enrollments">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                </button>

                <button type="button"
                        onclick='openEditCourseModal(@json($editPayload))'
                        class="w-7 h-7 flex items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-200 hover:bg-indigo-600 hover:text-white transition-colors cursor-pointer"
                        title="Edit Course">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                </button>

                <button type="button"
                        onclick="openDeleteCourseModal({{ $occ->id }}, '{{ addslashes($occ->code) }}', '{{ addslashes($occ->name) }}', {{ $occ->faculty_count ?? 0 }}, {{ $occ->students_count ?? 0 }})"
                        class="w-7 h-7 flex items-center justify-center rounded-lg bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-600 hover:text-white transition-colors cursor-pointer"
                        title="Delete Course">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                </button>
            </div>
        </div>
        @endif
    </div>
</div>
