<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\MatrixNode;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        Employee::insert([
            ['full_name' => 'Albert Martinez', 'email' => null],
            ['full_name' => 'Albert Chris', 'email' => 'a.chris@lgu.gov.ph'],
            ['full_name' => 'Christ Brown', 'email' => null],
        ]);

        $core = MatrixNode::create([
            'label' => 'Administrative Services',
            'section_code' => 'CORE',
            'depth' => 0,
            'sort_order' => 1,
        ]);

        $fn1 = MatrixNode::create([
            'parent_id' => $core->id,
            'label' => 'Process incoming requests',
            'section_code' => 'CORE',
            'depth' => 1,
            'sort_order' => 1,
        ]);

        MatrixNode::create([
            'parent_id' => $core->id,
            'label' => 'Maintain records',
            'section_code' => 'CORE',
            'depth' => 1,
            'sort_order' => 2,
        ]);

        MatrixNode::create([
            'parent_id' => $fn1->id,
            'label' => 'Verify applicant documents',
            'section_code' => 'CORE',
            'depth' => 2,
            'sort_order' => 1,
        ]);

        foreach (['quality', 'efficiency', 'time'] as $type) {
            for ($rating = 1; $rating <= 5; $rating++) {
                $fn1->standards()->create([
                    'standard_type' => $type,
                    'rating' => $rating,
                ]);
            }
        }
    }
}