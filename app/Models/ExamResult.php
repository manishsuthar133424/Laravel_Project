<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model representing a student's exam result record stored in MySQL.
 */
class ExamResult extends Model
{
    use HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'exam_results';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_number',
        'student_name',
        'class_name',
        'subject',
        'exam_name',
        'marks_obtained',
        'maximum_marks',
        'percentage',
        'grade',
        'result',
        'exam_date',
        'remarks',
        'created_by',
        'updated_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'marks_obtained' => 'float',
            'maximum_marks' => 'float',
            'percentage' => 'float',
            'exam_date' => 'date:Y-m-d',
        ];
    }
}
