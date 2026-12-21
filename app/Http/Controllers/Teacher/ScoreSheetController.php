<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ScoreSheetController extends Controller
{
    
    /**
 * Show the form to select Class, Term, and Year for the Score Sheet
 */
public function scoreSheetForm()
{
    $classes = \App\Models\ClassModel::orderBy('name')->get();
    $terms = ['First Term', 'Second Term', 'Third Term'];
    $years = \App\Models\Exam::select('academic_year')->distinct()->pluck('academic_year');
    
    return view('teacher.score-sheet.index', compact('classes', 'terms', 'years'));
}

/**
 * Generate the Master Score Sheet
 */
public function generateScoreSheet(Request $request)
{
    $validated = $request->validate([
        'class_id' => 'required|exists:classes,id',
        'term' => 'required|string',
        'academic_year' => 'required|integer',
    ]);

    $class = \App\Models\ClassModel::with(['classTeacher'])->findOrFail($validated['class_id']);
    $term = $validated['term'];
    $year = $validated['academic_year'];

    // Get all students in the class
    $students = \App\Models\Student::where('class_id', $class->id)
        ->where('status', 'active')
        ->with('user')
        ->orderBy('admission_number')
        ->get();

    // Get all subjects assigned to this class
    $subjects = \App\Models\Subject::where('class_id', $class->id)
        ->orderBy('name')
        ->get();

    // Fetch the generated Report Cards for this class/term/year
    // We use ReportCards because they already contain the snapshot of CA, Exam, Total, Grade
    $reportCards = \App\Models\ReportCard::where('class_id', $class->id)
        ->where('term', $term)
        ->where('academic_year', $year)
        ->get()
        ->keyBy('student_id');

    if ($reportCards->isEmpty()) {
        return back()->with('error', 'No report cards found for this class, term, and year. Please generate report cards first.');
    }

    // Build the matrix data
    $matrix = [];
    $subjectTotals = [];

    foreach ($students as $student) {
        $rc = $reportCards->get($student->id);
        if (!$rc) continue;

        $row = [
            'student' => $student,
            'rc' => $rc,
            'scores' => [],
        ];

        foreach ($subjects as $subject) {
            $scoreData = null;
            if ($rc->subject_scores) {
                foreach ($rc->subject_scores as $sc) {
                    if (($sc['subject_id'] ?? null) === $subject->id) {
                        $scoreData = $sc;
                        break;
                    }
                }
            }
            
            $row['scores'][$subject->id] = $scoreData;

            // Accumulate subject average for the footer
            if ($scoreData && isset($scoreData['percentage'])) {
                $subjectTotals[$subject->id][] = $scoreData['percentage'];
            }
        }

        $matrix[] = $row;
    }

    // Calculate averages per subject
    $subjectAverages = [];
    foreach ($subjects as $subject) {
        $arr = $subjectTotals[$subject->id] ?? [];
        $subjectAverages[$subject->id] = count($arr) > 0 ? round(array_sum($arr) / count($arr), 1) : null;
    }

    return view('admin.score-sheet.show', compact(
        'class', 'term', 'year', 'students', 'subjects', 'matrix', 'subjectAverages'
    ));
 }

 

}
