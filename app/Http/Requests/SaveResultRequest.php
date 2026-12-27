<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates incoming exam result payloads for both single-record and multi-subject creation/updates.
 */
class SaveResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $common = [
            'admission_number' => ['required', 'string', 'max:50'],
            'student_name' => ['nullable', 'string', 'max:100'],
            'class_name' => ['required', 'string', 'max:50'],
            'exam_name' => ['required', 'string', 'max:100'],
            'exam_date' => ['required', 'date'],
        ];

        if ($this->has('subjects') && is_array($this->input('subjects'))) {
            return array_merge($common, [
                'subjects' => ['required', 'array', 'min:1'],
                'subjects.*.subject' => ['required', 'string', 'max:100'],
                'subjects.*.marks_obtained' => ['required', 'numeric', 'min:0', 'lte:subjects.*.maximum_marks'],
                'subjects.*.maximum_marks' => ['required', 'numeric', 'gt:0', 'max:10000'],
                'subjects.*.remarks' => ['nullable', 'string', 'max:255'],
            ]);
        }

        return array_merge($common, [
            'subject' => ['required', 'string', 'max:100'],
            'marks_obtained' => ['required', 'numeric', 'min:0', 'lte:maximum_marks'],
            'maximum_marks' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'admission_number.required' => 'Please enter the student / admission number.',
            'class_name.required' => 'Please select or enter the class.',
            'exam_name.required' => 'Please select or enter the exam name.',
            'exam_date.required' => 'Please choose the examination date.',
            'exam_date.date' => 'Please enter a valid examination date.',
            'subject.required' => 'Please select or enter the subject.',
            'marks_obtained.required' => 'Please enter the marks obtained.',
            'marks_obtained.numeric' => 'Marks obtained must be a valid number.',
            'marks_obtained.min' => 'Marks obtained cannot be negative (minimum 0).',
            'marks_obtained.lte' => 'Marks obtained cannot exceed maximum marks.',
            'maximum_marks.required' => 'Please enter the maximum marks.',
            'maximum_marks.numeric' => 'Maximum marks must be a valid number.',
            'maximum_marks.gt' => 'Maximum marks must be greater than zero.',
            'maximum_marks.max' => 'Maximum marks cannot exceed 10,000.',
            'subjects.required' => 'Please add at least one subject.',
            'subjects.min' => 'Please add at least one subject.',
            'subjects.*.subject.required' => 'Please select or enter the subject name for every row.',
            'subjects.*.marks_obtained.required' => 'Please enter marks obtained for every subject.',
            'subjects.*.marks_obtained.numeric' => 'Marks obtained must be a valid number.',
            'subjects.*.marks_obtained.min' => 'Marks obtained cannot be negative (minimum 0).',
            'subjects.*.marks_obtained.lte' => 'Marks obtained cannot exceed maximum marks for that subject.',
            'subjects.*.maximum_marks.required' => 'Please enter maximum marks for every subject.',
            'subjects.*.maximum_marks.numeric' => 'Maximum marks must be a valid number.',
            'subjects.*.maximum_marks.gt' => 'Maximum marks must be greater than zero.',
            'subjects.*.maximum_marks.max' => 'Maximum marks cannot exceed 10,000.',
        ];
    }
}
