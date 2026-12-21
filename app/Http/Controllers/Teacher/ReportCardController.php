<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\Subject;
use App\Models\Student;
use App\Models\ReportCard;
use App\Services\ReportCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportCardController extends Controller
{
    protected $reportCardService;

    public function __construct(ReportCardService $reportCardService)
    {
        $this->reportCardService = $reportCardService;
    }

    public function index()
    {
        $teacherId = Auth::id();
        
        // Get classes the teacher is teaching
        $classIds = \App\Models\Subject::where('teacher_id', $teacherId)
            ->pluck('class_id')
            ->unique()
            ->toArray();
        
        $classes = ClassModel::whereIn('id', $classIds)->get();
        
        $reportCards = ReportCard::with(['student.user', 'class'])
            ->whereIn('class_id', $classIds)
            ->orderBy('academic_year', 'desc')
            ->orderBy('term', 'desc')
            ->paginate(20);
        
        return view('teacher.report-cards.index', compact('reportCards', 'classes'));
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'term' => 'required|string',
            'academic_year' => 'required|integer',
        ]);
        
        // Verify teacher teaches this class
        $teacherId = Auth::id();
        $hasAccess = \App\Models\Subject::where('teacher_id', $teacherId)
            ->where('class_id', $validated['class_id'])
            ->exists();
        
        if (!$hasAccess) {
            return back()->with('error', 'You are not authorized to generate report cards for this class.');
        }
        
        try {
            $reportCards = $this->reportCardService->generateForClass(
                $validated['class_id'],
                $validated['term'],
                $validated['academic_year']
            );
            
            return redirect()->route('teacher.report-cards.index')
                ->with('success', count($reportCards) . ' report cards generated successfully.');
        } catch (\Exception $e) {
            \Log::error('Report card generation failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to generate report cards: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $reportCard = ReportCard::with(['student.user', 'class', 'generator'])
            ->findOrFail($id);
        
        // Verify access
        $teacherId = Auth::id();
        $hasAccess = \App\Models\Subject::where('teacher_id', $teacherId)
            ->where('class_id', $reportCard->class_id)
            ->exists();
        
        if (!$hasAccess) {
            abort(403, 'You are not authorized to view this report card.');
        }
        
        return view('teacher.report-cards.show', compact('reportCard'));
    }

    public function classReport(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'term' => 'required|string',
            'academic_year' => 'required|integer',
        ]);
        
        $reportCards = ReportCard::with(['student.user'])
            ->where('class_id', $validated['class_id'])
            ->where('term', $validated['term'])
            ->where('academic_year', $validated['academic_year'])
            ->orderBy('position')
            ->get();
        
        $class = ClassModel::find($validated['class_id']);
        
        return view('teacher.report-cards.class-report', compact('reportCards', 'class'));
    }

    // ============ HELPER FOR AUTHORIZATION ============
    private function authorizeClassTeacher($reportCard)
    {
        $teacherId = Auth::id();
        
        // 1. Check if the teacher is the assigned Class Teacher
        $isClassTeacher = $reportCard->class->class_teacher_id === $teacherId;
        
        // 2. (Optional) Also allow if they teach any subject in this class
        $teachesClass = \App\Models\Subject::where('teacher_id', $teacherId)
            ->where('class_id', $reportCard->class_id)
            ->exists();

        if (!$isClassTeacher && !$teachesClass) {
            abort(403, 'You are not authorized to edit remarks for this class.');
        }
    }

    // ============ SINGLE EDIT ============
    public function editClassTeacherRemark($id)
    {
        $reportCard = \App\Models\ReportCard::with(['student.user', 'class'])->findOrFail($id);
        
        // Verify authorization
        $this->authorizeClassTeacher($reportCard);
        
        return view('teacher.report-cards.remark', compact('reportCard'));
    }

    public function updateClassTeacherRemark(Request $request, $id)
    {
        $reportCard = \App\Models\ReportCard::findOrFail($id);
        $this->authorizeClassTeacher($reportCard);

        $validated = $request->validate([
            'class_teacher_comment' => 'required|string|max:1000',
        ]);

        $reportCard->update([
            'class_teacher_comment' => $validated['class_teacher_comment'],
            // Auto-fill the teacher's name if it's empty
            'class_teacher_name' => $reportCard->class_teacher_name ?? Auth::user()->name,
        ]);

        return redirect()->route('teacher.report-cards.show', $reportCard->id)
            ->with('success', 'Class teacher remark updated successfully.');
    }

    // ============ BULK EDIT ============
    public function bulkRemarkForm(Request $request)
    {
        $teacherId = Auth::id();
        
        // Get classes where this teacher is the Class Teacher
        $classes = \App\Models\ClassModel::where('class_teacher_id', $teacherId)
            ->orWhereHas('subjects', function($q) use ($teacherId) {
                $q->where('teacher_id', $teacherId);
            })
            ->orderBy('name')
            ->get();

        $reportCards = collect();
        $selectedClassId = $request->get('class_id');
        $selectedTerm = $request->get('term');
        $selectedYear = $request->get('academic_year');

        // If filters are applied, load the students
        if ($selectedClassId && $selectedTerm && $selectedYear) {
            $reportCards = \App\Models\ReportCard::with(['student.user'])
                ->where('class_id', $selectedClassId)
                ->where('term', $selectedTerm)
                ->where('academic_year', $selectedYear)
                ->get();
        }

        return view('teacher.report-cards.bulk-remark', compact(
            'classes', 'reportCards', 'selectedClassId', 'selectedTerm', 'selectedYear'
        ));
    }

    public function bulkRemarkStore(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'term' => 'required|string',
            'academic_year' => 'required|integer',
            'class_teacher_comment' => 'required|string|max:1000',
        ]);

        // Verify teacher has access to this class
        $class = \App\Models\ClassModel::findOrFail($validated['class_id']);
        $teacherId = Auth::id();
        $hasAccess = $class->class_teacher_id === $teacherId || \App\Models\Subject::where('teacher_id', $teacherId)->where('class_id', $class->id)->exists();

        if (!$hasAccess) {
            return back()->with('error', 'You are not authorized for this class.');
        }

        // Update all report cards for this class/term/year
        $updated = \App\Models\ReportCard::where('class_id', $validated['class_id'])
            ->where('term', $validated['term'])
            ->where('academic_year', $validated['academic_year'])
            ->update([
                'class_teacher_comment' => $validated['class_teacher_comment'],
                'class_teacher_name' => $class->classTeacher->name ?? Auth::user()->name,
            ]);

        return redirect()->route('teacher.report-cards.index')
            ->with('success', "Bulk comment applied to {$updated} students.");
    }

    // ============ EDIT TRAITS ============
    public function editTraits($id)
    {
        $reportCard = \App\Models\ReportCard::with(['student.user', 'class'])->findOrFail($id);
        
        // Verify authorization (reuses the helper we made earlier)
        $this->authorizeClassTeacher($reportCard);
        
        // Define the default lists in case the report card is empty
        $affectiveList = [
            'Punctuality', 'Mental Alertness', 'Respect', 'Neatness', 'Politeness',
            'Honesty', 'Peer Relationship', 'Willingness To Learn', 'Teamwork',
        ];
        $psychomotorList = [
            'Verbal Skills', 'Sports & Games', 'Artistic Skills', 'Music',
            'Dance', 'Entrepreneurship', 'Chess',
        ];

        // Merge existing DB data with the list to ensure all fields show
        $affectiveTraits = $reportCard->affective_traits ?? [];
        $psychomotorSkills = $reportCard->psychomotor_skills ?? [];

        return view('teacher.report-cards.traits', compact(
            'reportCard', 'affectiveList', 'psychomotorList', 'affectiveTraits', 'psychomotorSkills'
        ));
    }

    public function updateTraits(Request $request, $id)
    {
        $reportCard = \App\Models\ReportCard::findOrFail($id);
        $this->authorizeClassTeacher($reportCard);

        // Validate that ratings are integers between 1 and 5
        $request->validate([
            'affective_traits' => 'nullable|array',
            'affective_traits.*' => 'nullable|integer|min:1|max:5',
            'psychomotor_skills' => 'nullable|array',
            'psychomotor_skills.*' => 'nullable|integer|min:1|max:5',
        ]);

        // Remove empty values to keep the JSON clean
        $affective = array_filter($request->input('affective_traits', []));
        $psychomotor = array_filter($request->input('psychomotor_skills', []));

        $reportCard->update([
            'affective_traits' => $affective,
            'psychomotor_skills' => $psychomotor,
        ]);

        return redirect()->route('teacher.report-cards.show', $reportCard->id)
            ->with('success', 'Affective traits and psychomotor skills updated successfully.');
    }

    // ============ BULK TRAITS ============
    public function bulkTraitsForm(Request $request)
    {
        $teacherId = Auth::id();
        
        // Get classes where this teacher is the Class Teacher
        $classes = \App\Models\ClassModel::where('class_teacher_id', $teacherId)
            ->orWhereHas('subjects', function($q) use ($teacherId) {
                $q->where('teacher_id', $teacherId);
            })
            ->orderBy('name')
            ->get();

        $reportCards = collect();
        $selectedClassId = $request->get('class_id');
        $selectedTerm = $request->get('term');
        $selectedYear = $request->get('academic_year');

        // If filters are applied, load the students
        if ($selectedClassId && $selectedTerm && $selectedYear) {
            $reportCards = \App\Models\ReportCard::with(['student.user'])
                ->where('class_id', $selectedClassId)
                ->where('term', $selectedTerm)
                ->where('academic_year', $selectedYear)
                ->get();
        }

        $affectiveList = [
            'Punctuality', 'Mental Alertness', 'Respect', 'Neatness', 'Politeness',
            'Honesty', 'Peer Relationship', 'Willingness To Learn', 'Teamwork',
        ];
        $psychomotorList = [
            'Verbal Skills', 'Sports & Games', 'Artistic Skills', 'Music',
            'Dance', 'Entrepreneurship', 'Chess',
        ];

        return view('teacher.report-cards.bulk-traits', compact(
            'classes', 'reportCards', 'selectedClassId', 'selectedTerm', 'selectedYear',
            'affectiveList', 'psychomotorList'
        ));
    }

    public function bulkTraitsStore(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'term' => 'required|string',
            'academic_year' => 'required|integer',
            'affective_traits' => 'nullable|array',
            'affective_traits.*' => 'nullable|integer|min:1|max:5',
            'psychomotor_skills' => 'nullable|array',
            'psychomotor_skills.*' => 'nullable|integer|min:1|max:5',
        ]);

        // Verify teacher has access to this class
        $class = \App\Models\ClassModel::findOrFail($validated['class_id']);
        $teacherId = Auth::id();
        $hasAccess = $class->class_teacher_id === $teacherId || \App\Models\Subject::where('teacher_id', $teacherId)->where('class_id', $class->id)->exists();

        if (!$hasAccess) {
            return back()->with('error', 'You are not authorized for this class.');
        }

        // Remove empty values
        $affective = array_filter($validated['affective_traits'] ?? []);
        $psychomotor = array_filter($validated['psychomotor_skills'] ?? []);

        if (empty($affective) && empty($psychomotor)) {
            return back()->with('error', 'Please provide at least one rating to apply.');
        }

        // Get all report cards for this class/term/year
        $reportCards = \App\Models\ReportCard::where('class_id', $validated['class_id'])
            ->where('term', $validated['term'])
            ->where('academic_year', $validated['academic_year'])
            ->get();

        $updatedCount = 0;

        foreach ($reportCards as $rc) {
            // Merge with existing data so we don't wipe out traits they already have
            $existingAffective = $rc->affective_traits ?? [];
            $existingPsychomotor = $rc->psychomotor_skills ?? [];

            $newAffective = array_merge($existingAffective, $affective);
            $newPsychomotor = array_merge($existingPsychomotor, $psychomotor);

            $rc->update([
                'affective_traits' => $newAffective,
                'psychomotor_skills' => $newPsychomotor,
            ]);
            $updatedCount++;
        }

        return redirect()->route('teacher.report-cards.index')
            ->with('success', "Bulk traits applied to {$updatedCount} students.");
    }

  /**
         * Show the form to select Class, Term, and Year for the Score Sheet
         */
    public function scoreSheetForm()
    {
        
        $teacherId = Auth::id();
        $subjects = Subject::where('teacher_id', $teacherId)->with('class')->get();
        $classIds = $subjects->pluck('class_id')->unique();

         $classes = ClassModel::whereIn('id', $classIds)
                            ->withCount(['subjects' => function($q) use ($teacherId) {
                                $q->where('teacher_id', $teacherId);
                            }])
                            ->orderBy('name')
                            ->get();

        $terms = ['All Terms (Full Session)', 'First Term', 'Second Term', 'Third Term'];
        $years = \App\Models\ReportCard::select('academic_year')->distinct()->orderBy('academic_year', 'desc')->pluck('academic_year');
        
        if ($years->isEmpty()) {
            $years = collect([date('Y')]);
        }

        return view('teacher.score-sheet.index', compact('classes', 'terms', 'years'));
    }

 public function generateScoreSheet(Request $request)
{
    $validated = $request->validate([
        'class_id' => 'required|exists:classes,id',
        'term' => 'required|string',
        'academic_year' => 'required|integer',
        'display_mode' => 'nullable|in:detailed,compact',
        'auto_split_print' => 'nullable|boolean',
    ]);

    $class = \App\Models\ClassModel::with(['classTeacher'])->findOrFail($validated['class_id']);
    $term = $validated['term'];
    $year = $validated['academic_year'];
    $isAllTerms = ($term === 'All Terms (Full Session)');
    $displayMode = $validated['display_mode'] ?? 'detailed';
    $autoSplitPrint = $request->boolean('auto_split_print');

    // Get students and subjects
    $students = \App\Models\Student::where('class_id', $class->id)
        ->where('status', 'active')
        ->with('user')
        ->orderBy('admission_number')
        ->get();

    $subjects = \App\Models\Subject::where('class_id', $class->id)
        ->orderBy('name')
        ->get();

    // Build the report card map
    $studentReportMap = [];

    if ($isAllTerms) {
        // ALL TERMS: Fetch every report card for the year, group by student_id and term
        $allRCs = \App\Models\ReportCard::where('class_id', $class->id)
            ->where('academic_year', $year)
            ->get();

        foreach ($allRCs as $rc) {
            $studentReportMap[$rc->student_id][$rc->term] = $rc;
        }
    } else {
        // SINGLE TERM: Fetch only the report cards for the selected term
        $termRCs = \App\Models\ReportCard::where('class_id', $class->id)
            ->where('academic_year', $year)
            ->where('term', $term)
            ->get();

        foreach ($termRCs as $rc) {
            $studentReportMap[$rc->student_id] = ['_single' => $rc];
        }
    }

    if (empty($studentReportMap)) {
        return back()->with('error', 'No report cards found for this selection. Please generate report cards first.');
    }

    $matrix = [];
    $subjectTotals = [];
    $termKeys = $isAllTerms ? ['first', 'second', 'third'] : [strtolower(str_replace(' ', '', $term))];

    foreach ($students as $student) {
        if (!isset($studentReportMap[$student->id])) continue;

        $studentRCs = $studentReportMap[$student->id];
        $latestRC = null;
        
        // Determine the primary RC to use for subject snapshots
        if ($isAllTerms) {
            $termOrder = ['First Term' => 1, 'Second Term' => 2, 'Third Term' => 3];
            $latestPriority = 0;
            foreach ($studentRCs as $tName => $rc) {
                $priority = $termOrder[$tName] ?? 0;
                if ($priority > $latestPriority) {
                    $latestPriority = $priority;
                    $latestRC = $rc;
                }
            }
        } else {
            $latestRC = $studentRCs['_single'];
        }

        if (!$latestRC) continue;

        // Compute session totals
        $sessionTotal = 0;
        $sessionMax = 0;

        if ($isAllTerms) {
            foreach ($studentRCs as $rc) {
                $sessionTotal += $rc->grand_total ?? 0;
                $sessionMax += $rc->grand_max ?? 0;
            }
        } else {
            $sessionTotal = $latestRC->grand_total ?? 0;
            $sessionMax = $latestRC->grand_max ?? 0;
        }

        $sessionPercentage = $sessionMax > 0 
            ? round(($sessionTotal / $sessionMax) * 100, 2) 
            : 0;

        $row = [
            'student' => $student,
            'rc' => $latestRC,
            'session_total' => $sessionTotal,
            'session_max' => $sessionMax,
            'session_percentage' => $sessionPercentage,
            'scores' => [],
        ];

        // Extract scores per subject
        foreach ($subjects as $subject) {
            $scoreData = null;
            if ($latestRC->subject_scores) {
                foreach ($latestRC->subject_scores as $sc) {
                    if (($sc['subject_id'] ?? null) === $subject->id) {
                        $scoreData = $sc;
                        break;
                    }
                }
            }

            $row['scores'][$subject->id] = $scoreData;

            // For footer averages
            if ($scoreData) {
                if ($isAllTerms && isset($scoreData['session_avg'])) {
                    $subjectTotals[$subject->id][] = $scoreData['session_avg'];
                } elseif (!$isAllTerms && isset($scoreData['percentage'])) {
                    $subjectTotals[$subject->id][] = $scoreData['percentage'];
                }
            }
        }

        $matrix[] = $row;
    }

    // ============ SORT AND RANK ============
    if ($isAllTerms) {
        usort($matrix, function($a, $b) {
            return $b['session_percentage'] <=> $a['session_percentage'];
        });

        $position = 1;
        $prevPercent = null;
        $actualPos = 1;
        foreach ($matrix as &$row) {
            if ($prevPercent !== null && $row['session_percentage'] < $prevPercent) {
                $position = $actualPos;
            }
            $row['position'] = $position;
            $prevPercent = $row['session_percentage'];
            $actualPos++;
        }
        unset($row);
    } else {
        // For single term, use the report card's own position and grand total
        foreach ($matrix as &$row) {
            $row['position'] = $row['rc']->position ?? null;
            // Use the RC's own grade, not a recalculated one
            $row['session_percentage'] = $row['rc']->overall_percentage ?? 0;
            $row['session_total'] = $row['rc']->grand_total ?? 0;
            $row['session_max'] = $row['rc']->grand_max ?? 0;
        }
        unset($row);
    }

    // Calculate per-subject averages
    $subjectAverages = [];
    foreach ($subjects as $subject) {
        $arr = $subjectTotals[$subject->id] ?? [];
        $subjectAverages[$subject->id] = count($arr) > 0 ? round(array_sum($arr) / count($arr), 1) : null;
    }

    return view('teacher.score-sheet.show', compact(
        'class', 'term', 'year', 'students', 'subjects', 'matrix', 'subjectAverages',
        'isAllTerms', 'termKeys', 'displayMode', 'autoSplitPrint'
    ));
}
    

    public function exportScoreSheetCSV(Request $request)
            {
                $validated = $request->validate([
                    'class_id' => 'required|exists:classes,id',
                    'term' => 'required|string',
                    'academic_year' => 'required|integer',
                ]);

                $class = \App\Models\ClassModel::findOrFail($validated['class_id']);
                $students = \App\Models\Student::where('class_id', $class->id)->with('user')->get();
                $subjects = \App\Models\Subject::where('class_id', $class->id)->orderBy('name')->get();
                $reportCards = \App\Models\ReportCard::where('class_id', $class->id)
                    ->where('term', $validated['term'])
                    ->where('academic_year', $validated['academic_year'])
                    ->get()->keyBy('student_id');

                $filename = "score_sheet_{$class->name}_{$validated['term']}_{$validated['academic_year']}.csv";
                $headers = ['Name', 'Admission #'];
                foreach ($subjects as $subject) {
                    $headers[] = $subject->name . ' CA';
                    $headers[] = $subject->name . ' Exam';
                }
                $headers[] = 'Total';
                $headers[] = 'Average (%)';
                $headers[] = 'Position';
                $headers[] = 'Grade';

                $output = fopen('php://memory', 'w');
                fputs($output, "\xEF\xBB\xBF");
                fputcsv($output, $headers);

                foreach ($students as $student) {
                    $rc = $reportCards->get($student->id);
                    if (!$rc) continue;

                    $row = [$student->user->name, $student->admission_number];
                    foreach ($subjects as $subject) {
                        $sc = null;
                        if ($rc->subject_scores) {
                            foreach ($rc->subject_scores as $s) {
                                if (($s['subject_id'] ?? null) === $subject->id) {
                                    $sc = $s;
                                    break;
                                }
                            }
                        }
                        $row[] = $sc['test_score'] ?? '';
                        $row[] = $sc['exam_score'] ?? '';
                    }
                    $row[] = $rc->grand_total;
                    $row[] = $rc->overall_percentage;
                    $row[] = $rc->position;
                    $row[] = $rc->grade;
                    fputcsv($output, $row);
                }

                fseek($output, 0);
                $content = stream_get_contents($output);
                fclose($output);

                return response($content, 200, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                    'Content-Disposition' => "attachment; filename=\"$filename\"",
                ]);
            }


            /**
             * Show detailed slot breakdown for a single student
             */
            public function scoreSheetStudentDetail(Request $request, $studentId)
    {
        $validated = $request->validate([
            'term' => 'required|string',
            'academic_year' => 'required|integer',
        ]);

        $student = \App\Models\Student::with(['user', 'class'])->findOrFail($studentId);
        $term = $validated['term'];
        $year = $validated['academic_year'];
        $isAllTerms = ($term === 'All Terms (Full Session)');

        $reportCards = \App\Models\ReportCard::where('student_id', $studentId)
            ->where('academic_year', $year)
            ->when(!$isAllTerms, fn($q) => $q->where('term', $term))
            ->get()
            ->keyBy('term');

        $subjects = $student->subjects()->with('teacher')->orderBy('name')->get();

        $breakdown = [];

        foreach ($subjects as $subject) {
            $slots = [
                'tests' => [],
                'exams' => [],
                'ca_total' => 0,
                'exam_total' => 0,
            ];

            foreach ($reportCards as $rc) {
                if (!$rc->subject_breakdown) continue;

                foreach ($rc->subject_breakdown as $sb) {
                    if (($sb['subject_id'] ?? null) !== $subject->id) continue;

                    foreach ($sb['tests'] ?? [] as $test) {
                        $isAttempted = $test['attempted'] ?? false;
                        $scaled = $isAttempted ? (float) ($test['scaled_score'] ?? 0) : 0;
                        $slots['tests'][] = [
                            'term' => $rc->term,
                            'title' => $test['title'] ?? 'Test',
                            'type' => 'Test',
                            'attempted' => $isAttempted,
                            'raw_score' => $test['raw_score'] ?? null,
                            'raw_total' => $test['raw_total'] ?? null, // 🔑 ensure it's passed
                            'scaled_score' => $test['scaled_score'] ?? null,
                        ];
                        if ($isAttempted) $slots['ca_total'] += $scaled;
                    }

                    foreach ($sb['exams'] ?? [] as $exam) {
                        $isAttempted = $exam['attempted'] ?? false;
                        $scaled = $isAttempted ? (float) ($exam['scaled_score'] ?? 0) : 0;
                        $slots['exams'][] = [
                            'term' => $rc->term,
                            'title' => $exam['title'] ?? 'Exam',
                            'type' => 'Exam',
                            'attempted' => $isAttempted,
                            'raw_score' => $exam['raw_score'] ?? null,
                            'raw_total' => $exam['raw_total'] ?? null,
                            'scaled_score' => $exam['scaled_score'] ?? null,
                        ];
                        if ($isAttempted) $slots['exam_total'] += $scaled;
                    }
                }
            }

            $slots['total'] = $slots['ca_total'] + $slots['exam_total'];
            $breakdown[$subject->id] = [
                'subject' => $subject,
                'slots' => $slots,
            ];
        }

        return view('teacher.score-sheet.student-detail', compact(
            'student', 'term', 'year', 'isAllTerms', 'breakdown', 'reportCards'
        ));
    }


            /**
             * Single-table matrix view for a student across all subjects
             * Rows = assessment slots (Test 1, Test 2, ..., Exam 1, Exam 2, ...)
             * Columns = subjects
             */
        public function scoreSheetStudentMatrix(Request $request, $studentId)
    {
        $validated = $request->validate([
            'term' => 'required|string',
            'academic_year' => 'required|integer',
        ]);

        $student = \App\Models\Student::with(['user', 'class'])->findOrFail($studentId);
        $term = $validated['term'];
        $year = $validated['academic_year'];
        $isAllTerms = ($term === 'All Terms (Full Session)');

        $reportCards = \App\Models\ReportCard::where('student_id', $studentId)
            ->where('academic_year', $year)
            ->when(!$isAllTerms, fn($q) => $q->where('term', $term))
            ->get()
            ->keyBy('term');

        $subjects = $student->subjects()->with('teacher')->orderBy('name')->get();

        // ============ BUILD ROWS FROM subject_breakdown ============
        $rows = [];
        $caTotals = [];
        $examTotals = [];

        foreach ($subjects as $subject) {
            $caTotals[$subject->id] = 0;
            $examTotals[$subject->id] = 0;
        }

        foreach ($reportCards as $rc) {
            if (!$rc->subject_breakdown) continue;

            foreach ($rc->subject_breakdown as $sb) {
                $sid = $sb['subject_id'] ?? null;
                if (!$sid) continue;

                // Tests
                foreach ($sb['tests'] ?? [] as $test) {
                    $key = 'T|' . $rc->term . '|' . ($test['title'] ?? 'Test');
                    if (!isset($rows[$key])) {
                        $rows[$key] = [
                            'label' => $test['title'] ?? 'Test',
                            'type' => 'Test',
                            'term' => $rc->term,
                            'scores' => [],
                        ];
                    }
                    $attempted = $test['attempted'] ?? false;
                    $scaled = $attempted ? (float) ($test['scaled_score'] ?? 0) : null;
                    $rows[$key]['scores'][$sid] = [
                        'attempted' => $attempted,
                        'score' => $scaled,
                    ];
                    if ($attempted) {
                        $caTotals[$sid] += $scaled;
                    }
                }

                // Exams
                foreach ($sb['exams'] ?? [] as $exam) {
                    $key = 'E|' . $rc->term . '|' . ($exam['title'] ?? 'Exam');
                    if (!isset($rows[$key])) {
                        $rows[$key] = [
                            'label' => $exam['title'] ?? 'Exam',
                            'type' => 'Exam',
                            'term' => $rc->term,
                            'scores' => [],
                        ];
                    }
                    $attempted = $exam['attempted'] ?? false;
                    $scaled = $attempted ? (float) ($exam['scaled_score'] ?? 0) : null;
                    $rows[$key]['scores'][$sid] = [
                        'attempted' => $attempted,
                        'score' => $scaled,
                    ];
                    if ($attempted) {
                        $examTotals[$sid] += $scaled;
                    }
                }
            }
        }

        // Sort rows: tests first, then exams, ordered by term
        uksort($rows, function($a, $b) {
            $typeA = str_starts_with($a, 'T|') ? 0 : 1;
            $typeB = str_starts_with($b, 'T|') ? 0 : 1;
            if ($typeA !== $typeB) return $typeA <=> $typeB;

            $termOrder = ['First Term' => 1, 'Second Term' => 2, 'Third Term' => 3];
            $partA = explode('|', $a);
            $partB = explode('|', $b);
            return ($termOrder[$partA[1]] ?? 0) <=> ($termOrder[$partB[1]] ?? 0);
        });

        $grandTotals = [];
        foreach ($subjects as $subject) {
            $grandTotals[$subject->id] = ($caTotals[$subject->id] ?? 0) + ($examTotals[$subject->id] ?? 0);
        }

        return view('teacher.score-sheet.student-matrix', compact(
            'student', 'term', 'year', 'isAllTerms', 'subjects', 'rows',
            'caTotals', 'examTotals', 'grandTotals'
        ));
    }



}