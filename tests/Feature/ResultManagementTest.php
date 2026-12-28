<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ResultStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultManagementTest extends TestCase
{
    use RefreshDatabase;

    private ResultStorageService $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = app(ResultStorageService::class);
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_dashboard_and_create_form_render_successfully(): void
    {
        $this->get(route('results.index'))->assertOk()->assertSee('Examination Results');
        $this->get(route('results.create'))->assertOk()->assertSee('Add Examination Result');
    }

    public function test_user_can_store_view_update_and_delete_a_result_record(): void
    {
        $createResponse = $this->post(route('results.store'), [
            'admission_number' => 'ADM-2026-501',
            'student_name' => 'Ishaan Verma',
            'class_name' => 'Class 10',
            'subject' => 'Physics',
            'exam_name' => 'Mid-Term Examination',
            'marks_obtained' => '76',
            'maximum_marks' => '80',
            'exam_date' => '2026-10-18',
            'remarks' => 'Strong lab score',
        ]);

        $createResponse->assertRedirect(route('results.index'));
        $createResponse->assertSessionHas('success');

        $records = $this->storage->all();
        $this->assertCount(1, $records);
        $record = $records[0];
        $this->assertSame(95.0, (float) $record['percentage']);
        $this->assertSame('A+', $record['grade']);
        $this->assertSame('Pass', $record['result']);

        $this->get(route('results.show', $record['id']))
            ->assertOk()
            ->assertSee('ADM-2026-501')
            ->assertSee('95.00%');

        $this->get(route('results.edit', $record['id']))
            ->assertOk()
            ->assertSee('Update Examination Result');

        $updateResponse = $this->put(route('results.update', $record['id']), [
            'admission_number' => 'ADM-2026-501',
            'student_name' => 'Ishaan Verma',
            'class_name' => 'Class 10',
            'subject' => 'Physics',
            'exam_name' => 'Mid-Term Examination',
            'marks_obtained' => '20',
            'maximum_marks' => '80',
            'exam_date' => '2026-10-18',
            'remarks' => 'Corrected score',
        ]);

        $updateResponse->assertRedirect(route('results.show', $record['id']));
        $updated = $this->storage->find($record['id']);
        $this->assertNotNull($updated);
        $this->assertSame(25.0, (float) $updated['percentage']);
        $this->assertSame('F', $updated['grade']);
        $this->assertSame('Fail', $updated['result']);

        $deleteResponse = $this->delete(route('results.destroy', $record['id']));
        $deleteResponse->assertRedirect(route('results.index'));
        $this->assertNull($this->storage->find($record['id']));
        $this->get(route('results.show', $record['id']))->assertNotFound();
    }

    public function test_marks_validation_rejects_out_of_range_values(): void
    {
        $exceedsMax = $this->from(route('results.create'))->post(route('results.store'), [
            'admission_number' => 'ADM-2026-502',
            'class_name' => 'Class 9',
            'subject' => 'Science',
            'exam_name' => 'Unit Test 1',
            'marks_obtained' => '105',
            'maximum_marks' => '100',
            'exam_date' => '2026-10-18',
        ]);

        $exceedsMax->assertRedirect(route('results.create'));
        $exceedsMax->assertSessionHasErrors('marks_obtained');

        $negativeMarks = $this->from(route('results.create'))->post(route('results.store'), [
            'admission_number' => 'ADM-2026-502',
            'class_name' => 'Class 9',
            'subject' => 'Science',
            'exam_name' => 'Unit Test 1',
            'marks_obtained' => '-5',
            'maximum_marks' => '100',
            'exam_date' => '2026-10-18',
        ]);

        $negativeMarks->assertRedirect(route('results.create'));
        $negativeMarks->assertSessionHasErrors('marks_obtained');

        $zeroMax = $this->from(route('results.create'))->post(route('results.store'), [
            'admission_number' => 'ADM-2026-502',
            'class_name' => 'Class 9',
            'subject' => 'Science',
            'exam_name' => 'Unit Test 1',
            'marks_obtained' => '0',
            'maximum_marks' => '0',
            'exam_date' => '2026-10-18',
        ]);

        $zeroMax->assertRedirect(route('results.create'));
        $zeroMax->assertSessionHasErrors('maximum_marks');

        $this->assertCount(0, $this->storage->all());
    }

    public function test_results_can_be_filtered_by_student_class_subject_and_exam(): void
    {
        $this->storage->create([
            'admission_number' => 'ADM-101',
            'student_name' => 'Aarav',
            'class_name' => 'Class 10',
            'subject' => 'Mathematics',
            'exam_name' => 'Mid-Term',
            'marks_obtained' => 90,
            'maximum_marks' => 100,
            'exam_date' => '2026-10-10',
        ]);

        $this->storage->create([
            'admission_number' => 'ADM-102',
            'student_name' => 'Diya',
            'class_name' => 'Class 9',
            'subject' => 'English',
            'exam_name' => 'Unit Test 1',
            'marks_obtained' => 45,
            'maximum_marks' => 50,
            'exam_date' => '2026-09-10',
        ]);

        $this->get(route('results.index', ['student' => 'Diya']))
            ->assertOk()
            ->assertSee('ADM-102')
            ->assertDontSee('ADM-101');

        $this->get(route('results.index', ['class_name' => 'Class 10']))
            ->assertOk()
            ->assertSee('ADM-101')
            ->assertDontSee('ADM-102');

        $this->get(route('results.index', ['subject' => 'English']))
            ->assertOk()
            ->assertSee('ADM-102')
            ->assertDontSee('ADM-101');

        $this->get(route('results.index', ['exam_name' => 'Mid-Term']))
            ->assertOk()
            ->assertSee('ADM-101')
            ->assertDontSee('ADM-102');
    }

    public function test_report_card_and_csv_export_work(): void
    {
        $this->storage->create([
            'admission_number' => 'ADM-300',
            'student_name' => 'Meera Joshi',
            'class_name' => 'Class 11',
            'subject' => 'Chemistry',
            'exam_name' => 'Final Examination',
            'marks_obtained' => 75,
            'maximum_marks' => 100,
            'exam_date' => '2026-11-01',
        ]);

        $this->get(route('results.report-card', ['admission_number' => 'ADM-300']))
            ->assertOk()
            ->assertSee('Meera Joshi')
            ->assertSee('Chemistry')
            ->assertSee('75.00%');

        $csvResponse = $this->get(route('results.export'));
        $csvResponse->assertOk();
        $csvResponse->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('ADM-300', $csvResponse->getContent());
        $this->assertStringContainsString('Chemistry', $csvResponse->getContent());
    }

    public function test_dashboard_groups_multiple_subjects_under_one_student_exam_row(): void
    {
        $this->storage->create([
            'admission_number' => 'ADM-400',
            'student_name' => 'Ananya Gupta',
            'class_name' => 'Class 10',
            'subject' => 'Mathematics',
            'exam_name' => 'Mid-Term Examination',
            'marks_obtained' => 90,
            'maximum_marks' => 100,
            'exam_date' => '2026-10-10',
        ]);

        $this->storage->create([
            'admission_number' => 'ADM-400',
            'student_name' => 'Ananya Gupta',
            'class_name' => 'Class 10',
            'subject' => 'Science',
            'exam_name' => 'Mid-Term Examination',
            'marks_obtained' => 80,
            'maximum_marks' => 100,
            'exam_date' => '2026-10-12',
        ]);

        $this->get(route('results.index'))
            ->assertOk()
            ->assertSee('1 student exam')
            ->assertSee('2 subjects')
            ->assertSee('2 Subjects')
            ->assertSee('170')
            ->assertSee('200')
            ->assertSee('85.00%')
            ->assertSee('Show Subjects')
            ->assertSee('Mathematics')
            ->assertSee('Science');
    }

    public function test_user_can_store_multiple_subjects_in_a_single_submission(): void
    {
        $response = $this->post(route('results.store'), [
            'admission_number' => 'ADM-2026-700',
            'student_name' => 'Kabir Rao',
            'class_name' => 'Class 10',
            'exam_name' => 'Pre-Board Examination',
            'exam_date' => '2026-12-15',
            'subjects' => [
                [
                    'subject' => 'Mathematics',
                    'marks_obtained' => '90',
                    'maximum_marks' => '100',
                    'remarks' => 'Excellent',
                ],
                [
                    'subject' => 'Science',
                    'marks_obtained' => '75',
                    'maximum_marks' => '100',
                    'remarks' => null,
                ],
                [
                    'subject' => 'English',
                    'marks_obtained' => '80',
                    'maximum_marks' => '100',
                    'remarks' => 'Good writing',
                ],
            ],
        ]);

        $response->assertRedirect(route('results.index'));
        $response->assertSessionHas('success');

        $records = $this->storage->all();
        $this->assertCount(3, $records);

        $report = $this->storage->studentReportCard('ADM-2026-700', 'Pre-Board Examination');
        $this->assertNotNull($report);
        $this->assertSame(245.0, $report['total_marks_obtained']);
        $this->assertSame(300.0, $report['total_maximum_marks']);
        $this->assertSame(81.67, $report['overall_percentage']);
        $this->assertSame('A', $report['overall_grade']);
        $this->assertSame('Pass', $report['overall_result']);

        $this->get(route('results.report-card', [
            'admission_number' => 'ADM-2026-700',
            'exam_name' => 'Pre-Board Examination',
        ]))
            ->assertOk()
            ->assertSee('Official Academic Statement of Marks')
            ->assertSee('Kabir Rao')
            ->assertSee('245')
            ->assertSee('81.67%')
            ->assertSee('Class Teacher')
            ->assertSee('Examination Controller')
            ->assertSee('Principal / Headmaster');
    }

    public function test_multi_subject_validation_rejects_out_of_range_row_atomically(): void
    {
        $response = $this->from(route('results.create'))->post(route('results.store'), [
            'admission_number' => 'ADM-2026-701',
            'student_name' => 'Nisha Verma',
            'class_name' => 'Class 9',
            'exam_name' => 'Unit Test 2',
            'exam_date' => '2026-12-16',
            'subjects' => [
                [
                    'subject' => 'Mathematics',
                    'marks_obtained' => '80',
                    'maximum_marks' => '100',
                ],
                [
                    'subject' => 'Science',
                    'marks_obtained' => '120',
                    'maximum_marks' => '100',
                ],
            ],
        ]);

        $response->assertRedirect(route('results.create'));
        $response->assertSessionHasErrors('subjects.1.marks_obtained');
        $this->assertCount(0, $this->storage->all());
    }
}
