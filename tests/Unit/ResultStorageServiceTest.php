<?php

namespace Tests\Unit;

use App\Services\ResultStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultStorageServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calculates_percentage_grade_and_pass_fail_accurately(): void
    {
        $service = new ResultStorageService;

        $this->assertSame(['percentage' => 95.0, 'grade' => 'A+', 'result' => 'Pass'], $service->calculateMetrics(95, 100));
        $this->assertSame(['percentage' => 82.5, 'grade' => 'A', 'result' => 'Pass'], $service->calculateMetrics(82.5, 100));
        $this->assertSame(['percentage' => 70.0, 'grade' => 'B+', 'result' => 'Pass'], $service->calculateMetrics(35, 50));
        $this->assertSame(['percentage' => 60.0, 'grade' => 'B', 'result' => 'Pass'], $service->calculateMetrics(60, 100));
        $this->assertSame(['percentage' => 50.0, 'grade' => 'C', 'result' => 'Pass'], $service->calculateMetrics(50, 100));
        $this->assertSame(['percentage' => 33.0, 'grade' => 'D', 'result' => 'Pass'], $service->calculateMetrics(33, 100));
        $this->assertSame(['percentage' => 32.5, 'grade' => 'F', 'result' => 'Fail'], $service->calculateMetrics(32.5, 100));
    }

    public function test_it_persists_creates_updates_and_deletes_in_database(): void
    {
        $service = new ResultStorageService;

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

        $this->assertDatabaseHas('exam_results', [
            'id' => $created['id'],
            'admission_number' => 'ADM-1001',
        ]);

        $freshService = new ResultStorageService;
        $fetched = $freshService->find($created['id']);

        $this->assertNotNull($fetched);
        $this->assertSame('ADM-1001', $fetched['admission_number']);
        $this->assertSame(88.0, (float) $fetched['percentage']);
        $this->assertSame('A', $fetched['grade']);
        $this->assertSame('Pass', $fetched['result']);
        $this->assertSame('2026-11-15', $fetched['exam_date']);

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
        $service = new ResultStorageService;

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

    public function test_it_groups_records_by_student_and_exam_with_aggregate_metrics(): void
    {
        $service = new ResultStorageService;

        $service->create([
            'admission_number' => 'ADM-3001',
            'student_name' => 'Riya Sen',
            'class_name' => 'Class 10',
            'subject' => 'Mathematics',
            'exam_name' => 'Mid-Term',
            'marks_obtained' => 90,
            'maximum_marks' => 100,
            'exam_date' => '2026-10-10',
        ]);

        $service->create([
            'admission_number' => 'ADM-3001',
            'student_name' => 'Riya Sen',
            'class_name' => 'Class 10',
            'subject' => 'Science',
            'exam_name' => 'Mid-Term',
            'marks_obtained' => 20,
            'maximum_marks' => 100,
            'exam_date' => '2026-10-12',
        ]);

        $service->create([
            'admission_number' => 'ADM-3001',
            'student_name' => 'Riya Sen',
            'class_name' => 'Class 10',
            'subject' => 'English',
            'exam_name' => 'Final Exam',
            'marks_obtained' => 80,
            'maximum_marks' => 100,
            'exam_date' => '2026-12-01',
        ]);

        $groups = $service->groupByStudentExam($service->all());

        $this->assertCount(2, $groups);
        // Latest exam first (Final Exam on 2026-12-01)
        $this->assertSame('Final Exam', $groups[0]['exam_name']);
        $this->assertSame(1, $groups[0]['subject_count']);
        $this->assertSame('Pass', $groups[0]['overall_result']);

        // Mid-Term grouped with 2 subjects; Fail because Science failed
        $this->assertSame('Mid-Term', $groups[1]['exam_name']);
        $this->assertSame(2, $groups[1]['subject_count']);
        $this->assertSame(1, $groups[1]['passed_count']);
        $this->assertSame(1, $groups[1]['failed_count']);
        $this->assertSame(110.0, $groups[1]['total_marks_obtained']);
        $this->assertSame(200.0, $groups[1]['total_maximum_marks']);
        $this->assertSame(55.0, $groups[1]['overall_percentage']);
        $this->assertSame('C', $groups[1]['overall_grade']);
        $this->assertSame('Fail', $groups[1]['overall_result']);
        $this->assertSame('2026-10-12', $groups[1]['latest_exam_date']);
    }
}
