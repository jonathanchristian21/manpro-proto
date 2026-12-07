<?php

return [
    'university' => [
        'name' => 'Petra Christian University',
        'short_name' => 'UK Petra',
        'city' => 'Surabaya, Indonesia',
    ],

    'profile' => [
        'semesters' => range(1, 8),
        'academic_years' => [
            '2026/2027 Odd',
            '2026/2027 Even',
            '2027/2028 Odd',
            '2027/2028 Even',
            '2028/2029 Odd',
            '2028/2029 Even',
        ],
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
        'experience_types' => [
            'Internship',
            'MBKM participation',
            'Certification',
            'Project',
        ],
        'experience_months' => [
            'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
            'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
        ],
        'experience_years' => range(2022, (int) date('Y') + 1),
    ],

    'survey_course_support' => json_decode(
        file_get_contents(__DIR__.'/survey-course-support.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    ),

    'study_plan' => [
        'max_courses' => 8,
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
            ['label' => 'Academic Profile', 'route' => 'profile'],
            ['label' => 'Recommendations', 'route' => 'recommendations'],
            ['label' => 'Course Pathways', 'route' => 'pathways'],
            ['label' => 'My Study Plan', 'route' => 'study-plan'],
        ],
    ],
];
