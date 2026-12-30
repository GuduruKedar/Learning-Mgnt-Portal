@php
    $stepWrapperId = ($prefix ?? 'assign') . '-occ-step-wrapper';
    $stepSelectId = ($prefix ?? 'assign') . '-occ-step-select';
    $stepBadgeId = ($prefix ?? 'assign') . '-occ-step-badge';
    $stepEmptyHintId = ($prefix ?? 'assign') . '-occ-step-empty-hint';
    $initialCourseVal = (string) ($selectedCourseValue ?? '');
    $initialSteps = $occStepsByCourse[$initialCourseVal] ?? null;
    $isInitialOcc = $initialSteps !== null;
    $selectedStepVal = (string) ($selectedStepId ?? '');

    $formatOccStepLabel = static function (int $stepNumber, string $title): string {
        $trimmed = trim($title);
        if (preg_match('/^step\s*' . $stepNumber . '(?:\b|:|\s|-|—)/i', $trimmed)) {
            return $trimmed;
        }
        return 'Step ' . $stepNumber . ': ' . $trimmed;
    };
@endphp

<div id="{{ $stepWrapperId }}"
    data-occ-step-wrapper
    data-initial-step="{{ $selectedStepVal }}"
    class="md:col-span-2 space-y-1.5 {{ $isInitialOcc ? '' : 'hidden' }}">
    <div class="flex items-center justify-between gap-2 flex-wrap">
        <label for="{{ $stepSelectId }}" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
            Assign to Learning Step <span class="text-slate-400 font-normal lowercase">(optional)</span>
        </label>
        <span id="{{ $stepBadgeId }}" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ ($isInitialOcc && count($initialSteps) > 0) ? 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800/50' : 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/50' }}">
            @if($isInitialOcc)
                {{ count($initialSteps) }} {{ \Illuminate\Support\Str::plural('Step', count($initialSteps)) }} Available
            @endif
        </span>
    </div>
    <select name="one_credit_step_id" id="{{ $stepSelectId }}" class="no-tomselect w-full text-sm border border-slate-200 dark:border-[#273244] rounded-xl px-4 py-2.5 bg-white dark:bg-[#151B23] text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 dark:focus:border-indigo-500 transition-all cursor-pointer font-medium">
        <option value="">-- Not assigned to a specific Step --</option>
        @if($isInitialOcc)
            @foreach($initialSteps as $st)
                <option value="{{ $st['id'] }}" {{ $selectedStepVal === (string) $st['id'] ? 'selected' : '' }}>
                    {{ $formatOccStepLabel((int) $st['step_number'], (string) $st['title']) }}
                </option>
            @endforeach
        @endif
    </select>
    <p id="{{ $stepEmptyHintId }}" class="text-[11px] text-amber-700 dark:text-amber-300 font-medium {{ ($isInitialOcc && count($initialSteps) === 0) ? '' : 'hidden' }}">
        0 steps configured in this Value Added Course yet. You can create steps anytime under Course Structure.
    </p>
</div>

@once
<script>
    window.LMS_OCC_STEPS_BY_COURSE = @json($occStepsByCourse ?? []);

    window.formatOccStepOptionLabel = function(stepNumber, title) {
        const trimmed = String(title || '').trim();
        const pattern = new RegExp('^step\\s*' + stepNumber + '(?:\\b|:|\\s|-|—)', 'i');
        return pattern.test(trimmed) ? trimmed : `Step ${stepNumber}: ${trimmed}`;
    };

    window.syncOccStepSelector = function(courseSelectEl, preserveInitial = false) {
        if (!courseSelectEl) return;
        const form = courseSelectEl.closest('form');
        if (!form) return;
        const wrapper = form.querySelector('[data-occ-step-wrapper]');
        if (!wrapper) return;

        const stepSelect = wrapper.querySelector('select[name="one_credit_step_id"]');
        const badge = wrapper.querySelector('[id$="-occ-step-badge"]');
        const emptyHint = wrapper.querySelector('[id$="-occ-step-empty-hint"]');
        const courseVal = String(courseSelectEl.value || '');
        const stepsMap = window.LMS_OCC_STEPS_BY_COURSE || {};

        if (stepSelect && stepSelect.tomselect) {
            try { stepSelect.tomselect.destroy(); } catch (e) {}
        }

        if (!Object.prototype.hasOwnProperty.call(stepsMap, courseVal)) {
            wrapper.classList.add('hidden');
            if (stepSelect) {
                stepSelect.value = '';
            }
            return;
        }

        const steps = Array.isArray(stepsMap[courseVal]) ? stepsMap[courseVal] : [];
        wrapper.classList.remove('hidden');

        if (badge) {
            const label = steps.length === 1 ? 'Step' : 'Steps';
            badge.textContent = `${steps.length} ${label} Available`;
            badge.className = steps.length > 0
                ? 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800/50'
                : 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/50';
        }

        if (emptyHint) {
            emptyHint.classList.toggle('hidden', steps.length > 0);
        }

        if (stepSelect) {
            const desiredVal = preserveInitial
                ? (wrapper.getAttribute('data-initial-step') || stepSelect.value || '')
                : (stepSelect.value || '');

            stepSelect.innerHTML = '';
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = '-- Not assigned to a specific Step --';
            stepSelect.appendChild(defaultOpt);

            steps.forEach(function(st) {
                const opt = document.createElement('option');
                opt.value = String(st.id);
                opt.textContent = window.formatOccStepOptionLabel(st.step_number, st.title);
                if (String(st.id) === String(desiredVal)) {
                    opt.selected = true;
                }
                stepSelect.appendChild(opt);
            });

            stepSelect.value = desiredVal ? String(desiredVal) : '';

            if (preserveInitial) {
                wrapper.setAttribute('data-initial-step', '');
            }
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('form select[name="course_id"]').forEach(function(sel) {
            window.syncOccStepSelector(sel, true);
            sel.addEventListener('change', function() {
                window.syncOccStepSelector(sel, false);
            });
        });
    });
</script>
@endonce
