<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Development only: fills the site with sample stories so you can see the design. */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        $author = User::query()->first() ?? User::factory()->admin()->create(['email' => 'demo@example.com']);
        $categories = Category::all();
        $tags = collect(['বাজেট', 'ক্রিকেট', 'মেট্রোরেল', 'প্রযুক্তি', 'নির্বাচন'])
            ->map(fn ($n) => Tag::firstOrCreate(['slug' => $n], ['name' => $n]));

        foreach (range(1, 40) as $i) {
            Article::factory()
                ->state([
                    'category_id' => $categories->random()->id,
                    'user_id' => $author->id,
                    'is_featured' => $i <= 4,
                    'is_breaking' => $i <= 2,
                    'published_at' => now()->subMinutes($i * 37),
                ])
                ->create()
                ->tags()->sync($tags->random(2)->pluck('id'));
        }
    }
}
