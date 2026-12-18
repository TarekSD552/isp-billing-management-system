<?php

namespace Database\Seeders;

use App\Models\FinancialCategory;
use Illuminate\Database\Seeder;

class FinancialCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // Income Categories
            [
                'name' => 'Customer Subscription',
                'type' => 'income',
                'description' => 'Recurring monthly internet bill collections from subscribers',
                'is_system' => true,
            ],
            [
                'name' => 'New Connection / Installation Fee',
                'type' => 'income',
                'description' => 'Initial installation and optic fiber drop cable fees',
                'is_system' => true,
            ],
            [
                'name' => 'Equipment / Router Sale',
                'type' => 'income',
                'description' => 'Sale of ONU, Wi-Fi routers, patch cords, etc.',
                'is_system' => false,
            ],
            [
                'name' => 'Other Income',
                'type' => 'income',
                'description' => 'Miscellaneous non-subscription earnings',
                'is_system' => false,
            ],

            // Expense Categories
            [
                'name' => 'Bandwidth & Upstream (IIG / ISP)',
                'type' => 'expense',
                'description' => 'Monthly bandwidth charges to upstream wholesale providers',
                'is_system' => true,
            ],
            [
                'name' => 'Staff & Technician Salary',
                'type' => 'expense',
                'description' => 'Payroll, technician field allowances, and staff compensation',
                'is_system' => true,
            ],
            [
                'name' => 'Network Equipment & Fiber',
                'type' => 'expense',
                'description' => 'Purchase of switches, media converters, splitters, fiber rolls',
                'is_system' => false,
            ],
            [
                'name' => 'Office Rent & Electricity',
                'type' => 'expense',
                'description' => 'Server room electricity, UPS batteries, and premises rent',
                'is_system' => false,
            ],
            [
                'name' => 'Maintenance & Field Repair',
                'type' => 'expense',
                'description' => 'Fiber splicing, pole maintenance, vehicle fuel, tools',
                'is_system' => false,
            ],
            [
                'name' => 'Other Expense',
                'type' => 'expense',
                'description' => 'Miscellaneous operating expenses',
                'is_system' => false,
            ],
        ];

        foreach ($categories as $category) {
            FinancialCategory::firstOrCreate(
                ['name' => $category['name'], 'type' => $category['type']],
                $category
            );
        }
    }
}
