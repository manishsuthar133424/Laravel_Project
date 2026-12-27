<?php

namespace Database\Seeders;

use App\Models\ExamResult;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

/**
 * Imports existing exam result records from storage/app/private/results.json into MySQL.
 */
class ExamResultSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $backupPath = storage_path('app/private/results.json');

        if (! File::exists($backupPath)) {
            $this->command?->warn("Backup file not found at {$backupPath}. Skipping import.");

            return;
        }

        $raw = trim(File::get($backupPath));

        if ($raw === '') {
            return;
        }

        try {
            $records = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException(
                sprintf('Unable to decode backup JSON file [%s]: %s', $backupPath, $exception->getMessage()),
                previous: $exception
            );
        }

        if (! is_array($records)) {
            return;
        }

        $imported = 0;

        foreach ($records as $row) {
            if (! is_array($row) || empty($row['id'])) {
                continue;
            }

            $model = ExamResult::query()->firstOrNew(['id' => (string) $row['id']]);
            $model->id = (string) $row['id'];
            $model->admission_number = trim((string) ($row['admission_number'] ?? ''));
            $model->student_name = isset($row['student_name']) && trim((string) $row['student_name']) !== ''
                ? trim((string) $row['student_name'])
                : null;
            $model->class_name = trim((string) ($row['class_name'] ?? ''));
            $model->subject = trim((string) ($row['subject'] ?? ''));
            $model->exam_name = trim((string) ($row['exam_name'] ?? ''));
            $model->marks_obtained = round((float) ($row['marks_obtained'] ?? 0), 2);
            $model->maximum_marks = round((float) ($row['maximum_marks'] ?? 0), 2);
            $model->percentage = round((float) ($row['percentage'] ?? 0), 2);
            $model->grade = (string) ($row['grade'] ?? 'F');
            $model->result = (string) ($row['result'] ?? 'Fail');
            $model->exam_date = trim((string) ($row['exam_date'] ?? ''));
            $model->remarks = isset($row['remarks']) && trim((string) $row['remarks']) !== ''
                ? trim((string) $row['remarks'])
                : null;

            $model->timestamps = false;

            if (! empty($row['created_at'])) {
                $model->created_at = Carbon::parse((string) $row['created_at']);
            }

            if (! empty($row['updated_at'])) {
                $model->updated_at = Carbon::parse((string) $row['updated_at']);
            }

            $model->save();
            $imported++;
        }

        $this->command?->info("Imported {$imported} exam result record(s) from results.json (idempotent).");
    }
}
