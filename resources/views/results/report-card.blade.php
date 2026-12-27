@extends('layouts.app')

@section('title', $reportCard ? 'Report Card — ' . $reportCard['admission_number'] : 'Student Report Card — School Exam Result Portal')

@section('content')
    <div class="page-header no-print">
        <div>
            <h1 class="page-title">Student Report Card</h1>
            <p class="page-desc">Consolidated, print-ready statement of marks with subject breakdown, aggregate percentage, and final result.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('results.index') }}" class="btn btn-secondary">&larr; All Results</a>
            @if ($reportCard !== null)
                <button type="button" class="btn btn-primary" onclick="window.print()">Print Report Card</button>
            @endif
        </div>
    </div>

    <section class="card no-print" style="margin-bottom: 1.25rem;">
        <div class="card-body">
            <form method="GET" action="{{ route('results.report-card') }}" class="filter-grid">
                <div class="form-group">
                    <label for="report-admission">Student / Admission Number</label>
                    <input
                        id="report-admission"
                        type="text"
                        name="admission_number"
                        value="{{ $admissionNumber }}"
                        placeholder="e.g. ADM-2026-101"
                        class="form-control"
                        required
                    >
                </div>

                @if ($reportCard !== null && count($reportCard['available_exams']) > 0)
                    <div class="form-group">
                        <label for="report-exam">Filter by Exam (Optional)</label>
                        <select id="report-exam" name="exam_name" class="form-control">
                            <option value="">All Exams</option>
                            @foreach ($reportCard['available_exams'] as $exam)
                                <option value="{{ $exam }}" @selected(strcasecmp($examName, $exam) === 0)>
                                    {{ $exam }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Load Report Card</button>
                </div>
            </form>
        </div>
    </section>

    @if ($admissionNumber !== '' && $reportCard === null)
        <div class="card">
            <div class="empty-state">
                <h3>No records found for "{{ $admissionNumber }}"</h3>
                <p>Check the admission number or record a new examination result for this student.</p>
                <a href="{{ route('results.create') }}" class="btn btn-primary" style="margin-top: 0.75rem;">
                    + Add Result Record
                </a>
            </div>
        </div>
    @elseif ($reportCard !== null)
        @php
            $passedSubjects = count(array_filter($reportCard['records'], static fn (array $item): bool => ($item['result'] ?? '') === 'Pass'));
            $failedSubjects = count($reportCard['records']) - $passedSubjects;
            $isPass = $reportCard['overall_result'] === 'Pass';
        @endphp

        <article class="report-sheet" aria-label="Official Student Report Card">
            <div class="report-banner">
                <div class="report-brand">
                    <span class="report-emblem" aria-hidden="true">SR</span>
                    <div>
                        <div class="report-school-name">School Exam Result Portal</div>
                        <div class="report-doc-subtitle">Official Academic Statement of Marks &amp; Grade Card</div>
                    </div>
                </div>
                <div class="report-banner-right">
                    <div class="report-exam-pill">{{ $reportCard['selected_exam'] ?? 'All Examinations' }}</div>
                    <div class="report-issue-date">Issued: {{ now()->format('d M Y') }}</div>
                </div>
            </div>

            <div class="report-body">
                <div class="report-meta-grid">
                    <div class="report-meta-item">
                        <span class="report-meta-label">Admission Number</span>
                        <span class="report-meta-value">{{ $reportCard['admission_number'] }}</span>
                    </div>
                    <div class="report-meta-item">
                        <span class="report-meta-label">Student Name</span>
                        <span class="report-meta-value">{{ $reportCard['student_name'] ?? 'Not specified' }}</span>
                    </div>
                    <div class="report-meta-item">
                        <span class="report-meta-label">Class</span>
                        <span class="report-meta-value">{{ $reportCard['class_name'] ?? 'N/A' }}</span>
                    </div>
                    <div class="report-meta-item">
                        <span class="report-meta-label">Total Subjects</span>
                        <span class="report-meta-value">
                            {{ count($reportCard['records']) }}
                            <span class="report-meta-sub">({{ $passedSubjects }} Pass &middot; {{ $failedSubjects }} Fail)</span>
                        </span>
                    </div>
                </div>

                <div class="report-summary-strip">
                    <div class="report-summary-box">
                        <span class="report-summary-label">Total Marks</span>
                        <div class="report-summary-value">
                            {{ rtrim(rtrim(number_format((float) $reportCard['total_marks_obtained'], 2, '.', ''), '0'), '.') }}
                            <span class="report-summary-muted">/ {{ rtrim(rtrim(number_format((float) $reportCard['total_maximum_marks'], 2, '.', ''), '0'), '.') }}</span>
                        </div>
                    </div>
                    <div class="report-summary-box">
                        <span class="report-summary-label">Aggregate Percentage</span>
                        <div class="report-summary-value">{{ number_format((float) $reportCard['overall_percentage'], 2) }}%</div>
                        <div class="progress-track" style="width: 100%; margin-top: 0.45rem;">
                            <div
                                class="progress-fill {{ ! $isPass ? 'is-fail' : '' }}"
                                style="width: {{ min(100, max(0, (float) $reportCard['overall_percentage'])) }}%;"
                            ></div>
                        </div>
                    </div>
                    <div class="report-summary-box">
                        <span class="report-summary-label">Overall Grade</span>
                        <div style="margin-top: 0.25rem;">
                            <span class="badge badge-grade report-big-badge">{{ $reportCard['overall_grade'] }}</span>
                        </div>
                    </div>
                    <div class="report-summary-box {{ $isPass ? 'is-pass' : 'is-fail' }}">
                        <span class="report-summary-label">Final Result</span>
                        <div style="margin-top: 0.25rem;">
                            <span class="badge {{ $isPass ? 'badge-pass' : 'badge-fail' }} report-big-badge">
                                {{ strtoupper($reportCard['overall_result']) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="report-table-wrap">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="col-center" style="width: 44px;">#</th>
                                <th>Subject</th>
                                <th>Exam</th>
                                <th>Date</th>
                                <th class="col-num">Obtained</th>
                                <th class="col-num">Max</th>
                                <th class="col-num">Percentage</th>
                                <th class="col-center">Grade</th>
                                <th class="col-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reportCard['records'] as $index => $item)
                                <tr>
                                    <td class="col-center report-muted">{{ $index + 1 }}</td>
                                    <td>
                                        <strong>{{ $item['subject'] }}</strong>
                                        @if (! empty($item['remarks']))
                                            <div class="report-remark">{{ $item['remarks'] }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $item['exam_name'] }}</td>
                                    <td class="report-muted report-nowrap">{{ $item['exam_date'] }}</td>
                                    <td class="col-num"><strong>{{ rtrim(rtrim(number_format((float) $item['marks_obtained'], 2, '.', ''), '0'), '.') }}</strong></td>
                                    <td class="col-num report-muted">{{ rtrim(rtrim(number_format((float) $item['maximum_marks'], 2, '.', ''), '0'), '.') }}</td>
                                    <td class="col-num">
                                        <span style="font-weight: 700;">{{ number_format((float) $item['percentage'], 2) }}%</span>
                                        <div class="progress-track report-mini-bar">
                                            <div
                                                class="progress-fill {{ $item['result'] === 'Fail' ? 'is-fail' : '' }}"
                                                style="width: {{ min(100, max(0, (float) $item['percentage'])) }}%;"
                                            ></div>
                                        </div>
                                    </td>
                                    <td class="col-center"><span class="badge badge-grade">{{ $item['grade'] }}</span></td>
                                    <td class="col-center">
                                        <span class="badge {{ $item['result'] === 'Pass' ? 'badge-pass' : 'badge-fail' }}">
                                            {{ $item['result'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="report-total-row">
                                <td colspan="4">Grand Total ({{ count($reportCard['records']) }} subject{{ count($reportCard['records']) === 1 ? '' : 's' }})</td>
                                <td class="col-num">{{ rtrim(rtrim(number_format((float) $reportCard['total_marks_obtained'], 2, '.', ''), '0'), '.') }}</td>
                                <td class="col-num">{{ rtrim(rtrim(number_format((float) $reportCard['total_maximum_marks'], 2, '.', ''), '0'), '.') }}</td>
                                <td class="col-num">{{ number_format((float) $reportCard['overall_percentage'], 2) }}%</td>
                                <td class="col-center"><span class="badge badge-grade">{{ $reportCard['overall_grade'] }}</span></td>
                                <td class="col-center">
                                    <span class="badge {{ $isPass ? 'badge-pass' : 'badge-fail' }}">
                                        {{ $reportCard['overall_result'] }}
                                    </span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if ($failedSubjects > 0)
                    <div class="report-note is-fail">
                        <strong>Note:</strong> Final result is marked <strong>Fail</strong> because {{ $failedSubjects }} subject{{ $failedSubjects === 1 ? ' is' : 's are' }} below the passing threshold ({{ config('results.pass_percentage', 33) }}%).
                    </div>
                @else
                    <div class="report-note is-pass">
                        <strong>Note:</strong> Passed all {{ count($reportCard['records']) }} subject{{ count($reportCard['records']) === 1 ? '' : 's' }}. Passing threshold is {{ config('results.pass_percentage', 33) }}% per subject.
                    </div>
                @endif

                <div class="report-grade-scale">
                    <span class="report-scale-title">Grade Scale:</span>
                    @foreach ($gradeScale as $tier)
                        <span class="report-scale-chip">
                            <strong>{{ $tier['grade'] }}</strong>
                            @if ($tier['min'] > 0)
                                &ge;{{ $tier['min'] }}%
                            @else
                                &lt;{{ config('results.pass_percentage', 33) }}%
                            @endif
                        </span>
                    @endforeach
                </div>

                <div class="report-signatures">
                    <div class="report-sig-box">
                        <div class="report-sig-line"></div>
                        <div class="report-sig-label">Class Teacher</div>
                    </div>
                    <div class="report-sig-box">
                        <div class="report-sig-line"></div>
                        <div class="report-sig-label">Examination Controller</div>
                    </div>
                    <div class="report-sig-box">
                        <div class="report-sig-line"></div>
                        <div class="report-sig-label">Principal / Headmaster</div>
                    </div>
                </div>
            </div>
        </article>
    @endif
@endsection
