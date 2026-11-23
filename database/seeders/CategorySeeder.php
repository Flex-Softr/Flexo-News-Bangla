<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Support\Slug;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = ['জাতীয়', 'রাজনীতি', 'অর্থনীতি', 'আন্তর্জাতিক', 'খেলা', 'বিনোদন', 'প্রযুক্তি', 'শিক্ষা', 'মতামত'];

        foreach ($names as $position => $name) {
            // updateOrCreate => safe to run again, never duplicates.
            Category::updateOrCreate(
                ['slug' => Slug::make($name)],
                ['name' => $name, 'position' => $position + 1],
            );
        }
    }
}
