@extends('layouts.app')

@section('title', 'Score Sheet - ' . $student->user->name)

@section('sidebar')
    @include('teacher.partials.sidebar')
@endsection

@section('page-title', 'Student Score Breakdown')

@section('content')
<style>
    .detail-card {
        border: 1px solid #e3e6f0;
        border-radius: 8px;
        background: white;
        margin-bottom: 20px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.04);
    }
    .detail-header {
        background: #1e40af;
        color: white;
        padding: 10px 14px;
        border-radius: 8px 8px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .slot-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.85rem;
    }
    .slot-table th, .slot-table td {
        padding: 6px 10px;
        border: 1px solid #ddd;
        text-align: left;
    }
    .slot-table th {
        background: #f1f5ff;
        font-weight: 600;
        font-size: 0.78rem;
        text-transform: uppercase;
    }
    .slot-table td.num { text-align: right; font-weight: 600; }
    .summary-row td {
        background: #eef3ff;
        font-weight: 700;
    }
    .summary-row .ca { color: #0d6efd; }
    .summary-row .exam { color: #6f42c1; }
    .summary-row .total { color: #198754; font-size: 1rem; }

    @media print {
        .navbar, .sidebar, .no-print { display: none !important; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div>
        <a href="{{ url()->previous() }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Score Sheet
        </a>

        <a href="{{ route('teacher.score-sheet.student.matrix', [
                'studentId' => $student->id,
                'term' => $term,
                'academic_year' => $year,
            ]) }}" class="btn btn-success">
            <i class="bi bi-grid-3x3-gap"></i> Single-Table View
        </a>

        <button onclick="window.print()" class="btn btn-primary">
            <i class="bi bi-printer"></i> Print
        </button>


    </div>
    <div class="text-end small text-muted">
        <strong>{{ $student->user->name }}</strong><br>
        {{ $student->admission_number }} | {{ $student->class->name ?? '' }}
    </div>
</div>

@php
    $grandTotal = 0;
    $grandCA = 0;
    $grandExam = 0;
@endphp

@forelse($breakdown as $subjectId => $data)
    @php
        $subject = $data['subject'];
        $slots = $data['slots'];
        $grandCA += $slots['ca_total'];
        $grandExam += $slots['exam_total'];
        $grandTotal += $slots['total'];
    @endphp

    <div class="detail-card">
        <div class="detail-header">
            <div>
                <strong>{{ $subject->name }}</strong>
                <small class="ms-2 opacity-75">({{ $subject->code }})</small>
            </div>
            <span class="badge bg-light text-dark">
                Total: {{ number_format($slots['total'], 1) }}
            </span>
        </div>
        <div class="p-0">
            <table class="slot-table">
                <thead>
                    <tr>
                        <th>Assessment</th>
                        <th class="text-center">Term</th>
                        <th class="text-center">Raw Score</th>
                        <th class="text-center">Max</th>
                        <th class="text-center">Scaled</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- TESTS / CA --}}
                    @forelse($slots['tests'] as $slot)
                        <tr>
                            <td> {{ $slot['type'] }} | 📝 {{ $slot['title'] }}</td>
                            <td class="text-center">{{ $slot['term'] }}</td>
                            <td class="num">
                                {{ $slot['attempted'] ? number_format($slot['raw_score'], 1) : '—' }} 
                            </td>
                            <td class="num">{{ $slot['raw_total'] ?? '—' }}</td>
                            <td class="num">
                                {{ $slot['attempted'] ? number_format($slot['scaled_score'], 1) : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-muted text-center">
                                No tests for this subject
                            </td>
                        </tr>
                    @endforelse

                    {{-- EXAMS --}}
                    @forelse($slots['exams'] as $slot)
                        <tr>
                            <td> {{ $slot['type'] }} | 📋 {{ $slot['title'] }}</td>
                            <td class="text-center">{{ $slot['term'] }}</td>
                            <td class="num">
                                {{ $slot['attempted'] ? number_format($slot['raw_score'], 1) : '—' }}
                            </td>
                            <td class="num">{{ $slot['raw_total'] ?? '—' }}</td>
                            <td class="num">
                                {{ $slot['attempted'] ? number_format($slot['scaled_score'], 1) : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-muted text-center">
                                No exams for this subject
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="summary-row">
                        <td colspan="4" class="text-end">CA Total:</td>
                        <td class="num ca">{{ number_format($slots['ca_total'], 1) }}</td>
                    </tr>
                    <tr class="summary-row">
                        <td colspan="4" class="text-end">Exam Total:</td>
                        <td class="num exam">{{ number_format($slots['exam_total'], 1) }}</td>
                    </tr>
                    <tr class="summary-row">
                        <td colspan="4" class="text-end">CA + Exam:</td>
                        <td class="num total">{{ number_format($slots['total'], 1) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@empty
    <div class="alert alert-warning">
        No report card data found for this student in the selected term/year.
    </div>
@endforelse

@if(count($breakdown) > 0)
    <div class="detail-card">
        <div class="detail-header">
            <strong>Overall Summary</strong>
        </div>
        <table class="slot-table">
            <tfoot>
                <tr class="summary-row">
                    <td class="text-end" colspan="4">Total CA (All Subjects):</td>
                    <td class="num ca">{{ number_format($grandCA, 1) }}</td>
                </tr>
                <tr class="summary-row">
                    <td class="text-end" colspan="4">Total Exam (All Subjects):</td>
                    <td class="num exam">{{ number_format($grandExam, 1) }}</td>
                </tr>
                <tr class="summary-row">
                    <td class="text-end" colspan="4"><strong>Grand Total:</strong></td>
                    <td class="num total">{{ number_format($grandTotal, 1) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
@endif

@endsection