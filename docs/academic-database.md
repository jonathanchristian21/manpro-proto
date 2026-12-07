# Academic Database Structure

Academic master data for Pathway: faculties, study programs, the shared course
catalog, curriculum versions, and official semester recommendations.

## Entity relationship

```mermaid
erDiagram
    FACULTIES ||--o{ STUDY_PROGRAMS : contains
    STUDY_PROGRAMS ||--o{ CURRICULA : has
    CURRICULA ||--o{ CURRICULUM_COURSES : assigns
    COURSES ||--o{ CURRICULUM_COURSES : appears_in
```

`curriculum_courses` is the association between curricula and courses. It keeps
the recommended semester, the category (mandatory/elective), and optional notes
on each assignment.

## Tables

### `faculties`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | bigint unsigned | primary key |
| `code` | varchar(20) | unique, not null |
| `name` | varchar | not null |
| `description` | text | nullable |
| `created_at`, `updated_at` | timestamp | nullable |

### `study_programs`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | bigint unsigned | primary key |
| `faculty_id` | bigint unsigned | FK to `faculties`, restrict on delete |
| `code` | varchar(20) | unique, not null |
| `name` | varchar | not null |
| `degree_level` | enum `D3`, `S1`, `S2`, `S3` | not null |
| `description` | text | nullable |
| `is_active` | boolean | default `true` |
| `is_survey_supported` | boolean | default `false`, indexed |
| `created_at`, `updated_at` | timestamp | nullable |

`is_survey_supported` is independent of `is_active`. It is the filter for study
programs that have actual survey respondents and may enter the Python analysis
workflow.

### `courses`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | bigint unsigned | primary key |
| `code` | varchar(20) | unique, not null |
| `name` | varchar | not null, indexed |
| `description` | text | nullable |
| `is_active` | boolean | default `true` |
| `created_at`, `updated_at` | timestamp | nullable |

One row per course in the university catalog. The same course is reused by every
curriculum that recommends it. No credits/SKS and no prerequisites are stored.

### `curricula`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | bigint unsigned | primary key |
| `study_program_id` | bigint unsigned | FK to `study_programs`, restrict on delete |
| `name` | varchar | not null |
| `version` | varchar(30) | not null |
| `effective_year` | smallint unsigned | not null |
| `description` | text | nullable |
| `is_active` | boolean | default `true` |
| `created_at`, `updated_at` | timestamp | nullable |

Unique key: `(study_program_id, version)`. Historical versions stay in the table
with `is_active = false`.

Only one curriculum per study program may be active. The `Curriculum` model
deactivates other active curricula of the same program whenever one is saved with
`is_active = true`. Use model saves (not bulk query updates) to activate a
curriculum so the invariant is applied.

### `curriculum_courses`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | bigint unsigned | primary key |
| `curriculum_id` | bigint unsigned | FK to `curricula`, cascade on delete |
| `course_id` | bigint unsigned | FK to `courses`, restrict on delete, indexed |
| `recommended_semester` | tinyint unsigned | not null, 1–14 enforced by the model |
| `course_category` | enum `mandatory`, `elective` | not null |
| `notes` | text | nullable |
| `created_at`, `updated_at` | timestamp | nullable |

Unique key: `(curriculum_id, course_id, recommended_semester)`, so the same
course cannot be assigned twice to the same semester of a curriculum. Composite
index `(curriculum_id, recommended_semester)` supports semester grouping.

`recommended_semester` is validated by `CurriculumCourse` on save because SQLite
does not support adding a check constraint after table creation. Writers that
bypass the model (for example a raw `insert`) also bypass this check.

## Deletion behavior

| Parent row | Effect |
| --- | --- |
| Faculty | Blocked while study programs reference it |
| Study program | Blocked while curricula reference it |
| Curriculum | Deletes its `curriculum_courses` rows (cascade) |
| Course | Blocked while any curriculum references it |

## Seeders

`DatabaseSeeder` runs, in order:

1. `FacultySeeder`
2. `StudyProgramSeeder`
3. `CourseSeeder`
4. `CurriculumSeeder`
5. `CurriculumCourseSeeder`

All academic seeders use `updateOrCreate` on natural keys, so they can be rerun
without creating duplicates. Seed data lives in `Database\Seeders\AcademicData`
and comes from `Data Matkul Manpro.xlsx`:

- 5 faculties and 42 study programs.
- 787 unique courses shared across programs.
- 41 active `Kurikulum 2024` curricula with 1,765 semester assignments.
- `International Teacher Education Program` (`ITEP`) has no curriculum in the
  workbook, so it is seeded without one.

Only `INF`, `BIS`, and `DSA` are marked `is_survey_supported`; no survey
responses were supplied with the workbook. Course names are normalized to Title
Case, duplicate names across programs are merged into one shared course, and
generic electives keep generic names such as `Elektif`, `Mata Kuliah Pilihan`,
`MK Konsentrasi`, and `LEAP`.

## Deliberately excluded

- Course credits/SKS columns.
- Course prerequisites and prerequisite tables.
- Recommendation results, rankings, scores, and prediction history.
- A `courses.course_type` column. Mandatory/elective is a property of the
  curriculum assignment, not of the master course, and no second course
  classification is needed.

## Commands

```bash
php artisan migrate
php artisan db:seed
php artisan test --compact --filter=AcademicDatabaseTest
```

Do not run `migrate:fresh` on a database that contains data you need; it drops all
tables.

## Python integration queries

The schema supports the future read-only retrieval layer:

```php
Faculty::with('studyPrograms')->get();

Faculty::find($id)->studyPrograms;

StudyProgram::find($id)->curricula;

StudyProgram::find($id)->activeCurriculum;

Curriculum::with('courses')->find($id)->courses;

CurriculumCourse::where('curriculum_id', $id)
    ->where('recommended_semester', 3)
    ->with('course')
    ->get();

CurriculumCourse::where('curriculum_id', $id)
    ->where('course_category', 'mandatory')
    ->with('course')
    ->get();

StudyProgram::surveySupported()->get();
```

Algorithm output is intentionally not stored. Python returns recommendations to
Laravel, which displays them without persistence.
