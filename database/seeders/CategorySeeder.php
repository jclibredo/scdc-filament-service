<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
   /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // EMPLOYEE_STATUS
            [
                'name' => 'SEMI-MONTHLY',
                'description' => 'CURRENTLY EMPLOYED AND WORKING',
                'cat' => 'EMPLOYEE_STATUS',
                'status' => true,
            ],
            [
                'name' => 'WEEKLY',
                'description' => 'UNDER EVALUATION PERIOD',
                'cat' => 'EMPLOYEE_STATUS',
                'status' => true,
            ],

            // EMPLOYEE_TYPE
            [
                'name' => 'ADMIN',
                'description' => 'PERMANENT FULL TIME EMPLOYEE',
                'cat' => 'EMPLOYEE_TYPE',
                'status' => true,
            ],
            [
                'name' => 'SUBCON',
                'description' => 'FIXED TERM EMPLOYEE',
                'cat' => 'EMPLOYEE_TYPE',
                'status' => true,
            ],

            
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['name' => $category['name'], 'cat' => $category['cat']],
                $category
            );
        }
    }
}
