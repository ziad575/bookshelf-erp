<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::updateOrCreate(
            ['code' => 'IRB'],
            [
                'name' => 'فرع إربد',
                'city' => 'إربد',
                'is_active' => true,
            ]
        );

        Branch::updateOrCreate(
            ['code' => 'AMM'],
            [
                'name' => 'فرع عمّان',
                'city' => 'عمّان',
                'is_active' => true,
            ]
        );
    }
}