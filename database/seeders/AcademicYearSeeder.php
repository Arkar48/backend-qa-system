<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use Illuminate\Database\Seeder;

class AcademicYearSeeder extends Seeder
{
    public function run(): void
    {
        AcademicYear::create([
            'title' => '2024-2025',
            'description' => 'Academic year 2024–2025',
            'start_date' => '2024-09-01',
            'closure_date' => '2025-03-01',
            'final_closure_date' => '2025-04-01',
            'status' => 'ACTIVE',
            'is_deleted' => false,
        ]);
    }
}

