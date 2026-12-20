<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates incoming exam result payloads for both creation and updates.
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
        return [
            'admission_number' => ['required', 'string', 'max:50'],
            'student_name' => ['nullable', 'string', 'max:100'],
            'class_name' => ['required', 'string', 'max:50'],
            'subject' => ['required', 'string', 'max:100'],
            'exam_name' => ['required', 'string', 'max:100'],
            'marks_obtained' => ['required', 'numeric', 'min:0', 'lte:maximum_marks'],
            'maximum_marks' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'exam_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ];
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
            'subject.required' => 'Please select or enter the subject.',
            'exam_name.required' => 'Please select or enter the exam name.',
            'marks_obtained.required' => 'Please enter the marks obtained.',
            'marks_obtained.numeric' => 'Marks obtained must be a valid number.',
            'marks_obtained.min' => 'Marks obtained cannot be negative (minimum 0).',
            'marks_obtained.lte' => 'Marks obtained cannot exceed maximum marks.',
            'maximum_marks.required' => 'Please enter the maximum marks.',
            'maximum_marks.numeric' => 'Maximum marks must be a valid number.',
            'maximum_marks.gt' => 'Maximum marks must be greater than zero.',
            'maximum_marks.max' => 'Maximum marks cannot exceed 10,000.',
            'exam_date.required' => 'Please choose the examination date.',
            'exam_date.date' => 'Please enter a valid examination date.',
        ];
    }
}
