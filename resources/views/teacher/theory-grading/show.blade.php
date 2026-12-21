@extends('layouts.app')

@section('title', 'Grade Theory')

@section('sidebar')
    @include('teacher.partials.sidebar')
@endsection

@section('page-title', 'Grade Theory')

@section('content')
<div class="card mb-4">
    <div class="card-header bg-white">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h6 class="mb-0">{{ $attempt->student->user->name }}</h6>
                <small class="text-muted">
                    {{ $attempt->exam->title }} | {{ $attempt->exam->subject->name }}
                </small>
            </div>
            <a href="{{ route('teacher.theory-grading.index', $attempt->exam_id) }}" class="btn btn-sm btn-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>

             @if($attempt->exam->questions->where('question_type', 'theory')->count() > 0)
                <a href="{{ route('teacher.theory-grading.index', $attempt->exam->id) }}"
                class="btn btn-warning btn-sm">
                    <i class="bi bi-pencil-square"></i> Grade Theory
                    <span class="badge bg-dark ms-1">
                        {{ $attempt->exam->attempts->where('status', 'submitted')->count() }}
                    </span>
                </a>
            @endif

        </div>
    </div>
</div>

<form action="{{ route('teacher.theory-grading.store', $attempt->id) }}" method="POST">
    @csrf
    @php
        $theoryQuestions = $attempt->exam->questions->where('question_type', 'theory');
    @endphp

    @foreach($theoryQuestions as $index => $question)
        @php
            $answer = $answers[$question->id] ?? '';
            $existingGrade = $grades->get($question->id);
        @endphp
        <div class="card mb-3">
            <div class="card-header bg-light">
                <strong>Theory Q{{ $index + 1 }}</strong>
                <span class="badge bg-info ms-2">{{ $question->score }} marks</span>
            </div>
            <div class="card-body">
                <div class="mb-3 p-3 bg-white border rounded">
                    <div class="text-muted small mb-1">Question:</div>
                    <div>{!! \Purifier::clean($question->question_text) !!}</div>
                </div>

                <div class="mb-3 p-3 bg-light rounded">
                    <div class="text-muted small mb-1">Student's Answer:</div>
                    <div style="white-space: pre-wrap;">{{ $answer ?: 'No answer provided.' }}</div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">
                            Awarded Score <span class="text-danger">*</span>
                        </label>
                        <input type="number"
                               name="scores[{{ $question->id }}]"
                               class="form-control"
                               value="{{ $existingGrade->score ?? '' }}"
                               min="0"
                               max="{{ $question->score }}"
                               step="0.5"
                               required>
                        <small class="text-muted"><b class="text-danger">Max: {{ $question->score }}</b></small>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Comment (optional)</label>
                        <input type="text"
                               name="comments[{{ $question->id }}]"
                               class="form-control"
                               value="{{ $existingGrade->comment ?? '' }}"
                               placeholder="Optional comment">
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="text-center mt-4">
        <button type="submit" class="btn btn-primary px-5">
            <i class="bi bi-save"></i> Save Theory Grades
        </button>
        <a href="{{ route('teacher.theory-grading.index', $attempt->exam_id) }}" class="btn btn-secondary px-5">
            Cancel
        </a>
    </div>
</form>
@endsection