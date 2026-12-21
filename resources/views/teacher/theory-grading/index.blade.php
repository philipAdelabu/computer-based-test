
@extends('layouts.app')

@section('title', 'Theory Grading')

@section('sidebar')
    @include('teacher.partials.sidebar')
@endsection

@section('page-title', 'Theory Grading')

@section('content')
<div class="card mb-4">
    <div class="card-header bg-white">
        <h6 class="mb-0">
            <i class="bi bi-pencil-square text-primary"></i>
            {{ $exam->title }}
            <small class="text-muted ms-2">({{ $exam->subject->name }})</small>
        </h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Submitted</th>
                        <th>Theory Questions</th>
                        <th>Grading Status</th>
                        <th>Score (Theory)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attempts as $attempt)
                        @php
                            $theoryCount = $attempt->exam->questions->where('question_type', 'theory')->count();
                            $gradedCount = $attempt->theoryGrades->count();
                            $fullyGraded = $theoryCount > 0 && $gradedCount === $theoryCount;
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $attempt->student->user->name }}</strong>
                                <br>
                                <small class="text-muted">{{ $attempt->student->admission_number }}</small>
                            </td>
                            <td>{{ $attempt->completed_at?->format('M d, Y H:i') ?? 'N/A' }}</td>
                        
    
                            <td>
                                <span class="badge bg-info">{{ $theoryCount }} theory</span>
                            </td>
                            <td>
                                @if($theoryCount === 0)
                                    <span class="badge bg-secondary">Objective Only</span>
                                @elseif($fullyGraded)
                                    <span class="badge bg-success">Graded ({{ $gradedCount }}/{{ $theoryCount }})</span>
                                @else
                                    <span class="badge bg-warning text-dark">
                                        Pending ({{ $gradedCount }}/{{ $theoryCount }})
                                    </span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $attempt->score ?? 0 }}</strong>
                                <small class="text-muted">/{{ $attempt->exam->questions->sum('score') }}</small>
                            </td>
                            <td>
                                <a href="{{ route('teacher.theory-grading.show', $attempt->id) }}"
                                   class="btn btn-sm btn-primary">
                                    <i class="bi bi-pencil"></i> Grade
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <p class="text-muted">No submitted attempts yet.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white">{{ $attempts->links() }}</div>
</div>
@endsection