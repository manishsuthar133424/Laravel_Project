<?php

namespace App\Services;

use App\Models\ExamResult;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Handles MySQL database persistence and grading calculations for exam results.
 */
class ResultStorageService
{
    /**
     * Retrieve all stored exam results ordered by latest exam date and update timestamp.
     *
     * @return list<array{
     *     id: string,
     *     admission_number: string,
     *     student_name: ?string,
     *     class_name: string,
     *     subject: string,
     *     exam_name: string,
     *     marks_obtained: float,
     *     maximum_marks: float,
     *     percentage: float,
     *     grade: string,
     *     result: string,
     *     exam_date: string,
     *     remarks: ?string,
     *     created_at: string,
     *     updated_at: string
     * }>
     */
    public function all(): array
    {
        return ExamResult::query()
            ->orderByDesc('exam_date')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (ExamResult $model): array => $this->toRecordArray($model))
            ->values()
            ->all();
    }

    /**
     * Filter stored exam results by student, class, subject, exam, or result status.
     *
     * @param  array{
     *     student?: ?string,
     *     class_name?: ?string,
     *     subject?: ?string,
     *     exam_name?: ?string,
     *     result?: ?string
     * }  $filters
     * @return list<array<string, mixed>>
     */
    public function filter(array $filters): array
    {
        $studentQuery = trim((string) ($filters['student'] ?? ''));
        $classFilter = trim((string) ($filters['class_name'] ?? ''));
        $subjectFilter = trim((string) ($filters['subject'] ?? ''));
        $examFilter = trim((string) ($filters['exam_name'] ?? ''));
        $resultFilter = trim((string) ($filters['result'] ?? ''));

        $query = ExamResult::query()
            ->orderByDesc('exam_date')
            ->orderByDesc('updated_at');

        if ($classFilter !== '') {
            $query->whereRaw('LOWER(class_name) = ?', [strtolower($classFilter)]);
        }

        if ($subjectFilter !== '') {
            $query->whereRaw('LOWER(subject) = ?', [strtolower($subjectFilter)]);
        }

        if ($examFilter !== '') {
            $query->whereRaw('LOWER(exam_name) = ?', [strtolower($examFilter)]);
        }

        if ($resultFilter !== '') {
            $query->whereRaw('LOWER(result) = ?', [strtolower($resultFilter)]);
        }

        $records = $query->get()
            ->map(fn (ExamResult $model): array => $this->toRecordArray($model))
            ->values()
            ->all();

        if ($studentQuery === '') {
            return $records;
        }

        $needle = strtolower($studentQuery);

        return array_values(array_filter($records, static function (array $record) use ($needle): bool {
            $haystack = strtolower(trim(($record['admission_number'] ?? '').' '.($record['student_name'] ?? '')));

            return str_contains($haystack, $needle);
        }));
    }

    /**
     * Find a single exam result record by its unique identifier.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $id): ?array
    {
        $model = ExamResult::query()->find($id);

        return $model ? $this->toRecordArray($model) : null;
    }

    /**
     * Create and persist a new exam result record.
     *
     * @param  array{
     *     admission_number: string,
     *     student_name?: ?string,
     *     class_name: string,
     *     subject: string,
     *     exam_name: string,
     *     marks_obtained: int|float|string,
     *     maximum_marks: int|float|string,
     *     exam_date: string,
     *     remarks?: ?string
     * }  $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        $marksObtained = round((float) $data['marks_obtained'], 2);
        $maximumMarks = round((float) $data['maximum_marks'], 2);
        $metrics = $this->calculateMetrics($marksObtained, $maximumMarks);

        $model = new ExamResult([
            'admission_number' => trim((string) $data['admission_number']),
            'student_name' => $this->normalizeNullableString($data['student_name'] ?? null),
            'class_name' => trim((string) $data['class_name']),
            'subject' => trim((string) $data['subject']),
            'exam_name' => trim((string) $data['exam_name']),
            'marks_obtained' => $marksObtained,
            'maximum_marks' => $maximumMarks,
            'percentage' => $metrics['percentage'],
            'grade' => $metrics['grade'],
            'result' => $metrics['result'],
            'exam_date' => trim((string) $data['exam_date']),
            'remarks' => $this->normalizeNullableString($data['remarks'] ?? null),
            'created_by' => isset($data['created_by']) ? (int) $data['created_by'] : null,
            'updated_by' => isset($data['updated_by']) ? (int) $data['updated_by'] : null,
        ]);
        $model->id = (string) Str::uuid();
        $model->save();

        return $this->toRecordArray($model->fresh());
    }

    /**
     * Update an existing exam result record and recalculate percentage, grade, and pass/fail.
     *
     * @param  array{
     *     admission_number: string,
     *     student_name?: ?string,
     *     class_name: string,
     *     subject: string,
     *     exam_name: string,
     *     marks_obtained: int|float|string,
     *     maximum_marks: int|float|string,
     *     exam_date: string,
     *     remarks?: ?string
     * }  $data
     * @return array<string, mixed>|null
     */
    public function update(string $id, array $data): ?array
    {
        $model = ExamResult::query()->find($id);

        if ($model === null) {
            return null;
        }

        $marksObtained = round((float) $data['marks_obtained'], 2);
        $maximumMarks = round((float) $data['maximum_marks'], 2);
        $metrics = $this->calculateMetrics($marksObtained, $maximumMarks);

        $model->fill([
            'admission_number' => trim((string) $data['admission_number']),
            'student_name' => $this->normalizeNullableString($data['student_name'] ?? null),
            'class_name' => trim((string) $data['class_name']),
            'subject' => trim((string) $data['subject']),
            'exam_name' => trim((string) $data['exam_name']),
            'marks_obtained' => $marksObtained,
            'maximum_marks' => $maximumMarks,
            'percentage' => $metrics['percentage'],
            'grade' => $metrics['grade'],
            'result' => $metrics['result'],
            'exam_date' => trim((string) $data['exam_date']),
            'remarks' => $this->normalizeNullableString($data['remarks'] ?? null),
            'updated_by' => isset($data['updated_by']) ? (int) $data['updated_by'] : $model->updated_by,
        ]);
        $model->save();

        return $this->toRecordArray($model->fresh());
    }

    /**
     * Delete an exam result record by its unique identifier.
     */
    public function delete(string $id): bool
    {
        $model = ExamResult::query()->find($id);

        if ($model === null) {
            return false;
        }

        return (bool) $model->delete();
    }

    /**
     * Calculate percentage, letter grade, and Pass/Fail status from marks.
     *
     * @return array{percentage: float, grade: string, result: string}
     */
    public function calculateMetrics(float $marksObtained, float $maximumMarks): array
    {
        if ($maximumMarks <= 0) {
            throw new RuntimeException('Maximum marks must be greater than zero.');
        }

        $percentage = round(($marksObtained / $maximumMarks) * 100, 2);
        $passThreshold = (float) config('results.pass_percentage', 33.0);

        return [
            'percentage' => $percentage,
            'grade' => $this->determineGrade($percentage),
            'result' => $percentage >= $passThreshold ? 'Pass' : 'Fail',
        ];
    }

    /**
     * Compute aggregate summary statistics for a set of result records.
     *
     * @param  list<array<string, mixed>>  $records
     * @return array{
     *     total_records: int,
     *     passed_count: int,
     *     failed_count: int,
     *     pass_rate: float,
     *     average_percentage: float,
     *     highest_percentage: float,
     *     unique_students: int
     * }
     */
    public function summarize(array $records): array
    {
        $total = count($records);

        if ($total === 0) {
            return [
                'total_records' => 0,
                'passed_count' => 0,
                'failed_count' => 0,
                'pass_rate' => 0.0,
                'average_percentage' => 0.0,
                'highest_percentage' => 0.0,
                'unique_students' => 0,
            ];
        }

        $passed = 0;
        $percentageSum = 0.0;
        $highest = 0.0;
        $students = [];

        foreach ($records as $record) {
            $percentage = (float) ($record['percentage'] ?? 0);
            $percentageSum += $percentage;

            if ($percentage > $highest) {
                $highest = $percentage;
            }

            if (($record['result'] ?? '') === 'Pass') {
                $passed++;
            }

            $admission = strtolower((string) ($record['admission_number'] ?? ''));

            if ($admission !== '') {
                $students[$admission] = true;
            }
        }

        return [
            'total_records' => $total,
            'passed_count' => $passed,
            'failed_count' => $total - $passed,
            'pass_rate' => round(($passed / $total) * 100, 1),
            'average_percentage' => round($percentageSum / $total, 2),
            'highest_percentage' => round($highest, 2),
            'unique_students' => count($students),
        ];
    }

    /**
     * Collect distinct filter dropdown values from all stored records.
     *
     * @return array{
     *     classes: list<string>,
     *     subjects: list<string>,
     *     exams: list<string>
     * }
     */
    public function filterOptions(): array
    {
        $classList = ExamResult::query()
            ->distinct()
            ->pluck('class_name')
            ->map(static fn (mixed $value): string => trim((string) $value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique()
            ->values()
            ->all();

        $subjectList = ExamResult::query()
            ->distinct()
            ->pluck('subject')
            ->map(static fn (mixed $value): string => trim((string) $value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique()
            ->values()
            ->all();

        $examList = ExamResult::query()
            ->distinct()
            ->pluck('exam_name')
            ->map(static fn (mixed $value): string => trim((string) $value))
            ->filter(static fn (string $value): bool => $value !== '')
            ->unique()
            ->values()
            ->all();

        natcasesort($classList);
        natcasesort($subjectList);
        natcasesort($examList);

        return [
            'classes' => array_values($classList),
            'subjects' => array_values($subjectList),
            'exams' => array_values($examList),
        ];
    }

    /**
     * Build a consolidated student report card across subjects for a student and optional exam.
     *
     * @return array{
     *     admission_number: string,
     *     student_name: ?string,
     *     class_name: ?string,
     *     available_exams: list<string>,
     *     selected_exam: ?string,
     *     records: list<array<string, mixed>>,
     *     total_marks_obtained: float,
     *     total_maximum_marks: float,
     *     overall_percentage: float,
     *     overall_grade: string,
     *     overall_result: string
     * }|null
     */
    public function studentReportCard(string $admissionNumber, ?string $examName = null): ?array
    {
        $targetAdmission = trim($admissionNumber);

        if ($targetAdmission === '') {
            return null;
        }

        $studentRecords = ExamResult::query()
            ->whereRaw('LOWER(admission_number) = ?', [strtolower($targetAdmission)])
            ->orderByDesc('exam_date')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (ExamResult $model): array => $this->toRecordArray($model))
            ->values()
            ->all();

        if ($studentRecords === []) {
            return null;
        }

        $availableExams = [];

        foreach ($studentRecords as $record) {
            $exam = trim((string) ($record['exam_name'] ?? ''));

            if ($exam !== '') {
                $availableExams[$exam] = $exam;
            }
        }

        $selectedExam = $this->normalizeNullableString($examName);

        if ($selectedExam !== null) {
            $filteredRecords = array_values(array_filter(
                $studentRecords,
                static fn (array $record): bool => strcasecmp((string) ($record['exam_name'] ?? ''), $selectedExam) === 0
            ));
        } else {
            $filteredRecords = $studentRecords;
        }

        $totalObtained = 0.0;
        $totalMax = 0.0;
        $hasFailedSubject = false;
        $studentName = null;
        $className = null;

        foreach ($studentRecords as $record) {
            if ($studentName === null && ! empty($record['student_name'])) {
                $studentName = (string) $record['student_name'];
            }

            if ($className === null && ! empty($record['class_name'])) {
                $className = (string) $record['class_name'];
            }
        }

        foreach ($filteredRecords as $record) {
            $totalObtained += (float) ($record['marks_obtained'] ?? 0);
            $totalMax += (float) ($record['maximum_marks'] ?? 0);

            if (($record['result'] ?? '') === 'Fail') {
                $hasFailedSubject = true;
            }
        }

        $overallMetrics = $totalMax > 0
            ? $this->calculateMetrics($totalObtained, $totalMax)
            : ['percentage' => 0.0, 'grade' => 'F', 'result' => 'Fail'];

        // A consolidated report card is Fail if any subject is failed, even when aggregate meets threshold.
        $overallResult = ($hasFailedSubject || $overallMetrics['result'] === 'Fail') ? 'Fail' : 'Pass';

        return [
            'admission_number' => (string) $studentRecords[0]['admission_number'],
            'student_name' => $studentName,
            'class_name' => $className,
            'available_exams' => array_values($availableExams),
            'selected_exam' => $selectedExam,
            'records' => $filteredRecords,
            'total_marks_obtained' => round($totalObtained, 2),
            'total_maximum_marks' => round($totalMax, 2),
            'overall_percentage' => $overallMetrics['percentage'],
            'overall_grade' => $overallMetrics['grade'],
            'overall_result' => $overallResult,
        ];
    }

    /**
     * Group result records by student admission number and exam name for compact dashboard display.
     *
     * @param  list<array<string, mixed>>  $records
     * @return list<array{
     *     key: string,
     *     admission_number: string,
     *     student_name: ?string,
     *     class_name: string,
     *     exam_name: string,
     *     latest_exam_date: string,
     *     subject_count: int,
     *     passed_count: int,
     *     failed_count: int,
     *     total_marks_obtained: float,
     *     total_maximum_marks: float,
     *     overall_percentage: float,
     *     overall_grade: string,
     *     overall_result: string,
     *     records: list<array<string, mixed>>
     * }>
     */
    public function groupByStudentExam(array $records): array
    {
        $grouped = [];

        foreach ($records as $record) {
            $admission = strtolower(trim((string) ($record['admission_number'] ?? '')));
            $exam = strtolower(trim((string) ($record['exam_name'] ?? '')));
            $groupKey = $admission.'|'.$exam;

            if (! isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'key' => 'group-'.substr(md5($groupKey), 0, 12),
                    'admission_number' => (string) ($record['admission_number'] ?? ''),
                    'student_name' => null,
                    'class_name' => (string) ($record['class_name'] ?? ''),
                    'exam_name' => (string) ($record['exam_name'] ?? ''),
                    'latest_exam_date' => (string) ($record['exam_date'] ?? ''),
                    'records' => [],
                ];
            }

            if ($grouped[$groupKey]['student_name'] === null && ! empty($record['student_name'])) {
                $grouped[$groupKey]['student_name'] = (string) $record['student_name'];
            }

            if ($grouped[$groupKey]['class_name'] === '' && ! empty($record['class_name'])) {
                $grouped[$groupKey]['class_name'] = (string) $record['class_name'];
            }

            $examDate = (string) ($record['exam_date'] ?? '');
            if ($examDate > $grouped[$groupKey]['latest_exam_date']) {
                $grouped[$groupKey]['latest_exam_date'] = $examDate;
            }

            $grouped[$groupKey]['records'][] = $record;
        }

        $result = [];

        foreach ($grouped as $group) {
            $totalObtained = 0.0;
            $totalMax = 0.0;
            $passedCount = 0;
            $failedCount = 0;

            foreach ($group['records'] as $record) {
                $totalObtained += (float) ($record['marks_obtained'] ?? 0);
                $totalMax += (float) ($record['maximum_marks'] ?? 0);

                if (($record['result'] ?? '') === 'Fail') {
                    $failedCount++;
                } else {
                    $passedCount++;
                }
            }

            $overallMetrics = $totalMax > 0
                ? $this->calculateMetrics($totalObtained, $totalMax)
                : ['percentage' => 0.0, 'grade' => 'F', 'result' => 'Fail'];

            // Consistent with studentReportCard(): Fail if any subject is failed.
            $overallResult = ($failedCount > 0 || $overallMetrics['result'] === 'Fail') ? 'Fail' : 'Pass';

            $result[] = [
                'key' => $group['key'],
                'admission_number' => $group['admission_number'],
                'student_name' => $group['student_name'],
                'class_name' => $group['class_name'],
                'exam_name' => $group['exam_name'],
                'latest_exam_date' => $group['latest_exam_date'],
                'subject_count' => count($group['records']),
                'passed_count' => $passedCount,
                'failed_count' => $failedCount,
                'total_marks_obtained' => round($totalObtained, 2),
                'total_maximum_marks' => round($totalMax, 2),
                'overall_percentage' => $overallMetrics['percentage'],
                'overall_grade' => $overallMetrics['grade'],
                'overall_result' => $overallResult,
                'records' => $group['records'],
            ];
        }

        return $result;
    }

    /**
     * Format a list of result records into CSV text.
     *
     * @param  list<array<string, mixed>>  $records
     */
    public function toCsv(array $records): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new RuntimeException('Unable to open temporary stream for CSV export.');
        }

        fputcsv($handle, [
            'Admission Number',
            'Student Name',
            'Class',
            'Subject',
            'Exam Name',
            'Exam Date',
            'Marks Obtained',
            'Maximum Marks',
            'Percentage',
            'Grade',
            'Result',
            'Remarks',
        ]);

        foreach ($records as $record) {
            fputcsv($handle, [
                $record['admission_number'] ?? '',
                $record['student_name'] ?? '',
                $record['class_name'] ?? '',
                $record['subject'] ?? '',
                $record['exam_name'] ?? '',
                $record['exam_date'] ?? '',
                $record['marks_obtained'] ?? '',
                $record['maximum_marks'] ?? '',
                $record['percentage'] ?? '',
                $record['grade'] ?? '',
                $record['result'] ?? '',
                $record['remarks'] ?? '',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

    /**
     * Determine letter grade from a percentage value using the configured grade scale.
     */
    private function determineGrade(float $percentage): string
    {
        $scale = config('results.grade_scale', []);

        foreach ($scale as $tier) {
            if ($percentage >= (float) ($tier['min'] ?? 0)) {
                return (string) ($tier['grade'] ?? 'F');
            }
        }

        return 'F';
    }

    /**
     * Convert an ExamResult model into the array contract expected by controllers and views.
     *
     * @return array{
     *     id: string,
     *     admission_number: string,
     *     student_name: ?string,
     *     class_name: string,
     *     subject: string,
     *     exam_name: string,
     *     marks_obtained: float,
     *     maximum_marks: float,
     *     percentage: float,
     *     grade: string,
     *     result: string,
     *     exam_date: string,
     *     remarks: ?string,
     *     created_at: string,
     *     updated_at: string
     * }
     */
    private function toRecordArray(ExamResult $model): array
    {
        return [
            'id' => (string) $model->id,
            'admission_number' => (string) $model->admission_number,
            'student_name' => $model->student_name !== null ? (string) $model->student_name : null,
            'class_name' => (string) $model->class_name,
            'subject' => (string) $model->subject,
            'exam_name' => (string) $model->exam_name,
            'marks_obtained' => (float) $model->marks_obtained,
            'maximum_marks' => (float) $model->maximum_marks,
            'percentage' => (float) $model->percentage,
            'grade' => (string) $model->grade,
            'result' => (string) $model->result,
            'exam_date' => $model->exam_date?->format('Y-m-d') ?? '',
            'remarks' => $model->remarks !== null ? (string) $model->remarks : null,
            'created_by' => $model->created_by !== null ? (int) $model->created_by : null,
            'updated_by' => $model->updated_by !== null ? (int) $model->updated_by : null,
            'created_at' => $model->created_at?->toIso8601String() ?? '',
            'updated_at' => $model->updated_at?->toIso8601String() ?? '',
        ];
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
