<?php

namespace Database\Seeders;

use App\Models\Faculty;
use Illuminate\Database\Seeder;

class FacultySeeder extends Seeder
{
    /**
     * Faculties listed on Petra Christian University's academic website.
     *
     * @var array<int, array{code: string, name: string}>
     */
    private const FACULTIES = [
        ['code' => 'FTSP', 'name' => 'Faculty of Civil Engineering and Planning'],
        ['code' => 'FTI', 'name' => 'Faculty of Industrial Technology'],
        ['code' => 'SBM', 'name' => 'School of Business and Management'],
        ['code' => 'FHIK', 'name' => 'Faculty of Humanities and Creative Industries'],
        ['code' => 'FKIP', 'name' => 'Faculty of Teacher Education'],
    ];

    /**
     * Seed the university faculties.
     */
    public function run(): void
    {
        foreach (self::FACULTIES as $faculty) {
            Faculty::updateOrCreate(
                ['code' => $faculty['code']],
                [
                    'name' => $faculty['name'],
                    'description' => null,
                ],
            );
        }
    }
}
