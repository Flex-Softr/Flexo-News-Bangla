<?php

namespace Database\Factories;

use App\Models\Category;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = 'বিভাগ '.fake()->unique()->numberBetween(1, 99999);

        return [
            'name' => $name,
            'slug' => Slug::make($name),
            'position' => fake()->numberBetween(0, 20),
            'show_in_menu' => true,
            'show_on_home' => true,
        ];
    }
}
