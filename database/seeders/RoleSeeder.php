<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'qa_manager']);
        Role::firstOrCreate(['name' => 'qa_coordinator']);
        Role::firstOrCreate(['name' => 'staff']);
    }
}
