<?php

return [
    'university' => [
        'name' => 'Petra Christian University',
        'short_name' => 'UK Petra',
        'city' => 'Surabaya, Indonesia',
    ],

    'profile' => [
        'semesters' => range(1, 8),
        'grades' => [
            'A' => 4.0,
            'B+' => 3.5,
            'B' => 3.0,
            'C+' => 2.5,
            'C' => 2.0,
            'D' => 1.0,
            'E' => 0.0,
            'N/A' => null,
            'N/G' => null,
        ],
    ],

    'survey_course_support' => json_decode(
        file_get_contents(__DIR__.'/survey-course-support.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    ),

    'study_plan' => [
        'statuses' => ['Planned', 'Priority', 'Backup'],
        'guidance' => [
            'Keep the plan aligned with your curriculum semester.',
            'Confirm course offerings with your academic advisor.',
            'Save the plan to keep it across sessions.',
            'Export a CSV or print the plan for your advisor conversation.',
        ],
    ],

    'footer' => [
        'tagline' => 'Your academic journey, thoughtfully planned.',
        'project' => 'Academic Planning Project',
        'institution' => 'Petra Christian University',
        'links' => [
            ['label' => 'Overview', 'route' => 'overview'],
            ['label' => 'Profile & Curriculum', 'route' => 'profile'],
            ['label' => 'Recommendations', 'route' => 'recommendations'],
            ['label' => 'My Study Plan', 'route' => 'study-plan'],
        ],
    ],
];
