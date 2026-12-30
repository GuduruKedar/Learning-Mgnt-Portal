<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseMaterial;
use App\Models\OneCreditCourse;
use App\Models\OneCreditMaterialCompletion;
use App\Models\User;
use Illuminate\Support\Collection;

class OneCreditCourseProgressService
{
    /**
     * Evaluate the step-wise learning structure and unlock progress for a student
     * inside a single One Credit Course.
     *
     * Materials resolve to a Step by:
     * 1) Explicit individual assignment (`course_materials.one_credit_step_id`), OR
     * 2) Division-level assignment (`one_credit_course_step_divisions`),
     * ensuring faculty can put e.g. 1 PPT + 1 PDF + 1 Assignment into Step 1 and
     * another PPT + Assignment into Step 2 even if both share the PPTs division.
     */
    public static function evaluate(OneCreditCourse $course, User $student): array
    {
        $allMaterials = CacheService::getOneCreditCourseMaterials($course->id);

        $accessibleAssignments = Assignment::where('one_credit_course_id', $course->id)
            ->whereIn('status', ['published', 'closed'])
            ->where(function ($q) use ($student) {
                $q->where('type', 'public')
                  ->orWhereNull('type')
                  ->orWhere(function ($sub) use ($student) {
                      $sub->where('type', 'private')
                          ->whereHas('assignedStudents', fn($sq) => $sq->where('users.id', $student->id));
                  });
            })
            ->with(['questions', 'staff'])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $submissionsByAssignment = $accessibleAssignments->isEmpty()
            ? collect()
            : AssignmentSubmission::where('student_id', $student->id)
                ->whereIn('assignment_id', $accessibleAssignments->pluck('id'))
                ->get()
                ->keyBy('assignment_id');

        $materialIds = $allMaterials->pluck('id')->map(fn($id) => (int) $id)->all();
        $completedMaterialIds = empty($materialIds)
            ? []
            : OneCreditMaterialCompletion::where('student_id', $student->id)
                ->whereIn('course_material_id', $materialIds)
                ->pluck('course_material_id')
                ->map(fn($id) => (int) $id)
                ->all();
        $completedMaterialLookup = array_flip($completedMaterialIds);

        $steps = $course->steps()->with(['divisions'])->get();

        // Fallback when no steps have been defined by faculty yet
        if ($steps->isEmpty()) {
            $totalMatCount = count($materialIds);
            $finishedMatCount = count($completedMaterialIds);
            $allMaterialsFinished = ($totalMatCount === 0) || ($finishedMatCount >= $totalMatCount);

            $assignmentLockMap = [];
            $firstBlocking = null;
            $total = $accessibleAssignments->count();

            foreach ($accessibleAssignments->values() as $idx => $assignment) {
                $submission = $submissionsByAssignment->get($assignment->id);
                if (self::isAssignmentMastered($assignment, $submission)) {
                    $assignmentLockMap[$assignment->id] = [
                        'is_locked' => false,
                        'blocking_reason' => null,
                        'blocking_assignment' => null,
                        'blocking_step' => null,
                        'sequence_number' => $idx + 1,
                        'total_in_sequence' => $total,
                        'step_title' => null,
                    ];
                    continue;
                }

                $lockedByMaterials = !$allMaterialsFinished;
                $lockedBySequence = $firstBlocking !== null;
                $assignmentLockMap[$assignment->id] = [
                    'is_locked' => $lockedByMaterials || $lockedBySequence,
                    'blocking_reason' => $lockedByMaterials ? 'materials_pending' : ($lockedBySequence ? 'sequence_locked' : null),
                    'blocking_assignment' => $lockedBySequence ? $firstBlocking : null,
                    'blocking_step' => null,
                    'sequence_number' => $idx + 1,
                    'total_in_sequence' => $total,
                    'step_title' => null,
                ];

                if ($firstBlocking === null) {
                    $firstBlocking = $assignment;
                }
            }

            return [
                'has_structure' => false,
                'steps' => collect(),
                'locked_divisions' => [],
                'locked_material_ids' => [],
                'completed_material_ids' => $completedMaterialIds,
                'assignment_lock_map' => $assignmentLockMap,
                'submissions_by_assignment' => $submissionsByAssignment,
                'unassigned_materials' => $allMaterials,
                'unassigned_assignments' => $accessibleAssignments,
            ];
        }

        $stepIds = $steps->pluck('id')->map(fn($id) => (int) $id)->all();
        $divisionToStepId = [];
        foreach ($steps as $step) {
            foreach ($step->divisions as $sDiv) {
                $divisionToStepId[mb_strtolower(trim($sDiv->division_name))] = (int) $step->id;
            }
        }

        $materialsByStepId = [];
        $unassignedMaterials = collect();
        foreach ($allMaterials as $material) {
            $explicitStepId = !empty($material->one_credit_step_id) ? (int) $material->one_credit_step_id : null;
            if ($explicitStepId && in_array($explicitStepId, $stepIds, true)) {
                $materialsByStepId[$explicitStepId] ??= collect();
                $materialsByStepId[$explicitStepId]->push($material);
                continue;
            }

            $div = CourseMaterial::resolveDivisionName($material->effective_division) ?? 'Additional material';
            $divKey = mb_strtolower($div);
            if (isset($divisionToStepId[$divKey])) {
                $targetStepId = $divisionToStepId[$divKey];
                $materialsByStepId[$targetStepId] ??= collect();
                $materialsByStepId[$targetStepId]->push($material);
                continue;
            }

            $unassignedMaterials->push($material);
        }

        $stepEntries = collect();
        $lockedDivisions = [];
        $lockedMaterialIds = [];
        $assignmentLockMap = [];
        $blockingStep = null;
        $blockingAssignment = null;

        foreach ($steps->values() as $idx => $step) {
            $stepDivNames = $step->divisions->pluck('division_name')->values();
            $stepMaterials = $materialsByStepId[(int) $step->id] ?? collect();
            $stepAssignments = $accessibleAssignments
                ->where('one_credit_step_id', $step->id)
                ->values();

            $stepTotalMatCount = $stepMaterials->count();
            $stepFinishedMatCount = $stepMaterials->filter(fn($m) => isset($completedMaterialLookup[(int) $m->id]))->count();
            $allStepMaterialsFinished = ($stepTotalMatCount === 0) || ($stepFinishedMatCount >= $stepTotalMatCount);
            $unfinishedMaterialsCount = max(0, $stepTotalMatCount - $stepFinishedMatCount);

            $allStepAssignmentsDone = $stepAssignments->isEmpty()
                ? true
                : $stepAssignments->every(fn($a) => self::isAssignmentMastered($a, $submissionsByAssignment->get($a->id)));

            $isLocked = ($blockingStep !== null);
            $isCompleted = !$isLocked && $stepAssignments->isNotEmpty() && $allStepAssignmentsDone;

            $firstPendingInStep = null;
            foreach ($stepAssignments as $a) {
                $sub = $submissionsByAssignment->get($a->id);
                $isMastered = self::isAssignmentMastered($a, $sub);
                if (!$isMastered && $firstPendingInStep === null) {
                    $firstPendingInStep = $a;
                }

                $lockedByStep = $isLocked && !$sub;
                $lockedByMaterials = !$isLocked && !$allStepMaterialsFinished && !$isMastered;

                $assignmentLockMap[$a->id] = [
                    'is_locked' => $lockedByStep || $lockedByMaterials,
                    'blocking_reason' => $lockedByStep ? 'step_locked' : ($lockedByMaterials ? 'materials_pending' : null),
                    'blocking_assignment' => $lockedByStep ? $blockingAssignment : null,
                    'blocking_step' => $lockedByStep ? $blockingStep : null,
                    'unfinished_materials_count' => $lockedByMaterials ? $unfinishedMaterialsCount : 0,
                    'sequence_number' => $idx + 1,
                    'total_in_sequence' => $steps->count(),
                    'step_title' => $step->title,
                ];
            }

            if ($isLocked) {
                $lockPayload = [
                    'step' => $step,
                    'blocking_step' => $blockingStep,
                    'blocking_assignment' => $blockingAssignment,
                ];
                foreach ($stepDivNames as $divName) {
                    $lockedDivisions[mb_strtolower(trim($divName))] = $lockPayload;
                }
                foreach ($stepMaterials as $mat) {
                    $lockedMaterialIds[$mat->id] = $lockPayload;
                }
            }

            $stepEntries->push([
                'step' => $step,
                'step_number' => $idx + 1,
                'divisions' => $stepDivNames,
                'materials' => $stepMaterials,
                'assignments' => $stepAssignments,
                'is_locked' => $isLocked,
                'is_completed' => $isCompleted,
                'all_materials_finished' => $allStepMaterialsFinished,
                'unfinished_materials_count' => $unfinishedMaterialsCount,
                'blocking_step' => $blockingStep,
                'blocking_assignment' => $blockingAssignment,
            ]);

            if ($blockingStep === null && !$allStepAssignmentsDone) {
                $blockingStep = $step;
                $blockingAssignment = $firstPendingInStep;
            }
        }

        $unassignedAssignments = $accessibleAssignments->filter(function ($a) use ($stepIds) {
            return empty($a->one_credit_step_id) || !in_array((int) $a->one_credit_step_id, $stepIds, true);
        })->values();

        foreach ($unassignedAssignments as $ua) {
            $assignmentLockMap[$ua->id] = [
                'is_locked' => false,
                'blocking_assignment' => null,
                'blocking_step' => null,
                'sequence_number' => null,
                'total_in_sequence' => null,
                'step_title' => null,
            ];
        }

        return [
            'has_structure' => true,
            'steps' => $stepEntries,
            'locked_divisions' => $lockedDivisions,
            'locked_material_ids' => $lockedMaterialIds,
            'completed_material_ids' => $completedMaterialIds,
            'assignment_lock_map' => $assignmentLockMap,
            'submissions_by_assignment' => $submissionsByAssignment,
            'unassigned_materials' => $unassignedMaterials,
            'unassigned_assignments' => $unassignedAssignments,
        ];
    }

    /**
     * Check if a single CourseMaterial is locked inside a structured One Credit Course
     * for the given student. Returns null when accessible, or blocking info array when locked.
     */
    public static function getMaterialLockInfo(CourseMaterial $material, User $student): ?array
    {
        if (empty($material->one_credit_course_id)) {
            return null;
        }

        $course = $material->oneCreditCourse;
        if (!$course) {
            return null;
        }

        $progress = self::evaluate($course, $student);
        if (!$progress['has_structure']) {
            return null;
        }

        return $progress['locked_material_ids'][$material->id] ?? null;
    }

    /**
     * Filter a collection of materials (e.g. dashboard recent materials) to remove any
     * One Credit Course material currently belonging to a locked step for the student.
     */
    public static function filterUnlockedMaterials(Collection $materials, User $student): Collection
    {
        $occIds = $materials->pluck('one_credit_course_id')->filter()->unique()->values();
        if ($occIds->isEmpty()) {
            return $materials;
        }

        $occMap = OneCreditCourse::whereIn('id', $occIds)->get()->keyBy('id');
        $progressByOcc = [];

        return $materials->filter(function ($mat) use ($occMap, &$progressByOcc, $student) {
            if (empty($mat->one_credit_course_id)) {
                return true;
            }
            $occ = $occMap->get($mat->one_credit_course_id);
            if (!$occ) {
                return true;
            }
            if (!isset($progressByOcc[$occ->id])) {
                $progressByOcc[$occ->id] = self::evaluate($occ, $student);
            }
            $progress = $progressByOcc[$occ->id];
            if (!$progress['has_structure']) {
                return true;
            }
            return !isset($progress['locked_material_ids'][$mat->id]);
        })->values();
    }

    /**
     * Check whether a student has achieved a 100% score on the given assignment.
     */
    public static function isAssignmentMastered(Assignment $assignment, ?AssignmentSubmission $submission): bool
    {
        if (!$submission) {
            return false;
        }

        $maxMarks = (float) ($assignment->max_marks ?: $assignment->questions->sum('marks'));
        if ($maxMarks <= 0) {
            return true;
        }

        return (float) $submission->marks_awarded >= $maxMarks;
    }
}
