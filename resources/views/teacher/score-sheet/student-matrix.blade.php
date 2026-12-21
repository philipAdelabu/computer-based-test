@extends('layouts.app')

@section('title', 'Score Matrix - ' . $student->user->name)

@section('sidebar')
    @include('teacher.partials.sidebar')
@endsection

@section('page-title', 'Student Score Matrix')

@section('content')
<style>
    .matrix-wrapper {
        background: white;
        padding: 16px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .matrix-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .matrix-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8rem;
        min-width: max-content;
    }
    .matrix-table th {
        background: #1e40af;
        color: white;
        padding: 8px 6px;
        text-align: center;
        border: 1px solid #ccc;
        font-weight: 600;
        font-size: 0.72rem;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .matrix-table th.sticky-left {
        position: sticky;
        left: 0;
        background: #1e40af;
        z-index: 20;
        min-width: 120px;
        text-align: left;
        padding-left: 12px;
    }
    .matrix-table td {
        border: 1px solid #ddd;
        padding: 6px 6px;
        text-align: center;
        vertical-align: middle;
    }
    .matrix-table td.sticky-left {
        position: sticky;
        left: 0;
        background: white;
        z-index: 15;
        text-align: left;
        font-weight: 600;
        font-size: 0.78rem;
        padding-left: 12px;
    }
    .matrix-table tbody tr:nth-child(even) td.sticky-left {
        background: #f8f9fc;
    }
    .matrix-table .slot-type-badge {
        font-size: 0.6rem;
        padding: 1px 5px;
        border-radius: 3px;
        margin-left: 4px;
        font-weight: 600;
    }
    .slot-test { background: #0dcaf0; color: #000; }
    .slot-exam { background: #6f42c1; color: white; }

    .summary-row td {
        background: #eef3ff !important;
        font-weight: 700;
        border-top: 2px solid #1e40af;
    }
    .summary-row td.sticky-left {
        background: #dce7ff !important;
        color: #1e40af;
    }
    .ca-total { color: #0d6efd; }
    .exam-total { color: #6f42c1; }
    .grand-total { color: #198754; font-size: 0.9rem; }

    @media print {
        .navbar, .sidebar, .no-print, .page-header { display: none !important; }
        .matrix-wrapper { box-shadow: none; padding: 0; }
        .matrix-scroll { overflow: visible; }
        .matrix-table { font-size: 0.62rem; }
        .matrix-table th, .matrix-table td {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            padding: 3px 2px;
        }
        @page { size: A4 landscape; margin: 5mm; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div>
        <a href="{{ route('teacher.score-sheet.student', [
                'studentId' => $student->id,
                'term' => $term,
                'academic_year' => $year,
            ]) }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Detail View
        </a>
        <button onclick="window.print()" class="btn btn-primary">
            <i class="bi bi-printer"></i> Print Matrix
        </button>
    </div>
    <div class="text-end small text-muted">
        <strong>{{ $student->user->name }}</strong><br>
        {{ $student->admission_number }} | {{ $student->class->name ?? '' }} |
        {{ $isAllTerms ? 'All Terms' : $term }} — {{ $year }}
    </div>
</div>

<div class="matrix-wrapper">
    <div class="matrix-scroll">
        <table class="matrix-table">
            <thead>
                <tr>
                    <th class="sticky-left">Assessment</th>
                    <th>Type</th>
                    @foreach($subjects as $subject)
                        <th>
                            {{ \Illuminate\Support\Str::limit($subject->name, 10) }}
                            <br>
                            <small style="opacity:0.8;">{{ $subject->code }}</small>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $key => $row)
                    <tr>
                        <td class="sticky-left">
                            {{ $row['label'] }}
                            <br>
                            <small class="text-muted">{{ $row['term'] }}</small>
                        </td>
                        <td>
                            <span class="slot-type-badge {{ $row['type'] === 'Test' ? 'slot-test' : 'slot-exam' }}">
                                {{ $row['type'] }}
                            </span>
                        </td>
                        @foreach($subjects as $subject)
                            @php
                                $cell = $row['scores'][$subject->id] ?? null;
                            @endphp
                            <td>
                                @if($cell && $cell['attempted'])
                                    <strong>{{ number_format($cell['score'] ?? 0, 1) }}</strong>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 2 + $subjects->count() }}" class="text-center text-muted py-4">
                            No assessment data available for this student.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="summary-row">
                    <td class="sticky-left" colspan="2">CA Total</td>
                    @foreach($subjects as $subject)
                        <td class="ca-total">{{ number_format($caTotals[$subject->id] ?? 0, 1) }}</td>
                    @endforeach
                </tr>
                <tr class="summary-row">
                    <td class="sticky-left" colspan="2">Exam Total</td>
                    @foreach($subjects as $subject)
                        <td class="exam-total">{{ number_format($examTotals[$subject->id] ?? 0, 1) }}</td>
                    @endforeach
                </tr>
                <tr class="summary-row">
                    <td class="sticky-left" colspan="2"><strong>Grand Total</strong></td>
                    @foreach($subjects as $subject)
                        <td class="grand-total"><strong>{{ number_format($grandTotals[$subject->id] ?? 0, 1) }}</strong></td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection