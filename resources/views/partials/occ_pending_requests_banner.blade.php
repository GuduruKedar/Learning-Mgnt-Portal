@php
    $pendingRequests = $pendingRequests ?? collect();
@endphp
@if($pendingRequests->isNotEmpty())
<div id="occPendingRequestsBanner" class="bg-white dark:bg-[#151B23] rounded-2xl border-2 border-indigo-200 dark:border-indigo-800/70 shadow-sm overflow-hidden">
    <div class="px-5 py-4 bg-gradient-to-r from-indigo-50 via-purple-50/80 to-white dark:from-indigo-950/60 dark:via-purple-950/40 dark:to-[#151B23] border-b border-indigo-100 dark:border-indigo-800/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-xs shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
            </span>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                        Pending Student Visibility Requests
                    </h3>
                    <span id="occPendingBannerCount" class="px-2.5 py-0.5 rounded-full text-xs font-black bg-indigo-600 text-white">
                        {{ $pendingRequests->count() }} Pending
                    </span>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                    Click any Show or Hide request below to inspect full course details, steps, materials, and assessments before accepting or declining.
                </p>
            </div>
        </div>
    </div>

    <div class="divide-y divide-slate-100 dark:divide-[#273244]">
        @foreach($pendingRequests as $reqCourse)
            @php
                $reqUser = $reqCourse->visibilityRequester;
                $reqName = $reqUser
                    ? (trim(($reqUser->profile?->title ? $reqUser->profile->title . ' ' : '') . ($reqUser->profile?->first_name ?? '') . ' ' . ($reqUser->profile?->last_name ?? '')) ?: $reqUser->username)
                    : 'Faculty Member';
                $reqCode = $reqUser?->username;
                $reqTime = $reqCourse->visibility_requested_at ? $reqCourse->visibility_requested_at->diffForHumans() : 'Recently';
                $reqIsHide = ($reqCourse->visibility_request_action ?? ($reqCourse->is_visible_to_students ? 'hide' : 'show')) === 'hide';
            @endphp
            <div onclick="openOccPublishReviewModal({{ $reqCourse->id }})"
                 data-course-id="{{ $reqCourse->id }}"
                 role="button"
                 tabindex="0"
                 onkeydown="if(event.key==='Enter' || event.key===' ') { event.preventDefault(); openOccPublishReviewModal({{ $reqCourse->id }}); }"
                 class="occ-pending-request-item px-5 py-4 hover:bg-indigo-50/50 dark:hover:bg-indigo-950/25 transition-colors flex flex-col md:flex-row md:items-center justify-between gap-4 cursor-pointer">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-200">
                            {{ $reqCourse->code }}
                        </span>
                        <span class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                            {{ $reqCourse->name }}
                        </span>
                        @if($reqIsHide)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                                Request: Hide from Students
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-900 border border-emerald-300">
                                Request: Show to Students
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 flex-wrap text-xs text-slate-600 dark:text-slate-300">
                        <span>Requested by <strong>{{ $reqName }}</strong>@if($reqCode) <span class="font-mono text-slate-500">({{ $reqCode }})</span>@endif</span>
                        <span class="text-slate-300">&bull;</span>
                        <span class="text-slate-500">{{ $reqTime }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                    <div class="flex items-center gap-1.5 text-[11px] font-bold">
                        <span class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">{{ $reqCourse->steps_count ?? 0 }} Steps</span>
                        <span class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/80">{{ $reqCourse->materials_count ?? 0 }} Materials</span>
                        <span class="px-2 py-1 rounded-lg bg-purple-50 text-purple-700 border border-purple-200/80">{{ $reqCourse->assignments_count ?? 0 }} Assessments</span>
                        <span class="px-2 py-1 rounded-lg bg-sky-50 text-sky-700 border border-sky-200/80">{{ $reqCourse->students_count ?? 0 }} Students</span>
                    </div>

                    <button type="button"
                            onclick="event.stopPropagation(); openOccPublishReviewModal({{ $reqCourse->id }})"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition-all cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        <span>Review Request</span>
                    </button>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif
