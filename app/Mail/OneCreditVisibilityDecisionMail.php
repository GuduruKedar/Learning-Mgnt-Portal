<?php

namespace App\Mail;

use App\Models\OneCreditCourse;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OneCreditVisibilityDecisionMail extends Mailable
{
    use Queueable, SerializesModels;

    public OneCreditCourse $course;
    public User $requester;
    public string $decision;
    public string $requestAction;
    public ?string $reviewNote;
    public string $reviewerName;
    public string $courseHubUrl;

    /**
     * Create a new message instance for notifying requesting faculty of Super Admin decision.
     */
    public function __construct(OneCreditCourse $course, User $requester, string $decision, ?string $reviewNote, string $reviewerName, string $requestAction = 'show')
    {
        $this->course = $course;
        $this->requester = $requester;
        $this->decision = $decision;
        $this->requestAction = $requestAction === 'hide' ? 'hide' : 'show';
        $this->reviewNote = $reviewNote;
        $this->reviewerName = $reviewerName;
        $this->courseHubUrl = route('staff.one_credit_courses.materials', ['course' => $course->id, 'tab' => 'overview']);
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $statusWord = $this->decision === 'approved' ? 'Approved' : 'Declined';
        $actionWord = $this->requestAction === 'hide' ? 'Hide' : 'Show';
        $facultyName = trim(($this->requester->profile?->first_name ?? '') . ' ' . ($this->requester->profile?->last_name ?? '')) ?: $this->requester->username;

        return $this->subject("[LMS] Value Added Course {$actionWord} Request {$statusWord}: {$this->course->code} - {$this->course->name}")
                    ->view('emails.one_credit_visibility_decision')
                    ->with([
                        'facultyName' => $facultyName,
                    ]);
    }
}
