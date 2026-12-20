<?php

namespace Tests\Unit;

use App\Services\ResultStorageService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResultStorageServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_it_calculates_percentage_grade_and_pass_fail_accurately(): void
    {
        $service = new ResultStorageService('local', 'results.json');

        $this->assertSame(['percentage' => 95.0, 'grade' => 'A+', 'result' => 'Pass'], $service->calculateMetrics(95, 100));
        $this->assertSame(['percentage' => 82.5, 'grade' => 'A', 'result' => 'Pass'], $service->calculateMetrics(82.5, 100));
        $this->assertSame(['percentage' => 70.0, 'grade' => 'B+', 'result' => 'Pass'], $service->calculateMetrics(35, 50));
        $this->assertSame(['percentage' => 60.0, 'grade' => 'B', 'result' => 'Pass'], $service->calculateMetrics(60, 100));
        $this->assertSame(['percentage' => 50.0, 'grade' => 'C', 'result' => 'Pass'], $service->calculateMetrics(50, 100));
        $this->assertSame(['percentage' => 33.0, 'grade' => 'D', 'result' => 'Pass'], $service->calculateMetrics(33, 100));
        $this->assertSame(['percentage' => 32.5, 'grade' => 'F', 'result' => 'Fail'], $service->calculateMetrics(32.5, 100));
    }

    public function test_it_persists_creates_updates_and_deletes_in_json_file(): void
    {
        $service = new ResultStorageService('local', 'results.json');

        $created = $service->create([
            'admission_number' => 'ADM-1001',
            'student_name' => 'Neha Singh',
            'class_name' => 'Class 10',
            'subject' => 'Mathematics',
            'exam_name' => 'Final Examination',
            'marks_obtained' => 88,
            'maximum_marks' => 100,
            'exam_date' => '2026-11-15',
            'remarks' => 'Great work',
        ]);

        Storage::disk('local')->assertExists('results.json');

        $freshService = new ResultStorageService('local', 'results.json');
        $fetched = $freshService->find($created['id']);

        $this->assertNotNull($fetched);
        $this->assertSame('ADM-1001', $fetched['admission_number']);
        $this->assertSame(88.0, (float) $fetched['percentage']);
        $this->assertSame('A', $fetched['grade']);
        $this->assertSame('Pass', $fetched['result']);

        $updated = $freshService->update($created['id'], [
            'admission_number' => 'ADM-1001',
            'student_name' => 'Neha Singh',
            'class_name' => 'Class 10',
            'subject' => 'Mathematics',
            'exam_name' => 'Final Examination',
            'marks_obtained' => 25,
            'maximum_marks' => 100,
            'exam_date' => '2026-11-15',
            'remarks' => 'Rechecked',
        ]);

        $this->assertNotNull($updated);
        $this->assertSame(25.0, (float) $updated['percentage']);
        $this->assertSame('F', $updated['grade']);
        $this->assertSame('Fail', $updated['result']);

        $this->assertTrue($freshService->delete($created['id']));
        $this->assertNull($freshService->find($created['id']));
        $this->assertSame([], $freshService->all());
    }

    public function test_it_builds_consolidated_report_card_and_fails_when_any_subject_fails(): void
    {
        $service = new ResultStorageService('local', 'results.json');

        $service->create([
            'admission_number' => 'ADM-2001',
            'student_name' => 'Karan Patel',
            'class_name' => 'Class 8',
            'subject' => 'English',
            'exam_name' => 'Mid-Term',
            'marks_obtained' => 90,
            'maximum_marks' => 100,
            'exam_date' => '2026-10-10',
        ]);

        $service->create([
            'admission_number' => 'ADM-2001',
            'student_name' => 'Karan Patel',
            'class_name' => 'Class 8',
            'subject' => 'Science',
            'exam_name' => 'Mid-Term',
            'marks_obtained' => 20,
            'maximum_marks' => 100,
            'exam_date' => '2026-10-11',
        ]);

        $report = $service->studentReportCard('ADM-2001', 'Mid-Term');

        $this->assertNotNull($report);
        $this->assertSame(110.0, $report['total_marks_obtained']);
        $this->assertSame(200.0, $report['total_maximum_marks']);
        $this->assertSame(55.0, $report['overall_percentage']);
        $this->assertSame('Fail', $report['overall_result']);
    }
}
