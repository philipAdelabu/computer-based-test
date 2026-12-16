<!-- resources/views/admin/score-sheet/index.blade.php -->
@extends('layouts.app')

@section('title', 'Student Scores Sheet')

@section('sidebar')
    @include('admin.partials.sidebar')
@endsection

@section('page-title', 'Student Scores Sheet')

@section('content')
<div class="row">
    <div class="col-lg-6 mx-auto">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0">
                    <i class="bi bi-table text-primary"></i> 
                    Generate Master Score Sheet
                </h6>
            </div>
            <div class="card-body">
                <div class="alert alert-info small">
                    <i class="bi bi-info-circle"></i> 
                    This will generate a broadsheet containing all students' CA, Exam, Total, Grade, and Remark across all subjects for the selected term. Make sure you have generated the report cards first.
                </div>

                <form action="{{ route('admin.score-sheet.generate') }}" method="POST">
                    @csrf
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
                        <select name="class_id" class="form-select" required>
                            <option value="">-- Select Class --</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Term <span class="text-danger">*</span></label>
                            <select name="term" class="form-select" required>
                                <option value="First Term">First Term</option>
                                <option value="Second Term">Second Term</option>
                                <option value="Third Term">Third Term</option>
                                <option value="All Terms (Full Session)">All Terms (Full Session)</option> 
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Academic Year <span class="text-danger">*</span></label>
                            <input type="number" name="academic_year" class="form-control" 
                                   value="{{ date('Y') }}" min="2020" max="2100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Display Mode</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="display_mode" id="modeDetailed" value="detailed" checked>
                                <label class="form-check-label" for="modeDetailed">
                                    <strong>Detailed</strong> — Show CA & Exam per subject (wider, fewer subjects per page)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="display_mode" id="modeCompact" value="compact">
                                <label class="form-check-label" for="modeCompact">
                                    <strong>Compact</strong> — Show Total & Grade only per subject (fits 15+ subjects)
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Print Pagination</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="auto_split_print" id="autoSplitPrint" value="1" checked>
                                <label class="form-check-label" for="autoSplitPrint">
                                    <strong>Auto-split into multiple pages when printing</strong>
                                    <br>
                                    <small class="text-muted">If subjects exceed the page width, split them into pages automatically.</small>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-primary px-5">
                            <i class="bi bi-file-earmark-bar-graph"></i> Generate Sheet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection