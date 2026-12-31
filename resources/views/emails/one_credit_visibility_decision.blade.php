<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Value Added Course Visibility Update</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 24px;">
    @php
        $isApproved = ($decision ?? '') === 'approved';
        $isHide = ($requestAction ?? 'show') === 'hide';
    @endphp
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
        <div style="padding: 20px 24px; background: {{ $isApproved ? '#059669' : '#e11d48' }}; color: #ffffff;">
            <div style="font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.06em; opacity: 0.9;">
                Value Added Course {{ $isHide ? 'Hide' : 'Show' }} Request Update
            </div>
            <h2 style="margin: 6px 0 0; font-size: 20px;">
                @if($isApproved)
                    {{ $isHide ? 'Hide Request Approved — Course Hidden from Students' : 'Show Request Approved — Course Visible to Students' }}
                @else
                    {{ $isHide ? 'Hide Request Declined by Super Admin' : 'Show Request Declined by Super Admin' }}
                @endif
            </h2>
        </div>

        <div style="padding: 24px; font-size: 14px; line-height: 1.6;">
            <p style="margin-top: 0;">Dear <strong>{{ $facultyName }}</strong>,</p>

            @if($isApproved && $isHide)
                <p>
                    <strong>{{ $reviewerName }}</strong> has <strong>accepted</strong> your request to hide the Value Added Course
                    <strong>{{ $course->code }} &mdash; {{ $course->name }}</strong> from enrolled students.
                    This course is now hidden from students.
                </p>
            @elseif($isApproved)
                <p>
                    <strong>{{ $reviewerName }}</strong> has <strong>accepted</strong> your request to show the Value Added Course
                    <strong>{{ $course->code }} &mdash; {{ $course->name }}</strong> to enrolled students.
                    The course and its configured learning steps are now visible to enrolled students.
                </p>
            @elseif($isHide)
                <p>
                    <strong>{{ $reviewerName }}</strong> has <strong>declined</strong> your request to hide the Value Added Course
                    <strong>{{ $course->code }} &mdash; {{ $course->name }}</strong> from students.
                    This course remains visible to enrolled students.
                </p>
            @else
                <p>
                    <strong>{{ $reviewerName }}</strong> has <strong>declined</strong> your request to show the Value Added Course
                    <strong>{{ $course->code }} &mdash; {{ $course->name }}</strong> to students at this time.
                    The course remains hidden from students until you update the content and submit a new request.
                </p>
            @endif

            @if(!empty($reviewNote))
                <div style="margin: 16px 0; padding: 12px 14px; background: #f8fafc; border-left: 4px solid {{ $isApproved ? '#10b981' : '#f43f5e' }}; border-radius: 6px;">
                    <div style="font-size: 11px; font-weight: bold; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">
                        Super Admin Note
                    </div>
                    <div style="color: #0f172a;">{{ $reviewNote }}</div>
                </div>
            @endif

            <div style="margin-top: 20px;">
                <a href="{{ $courseHubUrl }}" style="display: inline-block; padding: 10px 18px; background: #4f46e5; color: #ffffff; text-decoration: none; font-weight: bold; border-radius: 8px; font-size: 13px;">
                    Open Value Added Course Hub
                </a>
            </div>
        </div>
    </div>
</body>
</html>
