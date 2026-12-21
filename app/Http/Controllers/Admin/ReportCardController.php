<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\Student;
use App\Models\ReportCard;
use App\Services\ReportCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\ReportCardAutoFillService;

class ReportCardController extends Controller
{
    protected $reportCardService;

    public function __construct(ReportCardService $reportCardService)
    {
        $this->reportCardService = $reportCardService;
    }

    public function index(Request $request)
    {
        $query = ReportCard::with(['student.user', 'class'])
                          ->orderBy('academic_year', 'desc')
                          ->orderBy('term', 'desc');
        
        if ($request->has('class_id') && $request->class_id) {
            $query->where('class_id', $request->class_id);
        }
        
        if ($request->has('term') && $request->term) {
            $query->where('term', $request->term);
        }
        
        if ($request->has('academic_year') && $request->academic_year) {
            $query->where('academic_year', $request->academic_year);
        }
        
        $reportCards = $query->paginate(20);
        $classes = ClassModel::orderBy('name')->get();
        
        return view('admin.report-cards.index', compact('reportCards', 'classes'));
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'term' => 'required|string',
            'academic_year' => 'required|integer',
        ]);
        
        try {
            $reportCards = $this->reportCardService->generateForClass(
                $validated['class_id'],
                $validated['term'],
                $validated['academic_year']
            );
            
            return redirect()->route('admin.report-cards.index')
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
        
        return view('admin.report-cards.show', compact('reportCard'));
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
        
        return view('admin.report-cards.class-report', compact('reportCards', 'class'));
    }

    public function delete($id)
    {
        $reportCard = ReportCard::findOrFail($id);
        $reportCard->delete();
        
        return back()->with('success', 'Report card deleted successfully.');
    }

    // app/Http/Controllers/Admin/ReportCardController.php
public function edit($id)
{
    $reportCard = ReportCard::with(['student.user', 'class'])->findOrFail($id);
    
    $defaultAffective = [
        'Punctuality', 'Mental Alertness', 'Respect', 'Neatness', 'Politeness',
        'Honesty', 'Peer Relationship', 'Willingness To Learn', 'Teamwork',
    ];
    
    $defaultPsychomotor = [
        'Verbal Skills', 'Sports & Games', 'Artistic Skills', 'Music',
        'Dance', 'Entrepreneurship', 'Chess',
    ];
    
    return view('admin.report-cards.edit', compact('reportCard', 'defaultAffective', 'defaultPsychomotor'));
}

public function update(Request $request, $id)
{
    $reportCard = ReportCard::findOrFail($id);
    
    $validated = $request->validate([
        'gender' => 'nullable|string|max:20',
        'age' => 'nullable|integer|min:1|max:100',
        'house' => 'nullable|string|max:50',
        'no_in_class' => 'nullable|integer|min:1',
        'session' => 'nullable|string|max:20',
        'max_class_score' => 'nullable|numeric',
        'min_class_score' => 'nullable|numeric',
        'marks_obtainable' => 'nullable|integer',
        'times_school_opened' => 'nullable|integer',
        'times_present' => 'nullable|integer',
        'class_teacher_name' => 'nullable|string|max:100',
        'class_teacher_comment' => 'nullable|string|max:500',
        'principal_name' => 'nullable|string|max:100',
        'principal_comment' => 'nullable|string|max:500',
        'vacation_date' => 'nullable|date',
        'resumption_date' => 'nullable|date',
        'affective_traits' => 'nullable|array',
        'psychomotor_skills' => 'nullable|array',
    ]);
    
    $reportCard->update($validated);
    
    return redirect()->route('admin.report-cards.show', $reportCard->id)
        ->with('success', 'Report card updated successfully.');
 }

  public function autoFill(Request $request, $id)
    {
        $reportCard = ReportCard::findOrFail($id);
        
        $overwrite = $request->input('overwrite', '0') === '1';
        
        try {
            $service = new ReportCardAutoFillService();
            $updates = $service->autoFill($reportCard, $overwrite);
            
            return redirect()->route('admin.report-cards.edit', $reportCard->id)
                ->with('success', 
                    'Auto-fill complete! ' . count($updates) . ' field(s) updated.'
                );
        } catch (\Exception $e) {
            \Log::error('Auto-fill failed: ' . $e->getMessage());
            return back()->with('error', 'Auto-fill failed: ' . $e->getMessage());
        }
    }

  
        public function bulkAutoFill(Request $request)
        {
            $validated = $request->validate([
                'class_id' => 'required|exists:classes,id',
                'term' => 'required|string',
                'academic_year' => 'required|integer',
                'overwrite' => 'nullable|boolean',
            ]);
            
            $overwrite = $request->boolean('overwrite');
            
            $reportCards = ReportCard::where('class_id', $validated['class_id'])
                ->where('term', $validated['term'])
                ->where('academic_year', $validated['academic_year'])
                ->get();
            
            if ($reportCards->isEmpty()) {
                return back()->with('error', 'No report cards found for the selected criteria.');
            }
            
            $service = new ReportCardAutoFillService();
            $updated = 0;
            $errors = 0;
            
            foreach ($reportCards as $reportCard) {
                try {
                    $service->autoFill($reportCard, $overwrite);
                    $updated++;
                } catch (\Exception $e) {
                    \Log::error("Bulk auto-fill failed for {$reportCard->id}: " . $e->getMessage());
                    $errors++;
                }
            }
            
            return redirect()->route('admin.report-cards.index')
                ->with('success', "Auto-filled {$updated} report card(s)." . 
                    ($errors > 0 ? " {$errors} failed." : '')
                );
        }


        /**
         * Show the form to select Class, Term, and Year for the Score Sheet
         */
    public function scoreSheetForm()
    {
        $classes = \App\Models\ClassModel::orderBy('name')->get();
        $terms = ['All Terms (Full Session)', 'First Term', 'Second Term', 'Third Term'];
        $years = \App\Models\ReportCard::select('academic_year')->distinct()->orderBy('academic_year', 'desc')->pluck('academic_year');
        
        if ($years->isEmpty()) {
            $years = collect([date('Y')]);
        }

        return view('admin.score-sheet.index', compact('classes', 'terms', 'years'));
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

    return view('admin.score-sheet.show', compact(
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

        return view('admin.score-sheet.student-detail', compact(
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

        return view('admin.score-sheet.student-matrix', compact(
            'student', 'term', 'year', 'isAllTerms', 'subjects', 'rows',
            'caTotals', 'examTotals', 'grandTotals'
        ));
    }



}