<!-- Super Admin Value Added Course Publish Review Modal -->
<div id="occPublishReviewModal"
     onclick="if(event.target === this) closeOccPublishReviewModal()"
     class="fixed inset-0 z-[160] hidden overflow-y-auto bg-slate-900/70 backdrop-blur-xs p-4 sm:p-6 flex items-center justify-center">
    <div onclick="event.stopPropagation()"
         class="relative w-full max-w-4xl my-auto bg-white dark:bg-[#151B23] rounded-3xl shadow-2xl border border-slate-200 dark:border-[#273244] overflow-hidden flex flex-col max-h-[90vh]">

        <!-- Modal Header -->
        <div class="px-6 py-4 bg-gradient-to-r from-indigo-700 via-purple-700 to-indigo-800 text-white flex items-center justify-between gap-4 shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="occReviewCode" class="px-2.5 py-0.5 rounded-lg text-xs font-mono font-extrabold bg-white/15 text-white border border-white/25">CODE</span>
                    <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-amber-400 text-amber-950" id="occReviewStatusBadge">Pending Approval</span>
                </div>
                <h3 id="occReviewTitle" class="text-lg sm:text-xl font-black tracking-tight mt-1 truncate">Value Added Course Details</h3>
            </div>

            <button type="button"
                    onclick="closeOccPublishReviewModal()"
                    class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-colors cursor-pointer shrink-0"
                    aria-label="Close Review Modal">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Scrollable Modal Body -->
        <div id="occReviewBody" class="p-6 overflow-y-auto space-y-5 flex-1 bg-slate-50/50 dark:bg-[#0D1117]">
            <div class="py-12 text-center text-xs font-semibold text-slate-400">Loading course details...</div>
        </div>

        <!-- Decision Footer -->
        <div id="occReviewFooter" class="px-6 py-4 bg-white dark:bg-[#151B23] border-t border-slate-200 dark:border-[#273244] space-y-3 shrink-0">
            <div id="occReviewAlert" class="hidden px-3.5 py-2 rounded-xl text-xs font-bold"></div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex-1 min-w-0">
                    <input type="text"
                           id="occReviewNoteInput"
                           maxlength="500"
                           placeholder="Optional review note for faculty (required if declining)..."
                           class="w-full px-3.5 py-2 text-xs border border-slate-300 dark:border-[#273244] bg-white dark:bg-[#1C2128] text-slate-800 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div class="flex items-center gap-2.5 flex-wrap shrink-0 justify-end">
                    <a id="occReviewHubLink"
                       href="#"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition-colors">
                        Open Course Hub
                    </a>
                    <button type="button"
                            id="occReviewRejectBtn"
                            onclick="openOccDecisionConfirmPopup('reject')"
                            class="px-4 py-2 rounded-xl text-xs font-extrabold bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 transition-colors cursor-pointer disabled:opacity-50">
                        Decline Request
                    </button>
                    <button type="button"
                            id="occReviewApproveBtn"
                            onclick="openOccDecisionConfirmPopup('approve')"
                            class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm shadow-emerald-600/20 transition-all cursor-pointer disabled:opacity-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        <span>Accept &amp; Show to Students</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Confirmation Popup on Accept / Decline -->
<div id="occDecisionConfirmPopup"
     onclick="if(event.target === this) closeOccDecisionConfirmPopup()"
     class="fixed inset-0 z-[180] hidden bg-slate-900/65 backdrop-blur-xs p-4 flex items-center justify-center">
    <div onclick="event.stopPropagation()"
         class="w-full max-w-md bg-white dark:bg-[#151B23] rounded-3xl shadow-2xl border border-slate-200 dark:border-[#273244] p-6 sm:p-7 text-center">
        <div id="occConfirmIconBox" class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4"></div>
        <span id="occConfirmBadge" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold"></span>
        <h3 id="occConfirmTitle" class="text-lg font-extrabold text-slate-900 dark:text-white mt-3"></h3>
        <p id="occConfirmBody" class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-2 leading-relaxed"></p>
        <div id="occConfirmNotePreview" class="hidden mt-3 px-3 py-2 rounded-xl bg-slate-50 dark:bg-[#1C2128] border border-slate-200 dark:border-[#273244] text-xs text-slate-700 dark:text-slate-200 text-left"></div>
        <div class="mt-6 flex items-center justify-center gap-3">
            <button type="button"
                    onclick="closeOccDecisionConfirmPopup()"
                    class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">
                Cancel
            </button>
            <button type="button"
                    id="occConfirmSubmitBtn"
                    onclick="confirmAndSubmitOccPublishDecision()"
                    class="px-5 py-2.5 text-white rounded-xl text-xs font-extrabold shadow-md cursor-pointer disabled:opacity-60">
                Confirm
            </button>
        </div>
    </div>
</div>

<!-- Clear Result Popup After Accept / Decline -->
<div id="occDecisionResultPopup"
     onclick="if(event.target === this) closeOccDecisionResultPopup()"
     class="fixed inset-0 z-[190] hidden bg-slate-900/60 backdrop-blur-xs p-4 flex items-center justify-center">
    <div onclick="event.stopPropagation()"
         class="w-full max-w-md bg-white dark:bg-[#151B23] rounded-3xl shadow-2xl border border-slate-200 dark:border-[#273244] p-6 sm:p-7 text-center">
        <div id="occResultIconBox" class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4"></div>
        <span id="occResultBadge" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold"></span>
        <h3 id="occResultTitle" class="text-lg font-extrabold text-slate-900 dark:text-white mt-3"></h3>
        <p id="occResultBody" class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-2 leading-relaxed"></p>
        <div class="mt-6 flex items-center justify-center">
            <button type="button"
                    onclick="closeOccDecisionResultPopup()"
                    class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-indigo-600/20 cursor-pointer">
                OK
            </button>
        </div>
    </div>
</div>

<script>
(function() {
    let activeReviewCourseId = null;
    let activeReviewMeta = { code: '', name: '', isHideReq: false, requesterName: 'Faculty' };
    let pendingDecisionType = null;

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getCsrf() {
        return document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
    }

    window.openOccPublishReviewModal = async function(courseId) {
        activeReviewCourseId = courseId;
        const modal = document.getElementById('occPublishReviewModal');
        const body = document.getElementById('occReviewBody');
        const alertBox = document.getElementById('occReviewAlert');
        const noteInput = document.getElementById('occReviewNoteInput');
        if (!modal || !body) return;

        if (alertBox) alertBox.classList.add('hidden');
        if (noteInput) noteInput.value = '';
        body.innerHTML = '<div class="py-12 text-center text-xs font-semibold text-slate-400">Loading course details...</div>';

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        try {
            const res = await fetch(`/interaction-course/one-credit-courses/${courseId}/publish-review`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (!res.ok) {
                body.innerHTML = '<div class="p-6 text-center text-xs font-bold text-rose-600">Unable to load course details.</div>';
                return;
            }

            document.getElementById('occReviewCode').innerText = data.code || '';
            document.getElementById('occReviewTitle').innerText = `${data.name || 'Value Added Course'} (${data.credits || 1} Credit)`;
            const hubLink = document.getElementById('occReviewHubLink');
            if (hubLink && data.hub_url) hubLink.href = data.hub_url;

            const isHideReq = (data.visibility_request_action || (data.is_visible_to_students ? 'hide' : 'show')) === 'hide';
            activeReviewMeta = {
                code: data.code || '',
                name: data.name || 'Value Added Course',
                isHideReq: isHideReq,
                requesterName: data.requester?.name || 'Faculty',
            };
            const badge = document.getElementById('occReviewStatusBadge');
            if (badge) {
                if (data.visibility_request_status === 'pending') {
                    badge.innerText = isHideReq ? 'Hide Request — Pending Approval' : 'Show Request — Pending Approval';
                    badge.className = isHideReq
                        ? 'px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-amber-300 text-amber-950'
                        : 'px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-emerald-300 text-emerald-950';
                } else if (data.is_visible_to_students) {
                    badge.innerText = 'Visible to Students';
                    badge.className = 'px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-emerald-400 text-emerald-950';
                } else {
                    badge.innerText = 'Hidden from Students';
                    badge.className = 'px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-white/20 text-white';
                }
            }

            const approveBtn = document.getElementById('occReviewApproveBtn');
            const rejectBtn = document.getElementById('occReviewRejectBtn');
            if (approveBtn) {
                approveBtn.disabled = false;
                approveBtn.innerHTML = isHideReq
                    ? '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg><span>Accept &amp; Hide from Students</span>'
                    : '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg><span>Accept &amp; Show to Students</span>';
                approveBtn.className = isHideReq
                    ? 'inline-flex items-center gap-1.5 px-5 py-2 rounded-xl text-xs font-extrabold bg-amber-600 hover:bg-amber-700 text-white shadow-sm shadow-amber-600/20 transition-all cursor-pointer disabled:opacity-50'
                    : 'inline-flex items-center gap-1.5 px-5 py-2 rounded-xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm shadow-emerald-600/20 transition-all cursor-pointer disabled:opacity-50';
            }
            if (rejectBtn) rejectBtn.disabled = false;

            const reqActionLabel = isHideReq
                ? 'Requested to HIDE Course from Enrolled Students'
                : 'Requested to SHOW Course to Enrolled Students';

            const reqHtml = data.requester ? `
                <div class="bg-indigo-50/80 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/60 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">${esc(reqActionLabel)}</span>
                        <div class="text-sm font-extrabold text-slate-900 dark:text-white">
                            ${esc(data.requester.name)}
                            <span class="ml-1.5 px-2 py-0.5 rounded bg-white dark:bg-slate-800 font-mono text-[11px] font-bold text-indigo-700 border border-indigo-200">${esc(data.requester.username)}</span>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-300">
                            ${esc(data.requester.designation)} &bull; ${esc(data.requester.department)}
                        </div>
                    </div>
                    <div class="text-left sm:text-right text-xs text-slate-600 dark:text-slate-300 shrink-0">
                        <div class="font-bold text-slate-800 dark:text-white">${esc(data.requested_at || 'Recently')}</div>
                        ${data.requested_at_human ? `<div class="text-[11px] text-slate-500">${esc(data.requested_at_human)}</div>` : ''}
                    </div>
                </div>
            ` : '';

            const c = data.counts || {};
            const summaryHtml = `
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-slate-200 dark:border-[#273244] p-3.5 text-center">
                        <div class="text-xl font-black text-amber-600">${c.steps ?? 0}</div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mt-0.5">Learning Steps</div>
                    </div>
                    <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-slate-200 dark:border-[#273244] p-3.5 text-center">
                        <div class="text-xl font-black text-indigo-600">${c.materials ?? 0}</div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mt-0.5">Study Materials</div>
                    </div>
                    <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-slate-200 dark:border-[#273244] p-3.5 text-center">
                        <div class="text-xl font-black text-purple-600">${c.assignments ?? 0}</div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mt-0.5">Assessments</div>
                    </div>
                    <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-slate-200 dark:border-[#273244] p-3.5 text-center">
                        <div class="text-xl font-black text-slate-800 dark:text-white">${c.faculty ?? 0}</div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mt-0.5">Faculty Assigned</div>
                    </div>
                    <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-slate-200 dark:border-[#273244] p-3.5 text-center col-span-2 sm:col-span-1">
                        <div class="text-xl font-black text-emerald-600">${c.students ?? 0}</div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mt-0.5">Students Enrolled</div>
                    </div>
                </div>
            `;

            const steps = Array.isArray(data.steps) ? data.steps : [];
            const stepsHtml = steps.length ? steps.map(st => {
                const mats = Array.isArray(st.materials) ? st.materials : [];
                const assigns = Array.isArray(st.assignments) ? st.assignments : [];
                const divs = Array.isArray(st.divisions) ? st.divisions : [];

                const matsHtml = mats.length
                    ? mats.map(m => `
                        <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-[#1C2128] border border-slate-200/80 dark:border-[#273244] text-xs">
                            <span class="font-semibold text-slate-800 dark:text-slate-200 truncate">📄 ${esc(m.title)}</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 uppercase shrink-0">${esc(m.platform)}</span>
                        </div>`).join('')
                    : (divs.length
                        ? divs.map(d => `<span class="inline-flex items-center px-2 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700">📂 ${esc(d)}</span>`).join(' ')
                        : '<p class="text-[11px] text-slate-400 italic">No study materials assigned to this step yet.</p>');

                const assignsHtml = assigns.length
                    ? assigns.map(a => `
                        <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-purple-50/70 dark:bg-purple-950/30 border border-purple-200/80 dark:border-purple-800/50 text-xs">
                            <span class="font-bold text-slate-800 dark:text-slate-200 truncate">📝 ${esc(a.title)}</span>
                            <span class="text-[10px] font-bold text-purple-700 shrink-0">${a.questions_count} Q &bull; ${a.max_marks} Marks</span>
                        </div>`).join('')
                    : '<p class="text-[11px] text-slate-400 italic">No assessment assigned to this step.</p>';

                return `
                    <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-slate-200 dark:border-[#273244] overflow-hidden">
                        <div class="px-4 py-2.5 bg-slate-50 dark:bg-[#1C2128] border-b border-slate-100 dark:border-[#273244] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-extrabold bg-indigo-600 text-white shrink-0">Step ${st.step_number}</span>
                                <span class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white truncate">${esc(st.title)}</span>
                            </div>
                            <span class="text-[11px] font-semibold text-slate-500 shrink-0">${mats.length} Material(s) &bull; ${assigns.length} Assessment(s)</span>
                        </div>
                        <div class="p-3.5 grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="space-y-1.5">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Study Materials</div>
                                ${matsHtml}
                            </div>
                            <div class="space-y-1.5">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-purple-500">Step Assessment(s)</div>
                                ${assignsHtml}
                            </div>
                        </div>
                    </div>`;
            }).join('') : '<div class="p-6 text-center text-xs text-slate-400">No steps configured.</div>';

            const facultyList = Array.isArray(data.faculty) && data.faculty.length
                ? data.faculty.map(f => `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white dark:bg-[#1C2128] border border-slate-200 dark:border-[#273244] text-xs font-semibold text-slate-700 dark:text-slate-200"><span class="font-mono text-[10px] font-bold text-purple-700">${esc(f.username)}</span>${esc(f.name)}</span>`).join(' ')
                : '<span class="text-xs text-slate-400 italic">No faculty assigned.</span>';

            body.innerHTML = `
                ${reqHtml}
                ${summaryHtml}
                <div class="bg-white dark:bg-[#151B23] rounded-2xl border border-slate-200 dark:border-[#273244] p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2 flex-wrap text-xs">
                        <span class="font-extrabold uppercase tracking-wider text-slate-400">Assigned Faculty (${c.faculty ?? 0})</span>
                        <span class="text-slate-500">Status: <strong class="uppercase text-slate-700 dark:text-slate-200">${esc(data.status)}</strong></span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">${facultyList}</div>
                </div>
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Step-by-Step Course Content (${steps.length} Steps)</h4>
                    </div>
                    ${stepsHtml}
                </div>
            `;
        } catch (err) {
            body.innerHTML = '<div class="p-6 text-center text-xs font-bold text-rose-600">Failed to load course details.</div>';
        }
    };

    window.closeOccPublishReviewModal = function() {
        const modal = document.getElementById('occPublishReviewModal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
        activeReviewCourseId = null;
    };

    window.openOccDecisionConfirmPopup = function(decision) {
        if (!activeReviewCourseId) return;
        pendingDecisionType = decision;

        const popup = document.getElementById('occDecisionConfirmPopup');
        const iconBox = document.getElementById('occConfirmIconBox');
        const badge = document.getElementById('occConfirmBadge');
        const title = document.getElementById('occConfirmTitle');
        const body = document.getElementById('occConfirmBody');
        const notePreview = document.getElementById('occConfirmNotePreview');
        const submitBtn = document.getElementById('occConfirmSubmitBtn');
        const note = document.getElementById('occReviewNoteInput')?.value.trim() || '';
        const { code, name, isHideReq, requesterName } = activeReviewMeta;
        const courseLabel = `${esc(code)} &mdash; ${esc(name)}`;

        if (decision === 'approve') {
            if (isHideReq) {
                iconBox.className = 'w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center mx-auto mb-4';
                iconBox.innerHTML = '<svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>';
                badge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800 border border-amber-200';
                badge.innerText = 'Accept Hide Request';
                title.innerText = 'Accept & Hide Course from Students?';
                body.innerHTML = `Are you sure you want to accept <strong>${esc(requesterName)}</strong>'s request and hide <strong>${courseLabel}</strong> from enrolled students?`;
                submitBtn.className = 'px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-amber-600/20 cursor-pointer disabled:opacity-60';
                submitBtn.innerText = 'Yes, Accept & Hide';
            } else {
                iconBox.className = 'w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center mx-auto mb-4';
                iconBox.innerHTML = '<svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>';
                badge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200';
                badge.innerText = 'Accept Show Request';
                title.innerText = 'Accept & Show Course to Students?';
                body.innerHTML = `Are you sure you want to accept <strong>${esc(requesterName)}</strong>'s request and make <strong>${courseLabel}</strong> visible to enrolled students?`;
                submitBtn.className = 'px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-emerald-600/20 cursor-pointer disabled:opacity-60';
                submitBtn.innerText = 'Yes, Accept & Show';
            }
        } else {
            iconBox.className = 'w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center mx-auto mb-4';
            iconBox.innerHTML = '<svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>';
            badge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-rose-100 text-rose-800 border border-rose-200';
            badge.innerText = isHideReq ? 'Decline Hide Request' : 'Decline Show Request';
            title.innerText = isHideReq ? 'Decline Hide Request?' : 'Decline Show Request?';
            body.innerHTML = isHideReq
                ? `Are you sure you want to decline hiding <strong>${courseLabel}</strong>? It will remain visible to students and <strong>${esc(requesterName)}</strong> will be notified.`
                : `Are you sure you want to decline showing <strong>${courseLabel}</strong>? It will remain hidden from students and <strong>${esc(requesterName)}</strong> will be notified.`;
            submitBtn.className = 'px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold shadow-md shadow-rose-600/20 cursor-pointer disabled:opacity-60';
            submitBtn.innerText = 'Yes, Decline Request';
        }

        if (note) {
            notePreview.innerHTML = `<strong>Note to Faculty:</strong> ${esc(note)}`;
            notePreview.classList.remove('hidden');
        } else {
            notePreview.classList.add('hidden');
        }

        submitBtn.disabled = false;
        popup.classList.remove('hidden');
    };

    window.closeOccDecisionConfirmPopup = function() {
        const popup = document.getElementById('occDecisionConfirmPopup');
        if (popup) popup.classList.add('hidden');
        pendingDecisionType = null;
    };

    window.confirmAndSubmitOccPublishDecision = function() {
        if (!pendingDecisionType) return;
        const decision = pendingDecisionType;
        window.submitOccPublishDecision(decision);
    };

    window.closeOccDecisionResultPopup = function() {
        const popup = document.getElementById('occDecisionResultPopup');
        if (popup) popup.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    window.submitOccPublishDecision = async function(decision) {
        if (!activeReviewCourseId) return;
        const targetCourseId = activeReviewCourseId;
        const approveBtn = document.getElementById('occReviewApproveBtn');
        const rejectBtn = document.getElementById('occReviewRejectBtn');
        const confirmBtn = document.getElementById('occConfirmSubmitBtn');
        const alertBox = document.getElementById('occReviewAlert');
        const note = document.getElementById('occReviewNoteInput')?.value.trim() || '';

        const endpoint = decision === 'approve'
            ? `/interaction-course/one-credit-courses/${targetCourseId}/visibility-approve`
            : `/interaction-course/one-credit-courses/${targetCourseId}/visibility-reject`;

        const origApproveHtml = approveBtn ? approveBtn.innerHTML : '';
        const origRejectHtml = rejectBtn ? rejectBtn.innerHTML : '';
        const origConfirmText = confirmBtn ? confirmBtn.innerText : '';
        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.innerText = decision === 'approve' ? 'Processing...' : 'Declining...';
        }
        if (approveBtn) approveBtn.disabled = true;
        if (rejectBtn) rejectBtn.disabled = true;

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrf(),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ note })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                const pendingRow = document.querySelector(`.occ-pending-request-item[data-course-id="${targetCourseId}"]`);
                if (pendingRow) pendingRow.remove();

                const remainingCount = document.querySelectorAll('.occ-pending-request-item').length;
                const bannerCountEl = document.getElementById('occPendingBannerCount');
                if (bannerCountEl) bannerCountEl.innerText = `${remainingCount} Pending`;
                const bannerEl = document.getElementById('occPendingRequestsBanner');
                if (bannerEl && remainingCount === 0) bannerEl.remove();

                document.querySelectorAll('.sa-occ-pending-badge').forEach(el => {
                    if (remainingCount <= 0) el.remove();
                    else el.innerText = String(remainingCount);
                });

                const cardReviewWrap = document.getElementById(`occ-card-review-wrap-${targetCourseId}`);
                if (cardReviewWrap) cardReviewWrap.remove();

                const cardVisStatus = document.getElementById(`occ-card-vis-status-${targetCourseId}`);
                if (cardVisStatus) {
                    const isVisible = Boolean(data.is_visible_to_students);
                    const isRejected = data.visibility_request_status === 'rejected';
                    if (isVisible && isRejected) {
                        cardVisStatus.className = 'font-semibold text-emerald-600 dark:text-emerald-400';
                        cardVisStatus.innerHTML = 'Visible &bull; Hide Declined';
                    } else if (isVisible) {
                        cardVisStatus.className = 'font-semibold text-emerald-600 dark:text-emerald-400';
                        cardVisStatus.innerText = 'Visible to Students';
                    } else if (isRejected) {
                        cardVisStatus.className = 'font-semibold text-rose-600 dark:text-rose-400';
                        cardVisStatus.innerText = 'Hidden (Show Declined)';
                    } else {
                        cardVisStatus.className = 'font-semibold text-amber-600 dark:text-amber-400';
                        cardVisStatus.innerText = 'Hidden from Students';
                    }
                }

                window.closeOccDecisionConfirmPopup();
                window.closeOccPublishReviewModal();
                showOccDecisionResultPopup(decision, data);
            } else {
                window.closeOccDecisionConfirmPopup();
                if (alertBox) {
                    alertBox.innerText = data.message || 'Action failed.';
                    alertBox.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200';
                    alertBox.classList.remove('hidden');
                }
                if (confirmBtn) { confirmBtn.disabled = false; confirmBtn.innerText = origConfirmText; }
                if (approveBtn) { approveBtn.disabled = false; approveBtn.innerHTML = origApproveHtml; }
                if (rejectBtn) { rejectBtn.disabled = false; rejectBtn.innerHTML = origRejectHtml; }
            }
        } catch (err) {
            window.closeOccDecisionConfirmPopup();
            if (alertBox) {
                alertBox.innerText = 'Network error while updating visibility.';
                alertBox.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200';
                alertBox.classList.remove('hidden');
            }
            if (confirmBtn) { confirmBtn.disabled = false; confirmBtn.innerText = origConfirmText; }
            if (approveBtn) { approveBtn.disabled = false; approveBtn.innerHTML = origApproveHtml; }
            if (rejectBtn) { rejectBtn.disabled = false; rejectBtn.innerHTML = origRejectHtml; }
        }
    };

    function showOccDecisionResultPopup(decision, data) {
        const popup = document.getElementById('occDecisionResultPopup');
        const iconBox = document.getElementById('occResultIconBox');
        const badge = document.getElementById('occResultBadge');
        const title = document.getElementById('occResultTitle');
        const body = document.getElementById('occResultBody');
        const isApproved = decision === 'approve';
        const isHideReq = (data.visibility_request_action || 'show') === 'hide';

        if (isApproved) {
            iconBox.className = isHideReq
                ? 'w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center mx-auto mb-4'
                : 'w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center mx-auto mb-4';
            iconBox.innerHTML = '<svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>';
            badge.className = isHideReq
                ? 'inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800 border border-amber-200'
                : 'inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200';
            badge.innerText = isHideReq ? 'Hide Request Approved' : 'Show Request Approved';
            title.innerText = isHideReq ? 'Course Hidden from Students' : 'Course Published to Students';
        } else {
            iconBox.className = 'w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center mx-auto mb-4';
            iconBox.innerHTML = '<svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>';
            badge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-rose-100 text-rose-800 border border-rose-200';
            badge.innerText = isHideReq ? 'Hide Request Declined' : 'Show Request Declined';
            title.innerText = 'Request Declined';
        }

        body.innerText = data.message || 'Updated successfully.';
        popup.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const resPopup = document.getElementById('occDecisionResultPopup');
            if (resPopup && !resPopup.classList.contains('hidden')) {
                window.closeOccDecisionResultPopup();
                return;
            }
            const confPopup = document.getElementById('occDecisionConfirmPopup');
            if (confPopup && !confPopup.classList.contains('hidden')) {
                window.closeOccDecisionConfirmPopup();
            }
        }
    });
})();
</script>
