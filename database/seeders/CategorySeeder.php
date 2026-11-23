<?php

namespace Database\Seeders;

use App\Enums\HomeLayout;
use App\Models\Category;
use App\Support\Slug;
use Illuminate\Database\Seeder;

/**
 * Starter menu for a "success stories" portal. Everything here can be renamed,
 * re-ordered or re-designed later from  Admin -> বিভাগ ও মেনু / হোম সাজান.
 * Safe to run again: existing categories (matched by slug) are left as they are.
 */
class CategorySeeder extends Seeder
{
    /** name => [layout, home stories, [children]] ; array order = menu order = home order */
    private const MENU = [
        'সাফল্যের গল্প' => [HomeLayout::LeadSide, 5, []],
        'স্কলারশিপ' => [HomeLayout::LeadCards, 5, []],
        'শিক্ষা' => [HomeLayout::Compact, 4, ['উচ্চশিক্ষা', 'বিদেশে পড়াশোনা']],
        'ক্যারিয়ার' => [HomeLayout::Compact, 4, []],
        'স্বাস্থ্য' => [HomeLayout::Compact, 4, []],
        'উদ্যোক্তা' => [HomeLayout::LeadSide, 5, []],
        'প্রযুক্তি' => [HomeLayout::Grid, 4, ['স্টার্টআপ']],
        'খেলা' => [HomeLayout::LeadCards, 5, []],
        'বিনোদন' => [HomeLayout::Grid, 4, []],
        'মতামত' => [HomeLayout::LeadSide, 5, []],
    ];

    public function run(): void
    {
        $position = 0;

        foreach (self::MENU as $name => [$layout, $limit, $children]) {
            $position++;
            $parent = Category::firstOrCreate(['slug' => Slug::make($name)], [
                'name' => $name, 'position' => $position, 'home_position' => $position,
                'home_layout' => $layout->value, 'home_limit' => $limit,
            ]);

            foreach ($children as $i => $child) {
                Category::firstOrCreate(['slug' => Slug::make($child)], [
                    'name' => $child, 'parent_id' => $parent->id, 'position' => $position * 10 + $i,
                    'home_position' => 0, 'show_on_home' => false, // shown inside the parent's block
                ]);
            }
        }
    }
}
