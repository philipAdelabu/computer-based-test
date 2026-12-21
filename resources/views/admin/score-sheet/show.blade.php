@extends('layouts.app')

@section('title', 'Score Sheet - ' . $class->name)

@section('sidebar')
    @include('teacher.partials.sidebar')
@endsection

@section('page-title', 'Score Sheet: ' . $class->name)

@section('content')
<style>
    .sheet-wrapper {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .sheet-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 2px solid #1e40af;
        padding-bottom: 12px;
        margin-bottom: 15px;
    }
    .sheet-school-name {
        font-size: 1.3rem;
        font-weight: 700;
        color: #1e40af;
    }
    .sheet-meta { font-size: 0.85rem; color: #555; }

    /* ============ TABLE ============ */
    .score-sheet-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        max-width: 100%;
    }
    .score-sheet-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.78rem;
        min-width: max-content;
    }
    .score-sheet-table th {
        background: #1e40af;
        color: white;
        padding: 6px 4px;
        text-align: center;
        border: 1px solid #ccc;
        font-weight: 600;
        font-size: 0.72rem;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .score-sheet-table th.th-name {
        text-align: left;
        padding-left: 10px;
        min-width: 180px;
        position: sticky;
        left: 0;
        background: #1e40af;
        z-index: 20;
    }
    .score-sheet-table th.th-sn {
        width: 40px;
        position: sticky;
        left: 0;
        background: #1e40af;
        z-index: 21;
    }
    .score-sheet-table td {
        border: 1px solid #ddd;
        padding: 4px 6px;
        text-align: center;
        vertical-align: middle;
    }
    .score-sheet-table td.td-sn {
        position: sticky;
        left: 0;
        background: white;
        z-index: 15;
        font-weight: 600;
    }
    .score-sheet-table td.td-name {
        text-align: left;
        font-weight: 600;
        font-size: 0.78rem;
        position: sticky;
        left: 40px;
        background: white;
        z-index: 15;
    }
    .score-sheet-table tbody tr:nth-child(even) td.td-sn,
    .score-sheet-table tbody tr:nth-child(even) td.td-name {
        background: #f8f9fc;
    }
    .score-sheet-table tbody tr:hover td.td-sn,
    .score-sheet-table tbody tr:hover td.td-name {
        background: #e9f3ff;
    }

    /* Summary columns */
    .summary-cell { background: #eef3ff !important; font-weight: 700; }
    .summary-cell.total { color: #1e40af; }
    .summary-cell.average { color: #198754; }
    .summary-cell.position { color: #b02a37; }

    /* Compact mode */
    .compact-mode .score-sheet-table td,
    .compact-mode .score-sheet-table th {
        padding: 3px 4px;
        font-size: 0.7rem;
    }
    .compact-mode .score-sheet-table th.th-name { min-width: 140px; }
    .compact-mode .score-sheet-table td.td-name { font-size: 0.72rem; }

    /* Grade badge */
    .grade-badge {
        display: inline-block;
        padding: 1px 5px;
        border-radius: 3px;
        font-size: 0.65rem;
        font-weight: 700;
        color: white;
    }
    .grade-A { background: #198754; }
    .grade-B { background: #0d6efd; }
    .grade-C { background: #0dcaf0; color: #000; }
    .grade-D { background: #ffc107; color: #000; }
    .grade-E { background: #fd7e14; }
    .grade-F { background: #dc3545; }

    .footer-row td {
        background: #f1f5ff;
        font-weight: 700;
        border-top: 2px solid #1e40af;
    }

    /* ============ PRINT MODES ============ */
    @media print {
        .navbar, .sidebar, .no-print, .page-header { display: none !important; }
        .sheet-wrapper { padding: 0; box-shadow: none; }
        body { padding: 0 !important; }

        /* Default: A4 landscape with all subjects on one page (scrollable not applicable) */
        @page { size: A4 landscape; margin: 5mm; }

        .score-sheet-scroll {
            overflow: visible !important;
            max-width: none !important;
        }
        .score-sheet-table {
            font-size: 0.6rem !important;
            min-width: 0 !important;
            width: 100% !important;
            page-break-inside: auto;
        }
        .score-sheet-table th,
        .score-sheet-table td {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Auto-split: when table is too wide, allow page break inside */
        .auto-split-print .score-sheet-table {
            page-break-inside: auto;
        }
        .auto-split-print .score-sheet-table thead {
            display: table-header-group;
        }
        .auto-split-print .score-sheet-table tfoot {
            display: table-footer-group;
        }
    }
</style>

<!-- ============ ACTION BAR ============ -->
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div>
        <a href="{{ route('teacher.score-sheet.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
        <button onclick="window.print()" class="btn btn-primary">
            <i class="bi bi-printer"></i> Print Sheet
        </button>
        <span class="badge bg-info ms-2">
            {{ $displayMode === 'compact' ? 'Compact Mode' : 'Detailed Mode' }}
        </span>
    </div>
    <div class="text-muted small">
        <i class="bi bi-info-circle"></i>
        {{ count($matrix) }} students | {{ $subjects->count() }} subjects | 
        {{ $isAllTerms ? 'Full Session' : $term }}
    </div>
</div>

<!-- ============ SHEET ============ -->
<div class="sheet-wrapper {{ $displayMode === 'compact' ? 'compact-mode' : '' }} {{ $autoSplitPrint ? 'auto-split-print' : '' }}">
    <div class="sheet-header">
        <div>
            <div class="sheet-school-name">{{ \App\Helpers\SettingHelper::schoolName() }}</div>
            <div class="sheet-meta">
                <strong>Class:</strong> {{ $class->name }} |
                <strong>Class Teacher:</strong> {{ $class->classTeacher->name ?? 'N/A' }} |
                <strong>Term:</strong> {{ $term }} |
                <strong>Year:</strong> {{ $year }}
            </div>
        </div>
        <div class="text-end sheet-meta">
            <div><strong>Generated:</strong> {{ now()->format('M d, Y') }}</div>
            <div><strong>Total Students:</strong> {{ count($matrix) }}</div>
        </div>
    </div>

    <div class="score-sheet-scroll">
        <table class="score-sheet-table">
            <thead>
                <tr>
                    <th class="th-sn">SN</th>
                    <th class="th-name">Student Name</th>
                    @foreach($subjects as $subject)
                        @if($displayMode === 'compact')
                            <th>{{ \Illuminate\Support\Str::limit($subject->name, 10) }}<br><small>Total</small></th>
                        @else
                            @if($isAllTerms)
                                <th colspan="3">{{ \Illuminate\Support\Str::limit($subject->name, 12) }}</th>
                            @else
                                <th colspan="3">{{ \Illuminate\Support\Str::limit($subject->name, 12) }}</th>
                            @endif
                        @endif
                    @endforeach
                    <th>Total<br>CA</th>
                    <th>Total<br>Exam</th>
                    <th>Total<br>Score</th>
                    <th>Avg<br>(%)</th>
                   <!-- <th>Pos</th> -->
                    <th>Grade</th>
                </tr>
                @if($displayMode !== 'compact')
                    <tr>
                        <th colspan="2"></th>
                        @foreach($subjects as $subject)
                            @if($isAllTerms)
                                <th>1st</th>
                                <th>2nd</th>
                                <th>3rd</th>
                            @else
                                <th>CA</th>
                                <th>EXAM</th>
                                <th>TOTAL</th>
                            @endif
                        @endforeach
                        <th colspan="5"></th>
                    </tr>
                @endif
            </thead>
           <tbody>
                @foreach($matrix as $index => $row)
                    @php $rc = $row['rc']; @endphp
                    <tr>
                        <td class="td-sn">{{ $index + 1 }}</td>
                        <td class="td-name">
                            <a href="{{ route('teacher.score-sheet.student', [
                                'studentId' => $row['student']->id,
                                'term' => $term,
                                'academic_year' => $year,
                            ]) }}" class="text-primary text-decoration-none fw-bold">
                                {{ $row['student']->user->name }}
                            </a>
                        </td>

                          @foreach($subjects as $subject)
                                @php $sc = $row['scores'][$subject->id] ?? null; @endphp

                                @if($displayMode === 'compact')
                                    {{-- existing compact column --}}
                                @else
                                    @php
                                        $attempted = $sc['attempted'] ?? false;
                                        $ts = $sc['term_scores'] ?? [];
                                    @endphp
                                    @if($isAllTerms)
                                        @php
                                            $t1 = $ts['first']['total'] ?? null;
                                            $t2 = $ts['second']['total'] ?? null;
                                            $t3 = $ts['third']['total'] ?? null;
                                        @endphp
                                        <td>{{ $t1 !== null ? number_format($t1, 0) : '—' }}</td>
                                        <td>{{ $t2 !== null ? number_format($t2, 0) : '—' }}</td>
                                        <td><strong>{{ $t3 !== null ? number_format($t3, 0) : '—' }}</strong></td>
                                    @else
                                        <td>
                                            @if($attempted)
                                                <span class="ca">{{ number_format($sc['test_score'] ?? 0, 0) }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($attempted)
                                                <span class="exam">{{ number_format($sc['exam_score'] ?? 0, 0) }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($attempted && isset($sc['total']))
                                                <strong>{{ number_format($sc['total'], 0) }}</strong>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    @endif
                                @endif
                            @endforeach

                        <!-- In the tbody -->
                        <td class="summary-cell">{{ number_format($rc->total_test_score ?? 0, 0) }}</td>
                        <td class="summary-cell">{{ number_format($rc->total_exam_score ?? 0, 0) }}</td>

                        <!-- Session Total -->
                        <td class="summary-cell total">
                            {{ number_format($row['session_total'], 0) }}
                            <br>
                            <small class="text-muted">/{{ number_format($row['session_max'], 0) }}</small>
                        </td>
                        
                        <!-- Session Average -->
                        <td class="summary-cell average">
                            {{ number_format($row['session_percentage'], 1) }}%
                        </td>
                        
                        <!-- Position -->
                       <!-- <td class="summary-cell position">
                            #{{ $row['position'] ?? 'N/A' }}
                        </td>  -->
                        
                    
                        <<!-- Overall Grade -->
                        <td class="summary-cell grade">
                            @if($isAllTerms)
                                @php
                                    $gradingScale = \App\Models\GradingScale::getDefault();
                                    $sessionGrade = $gradingScale ? $gradingScale->getGradeLetter($row['session_percentage']) : '—';
                                @endphp
                                <span class="grade-badge grade-{{ $sessionGrade }}">{{ $sessionGrade }}</span>
                            @else
                                <span class="grade-badge grade-{{ $rc->grade }}">{{ $rc->grade }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
          <tfoot>
            <tr class="footer-row">
                <td colspan="2" class="text-start">Class Average (Per Subject %)</td>
                @foreach($subjects as $subject)
                    @if($displayMode === 'compact')
                        <td>
                            {{ $subjectAverages[$subject->id] !== null ? number_format($subjectAverages[$subject->id], 0) . '%' : '—' }}
                        </td>
                    @else
                        @if($isAllTerms)
                            <td colspan="3">
                                {{ $subjectAverages[$subject->id] !== null ? number_format($subjectAverages[$subject->id], 1) . '%' : '—' }}
                            </td>
                        @else
                            <td colspan="3">
                                {{ $subjectAverages[$subject->id] !== null ? number_format($subjectAverages[$subject->id], 1) . '%' : '—' }}
                            </td>
                        @endif
                    @endif
                @endforeach
                <td colspan="5"></td>
            </tr>
        </tfoot>
        </table>
    </div>
</div>
@endsection