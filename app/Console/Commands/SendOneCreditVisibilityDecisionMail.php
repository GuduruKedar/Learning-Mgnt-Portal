<?php

namespace App\Console\Commands;

use App\Mail\OneCreditVisibilityDecisionMail;
use App\Models\OneCreditCourse;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendOneCreditVisibilityDecisionMail extends Command
{
    protected $signature = 'occ:send-visibility-decision-mail {courseId} {reviewerId}';

    protected $description = 'Send Super Admin visibility decision email asynchronously to the requesting faculty member.';

    public function handle(): int
    {
        $courseId = (int) $this->argument('courseId');
        $reviewerId = (int) $this->argument('reviewerId');

        $course = OneCreditCourse::with(['visibilityRequester.profile'])->find($courseId);
        $requester = $course?->visibilityRequester;

        if (!$course || !$requester) {
            return self::SUCCESS;
        }

        $requesterEmail = $requester->email ?: ($requester->profile?->email ?? null);
        if (empty($requesterEmail) || !filter_var($requesterEmail, FILTER_VALIDATE_EMAIL)) {
            return self::SUCCESS;
        }

        $reviewer = User::with('profile')->find($reviewerId);
        $reviewerName = $reviewer
            ? (trim(($reviewer->profile?->first_name ?? '') . ' ' . ($reviewer->profile?->last_name ?? '')) ?: 'Super Admin')
            : 'Super Admin';

        $decision = $course->visibility_request_status === 'approved' ? 'approved' : 'rejected';
        $reqAction = $course->visibility_request_action ?: ($course->is_visible_to_students ? 'show' : 'hide');

        try {
            Mail::to($requesterEmail)->send(new OneCreditVisibilityDecisionMail(
                $course,
                $requester,
                $decision,
                $course->visibility_review_note,
                $reviewerName,
                $reqAction
            ));
        } catch (\Throwable $e) {
            Log::warning("[OneCreditVisibilityDecisionMail] Async send failed for '{$requesterEmail}': " . $e->getMessage());
        }

        return self::SUCCESS;
    }
}
