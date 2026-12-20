<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;

/**
 * Handles JSON file-based persistence and grading calculations for exam results.
 */
class ResultStorageService
{
    public function __construct(
        private ?string $disk = null,
        private ?string $filePath = null,
    ) {
        $this->disk ??= (string) config('results.disk', 'local');
        $this->filePath ??= (string) config('results.path', 'results.json');
    }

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
        $records = $this->readRecords();

        usort($records, static function (array $first, array $second): int {
            $dateCompare = strcmp((string) ($second['exam_date'] ?? ''), (string) ($first['exam_date'] ?? ''));

            if ($dateCompare !== 0) {
                return $dateCompare;
            }

            return strcmp((string) ($second['updated_at'] ?? ''), (string) ($first['updated_at'] ?? ''));
        });

        return array_values($records);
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

        return array_values(array_filter($this->all(), static function (array $record) use (
            $studentQuery,
            $classFilter,
            $subjectFilter,
            $examFilter,
            $resultFilter
        ): bool {
            if ($studentQuery !== '') {
                $haystack = strtolower(trim(($record['admission_number'] ?? '').' '.($record['student_name'] ?? '')));

                if (! str_contains($haystack, strtolower($studentQuery))) {
                    return false;
                }
            }

            if ($classFilter !== '' && strcasecmp((string) ($record['class_name'] ?? ''), $classFilter) !== 0) {
                return false;
            }

            if ($subjectFilter !== '' && strcasecmp((string) ($record['subject'] ?? ''), $subjectFilter) !== 0) {
                return false;
            }

            if ($examFilter !== '' && strcasecmp((string) ($record['exam_name'] ?? ''), $examFilter) !== 0) {
                return false;
            }

            if ($resultFilter !== '' && strcasecmp((string) ($record['result'] ?? ''), $resultFilter) !== 0) {
                return false;
            }

            return true;
        }));
    }

    /**
     * Find a single exam result record by its unique identifier.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $id): ?array
    {
        foreach ($this->readRecords() as $record) {
            if (($record['id'] ?? '') === $id) {
                return $record;
            }
        }

        return null;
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
        $records = $this->readRecords();
        $now = now()->toIso8601String();
        $marksObtained = round((float) $data['marks_obtained'], 2);
        $maximumMarks = round((float) $data['maximum_marks'], 2);
        $metrics = $this->calculateMetrics($marksObtained, $maximumMarks);

        $record = [
            'id' => (string) Str::uuid(),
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
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $records[] = $record;
        $this->writeRecords($records);

        return $record;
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
        $records = $this->readRecords();
        $updatedRecord = null;

        foreach ($records as $index => $existing) {
            if (($existing['id'] ?? '') !== $id) {
                continue;
            }

            $marksObtained = round((float) $data['marks_obtained'], 2);
            $maximumMarks = round((float) $data['maximum_marks'], 2);
            $metrics = $this->calculateMetrics($marksObtained, $maximumMarks);

            $updatedRecord = [
                'id' => $existing['id'],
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
                'created_at' => $existing['created_at'] ?? now()->toIso8601String(),
                'updated_at' => now()->toIso8601String(),
            ];

            $records[$index] = $updatedRecord;
            break;
        }

        if ($updatedRecord === null) {
            return null;
        }

        $this->writeRecords($records);

        return $updatedRecord;
    }

    /**
     * Delete an exam result record by its unique identifier.
     */
    public function delete(string $id): bool
    {
        $records = $this->readRecords();
        $filtered = [];
        $deleted = false;

        foreach ($records as $record) {
            if (($record['id'] ?? '') === $id) {
                $deleted = true;

                continue;
            }

            $filtered[] = $record;
        }

        if (! $deleted) {
            return false;
        }

        $this->writeRecords($filtered);

        return true;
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
        $classes = [];
        $subjects = [];
        $exams = [];

        foreach ($this->readRecords() as $record) {
            $className = trim((string) ($record['class_name'] ?? ''));
            $subject = trim((string) ($record['subject'] ?? ''));
            $examName = trim((string) ($record['exam_name'] ?? ''));

            if ($className !== '') {
                $classes[$className] = $className;
            }

            if ($subject !== '') {
                $subjects[$subject] = $subject;
            }

            if ($examName !== '') {
                $exams[$examName] = $examName;
            }
        }

        $classList = array_values($classes);
        $subjectList = array_values($subjects);
        $examList = array_values($exams);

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

        $studentRecords = array_values(array_filter(
            $this->all(),
            static fn (array $record): bool => strcasecmp((string) ($record['admission_number'] ?? ''), $targetAdmission) === 0
        ));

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
     * Read and decode all records from the JSON storage file.
     *
     * @return list<array<string, mixed>>
     */
    private function readRecords(): array
    {
        $storage = $this->storage();

        if (! $storage->exists($this->filePath)) {
            return [];
        }

        $raw = trim((string) $storage->get($this->filePath));

        if ($raw === '') {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException(
                sprintf('Unable to decode exam results JSON file [%s]: %s', $this->filePath, $exception->getMessage()),
                previous: $exception
            );
        }

        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, static fn (mixed $item): bool => is_array($item)));
    }

    /**
     * Encode and persist all records to the JSON storage file safely.
     *
     * @param  list<array<string, mixed>>  $records
     */
    private function writeRecords(array $records): void
    {
        try {
            $encoded = json_encode(array_values($records), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException(
                sprintf('Unable to encode exam results JSON payload: %s', $exception->getMessage()),
                previous: $exception
            );
        }

        $storage = $this->storage();
        $directory = dirname($this->filePath);

        if ($directory !== '.' && $directory !== '' && ! $storage->exists($directory)) {
            $storage->makeDirectory($directory);
        }

        // Use file locking on real local files while remaining compatible with Storage::fake().
        $fullPath = $storage->path($this->filePath);
        $parentDir = dirname($fullPath);

        if (is_dir($parentDir) && is_writable($parentDir)) {
            $lockHandle = fopen($fullPath.'.lock', 'c');

            if ($lockHandle !== false) {
                flock($lockHandle, LOCK_EX);
                $storage->put($this->filePath, $encoded.PHP_EOL);
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);

                return;
            }
        }

        $storage->put($this->filePath, $encoded.PHP_EOL);
    }

    private function storage(): Filesystem
    {
        return Storage::disk($this->disk);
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
