<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\Result;
use App\Models\TheoryGrade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TheoryGradingController extends Controller
{
    /**
     * List submissions for a given exam that have theory questions
     */
   // app/Http/Controllers/Teacher/TheoryGradingController.php

    public function index($examId)
    {
        $exam = Exam::with('subject')->findOrFail($examId);

      
        // Get the latest submitted attempt per student
        $attempts = ExamAttempt::where('exam_id', $examId)
            ->where('status', 'submitted')
            ->with(['student.user', 'theoryGrades'])
            ->orderBy('score', 'desc')
            ->get()
            ->unique('student_id')   // ← keep only one per student
            ->values();

        // Group by student and take the first (latest) attempt, and store the total attempts
        $attemptsByStudent = $attempts->groupBy('student_id')->map(function ($group) {
            $latest = $group->first();
            $latest->total_attempts = $group->count();
            return $latest;
        })->values();


        // Paginate manually (since we used unique() on a collection)
        $perPage = 20;
        $currentPage = request()->get('page', 1);
        $pagedAttempts = new \Illuminate\Pagination\LengthAwarePaginator(
            $attempts->forPage($currentPage, $perPage),
            $attempts->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('admin.theory-grading.index', [
            'exam' => $exam,
            'attempts' => $pagedAttempts,
            'attemptsByStudent' => $attemptsByStudent,
        ]);
    }

    /**
     * Show the grading form for a single attempt
     */
    public function show($attemptId)
    {
        $attempt = ExamAttempt::with([
            'exam.questions' => function($q) {
                $q->where('question_type', 'theory');
            },
            'student.user',
            'theoryGrades',
        ])->findOrFail($attemptId);

      

        $answers = $attempt->answers ?? [];
        $grades = $attempt->theoryGrades->keyBy('question_id');

        return view('admin.theory-grading.show', compact('attempt', 'answers', 'grades'));
    }

    /**
     * Save the theory grades for an attempt
     */
    public function store(Request $request, $attemptId)
    {
        $attempt = ExamAttempt::with(['exam.questions', 'student'])
            ->findOrFail($attemptId);


        $validated = $request->validate([
            'scores' => 'required|array',
            'scores.*' => 'nullable|numeric|min:0',
            'comments' => 'nullable|array',
            'comments.*' => 'nullable|string|max:500',
        ]);

        $theoryQuestions = $attempt->exam->questions->where('question_type', 'theory');

        foreach ($theoryQuestions as $question) {
            $qid = $question->id;
            $score = $validated['scores'][$qid] ?? null;
            if ($score === null) continue;

            // Cap at question max score
            $score = min((float) $score, (float) $question->score);

            TheoryGrade::updateOrCreate(
                ['exam_attempt_id' => $attempt->id, 'question_id' => $qid],
                [
                    'graded_by' => Auth::id(),
                    'score' => $score,
                    'max_score' => $question->score,
                    'comment' => $validated['comments'][$qid] ?? null,
                    'graded_at' => now(),
                ]
            );
        }

        // Recompute combined score
        $this->recomputeResult($attempt);

        return redirect()->route('admin.theory-grading.show', $attempt->id)
            ->with('success', 'Theory grades saved. Total score updated.');
    }

    /**
     * Recompute the final score and update the Result record
     */
    private function recomputeResult(ExamAttempt $attempt): void
    {
        $answers = $attempt->answers ?? [];
        $questions = $attempt->exam->questions;
        $theoryGrades = TheoryGrade::where('exam_attempt_id', $attempt->id)
            ->get()->keyBy('question_id');

        $objectiveScore = 0;
        $theoryScore = 0;

        foreach ($questions as $question) {
            if ($question->question_type === 'theory') {
                $grade = $theoryGrades->get($question->id);
                $theoryScore += $grade ? (float) $grade->score : 0;
            } else {
                if (isset($answers[$question->id])
                    && trim($answers[$question->id]) === trim($question->correct_answer)) {
                    $objectiveScore += (float) $question->score;
                }
            }
        }

        $totalScore = $objectiveScore + $theoryScore;
        $maxScore = $questions->sum('score');
        $percentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0;

        // Update attempt
        $attempt->update(['score' => $totalScore]);

        // Update or create result
        Result::updateOrCreate(
            [
                'student_id' => $attempt->student_id,
                'exam_id' => $attempt->exam_id,
            ],
            [
                'subject_id' => $attempt->exam->subject_id,
                'assessment_type' => $attempt->exam->assessment_type,
                'score' => $totalScore,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'grade' => null, // Grades are derived dynamically in the Result model accessor
                'remarks' => 'Graded',
                'assessment_date' => $attempt->completed_at ?? now(),
                'term' => $attempt->exam->term,
                'academic_year' => $attempt->exam->academic_year,
            ]
        );
    }
}