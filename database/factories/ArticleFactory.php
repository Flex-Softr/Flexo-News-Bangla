<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->randomElement([
            'রাজধানীতে নতুন মেট্রোরেল স্টেশন উদ্বোধন',
            'ডিজিটাল বাংলাদেশে প্রযুক্তি খাতে নতুন বিনিয়োগ',
            'জাতীয় ক্রিকেট দলের দুর্দান্ত জয়',
            'বাজেট অধিবেশনে অর্থনীতি নিয়ে আলোচনা',
            'শিক্ষা মন্ত্রণালয়ের নতুন সিদ্ধান্ত',
            'আন্তর্জাতিক বাজারে পাটজাত পণ্যের চাহিদা বাড়ছে',
        ]).' '.fake()->unique()->numberBetween(1, 99999);

        return [
            'category_id' => Category::factory(),
            'user_id' => User::factory(),
            'title' => $title,
            'slug' => Slug::make($title),
            'excerpt' => 'এটি একটি নমুনা সংবাদের সারসংক্ষেপ, যা পরীক্ষার জন্য তৈরি করা হয়েছে।',
            'body' => '<p>এটি একটি নমুনা সংবাদের বিস্তারিত অংশ। এখানে সংবাদের মূল বিষয়বস্তু লেখা হয়।</p><p>দ্বিতীয় অনুচ্ছেদে আরও তথ্য ও বিশ্লেষণ থাকে।</p>',
            'status' => ArticleStatus::Published->value,
            'published_at' => now()->subMinutes(fake()->numberBetween(1, 5000)),
            'is_featured' => false,
            'is_breaking' => false,
            'views_count' => fake()->numberBetween(0, 500),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => ArticleStatus::Draft->value, 'published_at' => null]);
    }

    public function pending(): static
    {
        return $this->state(['status' => ArticleStatus::Pending->value, 'published_at' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(['published_at' => now()->addDay()]);
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }

    public function breaking(): static
    {
        return $this->state(['is_breaking' => true, 'published_at' => now()->subMinutes(10)]);
    }
}
