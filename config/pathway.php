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
                'note' => 'Up from 3.68 in semester 4.',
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
                'value' => '102',
                'unit' => 'of 144',
                'note' => '42 SKS remaining to graduate.',
                'progress' => 71,
            ],
            [
                'label' => 'Curriculum completion',
                'value' => '71',
                'unit' => '%',
                'note' => 'On track for an eight-semester finish.',
                'progress' => 71,
            ],
        ],
    ],

    'overview_pathway' => [
        ['semester' => 1, 'code' => 'IS101', 'name' => 'Business Foundations', 'tone' => 'foundation'],
        ['semester' => 2, 'code' => 'IS201', 'name' => 'Business Database Systems', 'tone' => 'core'],
        ['semester' => 3, 'code' => 'IS204', 'name' => 'Applied Data Analysis', 'tone' => 'core'],
        ['semester' => 4, 'code' => 'IS301', 'name' => 'Advanced Database Systems', 'tone' => 'core'],
        ['semester' => 5, 'code' => 'IS310', 'name' => 'Data Visualization', 'tone' => 'data'],
        ['semester' => 6, 'code' => 'IS312', 'name' => 'Business Intelligence', 'tone' => 'data'],
        ['semester' => 7, 'code' => 'IS401', 'name' => 'Analytics Capstone', 'tone' => 'synthesis'],
        ['semester' => 8, 'code' => 'IS402', 'name' => 'Final Project', 'tone' => 'synthesis'],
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
            ['code' => 'IS101', 'name' => 'Business Foundations', 'sks' => 3, 'semester' => 1, 'grade' => 'A'],
            ['code' => 'IS102', 'name' => 'Programming Foundations', 'sks' => 4, 'semester' => 1, 'grade' => 'B+'],
            ['code' => 'MAT101', 'name' => 'Applied Statistics I', 'sks' => 3, 'semester' => 1, 'grade' => 'A'],
            ['code' => 'IS201', 'name' => 'Business Database Systems', 'sks' => 3, 'semester' => 2, 'grade' => 'A'],
            ['code' => 'CS102', 'name' => 'Object-Oriented Programming', 'sks' => 4, 'semester' => 2, 'grade' => 'B+'],
            ['code' => 'MAT204', 'name' => 'Applied Statistics & Probability', 'sks' => 3, 'semester' => 2, 'grade' => 'B'],
            ['code' => 'IS203', 'name' => 'Business Process Management', 'sks' => 3, 'semester' => 3, 'grade' => 'A'],
            ['code' => 'IS204', 'name' => 'Applied Data Analysis', 'sks' => 3, 'semester' => 3, 'grade' => 'B+'],
            ['code' => 'IS205', 'name' => 'Management Information Systems', 'sks' => 3, 'semester' => 3, 'grade' => 'B'],
            ['code' => 'IS301', 'name' => 'Advanced Database Systems', 'sks' => 3, 'semester' => 4, 'grade' => 'B+'],
            ['code' => 'IS302', 'name' => 'Systems Analysis & Design', 'sks' => 3, 'semester' => 4, 'grade' => 'A'],
            ['code' => 'IS210', 'name' => 'Enterprise Architecture', 'sks' => 3, 'semester' => 4, 'grade' => 'B'],
            ['code' => 'IS310', 'name' => 'Data Visualization', 'sks' => 3, 'semester' => 5, 'grade' => 'N/A'],
            ['code' => 'IS311', 'name' => 'Machine Learning Fundamentals', 'sks' => 3, 'semester' => 5, 'grade' => 'N/A'],
            ['code' => 'IS303', 'name' => 'Web Application Development', 'sks' => 3, 'semester' => 5, 'grade' => 'N/A'],
        ],
        'course_catalog' => [
            ['code' => 'IS101', 'name' => 'Business Foundations', 'sks' => 3],
            ['code' => 'IS102', 'name' => 'Programming Foundations', 'sks' => 4],
            ['code' => 'MAT101', 'name' => 'Applied Statistics I', 'sks' => 3],
            ['code' => 'IS201', 'name' => 'Business Database Systems', 'sks' => 3],
            ['code' => 'CS102', 'name' => 'Object-Oriented Programming', 'sks' => 4],
            ['code' => 'MAT204', 'name' => 'Applied Statistics & Probability', 'sks' => 3],
            ['code' => 'IS203', 'name' => 'Business Process Management', 'sks' => 3],
            ['code' => 'IS204', 'name' => 'Applied Data Analysis', 'sks' => 3],
            ['code' => 'IS205', 'name' => 'Management Information Systems', 'sks' => 3],
            ['code' => 'IS301', 'name' => 'Advanced Database Systems', 'sks' => 3],
            ['code' => 'IS302', 'name' => 'Systems Analysis & Design', 'sks' => 3],
            ['code' => 'IS210', 'name' => 'Enterprise Architecture', 'sks' => 3],
            ['code' => 'IS310', 'name' => 'Data Visualization', 'sks' => 3],
            ['code' => 'IS311', 'name' => 'Machine Learning Fundamentals', 'sks' => 3],
            ['code' => 'IS303', 'name' => 'Web Application Development', 'sks' => 3],
            ['code' => 'IS312', 'name' => 'Business Intelligence', 'sks' => 3],
            ['code' => 'IS315', 'name' => 'Data Warehouse', 'sks' => 3],
            ['code' => 'CS320', 'name' => 'Data Mining', 'sks' => 3],
            ['code' => 'IS322', 'name' => 'Enterprise Resource Planning', 'sks' => 4],
            ['code' => 'IS328', 'name' => 'IT Project Management', 'sks' => 3],
            ['code' => 'EN201', 'name' => 'Business Communication', 'sks' => 2],
            ['code' => 'MKU101', 'name' => 'Pancasila', 'sks' => 2],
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
        'IS312' => [
            'code' => 'IS312',
            'name' => 'Business Intelligence',
            'sks' => 3,
            'priority' => 'High',
            'priority_rank' => 1,
            'categories' => ['bi'],
            'category_label' => 'Business Intelligence',
            'match' => 94,
            'focus' => 'Data analytics & decision support',
            'career_relevance' => 'BI Analyst · Data Analyst',
            'offered' => 'Even semester',
            'format' => 'Lecture + lab',
            'prerequisite_summary' => 'Data Visualization (in progress)',
            'explanation' => 'Builds directly on your data visualization coursework and anchors the Business Intelligence concentration.',
            'prerequisites' => ['Data Visualization'],
            'next_courses' => ['Analytics Capstone', 'Data Warehouse'],
            'skills' => ['Dashboard design', 'KPI modelling', 'Decision support'],
            'description' => 'A studio-oriented introduction to how organisations turn operational data into timely, trustworthy decisions.',
        ],
        'IS315' => [
            'code' => 'IS315',
            'name' => 'Data Warehouse',
            'sks' => 3,
            'priority' => 'High',
            'priority_rank' => 2,
            'categories' => ['bi'],
            'category_label' => 'Business Intelligence',
            'match' => 91,
            'focus' => 'Analytics architecture & data engineering',
            'career_relevance' => 'Data Engineer · BI Analyst',
            'offered' => 'Even semester',
            'format' => 'Lecture + lab',
            'prerequisite_summary' => 'Advanced Database Systems (B+)',
            'explanation' => 'Extends your database foundation into the architecture behind reliable, repeatable analytics.',
            'prerequisites' => ['Advanced Database Systems'],
            'next_courses' => ['Analytics Capstone', 'Data Mining'],
            'skills' => ['Dimensional modelling', 'ETL design', 'Data quality'],
            'description' => 'A practical study of how analytical data stores are designed, populated, and kept trustworthy.',
        ],
        'CS320' => [
            'code' => 'CS320',
            'name' => 'Data Mining',
            'sks' => 3,
            'priority' => 'Medium',
            'priority_rank' => 3,
            'categories' => ['bi'],
            'category_label' => 'Business Intelligence',
            'match' => 86,
            'focus' => 'Applied machine learning & pattern discovery',
            'career_relevance' => 'Data Analyst · Data Scientist',
            'offered' => 'Even semester',
            'format' => 'Lecture + lab',
            'prerequisite_summary' => 'Machine Learning Fundamentals (in progress)',
            'explanation' => 'Connects your statistics and machine learning coursework to practical pattern discovery.',
            'prerequisites' => ['Machine Learning Fundamentals'],
            'next_courses' => ['Analytics Capstone', 'Applied AI'],
            'skills' => ['Classification', 'Clustering', 'Model evaluation'],
            'description' => 'An applied introduction to finding useful patterns in structured and semi-structured data.',
        ],
        'IS322' => [
            'code' => 'IS322',
            'name' => 'Enterprise Resource Planning',
            'sks' => 4,
            'priority' => 'High',
            'priority_rank' => 4,
            'categories' => ['eis'],
            'category_label' => 'Enterprise Information System',
            'match' => 88,
            'focus' => 'Enterprise systems & business processes',
            'career_relevance' => 'Business Analyst · ERP Consultant',
            'offered' => 'Even semester',
            'format' => 'Lecture + lab',
            'prerequisite_summary' => 'Business Process Management (A)',
            'explanation' => 'A curriculum anchor for enterprise systems thinking and cross-functional business analysis.',
            'prerequisites' => ['Business Process Management'],
            'next_courses' => ['IT Project Management', 'Final Project'],
            'skills' => ['Process integration', 'ERP configuration', 'Business analysis'],
            'description' => 'A hands-on exploration of integrated enterprise processes and the systems that support them.',
        ],
        'IS328' => [
            'code' => 'IS328',
            'name' => 'IT Project Management',
            'sks' => 3,
            'priority' => 'Medium',
            'priority_rank' => 5,
            'categories' => ['eis'],
            'category_label' => 'Enterprise Information System',
            'match' => 83,
            'focus' => 'Delivery leadership & agile practice',
            'career_relevance' => 'IT Project Manager · Business Analyst',
            'offered' => 'Even semester',
            'format' => 'Lecture + workshop',
            'prerequisite_summary' => 'Systems Analysis & Design (A)',
            'explanation' => 'Adds delivery discipline and agile planning skills that pair well with the Enterprise Information System concentration.',
            'prerequisites' => ['Systems Analysis & Design'],
            'next_courses' => ['Final Project', 'Professional Practice'],
            'skills' => ['Agile planning', 'Scope management', 'Stakeholder mapping'],
            'description' => 'A workshop-led study of how technology projects move from intent to delivered outcomes.',
        ],
    ],

    'recommendation_codes' => ['IS312', 'IS315', 'CS320', 'IS322', 'IS328'],

    'recommendation_summary' => [
        'target_semester' => 'Semester 6',
        'total_courses' => 5,
        'suggested_sks' => 16,
        'profile_alignment' => '89%',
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
            ['code' => 'IS312', 'status' => 'Priority'],
            ['code' => 'CS320', 'status' => 'Planned'],
            ['code' => 'IS328', 'status' => 'Planned'],
        ],
        'statuses' => ['Planned', 'Priority', 'Backup'],
        'career_alignment' => 89,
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
        ],
        'selected_course' => 'IS312',
        'nodes' => [
            [
                'id' => 'IS101', 'semester' => 1, 'lane' => 0, 'code' => 'IS101',
                'name' => 'Business Foundations', 'categories' => ['bi', 'eis'],
                'description' => 'An introduction to how organisations create value and make decisions.',
                'next_courses' => ['Business Database Systems', 'Business Process Management'],
            ],
            [
                'id' => 'IS102', 'semester' => 1, 'lane' => 1, 'code' => 'IS102',
                'name' => 'Programming Foundations', 'categories' => ['bi', 'eis'],
                'description' => 'Computational thinking and the foundations of writing useful programs.',
                'next_courses' => ['Object-Oriented Programming'],
            ],
            [
                'id' => 'MAT101', 'semester' => 1, 'lane' => 2, 'code' => 'MAT101',
                'name' => 'Applied Statistics I', 'categories' => ['bi'],
                'description' => 'Descriptive statistics, probability, and the language of evidence.',
                'next_courses' => ['Applied Statistics & Probability'],
            ],
            [
                'id' => 'IS201', 'semester' => 2, 'lane' => 0, 'code' => 'IS201',
                'name' => 'Business Database Systems', 'categories' => ['bi', 'eis'],
                'description' => 'Relational data modelling and the design of dependable information stores.',
                'next_courses' => ['Advanced Database Systems', 'Data Visualization'],
            ],
            [
                'id' => 'CS102', 'semester' => 2, 'lane' => 1, 'code' => 'CS102',
                'name' => 'Object-Oriented Programming', 'categories' => ['bi', 'eis'],
                'description' => 'Designing software through objects, interfaces, and reusable abstractions.',
                'next_courses' => ['Web Application Development'],
            ],
            [
                'id' => 'MAT204', 'semester' => 2, 'lane' => 2, 'code' => 'MAT204',
                'name' => 'Applied Statistics & Probability', 'categories' => ['bi'],
                'description' => 'Statistical reasoning for analysis, experimentation, and modelling.',
                'next_courses' => ['Machine Learning Fundamentals'],
            ],
            [
                'id' => 'IS203', 'semester' => 3, 'lane' => 0, 'code' => 'IS203',
                'name' => 'Business Process Management', 'categories' => ['eis'],
                'description' => 'Mapping, evaluating, and improving the processes that run a business.',
                'next_courses' => ['Systems Analysis & Design'],
            ],
            [
                'id' => 'IS204', 'semester' => 3, 'lane' => 1, 'code' => 'IS204',
                'name' => 'Applied Data Analysis', 'categories' => ['bi'],
                'description' => 'Turning messy datasets into defensible, decision-ready findings.',
                'next_courses' => ['Data Visualization'],
            ],
            [
                'id' => 'IS205', 'semester' => 3, 'lane' => 2, 'code' => 'IS205',
                'name' => 'Management Information Systems', 'categories' => ['eis'],
                'description' => 'How information systems support strategy, coordination, and control.',
                'next_courses' => ['IT Project Management'],
            ],
            [
                'id' => 'IS301', 'semester' => 4, 'lane' => 0, 'code' => 'IS301',
                'name' => 'Advanced Database Systems', 'categories' => ['bi'],
                'description' => 'Advanced modelling, optimisation, and data integrity at scale.',
                'next_courses' => ['Business Intelligence'],
            ],
            [
                'id' => 'IS302', 'semester' => 4, 'lane' => 1, 'code' => 'IS302',
                'name' => 'Systems Analysis & Design', 'categories' => ['eis'],
                'description' => 'Translating organisational needs into workable system designs.',
                'next_courses' => ['IT Project Management'],
            ],
            [
                'id' => 'IS210', 'semester' => 4, 'lane' => 2, 'code' => 'IS210',
                'name' => 'Enterprise Architecture', 'categories' => ['eis'],
                'description' => 'Seeing technology as a connected portfolio of business capabilities.',
                'next_courses' => ['Enterprise Resource Planning'],
            ],
            [
                'id' => 'IS310', 'semester' => 5, 'lane' => 0, 'code' => 'IS310',
                'name' => 'Data Visualization', 'categories' => ['bi'],
                'description' => 'Designing visual explanations that are clear, honest, and useful.',
                'next_courses' => ['Business Intelligence'],
            ],
            [
                'id' => 'IS311', 'semester' => 5, 'lane' => 1, 'code' => 'IS311',
                'name' => 'Machine Learning Fundamentals', 'categories' => ['bi'],
                'description' => 'Core supervised and unsupervised learning concepts with practical labs.',
                'next_courses' => ['Data Mining'],
            ],
            [
                'id' => 'IS303', 'semester' => 5, 'lane' => 2, 'code' => 'IS303',
                'name' => 'Web Application Development', 'categories' => ['bi'],
                'description' => 'Building usable web systems from interface to data layer.',
                'next_courses' => ['Data Warehouse'],
            ],
            [
                'id' => 'IS312', 'semester' => 6, 'lane' => 0, 'code' => 'IS312',
                'name' => 'Business Intelligence', 'categories' => ['bi'],
                'description' => 'Turning operational data into timely, trustworthy decisions.',
                'next_courses' => ['Analytics Capstone'],
            ],
            [
                'id' => 'CS320', 'semester' => 6, 'lane' => 1, 'code' => 'CS320',
                'name' => 'Data Mining', 'categories' => ['bi'],
                'description' => 'Applied pattern discovery for classification, clustering, and prediction.',
                'next_courses' => ['Analytics Capstone'],
            ],
            [
                'id' => 'IS328', 'semester' => 6, 'lane' => 2, 'code' => 'IS328',
                'name' => 'IT Project Management', 'categories' => ['eis'],
                'description' => 'Planning, governing, and delivering technology projects.',
                'next_courses' => ['Final Project'],
            ],
        ],
        'connections' => [
            ['from' => 'IS102', 'to' => 'CS102', 'type' => 'prerequisite'],
            ['from' => 'IS201', 'to' => 'IS301', 'type' => 'prerequisite'],
            ['from' => 'IS310', 'to' => 'IS312', 'type' => 'prerequisite'],
            ['from' => 'IS311', 'to' => 'CS320', 'type' => 'prerequisite'],
            ['from' => 'IS302', 'to' => 'IS328', 'type' => 'prerequisite'],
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
            ['label' => 'Business Intelligence + Data Warehouse', 'value' => 84, 'note' => 'A frequent pairing in the Business Intelligence concentration.'],
            ['label' => 'Data Visualization + Business Intelligence', 'value' => 78, 'note' => 'A natural sequence from visual analysis to decision support.'],
            ['label' => 'ERP + IT Project Management', 'value' => 71, 'note' => 'Common among students in the Enterprise Information System concentration.'],
            ['label' => 'Machine Learning + Data Mining', 'value' => 66, 'note' => 'Applied modelling courses often taken together.'],
            ['label' => 'Business Database Systems + Applied Data Analysis', 'value' => 62, 'note' => 'A foundation pairing for analytics-oriented courses.'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Footer
    |--------------------------------------------------------------------------
    */

    'footer' => [
        'tagline' => 'Your academic journey, thoughtfully planned.',
        'project' => 'Business Intelligence Project',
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
