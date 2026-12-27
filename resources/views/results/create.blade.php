@extends('layouts.app')

@section('title', 'Add Exam Result — School Exam Result Portal')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Add Examination Result</h1>
            <p class="page-desc">Add marks for one or multiple subjects at once. Percentage, grade, and Pass/Fail are calculated automatically.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('results.index') }}" class="btn btn-secondary">&larr; Back to Results</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Please fix the following validation issues:</strong>
                <ul style="margin: 0.4rem 0 0 1.2rem; padding: 0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @php
        $initialSubjects = old('subjects');
        if (! is_array($initialSubjects) || count($initialSubjects) === 0) {
            $initialSubjects = [
                [
                    'subject' => old('subject', ''),
                    'marks_obtained' => old('marks_obtained', ''),
                    'maximum_marks' => old('maximum_marks', '100'),
                    'remarks' => old('remarks', ''),
                ],
            ];
        } else {
            $initialSubjects = array_values($initialSubjects);
        }
    @endphp

    <div class="split-layout">
        <form method="POST" action="{{ route('results.store') }}" id="multi-result-form">
            @csrf

            <div class="card" style="margin-bottom: 1.25rem;">
                <div class="card-header">
                    <h2 class="card-title">Student &amp; Exam Details</h2>
                    <span class="field-hint">Shared across all subjects below</span>
                </div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="admission_number">
                                Student / Admission Number <span class="required-mark">*</span>
                            </label>
                            <input
                                id="admission_number"
                                type="text"
                                name="admission_number"
                                value="{{ old('admission_number', '') }}"
                                placeholder="e.g. ADM-2026-105"
                                class="form-control @error('admission_number') is-invalid @enderror"
                                required
                            >
                            @error('admission_number')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="student_name">Student Name (Optional)</label>
                            <input
                                id="student_name"
                                type="text"
                                name="student_name"
                                value="{{ old('student_name', '') }}"
                                placeholder="e.g. Kavya Nair"
                                class="form-control @error('student_name') is-invalid @enderror"
                            >
                            @error('student_name')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="class_name">Class <span class="required-mark">*</span></label>
                            <input
                                id="class_name"
                                type="text"
                                name="class_name"
                                list="class-suggestions"
                                value="{{ old('class_name', '') }}"
                                placeholder="e.g. Class 10"
                                class="form-control @error('class_name') is-invalid @enderror"
                                required
                            >
                            <datalist id="class-suggestions">
                                @foreach ($suggestedClasses as $item)
                                    <option value="{{ $item }}"></option>
                                @endforeach
                            </datalist>
                            @error('class_name')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="exam_name">Exam Name <span class="required-mark">*</span></label>
                            <input
                                id="exam_name"
                                type="text"
                                name="exam_name"
                                list="exam-suggestions"
                                value="{{ old('exam_name', '') }}"
                                placeholder="e.g. Mid-Term Examination"
                                class="form-control @error('exam_name') is-invalid @enderror"
                                required
                            >
                            <datalist id="exam-suggestions">
                                @foreach ($suggestedExams as $item)
                                    <option value="{{ $item }}"></option>
                                @endforeach
                            </datalist>
                            @error('exam_name')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="exam_date">Exam Date <span class="required-mark">*</span></label>
                            <input
                                id="exam_date"
                                type="date"
                                name="exam_date"
                                value="{{ old('exam_date', now()->format('Y-m-d')) }}"
                                class="form-control @error('exam_date') is-invalid @enderror"
                                required
                            >
                            @error('exam_date')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Subjects &amp; Marks (<span id="subject-count-label">{{ count($initialSubjects) }}</span>)</h2>
                        <span class="field-hint">Add one subject or click "+ Add Another Subject" to save multiple at once.</span>
                    </div>
                    <button type="button" id="add-subject-btn" class="btn btn-sm btn-secondary">
                        + Add Another Subject
                    </button>
                </div>
                <div class="card-body">
                    <datalist id="subject-suggestions">
                        @foreach ($suggestedSubjects as $item)
                            <option value="{{ $item }}"></option>
                        @endforeach
                    </datalist>

                    <div id="subjects-container" class="subjects-list">
                        @foreach ($initialSubjects as $index => $row)
                            <div class="subject-row-card" data-row-index="{{ $index }}">
                                <div class="subject-row-header">
                                    <span class="subject-row-title">Subject #<span class="row-number">{{ $index + 1 }}</span></span>
                                    <div class="subject-row-header-right">
                                        <span class="row-preview-badge badge badge-neutral">—</span>
                                        <button type="button" class="btn btn-sm btn-danger remove-subject-btn" title="Remove subject row">
                                            Remove
                                        </button>
                                    </div>
                                </div>

                                <div class="subject-row-grid">
                                    <div class="form-group">
                                        <label>Subject <span class="required-mark">*</span></label>
                                        <input
                                            type="text"
                                            name="subjects[{{ $index }}][subject]"
                                            list="subject-suggestions"
                                            value="{{ $row['subject'] ?? '' }}"
                                            placeholder="e.g. Mathematics"
                                            class="form-control subject-name-input @error('subjects.' . $index . '.subject') is-invalid @enderror"
                                            required
                                        >
                                        @error('subjects.' . $index . '.subject')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="form-group">
                                        <label>Marks Obtained <span class="required-mark">*</span></label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            name="subjects[{{ $index }}][marks_obtained]"
                                            value="{{ $row['marks_obtained'] ?? '' }}"
                                            placeholder="e.g. 84"
                                            class="form-control subject-obtained-input @error('subjects.' . $index . '.marks_obtained') is-invalid @enderror"
                                            required
                                        >
                                        @error('subjects.' . $index . '.marks_obtained')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="form-group">
                                        <label>Maximum Marks <span class="required-mark">*</span></label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="1"
                                            max="10000"
                                            name="subjects[{{ $index }}][maximum_marks]"
                                            value="{{ $row['maximum_marks'] ?? '100' }}"
                                            placeholder="e.g. 100"
                                            class="form-control subject-max-input @error('subjects.' . $index . '.maximum_marks') is-invalid @enderror"
                                            required
                                        >
                                        @error('subjects.' . $index . '.maximum_marks')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="form-group subject-remarks-field">
                                        <label>Remarks (Optional)</label>
                                        <input
                                            type="text"
                                            name="subjects[{{ $index }}][remarks]"
                                            value="{{ $row['remarks'] ?? '' }}"
                                            placeholder="Optional note..."
                                            class="form-control subject-remarks-input @error('subjects.' . $index . '.remarks') is-invalid @enderror"
                                        >
                                        @error('subjects.' . $index . '.remarks')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="alert alert-danger row-warning" style="display: none; margin: 0.75rem 0 0; padding: 0.55rem 0.75rem; font-size: 0.82rem;"></div>
                            </div>
                        @endforeach
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-top: 1.25rem; flex-wrap: wrap;">
                        <button type="button" id="add-subject-btn-bottom" class="btn btn-secondary">
                            + Add Another Subject
                        </button>
                        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                            <a href="{{ route('results.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="save-results-btn">
                                Save Result Record
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <aside style="display: flex; flex-direction: column; gap: 1rem;">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Live Calculation Preview</h2>
                </div>
                <div class="card-body">
                    <div class="preview-box">
                        <div class="preview-metric-row">
                            <span style="color: var(--text-muted); font-size: 0.88rem;">Subjects Ready</span>
                            <strong id="preview-subject-count">0 / {{ count($initialSubjects) }}</strong>
                        </div>
                        <div class="preview-metric-row">
                            <span style="color: var(--text-muted); font-size: 0.88rem;">Total Marks</span>
                            <strong id="preview-total-marks">—</strong>
                        </div>
                        <div class="preview-metric-row">
                            <span style="color: var(--text-muted); font-size: 0.88rem;">Overall Percentage</span>
                            <strong id="preview-percentage" style="font-size: 1.1rem;">—</strong>
                        </div>
                        <div class="preview-metric-row">
                            <span style="color: var(--text-muted); font-size: 0.88rem;">Overall Grade</span>
                            <span id="preview-grade" class="badge badge-neutral">—</span>
                        </div>
                        <div class="preview-metric-row">
                            <span style="color: var(--text-muted); font-size: 0.88rem;">Overall Result</span>
                            <span id="preview-result" class="badge badge-neutral">—</span>
                        </div>
                    </div>

                    <div id="preview-warning" class="alert alert-danger" style="display: none; margin-top: 0.85rem; margin-bottom: 0;"></div>

                    <p class="field-hint" style="margin: 0.85rem 0 0;">
                        Percentage, Grade, and Pass/Fail status are automatically computed on the server (Pass &ge; {{ $passPercentage }}% per subject).
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Grade Scale</h2>
                </div>
                <div class="card-body" style="padding: 0.75rem 1.1rem;">
                    @foreach ($gradeScale as $tier)
                        <div class="preview-metric-row" style="padding: 0.4rem 0; font-size: 0.85rem;">
                            <span>
                                <span class="badge badge-grade" style="margin-right: 0.4rem;">{{ $tier['grade'] }}</span>
                                {{ $tier['label'] }}
                            </span>
                            <span style="color: var(--text-muted); font-weight: 600;">
                                @if ($tier['min'] > 0)
                                    &ge; {{ $tier['min'] }}%
                                @else
                                    &lt; {{ $passPercentage }}%
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </aside>
    </div>

    <template id="subject-row-template">
        <div class="subject-row-card" data-row-index="__INDEX__">
            <div class="subject-row-header">
                <span class="subject-row-title">Subject #<span class="row-number">__NUM__</span></span>
                <div class="subject-row-header-right">
                    <span class="row-preview-badge badge badge-neutral">—</span>
                    <button type="button" class="btn btn-sm btn-danger remove-subject-btn" title="Remove subject row">
                        Remove
                    </button>
                </div>
            </div>
            <div class="subject-row-grid">
                <div class="form-group">
                    <label>Subject <span class="required-mark">*</span></label>
                    <input
                        type="text"
                        name="subjects[__INDEX__][subject]"
                        list="subject-suggestions"
                        placeholder="e.g. Science"
                        class="form-control subject-name-input"
                        required
                    >
                </div>
                <div class="form-group">
                    <label>Marks Obtained <span class="required-mark">*</span></label>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        name="subjects[__INDEX__][marks_obtained]"
                        placeholder="e.g. 78"
                        class="form-control subject-obtained-input"
                        required
                    >
                </div>
                <div class="form-group">
                    <label>Maximum Marks <span class="required-mark">*</span></label>
                    <input
                        type="number"
                        step="0.01"
                        min="1"
                        max="10000"
                        name="subjects[__INDEX__][maximum_marks]"
                        value="__MAX__"
                        placeholder="e.g. 100"
                        class="form-control subject-max-input"
                        required
                    >
                </div>
                <div class="form-group subject-remarks-field">
                    <label>Remarks (Optional)</label>
                    <input
                        type="text"
                        name="subjects[__INDEX__][remarks]"
                        placeholder="Optional note..."
                        class="form-control subject-remarks-input"
                    >
                </div>
            </div>
            <div class="alert alert-danger row-warning" style="display: none; margin: 0.75rem 0 0; padding: 0.55rem 0.75rem; font-size: 0.82rem;"></div>
        </div>
    </template>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('subjects-container');
    const template = document.getElementById('subject-row-template');
    const addTopBtn = document.getElementById('add-subject-btn');
    const addBottomBtn = document.getElementById('add-subject-btn-bottom');
    const countLabel = document.getElementById('subject-count-label');
    const saveBtn = document.getElementById('save-results-btn');

    const readyEl = document.getElementById('preview-subject-count');
    const totalMarksEl = document.getElementById('preview-total-marks');
    const pctEl = document.getElementById('preview-percentage');
    const gradeEl = document.getElementById('preview-grade');
    const resultEl = document.getElementById('preview-result');
    const warningEl = document.getElementById('preview-warning');

    const passThreshold = @json((float) $passPercentage);
    const gradeScale = @json($gradeScale);
    let nextIndex = container.querySelectorAll('.subject-row-card').length;

    function determineGrade(percentage) {
        for (const tier of gradeScale) {
            if (percentage >= Number(tier.min)) {
                return tier.grade;
            }
        }
        return 'F';
    }

    function formatNum(value) {
        return Number(value.toFixed(2)).toString();
    }

    function syncRowChrome() {
        const rows = Array.from(container.querySelectorAll('.subject-row-card'));
        const count = rows.length;

        countLabel.textContent = String(count);
        saveBtn.textContent = count === 1 ? 'Save Result Record' : 'Save ' + count + ' Subject Results';

        rows.forEach(function (row, idx) {
            const numEl = row.querySelector('.row-number');
            if (numEl) {
                numEl.textContent = String(idx + 1);
            }
            const removeBtn = row.querySelector('.remove-subject-btn');
            if (removeBtn) {
                removeBtn.style.display = count > 1 ? '' : 'none';
            }
        });
    }

    function updatePreview() {
        const rows = Array.from(container.querySelectorAll('.subject-row-card'));
        let totalObtained = 0;
        let totalMax = 0;
        let readyCount = 0;
        let hasFailedSubject = false;
        let hasInvalidRow = false;

        rows.forEach(function (row) {
            const obtainedInput = row.querySelector('.subject-obtained-input');
            const maxInput = row.querySelector('.subject-max-input');
            const badgeEl = row.querySelector('.row-preview-badge');
            const rowWarning = row.querySelector('.row-warning');

            const obtainedRaw = obtainedInput.value.trim();
            const maxRaw = maxInput.value.trim();

            rowWarning.style.display = 'none';
            rowWarning.textContent = '';

            if (obtainedRaw === '' || maxRaw === '') {
                badgeEl.textContent = '—';
                badgeEl.className = 'row-preview-badge badge badge-neutral';
                return;
            }

            const obtained = Number(obtainedRaw);
            const max = Number(maxRaw);

            if (Number.isNaN(obtained) || Number.isNaN(max) || max <= 0) {
                rowWarning.textContent = 'Maximum marks must be greater than 0.';
                rowWarning.style.display = 'block';
                badgeEl.textContent = 'Invalid';
                badgeEl.className = 'row-preview-badge badge badge-fail';
                hasInvalidRow = true;
                return;
            }

            if (obtained < 0) {
                rowWarning.textContent = 'Marks obtained cannot be negative.';
                rowWarning.style.display = 'block';
                badgeEl.textContent = 'Invalid';
                badgeEl.className = 'row-preview-badge badge badge-fail';
                hasInvalidRow = true;
                return;
            }

            if (obtained > max) {
                rowWarning.textContent = 'Marks obtained (' + obtained + ') cannot exceed maximum marks (' + max + ').';
                rowWarning.style.display = 'block';
                badgeEl.textContent = 'Out of range';
                badgeEl.className = 'row-preview-badge badge badge-fail';
                hasInvalidRow = true;
                return;
            }

            const rowPct = Math.round((obtained / max) * 10000) / 100;
            const rowGrade = determineGrade(rowPct);
            const rowPass = rowPct >= passThreshold;

            badgeEl.textContent = rowPct.toFixed(2) + '% · ' + rowGrade + ' · ' + (rowPass ? 'Pass' : 'Fail');
            badgeEl.className = 'row-preview-badge badge ' + (rowPass ? 'badge-pass' : 'badge-fail');

            totalObtained += obtained;
            totalMax += max;
            readyCount++;

            if (!rowPass) {
                hasFailedSubject = true;
            }
        });

        readyEl.textContent = readyCount + ' / ' + rows.length;

        if (hasInvalidRow) {
            warningEl.textContent = 'Please fix the highlighted marks error before saving.';
            warningEl.style.display = 'block';
        } else {
            warningEl.style.display = 'none';
            warningEl.textContent = '';
        }

        if (readyCount === 0 || totalMax <= 0) {
            totalMarksEl.textContent = '—';
            pctEl.textContent = '—';
            gradeEl.textContent = '—';
            gradeEl.className = 'badge badge-neutral';
            resultEl.textContent = '—';
            resultEl.className = 'badge badge-neutral';
            return;
        }

        const overallPct = Math.round((totalObtained / totalMax) * 10000) / 100;
        const overallGrade = determineGrade(overallPct);
        const overallPass = !hasFailedSubject && overallPct >= passThreshold;

        totalMarksEl.textContent = formatNum(totalObtained) + ' / ' + formatNum(totalMax);
        pctEl.textContent = overallPct.toFixed(2) + '%';
        gradeEl.textContent = overallGrade;
        gradeEl.className = 'badge badge-grade';
        resultEl.textContent = overallPass ? 'Pass' : 'Fail';
        resultEl.className = 'badge ' + (overallPass ? 'badge-pass' : 'badge-fail');
    }

    function addSubjectRow() {
        const rows = container.querySelectorAll('.subject-row-card');
        const lastMaxInput = rows.length > 0 ? rows[rows.length - 1].querySelector('.subject-max-input') : null;
        const defaultMax = lastMaxInput && lastMaxInput.value.trim() !== '' ? lastMaxInput.value.trim() : '100';

        const html = template.innerHTML
            .replaceAll('__INDEX__', String(nextIndex))
            .replaceAll('__NUM__', String(rows.length + 1))
            .replaceAll('__MAX__', defaultMax);

        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        const newRow = wrapper.firstElementChild;
        container.appendChild(newRow);
        nextIndex++;

        syncRowChrome();
        updatePreview();

        const firstInput = newRow.querySelector('.subject-name-input');
        if (firstInput) {
            firstInput.focus();
        }
    }

    addTopBtn.addEventListener('click', addSubjectRow);
    addBottomBtn.addEventListener('click', addSubjectRow);

    container.addEventListener('input', function (event) {
        if (event.target.matches('.subject-obtained-input, .subject-max-input')) {
            updatePreview();
        }
    });

    container.addEventListener('click', function (event) {
        const removeBtn = event.target.closest('.remove-subject-btn');
        if (!removeBtn) {
            return;
        }
        const rows = container.querySelectorAll('.subject-row-card');
        if (rows.length <= 1) {
            return;
        }
        removeBtn.closest('.subject-row-card').remove();
        syncRowChrome();
        updatePreview();
    });

    syncRowChrome();
    updatePreview();
});
</script>
@endpush
