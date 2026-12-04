<?php

use App\Enums\HomeLayout;
use App\Models\Category;
use App\Services\PageCache;
use App\Support\Slug;
use Illuminate\Database\Migrations\Migration;

/**
 * The standard menu: জাতীয়, সাফল্যের গল্প, উদ্যোক্তা, শিক্ষা (> উচ্চশিক্ষা), চাকুরি, স্বাস্থ্য, খেলা, বিনোদন, মতামত
 * ("সর্বশেষ" first and "ভিডিও" last are added by the menu itself). Nothing is deleted: categories that are not
 * in the standard list are only hidden from the menu and the home page, so no story is lost.
 * A brand-new install gets the same list from CategorySeeder, so this only touches sites that already have categories.
 */
return new class extends Migration
{
    private const MENU = [
        'জাতীয়' => [HomeLayout::LeadCards, 5, []],
        'সাফল্যের গল্প' => [HomeLayout::LeadSide, 5, []],
        'উদ্যোক্তা' => [HomeLayout::LeadSide, 5, []],
        'শিক্ষা' => [HomeLayout::Compact, 4, ['উচ্চশিক্ষা']],
        'চাকুরি' => [HomeLayout::Compact, 4, []],
        'স্বাস্থ্য' => [HomeLayout::Compact, 4, []],
        'খেলা' => [HomeLayout::LeadCards, 5, []],
        'বিনোদন' => [HomeLayout::Grid, 4, []],
        'মতামত' => [HomeLayout::LeadSide, 5, []],
    ];

    public function up(): void
    {
        if (! Category::query()->exists()) {
            return; // fresh install: CategorySeeder creates the same list
        }

        $keep = [];
        $position = 0;
        foreach (self::MENU as $name => [$layout, $limit, $children]) {
            $position++;
            $parent = Category::query()->firstOrCreate(['slug' => Slug::make($name)], [
                'name' => $name, 'home_layout' => $layout->value, 'home_limit' => $limit,
            ]);
            $parent->forceFill([
                'parent_id' => null, 'position' => $position, 'home_position' => $position,
                'show_in_menu' => true, 'show_on_home' => true,
            ])->save();
            $keep[] = $parent->id;

            foreach ($children as $i => $childName) {
                $child = Category::query()->firstOrCreate(['slug' => Slug::make($childName)], ['name' => $childName]);
                $child->forceFill([
                    'parent_id' => $parent->id, 'position' => $position * 10 + $i, 'home_position' => 0,
                    'show_in_menu' => true, 'show_on_home' => false,
                ])->save();
                $keep[] = $child->id;
            }
        }

        // everything else stays in the database but leaves the menu and the home page
        Category::query()->whereNotIn('id', $keep)->get()->each(
            fn (Category $c) => $c->forceFill(['show_in_menu' => false, 'show_on_home' => false])->save()
        );

        app(PageCache::class)->flush();
    }

    public function down(): void {}
};
