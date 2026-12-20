<?php

return [
    /*
    |--------------------------------------------------------------------------
    | JSON File Persistence Settings
    |--------------------------------------------------------------------------
    |
    | All school exam results are stored in a JSON file on the configured
    | filesystem disk instead of a relational database.
    |
    */
    'disk' => env('RESULTS_STORAGE_DISK', 'local'),
    'path' => env('RESULTS_STORAGE_PATH', 'results.json'),

    /*
    |--------------------------------------------------------------------------
    | Grading & Passing Threshold
    |--------------------------------------------------------------------------
    */
    'pass_percentage' => 33.0,

    'grade_scale' => [
        ['min' => 90, 'grade' => 'A+', 'label' => 'Outstanding'],
        ['min' => 80, 'grade' => 'A', 'label' => 'Excellent'],
        ['min' => 70, 'grade' => 'B+', 'label' => 'Very Good'],
        ['min' => 60, 'grade' => 'B', 'label' => 'Good'],
        ['min' => 50, 'grade' => 'C', 'label' => 'Average'],
        ['min' => 33, 'grade' => 'D', 'label' => 'Pass'],
        ['min' => 0, 'grade' => 'F', 'label' => 'Fail'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Form Suggestions
    |--------------------------------------------------------------------------
    */
    'suggested_classes' => [
        'Class 1',
        'Class 2',
        'Class 3',
        'Class 4',
        'Class 5',
        'Class 6',
        'Class 7',
        'Class 8',
        'Class 9',
        'Class 10',
        'Class 11',
        'Class 12',
    ],

    'suggested_subjects' => [
        'Mathematics',
        'Science',
        'English',
        'Hindi',
        'Social Studies',
        'Computer Science',
        'Physics',
        'Chemistry',
        'Biology',
        'History',
        'Geography',
    ],

    'suggested_exams' => [
        'Unit Test 1',
        'Unit Test 2',
        'Mid-Term Examination',
        'Pre-Board Examination',
        'Final Examination',
    ],
];
