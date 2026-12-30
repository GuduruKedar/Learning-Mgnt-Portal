<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Assignment - LMS Faculty</title>
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/mobile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <script src="{{ asset('js/main.js') }}"></script>
</head>
<body class="h-screen overflow-hidden flex bg-gray-50 text-gray-800">

    @include('partials.sidebar')

    <!-- Main Content wrapper -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <!-- Top Header -->
        @include('partials.top_header')

        <!-- Main Scrollable Content -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 bg-gray-50">
            <div class="max-w-4xl mx-auto space-y-6">

                <!-- Back Navigation -->
                <nav class="flex items-center gap-2 text-xs font-semibold text-gray-500 flex-wrap">
                    <a href="{{ route('staff.assignments.show', $assignment->id) }}" class="inline-flex items-center gap-1.5 text-indigo-600 hover:text-indigo-800 bg-white px-3.5 py-1.5 rounded-lg border border-gray-200 shadow-2xs hover:shadow transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                        <span>Back to Assignment</span>
                    </a>
                    <a href="{{ route('staff.assignments.index') }}" class="inline-flex items-center gap-1.5 text-gray-600 hover:text-indigo-700 bg-white px-3 py-1.5 rounded-lg border border-gray-200 shadow-2xs hover:shadow transition-all">
                        <span>All Assignments</span>
                    </a>
                </nav>

                <!-- Alert Messages -->
                @if(session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r-lg shadow-sm flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-emerald-500 mr-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        <span class="text-sm font-medium text-emerald-800">{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
                </div>
                @endif

                @if(session('error'))
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-sm flex items-start justify-between">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-red-500 mr-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                        <span class="text-sm font-medium text-red-800">{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-red-500 hover:text-red-700">&times;</button>
                </div>
                @endif

                @if($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-sm">
                    <h4 class="text-sm font-bold text-red-800 mb-1">Please fix the following validation errors:</h4>
                    <ul class="text-xs text-red-700 list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-6 border-b border-gray-100">
                        <h1 class="text-xl font-bold text-gray-900">Edit Assignment: {{ $assignment->title }}</h1>
                        <p class="text-xs text-gray-500 mt-1">Update the instructions, due date, maximum marks, or access type.</p>
                    </div>

                    <div class="p-6 sm:p-8">
                        <form action="{{ route('staff.assignments.update', $assignment->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Target Course -->
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Assigned Course <span class="text-red-500">*</span></label>
                                    <select name="course_id" required class="w-full text-sm border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                        @foreach($assignedCourses as $course)
                                            @php $optVal = $course->select_value ?? (string) $course->id; @endphp
                                            <option value="{{ $optVal }}" {{ ((string) old('course_id', $selectedCourseValue ?? $assignment->course_id) === (string) $optVal) ? 'selected' : '' }}>
                                                {{ $course->code }} - {{ $course->name }}
                                                @if(!empty($course->is_one_credit))
                                                    [Value Added Course • 1 Credit]
                                                @elseif($course->regulation)
                                                    ({{ $course->regulation->code ?: $course->regulation->name }}{{ !empty($course->regulation->curriculum) ? ' • ' . $course->regulation->curriculum : '' }})
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                @include('staff.assignments.partials.step_selector', [
                                    'prefix' => 'edit',
                                    'occStepsByCourse' => $occStepsByCourse ?? [],
                                    'selectedCourseValue' => old('course_id', $selectedCourseValue ?? $assignment->course_id),
                                    'selectedStepId' => old('one_credit_step_id', $assignment->one_credit_step_id),
                                ])

                                <!-- Title -->
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Assignment Title <span class="text-red-500">*</span></label>
                                    <input type="text" name="title" value="{{ old('title', $assignment->title) }}" required class="w-full text-sm border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>

                                <!-- Max Marks -->
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Maximum Marks <span class="text-red-500">*</span></label>
                                    <input type="number" name="max_marks" value="{{ old('max_marks', $assignment->max_marks) }}" min="1" max="1000" required class="w-full text-sm border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>

                                <!-- Due Date -->
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Due Date & Time <span class="text-red-500">*</span></label>
                                    <input type="datetime-local" name="due_date" value="{{ old('due_date', $assignment->due_date ? $assignment->due_date->format('Y-m-d\TH:i') : '') }}" required class="w-full text-sm border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>

                                <!-- Description -->
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Description & Assignment Questions / Instructions</label>
                                    <textarea name="description" rows="5" class="w-full text-sm border border-gray-300 rounded-lg p-3 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 font-sans leading-relaxed">{{ old('description', $assignment->description) }}</textarea>
                                </div>

                                <!-- Attachment -->
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Replace Reference File <span class="text-xs font-normal text-gray-500">(Optional)</span></label>
                                    <input type="file" name="attachment" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-gray-300 rounded-lg p-1.5">
                                    @if($assignment->attachment_path)
                                        <p class="text-xs text-emerald-600 font-semibold mt-1">Current File: Attached</p>
                                    @endif
                                </div>

                                <!-- Status -->
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Status <span class="text-red-500">*</span></label>
                                    <select name="status" required class="w-full text-sm border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                        <option value="published" {{ old('status', $assignment->status) == 'published' ? 'selected' : '' }}>Published</option>
                                        <option value="draft" {{ old('status', $assignment->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                                        <option value="closed" {{ old('status', $assignment->status) == 'closed' ? 'selected' : '' }}>Closed</option>
                                    </select>
                                </div>

                                <!-- Assignment Access & Cohort Selection -->
                                <div class="md:col-span-2 pt-2">
                                    @include('staff.assignments.partials.access_type_selector', [
                                        'prefix' => 'edit',
                                        'type' => old('type', $assignment->type ?? 'public'),
                                        'assignedStudentIds' => old('student_ids', $assignedStudentIds ?? []),
                                        'programs' => $programs ?? collect()
                                    ])
                                </div>
                            </div>

                            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                                <a href="{{ route('staff.assignments.show', $assignment->id) }}" class="px-5 py-2.5 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">Cancel</a>
                                <button type="submit" class="px-6 py-2.5 text-sm font-bold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 shadow-sm transition-colors">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        
            <footer class="mt-8 border-t border-gray-200 dark:border-slate-800 pt-4 pb-2">
                <p class="text-center text-xs text-gray-500 dark:text-slate-400 font-medium">&copy; {{ date('Y') }} Learning Management System. Powered by <span class="font-semibold text-gray-700 dark:text-gray-300">Technology Development (TD)</span>.</p>
            </footer>
        </main>
    </div>

    <script>
        if (typeof window.initLMSUI === 'function') {
            window.initLMSUI();
        }
    </script>
</body>
</html>
