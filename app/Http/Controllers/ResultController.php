<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveResultRequest;
use App\Services\ResultStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Manages CRUD, filtering, CSV export, and report card views for exam results.
 */
class ResultController extends Controller
{
    public function __construct(
        private readonly ResultStorageService $storage,
    ) {}

    /**
     * Display filtered exam results alongside summary KPIs and filter controls.
     */
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $records = $this->storage->filter($filters);
        $groups = $this->storage->groupByStudentExam($records);
        $summary = $this->storage->summarize($records);
        $options = $this->storage->filterOptions();

        return view('results.index', [
            'records' => $records,
            'groups' => $groups,
            'summary' => $summary,
            'filters' => $filters,
            'options' => $options,
            'hasActiveFilters' => count(array_filter($filters, static fn (string $val): bool => $val !== '')) > 0,
        ]);
    }

    /**
     * Show the form for creating a new exam result record.
     */
    public function create(): View
    {
        return view('results.create', $this->formOptions());
    }

    /**
     * Validate and store one or more exam result records in the MySQL database.
     */
    public function store(SaveResultRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (isset($validated['subjects']) && is_array($validated['subjects'])) {
            $createdRecords = DB::transaction(function () use ($validated): array {
                $created = [];

                foreach ($validated['subjects'] as $subjectRow) {
                    $created[] = $this->storage->create([
                        'admission_number' => $validated['admission_number'],
                        'student_name' => $validated['student_name'] ?? null,
                        'class_name' => $validated['class_name'],
                        'exam_name' => $validated['exam_name'],
                        'exam_date' => $validated['exam_date'],
                        'subject' => $subjectRow['subject'],
                        'marks_obtained' => $subjectRow['marks_obtained'],
                        'maximum_marks' => $subjectRow['maximum_marks'],
                        'remarks' => $subjectRow['remarks'] ?? null,
                        'created_by' => $request->user()?->id,
                        'updated_by' => $request->user()?->id,
                    ]);
                }

                return $created;
            });

            if (count($createdRecords) === 1) {
                $record = $createdRecords[0];

                return redirect()
                    ->route('results.index')
                    ->with('success', sprintf(
                        'Result recorded for %s (%s — %s): %s%% (%s, %s).',
                        $record['admission_number'],
                        $record['subject'],
                        $record['exam_name'],
                        $record['percentage'],
                        $record['grade'],
                        $record['result']
                    ));
            }

            $groups = $this->storage->groupByStudentExam($createdRecords);
            $group = $groups[0];

            return redirect()
                ->route('results.index')
                ->with('success', sprintf(
                    'Recorded %d subject results for %s (%s): %s/%s (%s%%, %s, %s).',
                    count($createdRecords),
                    $group['admission_number'],
                    $group['exam_name'],
                    rtrim(rtrim(number_format((float) $group['total_marks_obtained'], 2, '.', ''), '0'), '.'),
                    rtrim(rtrim(number_format((float) $group['total_maximum_marks'], 2, '.', ''), '0'), '.'),
                    number_format((float) $group['overall_percentage'], 2),
                    $group['overall_grade'],
                    $group['overall_result']
                ));
        }

        $record = $this->storage->create(array_merge($validated, [
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]));

        return redirect()
            ->route('results.index')
            ->with('success', sprintf(
                'Result recorded for %s (%s — %s): %s%% (%s, %s).',
                $record['admission_number'],
                $record['subject'],
                $record['exam_name'],
                $record['percentage'],
                $record['grade'],
                $record['result']
            ));
    }

    /**
     * Display a single exam result record in detail.
     */
    public function show(string $id): View
    {
        $record = $this->findOrAbort($id);

        return view('results.show', [
            'record' => $record,
            'gradeScale' => config('results.grade_scale', []),
        ]);
    }

    /**
     * Show the form for editing an existing exam result record.
     */
    public function edit(string $id): View
    {
        $record = $this->findOrAbort($id);

        return view('results.edit', array_merge(
            ['record' => $record],
            $this->formOptions()
        ));
    }

    /**
     * Validate and update an existing exam result record in the MySQL database.
     */
    public function update(SaveResultRequest $request, string $id): RedirectResponse
    {
        $updated = $this->storage->update($id, array_merge($request->validated(), [
            'updated_by' => $request->user()?->id,
        ]));

        if ($updated === null) {
            abort(404);
        }

        return redirect()
            ->route('results.show', $updated['id'])
            ->with('success', sprintf(
                'Result updated for %s (%s): %s%% (%s, %s).',
                $updated['admission_number'],
                $updated['subject'],
                $updated['percentage'],
                $updated['grade'],
                $updated['result']
            ));
    }

    /**
     * Remove an exam result record from the MySQL database.
     */
    public function destroy(string $id): RedirectResponse
    {
        $record = $this->findOrAbort($id);
        $this->storage->delete($id);

        return redirect()
            ->route('results.index')
            ->with('success', sprintf(
                'Deleted result record for %s (%s — %s).',
                $record['admission_number'],
                $record['subject'],
                $record['exam_name']
            ));
    }

    /**
     * Display a consolidated multi-subject report card for a student.
     */
    public function reportCard(Request $request): View
    {
        $admissionNumber = trim((string) $request->query('admission_number', ''));
        $examName = trim((string) $request->query('exam_name', ''));

        $reportCard = $admissionNumber !== ''
            ? $this->storage->studentReportCard($admissionNumber, $examName !== '' ? $examName : null)
            : null;

        return view('results.report-card', [
            'admissionNumber' => $admissionNumber,
            'examName' => $examName,
            'reportCard' => $reportCard,
            'gradeScale' => config('results.grade_scale', []),
        ]);
    }

    /**
     * Export the currently filtered exam results as a downloadable CSV file.
     */
    public function exportCsv(Request $request): Response
    {
        $filters = $this->extractFilters($request);
        $records = $this->storage->filter($filters);
        $csv = $this->storage->toCsv($records);
        $filename = 'exam-results-'.now()->format('Y-m-d-His').'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrAbort(string $id): array
    {
        $record = $this->storage->find($id);

        if ($record === null) {
            abort(404);
        }

        return $record;
    }

    /**
     * @return array{
     *     student: string,
     *     class_name: string,
     *     subject: string,
     *     exam_name: string,
     *     result: string
     * }
     */
    private function extractFilters(Request $request): array
    {
        return [
            'student' => trim((string) $request->query('student', '')),
            'class_name' => trim((string) $request->query('class_name', '')),
            'subject' => trim((string) $request->query('subject', '')),
            'exam_name' => trim((string) $request->query('exam_name', '')),
            'result' => trim((string) $request->query('result', '')),
        ];
    }

    /**
     * @return array{
     *     suggestedClasses: list<string>,
     *     suggestedSubjects: list<string>,
     *     suggestedExams: list<string>,
     *     passPercentage: float,
     *     gradeScale: list<array<string, mixed>>
     * }
     */
    private function formOptions(): array
    {
        $existing = $this->storage->filterOptions();

        $classes = array_values(array_unique(array_merge(config('results.suggested_classes', []), $existing['classes'])));
        $subjects = array_values(array_unique(array_merge(config('results.suggested_subjects', []), $existing['subjects'])));
        $exams = array_values(array_unique(array_merge(config('results.suggested_exams', []), $existing['exams'])));

        return [
            'suggestedClasses' => $classes,
            'suggestedSubjects' => $subjects,
            'suggestedExams' => $exams,
            'passPercentage' => (float) config('results.pass_percentage', 33.0),
            'gradeScale' => config('results.grade_scale', []),
        ];
    }
}
