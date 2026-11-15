<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identity
    |--------------------------------------------------------------------------
    |
    | Every value in this file is illustrative and supports the frontend
    | prototype only. It is not official university curriculum data.
    |
    */

    'university' => [
        'name' => 'Petra Christian University',
        'short_name' => 'UK Petra',
        'city' => 'Surabaya, Indonesia',
        'program' => 'Business Information System',
        'cohort' => 'BIS 2024',
    ],

    'student' => [
        'name' => 'Jonathan Santoso',
        'first_name' => 'Jonathan',
        'initials' => 'JS',
        'program' => 'Business Information System',
        'cohort' => 'BIS 2024',
        'semester' => 5,
        'gpa' => 3.72,
    ],

    'academic_year' => [
        'label' => '2026/2027',
        'term' => 'Odd',
        'short' => '2026/27 · Odd',
        'target_term' => 'Even',
        'target_short' => '2026/27 · Even',
        'target_semester' => 6,
    ],

    'meta' => [
        'data_period' => '2022–2026',
        'cohort_size' => '1,286',
        'record_count' => '18,420',
        'graduation_sks' => 144,
    ],

    /*
    |--------------------------------------------------------------------------
    | Overview
    |--------------------------------------------------------------------------
    */

    'academic_overview' => [
        'metrics' => [
            [
                'label' => 'Current GPA',
                'value' => '3.72',
                'unit' => '/ 4.00',
                'note' => 'Across 79 completed SKS.',
                'progress' => 93,
            ],
            [
                'label' => 'Current semester',
                'value' => '05',
                'unit' => 'of 08',
                'note' => 'Business Information System · BIS 2024.',
                'progress' => null,
            ],
            [
                'label' => 'Cumulative SKS',
                'value' => '79',
                'unit' => 'of 144',
                'note' => '18 SKS in progress this semester.',
                'progress' => 55,
            ],
            [
                'label' => 'Curriculum completion',
                'value' => '55',
                'unit' => '%',
                'note' => 'On track for an eight-semester finish.',
                'progress' => 55,
            ],
        ],
    ],

    'overview_pathway' => [
        ['semester' => 1, 'code' => 'CS101', 'name' => 'Algoritma dan Pemrograman', 'tone' => 'foundation'],
        ['semester' => 2, 'code' => 'IS102', 'name' => 'Basis Data', 'tone' => 'core'],
        ['semester' => 3, 'code' => 'IS201', 'name' => 'Analisis dan Desain Sistem Informasi', 'tone' => 'core'],
        ['semester' => 4, 'code' => 'IS303', 'name' => 'Kecerdasan Artifisial dan Pembelajaran Mesin', 'tone' => 'data'],
        ['semester' => 5, 'code' => 'BI401', 'name' => 'Kecerdasan Bisnis', 'tone' => 'data'],
        ['semester' => 6, 'code' => 'IS406', 'name' => 'LEAP Industrial Training', 'tone' => 'synthesis'],
        ['semester' => 7, 'code' => 'IS501', 'name' => 'Manajemen Proyek Teknologi Informasi', 'tone' => 'core'],
        ['semester' => 8, 'code' => 'IS601', 'name' => 'Skripsi', 'tone' => 'synthesis'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Academic profile
    |--------------------------------------------------------------------------
    */

    'profile' => [
        'programs' => [
            'Informatics',
            'Data Science & Analytics',
            'Business Information System',
        ],
        'concentrations' => [
            'Informatics' => [
                'Artificial Intelligence',
                'Full Stack Development',
                'Cyber Security',
                'Game Development',
            ],
            'Data Science & Analytics' => [
                'Data Science & Analytics',
            ],
            'Business Information System' => [
                'Business Intelligence',
                'Enterprise Information System',
            ],
        ],
        'semesters' => [1, 2, 3, 4, 5, 6, 7, 8],
        'academic_years' => [
            '2026/2027 Odd',
            '2026/2027 Even',
            '2027/2028 Odd',
            '2027/2028 Even',
        ],
        'defaults' => [
            'study_program' => 'Business Information System',
            'current_semester' => '5',
            'academic_year' => '2026/2027 Odd',
            'gpa' => '3.72',
            'expected_sks' => '18',
        ],
        'grades' => [
            'A' => 4.00,
            'B+' => 3.50,
            'B' => 3.00,
            'C+' => 2.50,
            'C' => 2.00,
            'D' => 1.00,
            'E' => 0.00,
            'N/A' => null,
        ],
        'selected_interests' => [
            'Business Intelligence',
        ],
        'career_fields' => [
            'Data & Analytics',
            'Enterprise Technology',
            'Software Engineering',
            'Digital Business',
            'Consulting',
            'Product Management',
        ],
        'default_career_field' => 'Data & Analytics',
        'career_roles' => [
            'Data Analyst',
            'Business Intelligence Analyst',
            'Software Engineer',
            'Data Engineer',
            'Business Analyst',
            'IT Project Manager',
            'ERP Consultant',
            'Product Analyst',
        ],
        'selected_roles' => [
            'Data Analyst',
            'Business Intelligence Analyst',
            'Data Engineer',
        ],
        'completed_courses' => [
            ['code' => 'ACC101', 'name' => 'Pengantar Akuntansi', 'sks' => 2, 'semester' => 1, 'grade' => 'A'],
            ['code' => 'CS101', 'name' => 'Algoritma dan Pemrograman', 'sks' => 5, 'semester' => 1, 'grade' => 'A'],
            ['code' => 'CS102', 'name' => 'Dasar Sistem Komputer', 'sks' => 2, 'semester' => 1, 'grade' => 'B+'],
            ['code' => 'MAT101', 'name' => 'Kalkulus', 'sks' => 3, 'semester' => 1, 'grade' => 'B+'],
            ['code' => 'MKW101', 'name' => 'Bahasa Indonesia', 'sks' => 2, 'semester' => 1, 'grade' => 'A'],
            ['code' => 'MKW102', 'name' => 'Agama dan Hidup Bermakna', 'sks' => 4, 'semester' => 1, 'grade' => 'A'],
            ['code' => 'MKW103', 'name' => 'Bahasa Inggris', 'sks' => 2, 'semester' => 1, 'grade' => 'B+'],
            ['code' => 'IS102', 'name' => 'Basis Data', 'sks' => 3, 'semester' => 2, 'grade' => 'A'],
            ['code' => 'CS201', 'name' => 'Jaringan Komputer', 'sks' => 3, 'semester' => 2, 'grade' => 'B+'],
            ['code' => 'CS202', 'name' => 'Pemrograman Berorientasi Obyek', 'sks' => 3, 'semester' => 2, 'grade' => 'A'],
            ['code' => 'MAT102', 'name' => 'Matematika Diskrit', 'sks' => 3, 'semester' => 2, 'grade' => 'B'],
            ['code' => 'MAT103', 'name' => 'Statistika Dasar', 'sks' => 3, 'semester' => 2, 'grade' => 'A'],
            ['code' => 'COM101', 'name' => 'Komunikasi Interpersonal', 'sks' => 3, 'semester' => 2, 'grade' => 'B'],
            ['code' => 'MKW104', 'name' => 'Pancasila', 'sks' => 2, 'semester' => 2, 'grade' => 'A'],
            ['code' => 'IS201', 'name' => 'Analisis dan Desain Sistem Informasi', 'sks' => 3, 'semester' => 3, 'grade' => 'A'],
            ['code' => 'CS301', 'name' => 'Arsitektur dan Organisasi Komputer', 'sks' => 3, 'semester' => 3, 'grade' => 'B+'],
            ['code' => 'CS203', 'name' => 'Struktur Data', 'sks' => 3, 'semester' => 3, 'grade' => 'A'],
            ['code' => 'IS202', 'name' => 'Tata Kelola Teknologi Informasi', 'sks' => 3, 'semester' => 3, 'grade' => 'B+'],
            ['code' => 'IS203', 'name' => 'Teknologi Web', 'sks' => 3, 'semester' => 3, 'grade' => 'A'],
            ['code' => 'MKW105', 'name' => 'Kewarganegaraan', 'sks' => 2, 'semester' => 3, 'grade' => 'B+'],
            ['code' => 'IS204', 'name' => 'Kepemimpinan Digital', 'sks' => 2, 'semester' => 3, 'grade' => 'A'],
            ['code' => 'IS301', 'name' => 'Rekayasa Perangkat Lunak', 'sks' => 3, 'semester' => 4, 'grade' => 'A'],
            ['code' => 'IS302', 'name' => 'Analisis Proses Bisnis', 'sks' => 3, 'semester' => 4, 'grade' => 'A'],
            ['code' => 'CS302', 'name' => 'Operasi Siber', 'sks' => 3, 'semester' => 4, 'grade' => 'B+'],
            ['code' => 'CS303', 'name' => 'Sistem Operasi', 'sks' => 3, 'semester' => 4, 'grade' => 'B+'],
            ['code' => 'IS303', 'name' => 'Kecerdasan Artifisial dan Pembelajaran Mesin', 'sks' => 3, 'semester' => 4, 'grade' => 'B+'],
            ['code' => 'IS304', 'name' => 'Framework dan Implementasi Sistem Web', 'sks' => 3, 'semester' => 4, 'grade' => 'B+'],
            ['code' => 'MKW106', 'name' => 'Etika Profesi', 'sks' => 2, 'semester' => 4, 'grade' => 'B+'],
            ['code' => 'IS401', 'name' => 'Perencanaan Sumber Daya Enterprise', 'sks' => 3, 'semester' => 5, 'grade' => 'N/A'],
            ['code' => 'IS402', 'name' => 'Sistem Terdistribusi', 'sks' => 3, 'semester' => 5, 'grade' => 'N/A'],
            ['code' => 'IS403', 'name' => 'Pengalaman Pengguna', 'sks' => 3, 'semester' => 5, 'grade' => 'N/A'],
            ['code' => 'MAT301', 'name' => 'Matematika Bisnis', 'sks' => 3, 'semester' => 5, 'grade' => 'N/A'],
            ['code' => 'IS404', 'name' => 'Kewirausahaan Teknologi', 'sks' => 3, 'semester' => 5, 'grade' => 'N/A'],
            ['code' => 'BI401', 'name' => 'Kecerdasan Bisnis', 'sks' => 3, 'semester' => 5, 'grade' => 'N/A'],
        ],
        'course_catalog' => [
            ['code' => 'ACC101', 'name' => 'Pengantar Akuntansi', 'sks' => 2],
            ['code' => 'CS101', 'name' => 'Algoritma dan Pemrograman', 'sks' => 5],
            ['code' => 'CS102', 'name' => 'Dasar Sistem Komputer', 'sks' => 2],
            ['code' => 'MAT101', 'name' => 'Kalkulus', 'sks' => 3],
            ['code' => 'MKW101', 'name' => 'Bahasa Indonesia', 'sks' => 2],
            ['code' => 'MKW102', 'name' => 'Agama dan Hidup Bermakna', 'sks' => 4],
            ['code' => 'MKW103', 'name' => 'Bahasa Inggris', 'sks' => 2],
            ['code' => 'IS102', 'name' => 'Basis Data', 'sks' => 3],
            ['code' => 'CS201', 'name' => 'Jaringan Komputer', 'sks' => 3],
            ['code' => 'CS202', 'name' => 'Pemrograman Berorientasi Obyek', 'sks' => 3],
            ['code' => 'MAT102', 'name' => 'Matematika Diskrit', 'sks' => 3],
            ['code' => 'MAT103', 'name' => 'Statistika Dasar', 'sks' => 3],
            ['code' => 'COM101', 'name' => 'Komunikasi Interpersonal', 'sks' => 3],
            ['code' => 'MKW104', 'name' => 'Pancasila', 'sks' => 2],
            ['code' => 'IS201', 'name' => 'Analisis dan Desain Sistem Informasi', 'sks' => 3],
            ['code' => 'CS301', 'name' => 'Arsitektur dan Organisasi Komputer', 'sks' => 3],
            ['code' => 'CS203', 'name' => 'Struktur Data', 'sks' => 3],
            ['code' => 'IS202', 'name' => 'Tata Kelola Teknologi Informasi', 'sks' => 3],
            ['code' => 'IS203', 'name' => 'Teknologi Web', 'sks' => 3],
            ['code' => 'MKW105', 'name' => 'Kewarganegaraan', 'sks' => 2],
            ['code' => 'IS204', 'name' => 'Kepemimpinan Digital', 'sks' => 2],
            ['code' => 'IS301', 'name' => 'Rekayasa Perangkat Lunak', 'sks' => 3],
            ['code' => 'IS302', 'name' => 'Analisis Proses Bisnis', 'sks' => 3],
            ['code' => 'CS302', 'name' => 'Operasi Siber', 'sks' => 3],
            ['code' => 'CS303', 'name' => 'Sistem Operasi', 'sks' => 3],
            ['code' => 'IS303', 'name' => 'Kecerdasan Artifisial dan Pembelajaran Mesin', 'sks' => 3],
            ['code' => 'IS304', 'name' => 'Framework dan Implementasi Sistem Web', 'sks' => 3],
            ['code' => 'MKW106', 'name' => 'Etika Profesi', 'sks' => 2],
            ['code' => 'IS401', 'name' => 'Perencanaan Sumber Daya Enterprise', 'sks' => 3],
            ['code' => 'IS402', 'name' => 'Sistem Terdistribusi', 'sks' => 3],
            ['code' => 'IS403', 'name' => 'Pengalaman Pengguna', 'sks' => 3],
            ['code' => 'MAT301', 'name' => 'Matematika Bisnis', 'sks' => 3],
            ['code' => 'IS404', 'name' => 'Kewirausahaan Teknologi', 'sks' => 3],
            ['code' => 'BI401', 'name' => 'Kecerdasan Bisnis', 'sks' => 3],
            ['code' => 'IS405', 'name' => 'Kerja Praktek', 'sks' => 2],
            ['code' => 'IS406', 'name' => 'LEAP Industrial Training', 'sks' => 6],
            ['code' => 'IS407', 'name' => 'LEAP Professional Development', 'sks' => 6],
            ['code' => 'BI402', 'name' => 'Manajemen Pengetahuan', 'sks' => 3],
            ['code' => 'BI404', 'name' => 'Penambangan Data', 'sks' => 3],
            ['code' => 'IS501', 'name' => 'Manajemen Proyek Teknologi Informasi', 'sks' => 3],
            ['code' => 'CS501', 'name' => 'Pertahanan Jaringan', 'sks' => 3],
            ['code' => 'IS502', 'name' => 'Metodologi Penelitian', 'sks' => 3],
            ['code' => 'BI403', 'name' => 'Pengambilan Keputusan Multikriteria', 'sks' => 3],
            ['code' => 'BI405', 'name' => 'Penambangan Teks, Web, dan Proses', 'sks' => 3],
            ['code' => 'BI406', 'name' => 'Analisis Big Data', 'sks' => 3],
            ['code' => 'IS601', 'name' => 'Skripsi', 'sks' => 6],
            ['code' => 'BI407', 'name' => 'Pemodelan Data untuk Data Science', 'sks' => 3],
            ['code' => 'EI401', 'name' => 'Arsitektur Enterprise', 'sks' => 3],
            ['code' => 'EI402', 'name' => 'Audit Sistem Informasi', 'sks' => 3],
            ['code' => 'EI403', 'name' => 'Manajemen Hubungan Pelanggan', 'sks' => 3],
            ['code' => 'EI404', 'name' => 'Sistem Informasi Manufaktur', 'sks' => 3],
            ['code' => 'EI405', 'name' => 'Perencanaan Teknis Sumber Daya Enterprise', 'sks' => 3],
        ],
        'experience' => [
            [
                'type' => 'Internship',
                'icon' => 'briefcase',
                'title' => 'Data Analyst Intern',
                'organization' => 'Nusantara Retail Group',
                'start_month' => 'Jun',
                'start_year' => 2026,
                'end_month' => 'Aug',
                'end_year' => 2026,
                'description' => 'Built weekly sales dashboards and documented a repeatable reporting workflow for the operations team.',
            ],
            [
                'type' => 'Certification',
                'icon' => 'badge-check',
                'title' => 'Google Data Analytics Professional Certificate',
                'organization' => 'Coursera',
                'start_month' => 'Feb',
                'start_year' => 2026,
                'end_month' => 'Apr',
                'end_year' => 2026,
                'description' => 'Coursework in SQL, spreadsheets, Tableau, and R foundations.',
            ],
            [
                'type' => 'Project',
                'icon' => 'layers',
                'title' => 'Campus canteen demand study',
                'organization' => 'BIS Faculty Project',
                'start_month' => 'Sep',
                'start_year' => 2026,
                'end_month' => 'Nov',
                'end_year' => 2026,
                'description' => 'Explored purchase patterns across 12 campus vendors with a small student team.',
            ],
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
        'experience_years' => [2023, 2024, 2025, 2026, 2027],
        'goals' => 'I want to build a career in business intelligence and pursue a capstone project around decision support for small and medium enterprises.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Recommended courses
    |--------------------------------------------------------------------------
    */

    'courses' => [
        'BI404' => [
            'code' => 'BI404',
            'name' => 'Penambangan Data',
            'sks' => 3,
            'priority' => 'High',
            'priority_rank' => 1,
            'categories' => ['bi'],
            'category_label' => 'Business Intelligence',
            'match' => 96,
            'focus' => 'Pattern discovery & predictive analytics',
            'career_relevance' => 'Data Analyst · BI Analyst',
            'offered' => 'Even semester',
            'format' => 'Lecture + lab',
            'prerequisite_summary' => 'No formal prerequisite mapped',
            'explanation' => 'Turns your machine learning and database foundations into practical pattern discovery for business problems.',
            'prerequisites' => [],
            'next_courses' => [],
            'skills' => ['Classification', 'Clustering', 'Model evaluation'],
            'description' => 'An applied introduction to finding useful patterns in structured and semi-structured business data.',
        ],
        'BI402' => [
            'code' => 'BI402',
            'name' => 'Manajemen Pengetahuan',
            'sks' => 3,
            'priority' => 'High',
            'priority_rank' => 2,
            'categories' => ['bi', 'eis'],
            'category_label' => 'BI · EIS',
            'match' => 92,
            'focus' => 'Knowledge management & decision support',
            'career_relevance' => 'BI Analyst · Business Analyst',
            'offered' => 'Even semester',
            'format' => 'Lecture + case study',
            'prerequisite_summary' => 'No formal prerequisite mapped',
            'explanation' => 'Connects your business intelligence concentration with how organisations capture, share, and reuse knowledge.',
            'prerequisites' => [],
            'next_courses' => [],
            'skills' => ['Knowledge mapping', 'Communities of practice', 'Decision support'],
            'description' => 'A case-led study of how organisations turn individual expertise into shared, reusable knowledge.',
        ],
        'IS406' => [
            'code' => 'IS406',
            'name' => 'LEAP Industrial Training',
            'sks' => 6,
            'priority' => 'High',
            'priority_rank' => 3,
            'categories' => [],
            'category_label' => 'LEAP track',
            'match' => 90,
            'focus' => 'Industry immersion & applied projects',
            'career_relevance' => 'Data Analyst · BI Analyst',
            'offered' => 'Even semester',
            'format' => 'Industrial training',
            'prerequisite_summary' => 'No formal prerequisite mapped',
            'explanation' => 'The flagship industry placement in the BIS curriculum, giving you a full semester of supervised workplace practice.',
            'prerequisites' => [],
            'next_courses' => [],
            'skills' => ['Workplace practice', 'Project delivery', 'Professional communication'],
            'description' => 'A supervised industrial training block where you apply coursework inside a real organisation.',
        ],
        'IS407' => [
            'code' => 'IS407',
            'name' => 'LEAP Professional Development',
            'sks' => 6,
            'priority' => 'Medium',
            'priority_rank' => 4,
            'categories' => [],
            'category_label' => 'LEAP track',
            'match' => 87,
            'focus' => 'Professional skills & career readiness',
            'career_relevance' => 'BI Analyst · Consultant',
            'offered' => 'Even semester',
            'format' => 'Professional development',
            'prerequisite_summary' => 'No formal prerequisite mapped',
            'explanation' => 'Builds the consulting, communication, and career-readiness skills that surround the LEAP industrial placement.',
            'prerequisites' => [],
            'next_courses' => [],
            'skills' => ['Consulting', 'Presentation', 'Career readiness'],
            'description' => 'A structured professional development programme that prepares you for the transition from campus to career.',
        ],
        'IS405' => [
            'code' => 'IS405',
            'name' => 'Kerja Praktek',
            'sks' => 2,
            'priority' => 'Medium',
            'priority_rank' => 5,
            'categories' => [],
            'category_label' => 'Practical work',
            'match' => 84,
            'focus' => 'Supervised practical work',
            'career_relevance' => 'Business Analyst · IT Consultant',
            'offered' => 'Even semester',
            'format' => 'Practical work',
            'prerequisite_summary' => 'No formal prerequisite mapped',
            'explanation' => 'A shorter supervised work placement that satisfies the practical work requirement alongside the LEAP track.',
            'prerequisites' => [],
            'next_courses' => [],
            'skills' => ['Requirements gathering', 'Documentation', 'Client communication'],
            'description' => 'Supervised practical work in an organisation, documented and assessed as part of the BIS curriculum.',
        ],
    ],

    'recommendation_codes' => ['BI404', 'BI402', 'IS406', 'IS407', 'IS405'],

    'recommendation_summary' => [
        'target_semester' => 'Semester 6',
        'total_courses' => 5,
        'suggested_sks' => 20,
        'profile_alignment' => '94%',
        'model_note' => 'Illustrative analysis of BIS cohorts, 2022–2026',
    ],

    'recommendation_filters' => [
        ['key' => 'all', 'label' => 'All recommendations'],
        ['key' => 'bi', 'label' => 'Business Intelligence'],
        ['key' => 'eis', 'label' => 'Enterprise Information System'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Study plan
    |--------------------------------------------------------------------------
    */

    'study_plan' => [
        'max_sks' => 24,
        'initial_courses' => [
            ['code' => 'IS406', 'status' => 'Priority'],
            ['code' => 'IS407', 'status' => 'Priority'],
            ['code' => 'IS405', 'status' => 'Planned'],
        ],
        'statuses' => ['Planned', 'Priority', 'Backup'],
        'career_alignment' => 94,
        'workload_hours_per_sks' => 1,
        'guidance' => [
            'The degree requires 144 SKS in total.',
            'Keep the semester load at or below 24 SKS.',
            'Confirm prerequisites with your academic advisor.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Course pathways
    |--------------------------------------------------------------------------
    */

    'pathways' => [
        'filters' => [
            ['key' => 'all', 'label' => 'All pathways'],
            ['key' => 'bi', 'label' => 'Business Intelligence'],
            ['key' => 'eis', 'label' => 'Enterprise Information System'],
        ],
        'semesters' => [
            ['number' => 1, 'label' => '1st Semester', 'term' => 'Year 1 · Odd'],
            ['number' => 2, 'label' => '2nd Semester', 'term' => 'Year 1 · Even'],
            ['number' => 3, 'label' => '3rd Semester', 'term' => 'Year 2 · Odd'],
            ['number' => 4, 'label' => '4th Semester', 'term' => 'Year 2 · Even'],
            ['number' => 5, 'label' => '5th Semester', 'term' => 'Year 3 · Odd'],
            ['number' => 6, 'label' => '6th Semester', 'term' => 'Year 3 · Even'],
            ['number' => 7, 'label' => '7th Semester', 'term' => 'Year 4 · Odd'],
            ['number' => 8, 'label' => '8th Semester', 'term' => 'Year 4 · Even'],
        ],
        'selected_course' => 'BI404',
        'nodes' => [
            [
                'id' => 'ACC101', 'semester' => 1, 'lane' => 0, 'code' => 'ACC101',
                'name' => 'Pengantar Akuntansi', 'categories' => ['eis'],
                'description' => 'Recording, reporting, and interpreting the financial information behind business decisions.',
                'next_courses' => [],
            ],
            [
                'id' => 'CS101', 'semester' => 1, 'lane' => 1, 'code' => 'CS101',
                'name' => 'Algoritma dan Pemrograman', 'categories' => ['bi', 'eis'],
                'description' => 'Computational thinking and the foundations of writing useful programs.',
                'next_courses' => ['Pemrograman Berorientasi Obyek'],
            ],
            [
                'id' => 'CS102', 'semester' => 1, 'lane' => 2, 'code' => 'CS102',
                'name' => 'Dasar Sistem Komputer', 'categories' => [],
                'description' => 'How hardware and software layers combine into a working computer system.',
                'next_courses' => [],
            ],
            [
                'id' => 'MAT101', 'semester' => 1, 'lane' => 3, 'code' => 'MAT101',
                'name' => 'Kalkulus', 'categories' => ['bi'],
                'description' => 'Limits, derivatives, and integrals as tools for modelling change.',
                'next_courses' => [],
            ],
            [
                'id' => 'MKW101', 'semester' => 1, 'lane' => 4, 'code' => 'MKW101',
                'name' => 'Bahasa Indonesia', 'categories' => [],
                'description' => 'Academic writing and argumentation in Indonesian.',
                'next_courses' => [],
            ],
            [
                'id' => 'MKW102', 'semester' => 1, 'lane' => 5, 'code' => 'MKW102',
                'name' => 'Agama dan Hidup Bermakna', 'categories' => [],
                'description' => 'Ethics, meaning, and responsibility in personal and professional life.',
                'next_courses' => [],
            ],
            [
                'id' => 'MKW103', 'semester' => 1, 'lane' => 6, 'code' => 'MKW103',
                'name' => 'Bahasa Inggris', 'categories' => [],
                'description' => 'English communication for academic and professional contexts.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS102', 'semester' => 2, 'lane' => 0, 'code' => 'IS102',
                'name' => 'Basis Data', 'categories' => ['bi', 'eis'],
                'description' => 'Relational data modelling and the design of dependable information stores.',
                'next_courses' => ['Analisis dan Desain Sistem Informasi'],
            ],
            [
                'id' => 'CS201', 'semester' => 2, 'lane' => 1, 'code' => 'CS201',
                'name' => 'Jaringan Komputer', 'categories' => ['eis'],
                'description' => 'Network layers, protocols, and the infrastructure behind connected systems.',
                'next_courses' => ['Operasi Siber'],
            ],
            [
                'id' => 'CS202', 'semester' => 2, 'lane' => 2, 'code' => 'CS202',
                'name' => 'Pemrograman Berorientasi Obyek', 'categories' => ['bi', 'eis'],
                'description' => 'Designing software through objects, interfaces, and reusable abstractions.',
                'next_courses' => ['Struktur Data'],
            ],
            [
                'id' => 'MAT102', 'semester' => 2, 'lane' => 3, 'code' => 'MAT102',
                'name' => 'Matematika Diskrit', 'categories' => ['bi'],
                'description' => 'Logic, sets, graphs, and the discrete structures behind computing.',
                'next_courses' => [],
            ],
            [
                'id' => 'MAT103', 'semester' => 2, 'lane' => 4, 'code' => 'MAT103',
                'name' => 'Statistika Dasar', 'categories' => ['bi'],
                'description' => 'Descriptive statistics, probability, and the language of evidence.',
                'next_courses' => [],
            ],
            [
                'id' => 'COM101', 'semester' => 2, 'lane' => 5, 'code' => 'COM101',
                'name' => 'Komunikasi Interpersonal', 'categories' => [],
                'description' => 'Listening, presenting, and working effectively with other people.',
                'next_courses' => [],
            ],
            [
                'id' => 'MKW104', 'semester' => 2, 'lane' => 6, 'code' => 'MKW104',
                'name' => 'Pancasila', 'categories' => [],
                'description' => 'The national philosophy and its role in civic life.',
                'next_courses' => ['Kewarganegaraan'],
            ],
            [
                'id' => 'IS201', 'semester' => 3, 'lane' => 0, 'code' => 'IS201',
                'name' => 'Analisis dan Desain Sistem Informasi', 'categories' => ['bi', 'eis'],
                'description' => 'Translating organisational needs into workable system designs.',
                'next_courses' => ['Rekayasa Perangkat Lunak', 'Analisis Proses Bisnis'],
            ],
            [
                'id' => 'CS301', 'semester' => 3, 'lane' => 1, 'code' => 'CS301',
                'name' => 'Arsitektur dan Organisasi Komputer', 'categories' => [],
                'description' => 'The structure of processors, memory, and the machine beneath software.',
                'next_courses' => [],
            ],
            [
                'id' => 'CS203', 'semester' => 3, 'lane' => 2, 'code' => 'CS203',
                'name' => 'Struktur Data', 'categories' => ['bi', 'eis'],
                'description' => 'Organising data for efficient storage, search, and manipulation.',
                'next_courses' => ['Kecerdasan Artifisial dan Pembelajaran Mesin'],
            ],
            [
                'id' => 'IS202', 'semester' => 3, 'lane' => 3, 'code' => 'IS202',
                'name' => 'Tata Kelola Teknologi Informasi', 'categories' => ['eis'],
                'description' => 'How organisations align, govern, and account for their technology investments.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS203', 'semester' => 3, 'lane' => 4, 'code' => 'IS203',
                'name' => 'Teknologi Web', 'categories' => ['bi'],
                'description' => 'Building usable web systems from interface to data layer.',
                'next_courses' => ['Framework dan Implementasi Sistem Web'],
            ],
            [
                'id' => 'MKW105', 'semester' => 3, 'lane' => 5, 'code' => 'MKW105',
                'name' => 'Kewarganegaraan', 'categories' => [],
                'description' => 'Rights, duties, and participation in a democratic society.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS204', 'semester' => 3, 'lane' => 6, 'code' => 'IS204',
                'name' => 'Kepemimpinan Digital', 'categories' => ['eis'],
                'description' => 'Leading teams and change in increasingly digital organisations.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS301', 'semester' => 4, 'lane' => 0, 'code' => 'IS301',
                'name' => 'Rekayasa Perangkat Lunak', 'categories' => ['bi', 'eis'],
                'description' => 'Engineering software from requirements through design, delivery, and maintenance.',
                'next_courses' => ['Manajemen Proyek Teknologi Informasi'],
            ],
            [
                'id' => 'IS302', 'semester' => 4, 'lane' => 1, 'code' => 'IS302',
                'name' => 'Analisis Proses Bisnis', 'categories' => ['eis'],
                'description' => 'Mapping, evaluating, and improving the processes that run a business.',
                'next_courses' => ['Perencanaan Sumber Daya Enterprise'],
            ],
            [
                'id' => 'CS302', 'semester' => 4, 'lane' => 2, 'code' => 'CS302',
                'name' => 'Operasi Siber', 'categories' => ['eis'],
                'description' => 'Defensive operations, monitoring, and incident response.',
                'next_courses' => ['Pertahanan Jaringan'],
            ],
            [
                'id' => 'CS303', 'semester' => 4, 'lane' => 3, 'code' => 'CS303',
                'name' => 'Sistem Operasi', 'categories' => [],
                'description' => 'Processes, memory, file systems, and the software that manages hardware.',
                'next_courses' => ['Sistem Terdistribusi'],
            ],
            [
                'id' => 'IS303', 'semester' => 4, 'lane' => 4, 'code' => 'IS303',
                'name' => 'Kecerdasan Artifisial dan Pembelajaran Mesin', 'categories' => ['bi'],
                'description' => 'Core supervised and unsupervised learning concepts with practical labs.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS304', 'semester' => 4, 'lane' => 5, 'code' => 'IS304',
                'name' => 'Framework dan Implementasi Sistem Web', 'categories' => ['bi'],
                'description' => 'Delivering production web applications with modern frameworks.',
                'next_courses' => [],
            ],
            [
                'id' => 'MKW106', 'semester' => 4, 'lane' => 6, 'code' => 'MKW106',
                'name' => 'Etika Profesi', 'categories' => [],
                'description' => 'Professional ethics, accountability, and responsible technology practice.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS401', 'semester' => 5, 'lane' => 0, 'code' => 'IS401',
                'name' => 'Perencanaan Sumber Daya Enterprise', 'categories' => ['eis'],
                'description' => 'Planning integrated enterprise resources around business capabilities.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS402', 'semester' => 5, 'lane' => 1, 'code' => 'IS402',
                'name' => 'Sistem Terdistribusi', 'categories' => ['bi', 'eis'],
                'description' => 'Designing systems that coordinate across networks and machines.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS403', 'semester' => 5, 'lane' => 2, 'code' => 'IS403',
                'name' => 'Pengalaman Pengguna', 'categories' => ['bi'],
                'description' => 'Designing interactions and interfaces around real user needs.',
                'next_courses' => [],
            ],
            [
                'id' => 'MAT301', 'semester' => 5, 'lane' => 3, 'code' => 'MAT301',
                'name' => 'Matematika Bisnis', 'categories' => ['bi', 'eis'],
                'description' => 'Quantitative methods for pricing, investment, and business decisions.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS404', 'semester' => 5, 'lane' => 4, 'code' => 'IS404',
                'name' => 'Kewirausahaan Teknologi', 'categories' => ['eis'],
                'description' => 'Turning technology ideas into viable products and ventures.',
                'next_courses' => [],
            ],
            [
                'id' => 'BI401', 'semester' => 5, 'lane' => 5, 'code' => 'BI401',
                'name' => 'Kecerdasan Bisnis', 'categories' => ['bi'],
                'description' => 'Turning operational data into timely, trustworthy decisions.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS405', 'semester' => 6, 'lane' => 0, 'code' => 'IS405',
                'name' => 'Kerja Praktek', 'categories' => [],
                'description' => 'Supervised practical work in an organisation, documented and assessed.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS406', 'semester' => 6, 'lane' => 1, 'code' => 'IS406',
                'name' => 'LEAP Industrial Training', 'categories' => ['bi', 'eis'],
                'description' => 'Supervised workplace practice where coursework meets a real organisation.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS407', 'semester' => 6, 'lane' => 2, 'code' => 'IS407',
                'name' => 'LEAP Professional Development', 'categories' => [],
                'description' => 'Professional skills, consulting, and career readiness.',
                'next_courses' => [],
            ],
            [
                'id' => 'BI402', 'semester' => 6, 'lane' => 3, 'code' => 'BI402',
                'name' => 'Manajemen Pengetahuan', 'categories' => ['bi', 'eis'],
                'description' => 'How organisations capture, share, and reuse expertise.',
                'next_courses' => [],
            ],
            [
                'id' => 'BI404', 'semester' => 6, 'lane' => 4, 'code' => 'BI404',
                'name' => 'Penambangan Data', 'categories' => ['bi'],
                'description' => 'Applied pattern discovery for classification, clustering, and prediction.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS501', 'semester' => 7, 'lane' => 0, 'code' => 'IS501',
                'name' => 'Manajemen Proyek Teknologi Informasi', 'categories' => ['bi', 'eis'],
                'description' => 'Planning, governing, and delivering technology projects.',
                'next_courses' => [],
            ],
            [
                'id' => 'CS501', 'semester' => 7, 'lane' => 1, 'code' => 'CS501',
                'name' => 'Pertahanan Jaringan', 'categories' => ['eis'],
                'description' => 'Defending networks through monitoring, hardening, and response.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS502', 'semester' => 7, 'lane' => 2, 'code' => 'IS502',
                'name' => 'Metodologi Penelitian', 'categories' => ['bi', 'eis'],
                'description' => 'Framing research questions and choosing defensible methods.',
                'next_courses' => ['Skripsi'],
            ],
            [
                'id' => 'BI403', 'semester' => 7, 'lane' => 3, 'code' => 'BI403',
                'name' => 'Pengambilan Keputusan Multikriteria', 'categories' => ['bi'],
                'description' => 'Structured decision methods for complex, competing criteria.',
                'next_courses' => [],
            ],
            [
                'id' => 'BI405', 'semester' => 7, 'lane' => 4, 'code' => 'BI405',
                'name' => 'Penambangan Teks, Web, dan Proses', 'categories' => ['bi'],
                'description' => 'Extracting insight from text, web, and process data.',
                'next_courses' => [],
            ],
            [
                'id' => 'BI406', 'semester' => 7, 'lane' => 5, 'code' => 'BI406',
                'name' => 'Analisis Big Data', 'categories' => ['bi'],
                'description' => 'Working with large, fast, and varied data at scale.',
                'next_courses' => [],
            ],
            [
                'id' => 'IS601', 'semester' => 8, 'lane' => 0, 'code' => 'IS601',
                'name' => 'Skripsi', 'categories' => ['bi', 'eis'],
                'description' => 'The final independent study that brings the curriculum together.',
                'next_courses' => [],
            ],
            [
                'id' => 'BI407', 'semester' => 8, 'lane' => 1, 'code' => 'BI407',
                'name' => 'Pemodelan Data untuk Data Science', 'categories' => ['bi'],
                'description' => 'Designing data models that support analysis and data science.',
                'next_courses' => [],
            ],
        ],
        'connections' => [
            ['from' => 'CS101', 'to' => 'CS202', 'type' => 'prerequisite'],
            ['from' => 'CS202', 'to' => 'CS203', 'type' => 'prerequisite'],
            ['from' => 'CS203', 'to' => 'IS303', 'type' => 'prerequisite'],
            ['from' => 'IS203', 'to' => 'IS304', 'type' => 'prerequisite'],
            ['from' => 'CS201', 'to' => 'CS302', 'type' => 'prerequisite'],
            ['from' => 'CS302', 'to' => 'CS501', 'type' => 'prerequisite'],
            ['from' => 'IS102', 'to' => 'IS201', 'type' => 'prerequisite'],
            ['from' => 'IS201', 'to' => 'IS301', 'type' => 'prerequisite'],
            ['from' => 'IS201', 'to' => 'IS302', 'type' => 'prerequisite'],
            ['from' => 'IS302', 'to' => 'IS401', 'type' => 'prerequisite'],
            ['from' => 'IS301', 'to' => 'IS501', 'type' => 'prerequisite'],
            ['from' => 'CS303', 'to' => 'IS402', 'type' => 'prerequisite'],
            ['from' => 'IS502', 'to' => 'IS601', 'type' => 'prerequisite'],
            ['from' => 'MKW104', 'to' => 'MKW105', 'type' => 'prerequisite'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Academic insights
    |--------------------------------------------------------------------------
    */

    'insights' => [
        'scope' => [
            'period' => '2022–2026',
            'cohorts' => '5 BIS cohorts',
            'journeys' => '1,286 student journeys',
            'records' => '18,420 course records',
        ],
        'combinations' => [
            ['label' => 'Kecerdasan Bisnis + Penambangan Data', 'value' => 84, 'note' => 'A frequent pairing in the Business Intelligence concentration.'],
            ['label' => 'Basis Data + Kecerdasan Bisnis', 'value' => 78, 'note' => 'A natural sequence from data foundations to decision support.'],
            ['label' => 'Perencanaan Sumber Daya Enterprise + Sistem Informasi Manufaktur', 'value' => 71, 'note' => 'Common among students in the Enterprise Information System concentration.'],
            ['label' => 'Kecerdasan Artifisial dan Pembelajaran Mesin + Penambangan Data', 'value' => 66, 'note' => 'Applied modelling courses often taken together.'],
            ['label' => 'Statistika Dasar + Analisis Big Data', 'value' => 62, 'note' => 'A foundation pairing for analytics-oriented courses.'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Footer
    |--------------------------------------------------------------------------
    */

    'footer' => [
        'tagline' => 'Your academic journey, thoughtfully planned.',
        'project' => 'Business Information System Project',
        'institution' => 'Petra Christian University',
        'links' => [
            ['label' => 'Overview', 'route' => 'overview'],
            ['label' => 'Academic Profile', 'route' => 'profile'],
            ['label' => 'Recommendations', 'route' => 'recommendations'],
            ['label' => 'Course Pathways', 'route' => 'pathways'],
            // Insights is temporarily hidden until it is needed again.
            // ['label' => 'Academic Insights', 'route' => 'insights'],
            ['label' => 'My Study Plan', 'route' => 'study-plan'],
        ],
    ],
];
