<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'one_credit_course_id',
        'one_credit_step_id',
        'staff_id',
        'type',
        'platform',
        'division',
        'title',
        'url_or_path',
    ];

    public const DIVISIONS = [
        'Course objective and outcomes',
        'Syllabus document',
        'PPTs',
        'Lecture notes',
        'Lab manual',
        'Assigment Questions',
        'Question Bank',
        'Gate Questions',
        'Previous Question Papers',
        'Videos',
        'Additional material',
    ];

    /**
     * Resolve trimmed division name to canonical predefined casing if it matches,
     * otherwise preserve custom division name as entered.
     */
    public static function resolveDivisionName(?string $division): ?string
    {
        $trimmed = trim((string) $division);
        if ($trimmed === '') {
            return null;
        }

        foreach (self::DIVISIONS as $predefined) {
            if (strcasecmp($trimmed, trim($predefined)) === 0) {
                return $predefined;
            }
        }

        return $trimmed;
    }

    /**
     * Predefined division display metadata shared across faculty and student views.
     */
    public static function predefinedDivisionCategories(): array
    {
        return [
            'Course objective and outcomes' => [
                'name' => 'Course Objectives & Outcomes (CO / PO)',
                'badge' => 'Course Objectives',
                'short_name' => 'Course Objectives & Outcomes',
                'description' => 'Course educational goals, course outcomes (COs), program outcomes (POs), and learning taxonomies',
                'color' => 'purple',
                'border_accent' => 'border-purple-200/90',
                'header_gradient' => 'from-purple-50/90 via-purple-50/40 to-white',
                'icon_bg' => 'bg-purple-100 text-purple-700 border border-purple-200',
                'badge_class' => 'bg-purple-100 text-purple-800 border-purple-200',
                'icon' => '🎯',
                'is_custom' => false,
            ],
            'Syllabus document' => [
                'name' => 'Syllabus Document',
                'badge' => 'Syllabus',
                'short_name' => 'Syllabus Document',
                'description' => 'Official curriculum breakdown, lecture schedule, evaluation schemes, and textbook references',
                'color' => 'blue',
                'border_accent' => 'border-blue-200/90',
                'header_gradient' => 'from-blue-50/90 via-blue-50/40 to-white',
                'icon_bg' => 'bg-blue-100 text-blue-700 border border-blue-200',
                'badge_class' => 'bg-blue-100 text-blue-800 border-blue-200',
                'icon' => '📜',
                'is_custom' => false,
            ],
            'PPTs' => [
                'name' => 'PowerPoint Presentations (PPTs)',
                'badge' => 'PPTs / Slides',
                'short_name' => 'PPTs',
                'description' => 'Lecture slide decks, interactive visual presentations, and module slides',
                'color' => 'amber',
                'border_accent' => 'border-amber-200/90',
                'header_gradient' => 'from-amber-50/90 via-amber-50/40 to-white',
                'icon_bg' => 'bg-amber-100 text-amber-700 border border-amber-200',
                'badge_class' => 'bg-amber-100 text-amber-800 border-amber-200',
                'icon' => '📊',
                'is_custom' => false,
            ],
            'Lecture notes' => [
                'name' => 'Lecture Notes & Study Material',
                'badge' => 'Lecture Notes',
                'short_name' => 'Lecture Notes',
                'description' => 'Comprehensive class reading notes, module summaries, and study handouts',
                'color' => 'emerald',
                'border_accent' => 'border-emerald-200/90',
                'header_gradient' => 'from-emerald-50/90 via-emerald-50/40 to-white',
                'icon_bg' => 'bg-emerald-100 text-emerald-700 border border-emerald-200',
                'badge_class' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'icon' => '📝',
                'is_custom' => false,
            ],
            'Lab manual' => [
                'name' => 'Lab Manual & Practical Guides',
                'badge' => 'Lab Manual',
                'short_name' => 'Lab Manual',
                'description' => 'Laboratory instructions, experiment procedures, code guides, and viva reference sheets',
                'color' => 'teal',
                'border_accent' => 'border-teal-200/90',
                'header_gradient' => 'from-teal-50/90 via-teal-50/40 to-white',
                'icon_bg' => 'bg-teal-100 text-teal-700 border border-teal-200',
                'badge_class' => 'bg-teal-100 text-teal-800 border-teal-200',
                'icon' => '🧪',
                'is_custom' => false,
            ],
            'Assigment Questions' => [
                'name' => 'Assignment Questions',
                'badge' => 'Assignment Questions',
                'short_name' => 'Assigment Questions',
                'description' => 'Homework tasks, practice assignments, problem sets, and case study briefs',
                'color' => 'indigo',
                'border_accent' => 'border-indigo-200/90',
                'header_gradient' => 'from-indigo-50/90 via-indigo-50/40 to-white',
                'icon_bg' => 'bg-indigo-100 text-indigo-700 border border-indigo-200',
                'badge_class' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                'icon' => '📋',
                'is_custom' => false,
            ],
            'Question Bank' => [
                'name' => 'Question Bank & Solved Problems',
                'badge' => 'Question Bank',
                'short_name' => 'Question Bank',
                'description' => 'Unit-wise question pools, model answers, 2-mark & 16-mark compilations',
                'color' => 'violet',
                'border_accent' => 'border-violet-200/90',
                'header_gradient' => 'from-violet-50/90 via-violet-50/40 to-white',
                'icon_bg' => 'bg-violet-100 text-violet-700 border border-violet-200',
                'badge_class' => 'bg-violet-100 text-violet-800 border-violet-200',
                'icon' => '🗂️',
                'is_custom' => false,
            ],
            'Gate Questions' => [
                'name' => 'GATE Questions & Competitive Prep',
                'badge' => 'GATE Questions',
                'short_name' => 'Gate Questions',
                'description' => 'GATE examination previous year questions, solutions, and competitive mock drills',
                'color' => 'orange',
                'border_accent' => 'border-orange-200/90',
                'header_gradient' => 'from-orange-50/90 via-orange-50/40 to-white',
                'icon_bg' => 'bg-orange-100 text-orange-700 border border-orange-200',
                'badge_class' => 'bg-orange-100 text-orange-800 border-orange-200',
                'icon' => '🎓',
                'is_custom' => false,
            ],
            'Previous Question Papers' => [
                'name' => 'Previous Question Papers (QP)',
                'badge' => 'Previous Question Papers',
                'short_name' => 'Previous Question Papers',
                'description' => 'University semester end examination papers, mid-term tests, and archival papers',
                'color' => 'cyan',
                'border_accent' => 'border-cyan-200/90',
                'header_gradient' => 'from-cyan-50/90 via-cyan-50/40 to-white',
                'icon_bg' => 'bg-cyan-100 text-cyan-700 border border-cyan-200',
                'badge_class' => 'bg-cyan-100 text-cyan-800 border-cyan-200',
                'icon' => '📑',
                'is_custom' => false,
            ],
            'Videos' => [
                'name' => 'Recorded Lectures & Videos',
                'badge' => 'Videos',
                'short_name' => 'Videos',
                'description' => 'Video recordings, YouTube playlist links, webinar clips, and visual demonstrations',
                'color' => 'red',
                'border_accent' => 'border-red-200/90',
                'header_gradient' => 'from-red-50/90 via-red-50/40 to-white',
                'icon_bg' => 'bg-red-100 text-red-700 border border-red-200',
                'badge_class' => 'bg-red-100 text-red-800 border-red-200',
                'icon' => '🎥',
                'is_custom' => false,
            ],
            'Additional material' => [
                'name' => 'Additional Material & References',
                'badge' => 'Additional Material',
                'short_name' => 'Additional material',
                'description' => 'Supplementary reference documents, spreadsheets, external web links, and extra materials',
                'color' => 'slate',
                'border_accent' => 'border-slate-200/90',
                'header_gradient' => 'from-slate-50/90 via-slate-50/40 to-white',
                'icon_bg' => 'bg-slate-100 text-slate-700 border border-slate-200',
                'badge_class' => 'bg-slate-100 text-slate-800 border-slate-200',
                'icon' => '📁',
                'is_custom' => false,
            ],
        ];
    }

    /**
     * Combine predefined divisions with any faculty-created custom divisions for display.
     */
    public static function buildDivisionCategories(iterable $materials = [], iterable $customDivisions = []): array
    {
        $categories = self::predefinedDivisionCategories();
        $additional = $categories['Additional material'];
        unset($categories['Additional material']);

        $registerCustom = function (string $rawName) use (&$categories): void {
            $resolved = self::resolveDivisionName($rawName);
            if ($resolved === null) {
                return;
            }
            foreach (array_keys($categories) as $existingKey) {
                if (strcasecmp($existingKey, $resolved) === 0) {
                    return;
                }
            }
            if (strcasecmp('Additional material', $resolved) === 0) {
                return;
            }

            $categories[$resolved] = [
                'name' => $resolved,
                'badge' => $resolved,
                'short_name' => $resolved,
                'description' => 'Faculty-created course division',
                'color' => 'indigo',
                'border_accent' => 'border-indigo-200/90',
                'header_gradient' => 'from-indigo-50/90 via-indigo-50/40 to-white',
                'icon_bg' => 'bg-indigo-100 text-indigo-700 border border-indigo-200',
                'badge_class' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                'icon' => '📂',
                'is_custom' => true,
            ];
        };

        foreach ($customDivisions as $div) {
            $name = is_object($div) ? ($div->name ?? '') : (string) $div;
            $registerCustom($name);
        }

        foreach ($materials as $mat) {
            if (!empty($mat->effective_division)) {
                $registerCustom($mat->effective_division);
            }
        }

        $categories['Additional material'] = $additional;

        return $categories;
    }

    public function getEffectiveDivisionAttribute(): string
    {
        if (!empty($this->division)) {
            // Normalize case / trimmed matching
            foreach (self::DIVISIONS as $div) {
                if (strcasecmp(trim($this->division), trim($div)) === 0) {
                    return $div;
                }
            }
            return $this->division;
        }

        $p = strtolower(trim($this->platform ?? ''));
        $t = strtolower(trim($this->title ?? ''));
        $fileType = $this->detected_file_type;

        if (str_contains($t, 'objective') || str_contains($t, 'outcome') || str_contains($t, 'co-po')) {
            return 'Course objective and outcomes';
        }
        if (str_contains($t, 'syllabus') || str_contains($t, 'curriculum')) {
            return 'Syllabus document';
        }
        if (in_array($p, ['ppt', 'pptx', 'pps', 'ppsx', 'presentation', 'slides']) || $fileType === 'pptx' || str_contains($t, 'ppt') || str_contains($t, 'slide')) {
            return 'PPTs';
        }
        if (str_contains($t, 'lab') || str_contains($t, 'manual') || str_contains($t, 'experiment')) {
            return 'Lab manual';
        }
        if (str_contains($t, 'assignment') || str_contains($t, 'assigment')) {
            return 'Assigment Questions';
        }
        if (str_contains($t, 'question bank') || str_contains($t, 'qbank') || str_contains($t, 'bank')) {
            return 'Question Bank';
        }
        if (str_contains($t, 'gate')) {
            return 'Gate Questions';
        }
        if (str_contains($t, 'previous') || str_contains($t, 'qp') || str_contains($t, 'past paper') || str_contains($t, 'old paper')) {
            return 'Previous Question Papers';
        }
        if (in_array($p, ['youtube', 'zoom', 'video', 'vimeo']) || $fileType === 'video' || str_contains($t, 'video') || str_contains($t, 'lecture video')) {
            return 'Videos';
        }
        if (str_contains($t, 'note') || in_array($p, ['pdf', 'word', 'doc', 'docx']) || in_array($fileType, ['docx', 'pdf'])) {
            return 'Lecture notes';
        }

        return 'Additional material';
    }

    public function getDetectedFileTypeAttribute(): ?string
    {
        if ($this->type === 'file' && !empty($this->url_or_path)) {
            $ext = strtolower(pathinfo($this->url_or_path, PATHINFO_EXTENSION));
            return $ext ?: null;
        }

        if ($this->type === 'link' && !empty($this->url_or_path)) {
            $url = urldecode($this->url_or_path);
            if (preg_match('/(?::[pP]:|\/p\/|\.pptx?(?:$|[?&#]))/i', $url)) {
                return 'pptx';
            }
            if (preg_match('/(?::[wW]:|\/w\/|\.docx?(?:$|[?&#]))/i', $url)) {
                return 'docx';
            }
            if (preg_match('/(?::[xX]:|\/x\/|\.xlsx?(?:$|[?&#]))/i', $url)) {
                return 'xlsx';
            }
            if (preg_match('/(?::[bB]:|\/b\/|\.pdf(?:$|[?&#]))/i', $url)) {
                return 'pdf';
            }
            if (preg_match('/(?::[vV]:|\/v\/|\.mp4(?:$|[?&#]))/i', $url) || str_contains($url, 'stream.office.com')) {
                return 'video';
            }
        }

        return null;
    }

    public function getIsOfficeLinkAttribute(): bool
    {
        if ($this->type !== 'link' || empty($this->url_or_path)) {
            return false;
        }
        $host = strtolower(parse_url($this->url_or_path, PHP_URL_HOST) ?? '');
        return str_contains($host, 'sharepoint.com') || str_contains($host, 'onedrive.live.com') || str_contains($host, '1drv.ms') || in_array(strtolower($this->platform ?? ''), ['onedrive', 'sharepoint']);
    }

    public function getOfficePlatformAttribute(): ?string
    {
        if (!$this->is_office_link) {
            return null;
        }
        $host = strtolower(parse_url($this->url_or_path, PHP_URL_HOST) ?? '');
        if (str_contains($host, 'onedrive.live.com') || str_contains($host, '1drv.ms') || str_contains($host, '-my.sharepoint.com') || strtolower($this->platform ?? '') === 'onedrive') {
            return 'onedrive';
        }
        if (str_contains($host, 'sharepoint.com') || strtolower($this->platform ?? '') === 'sharepoint') {
            return 'sharepoint';
        }
        return 'sharepoint';
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function oneCreditCourse()
    {
        return $this->belongsTo(OneCreditCourse::class, 'one_credit_course_id');
    }

    public function oneCreditStep()
    {
        return $this->belongsTo(OneCreditCourseStep::class, 'one_credit_step_id');
    }

    /**
     * Resolve the owning regular Course or OneCreditCourse model uniformly.
     */
    public function getEffectiveCourseAttribute()
    {
        return $this->course ?: $this->oneCreditCourse;
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    protected static function booted()
    {
        static::saved(function ($material) {
            if ($material->course_id) {
                \App\Services\CacheService::invalidateCourseMaterials($material->course_id);
            }
            if ($material->one_credit_course_id) {
                \App\Services\CacheService::invalidateOneCreditCourseMaterials($material->one_credit_course_id);
            }
        });
        static::deleted(function ($material) {
            if ($material->course_id) {
                \App\Services\CacheService::invalidateCourseMaterials($material->course_id);
            }
            if ($material->one_credit_course_id) {
                \App\Services\CacheService::invalidateOneCreditCourseMaterials($material->one_credit_course_id);
            }
        });
    }
}
