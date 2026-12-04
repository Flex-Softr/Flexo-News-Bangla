<?php

namespace Database\Seeders;

use App\Actions\Articles\CreateArticle;
use App\Enums\AdSlot;
use App\Enums\UserRole;
use App\Models\Ad;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use App\Services\ImageService;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * DEVELOPMENT ONLY - fills the site with made-up Bangla stories, videos and
 * banner ads so you can see the design and the admin panel with real-looking data.
 *
 *     php artisan db:seed --class=DemoContentSeeder
 *
 * Every name, story and number is fictional. Never run this on the live site.
 */
class DemoContentSeeder extends Seeder
{
    public function run(CreateArticle $create, ImageService $images, SettingsService $settings): void
    {
        $this->call(CategorySeeder::class);

        if (Article::query()->exists()) {
            $this->command?->warn('Articles already exist - demo content skipped (use migrate:fresh to start over).');

            return;
        }

        $settings->setMany([
            'site_name' => 'সফল বাংলা',
            'site_tagline' => 'সাফল্যের গল্প, সবার আগে',
            'editor_name' => 'নমুনা সম্পাদক',
            'contact_email' => 'info@example.com',
            'contact_phone' => '০১৭০০-০০০০০০',
            'contact_address' => 'ঢাকা, বাংলাদেশ (নমুনা ঠিকানা)',
            'social_facebook' => 'https://facebook.com/',
            'social_youtube' => 'https://youtube.com/',
            'footer_links' => "আমাদের সম্পর্কে | /\nযোগাযোগ | /\nগোপনীয়তা নীতি | /",
        ]);

        $editor = User::updateOrCreate(['email' => 'editor@demo.test'], [
            'name' => 'সম্পাদক (ডেমো)', 'password' => 'demo-password-1', 'role' => UserRole::Editor->value, 'is_active' => true,
        ]);
        $reporter = User::updateOrCreate(['email' => 'reporter@demo.test'], [
            'name' => 'রিপোর্টার (ডেমো)', 'password' => 'demo-password-1', 'role' => UserRole::Reporter->value, 'is_active' => true,
        ]);

        // the demo texts were written for an older starter list; they land in the closest standard category
        $renamed = ['স্কলারশিপ' => 'শিক্ষা', 'ক্যারিয়ার' => 'চাকুরি', 'প্রযুক্তি' => 'জাতীয়', 'বিদেশে পড়াশোনা' => 'উচ্চশিক্ষা', 'স্টার্টআপ' => 'উদ্যোক্তা'];
        $ids = Category::pluck('id', 'name');
        $categories = new class($ids, $renamed) implements \ArrayAccess {
            public function __construct(private $ids, private array $renamed) {}
            public function offsetGet(mixed $k): mixed { return $this->ids[$this->renamed[$k] ?? $k]; }
            public function offsetExists(mixed $k): bool { return isset($this->ids[$this->renamed[$k] ?? $k]); }
            public function offsetSet(mixed $k, mixed $v): void {}
            public function offsetUnset(mixed $k): void {}
        };
        $colors = [[200, 16, 46], [20, 90, 160], [30, 130, 90], [210, 120, 20], [90, 50, 150], [20, 110, 120]];

        foreach ($this->interleave($this->stories()) as $i => $s) {
            $article = $create($editor, [
                'title' => $s['title'],
                'category_id' => $categories[$s['cat']],
                'excerpt' => $s['excerpt'],
                'body' => '<div>'.$s['excerpt'].'</div><div>'.$this->closing($s['cat']).'</div>',
                'status' => 'published',
                'published_at' => now()->subMinutes(15 + $i * 47)->format('Y-m-d H:i:s'),
                'is_featured' => $i < 6,
                'is_breaking' => $i < 2,
                'tags' => $s['tags'],
                'image_caption' => 'নমুনা ছবি',
            ], $this->picture(1600, 900, $colors[$i % count($colors)], $i));

            // spread views so "popular" looks natural (raw update: no cache flush needed)
            Article::whereKey($article->id)->toBase()->update(['views_count' => max(10, random_int(60, 2600) - $i * 25)]);
        }

        // A few unpublished items so the dashboard shows the review workflow.
        $create($reporter, [
            'title' => 'গ্রামের মেধাবী শিক্ষার্থীর বৃত্তি প্রাপ্তির খসড়া প্রতিবেদন', 'category_id' => $categories['স্কলারশিপ'],
            'body' => '<div>তথ্য যাচাই চলছে — সম্পাদকের রিভিউয়ের অপেক্ষায়।</div>', 'status' => 'pending', 'tags' => 'স্কলারশিপ',
        ]);
        $create($reporter, [
            'title' => 'নতুন উদ্যোক্তাদের সাক্ষাৎকার (লেখা চলছে)', 'category_id' => $categories['উদ্যোক্তা'],
            'body' => '<div>এটি একটি খসড়া সংবাদ।</div>', 'status' => 'draft', 'tags' => 'উদ্যোক্তা',
        ]);

        $this->videos($images);
        $this->ads($images);
    }

    private function videos(ImageService $images): void
    {
        $titles = [
            'স্কলারশিপ জয়ের গল্প: অক্সফোর্ডে মারিয়া', 'কৃষকের ছেলের নাসা যাত্রা', 'বস্তির স্কুল: এক কলেজছাত্রীর স্বপ্ন',
            'ফ্রিল্যান্সিং থেকে মাসে লাখ টাকা: রুবিনার সাক্ষাৎকার', 'মাশরুম চাষে স্বাবলম্বী নারীরা', 'দাবার মাঠে ছোট্ট আরিফ',
            'প্রবাস থেকে ফিরে ডেইরি ফার্ম: হাসানের কথা', 'জাপানের বৃত্তি পেলেন ১২ শিক্ষার্থী',
        ];
        $colors = [[170, 20, 30], [20, 70, 130], [25, 105, 80], [150, 90, 20]];

        foreach ($titles as $i => $title) {
            $thumb = $images->storeImage($this->picture(1280, 720, $colors[$i % 4], $i + 40), 'videos', 720);
            Video::create([
                'title' => $title, 'provider' => 'youtube',
                'video_url' => 'https://www.youtube.com/watch?v=M7lc1UVf-VE', 'video_id' => 'M7lc1UVf-VE', // YouTube's public API demo video
                'thumbnail_path' => $thumb, 'description' => 'নমুনা ভিডিও। আসল ভিডিওর লিংক অ্যাডমিন প্যানেল থেকে বসান।',
                'is_published' => true, 'show_on_home' => true, 'position' => $i + 1, 'published_at' => now()->subHours($i * 5),
            ]);
        }
    }

    private function ads(ImageService $images): void
    {
        $banners = [
            [AdSlot::HeaderBanner, 728, 90, 'Header banner', [40, 60, 110]],
            [AdSlot::HomeHero, 300, 400, 'Home hero 300x400', [20, 100, 110]],
            [AdSlot::HomeBetween, 1200, 120, 'Banner A - 1200x120', [150, 40, 60]],
            [AdSlot::HomeBetween, 1200, 120, 'Banner B - 1200x120', [60, 90, 150]],
            [AdSlot::Sidebar, 300, 250, 'Sidebar 300x250', [200, 120, 20]],
            [AdSlot::FooterBanner, 970, 90, 'Footer banner', [70, 70, 90]],
        ];

        foreach ($banners as $i => [$slot, $w, $h, $label, $rgb]) {
            Ad::create([
                'title' => 'ডেমো — '.$label, 'slot' => $slot->value, 'type' => 'image',
                'image_path' => $images->storeImage($this->banner($w, $h, $rgb, $label), 'ads', 1200),
                'link_url' => 'https://example.com/', 'new_tab' => true, 'is_active' => true, 'position' => $i + 1,
            ]);
        }
    }

    /**
     * Interleave categories so the newest stories (home top area) come from different sections.
     *
     * @param  list<array<string, string>>  $stories
     * @return list<array<string, string>>
     */
    private function interleave(array $stories): array
    {
        $groups = collect($stories)->groupBy('cat')->map->values();
        $out = [];
        for ($round = 0; $round < 8; $round++) {
            foreach ($groups as $items) {
                if (isset($items[$round])) {
                    $out[] = $items[$round];
                }
            }
        }

        return $out;
    }

    /** Gradient JPEG so the layout has images without shipping photos. */
    private function picture(int $w, int $h, array $rgb, int $seed): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            imageline($img, 0, $y, $w, $y, imagecolorallocate($img,
                (int) ($rgb[0] * (1 - $t * .55)), (int) ($rgb[1] * (1 - $t * .55)), (int) ($rgb[2] * (1 - $t * .55))));
        }
        for ($k = 0; $k < 5; $k++) {
            imagefilledellipse($img, (($seed * 311 + $k * 397) % $w), (($seed * 173 + $k * 211) % $h), 220 + $k * 90, 220 + $k * 90,
                imagecolorallocatealpha($img, 255, 255, 255, 112));
        }

        return $this->save($img);
    }

    /** Flat banner with a Latin label (the GD built-in font has no Bangla glyphs). */
    private function banner(int $w, int $h, array $rgb, string $label): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, ...$rgb));
        imagefilledrectangle($img, 0, $h - 6, $w, $h, imagecolorallocate($img, 255, 255, 255));
        $text = 'AD  |  '.$label;
        $small = imagecreatetruecolor(imagefontwidth(5) * strlen($text) + 4, imagefontheight(5) + 4);
        imagefill($small, 0, 0, imagecolorallocate($small, ...$rgb));
        imagestring($small, 5, 2, 2, $text, imagecolorallocate($small, 255, 255, 255));
        $scale = max(1, min(3, (int) floor(($w - 40) / imagesx($small))));
        $dw = imagesx($small) * $scale;
        $dh = imagesy($small) * $scale;
        imagecopyresized($img, $small, (int) (($w - $dw) / 2), (int) (($h - $dh) / 2), 0, 0, $dw, $dh, imagesx($small), imagesy($small));

        return $this->save($img);
    }

    private function save(\GdImage $img): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'demo').'.jpg';
        imagejpeg($img, $path, 88);

        return new UploadedFile($path, 'demo.jpg', 'image/jpeg', null, true);
    }

    /** @return list<array{cat:string,title:string,excerpt:string,tags:string}> */
    private function stories(): array
    {
        return [
            ['cat' => 'সাফল্যের গল্প', 'title' => 'কৃষকের ছেলে এখন নাসার গবেষণা দলে, গ্রামজুড়ে আনন্দ', 'excerpt' => 'গ্রামের স্কুল থেকে পড়াশোনা শুরু করা তরুণ প্রকৌশলী নিজের পরিশ্রমে যুক্তরাষ্ট্রের গবেষণা দলে জায়গা করে নিয়েছেন।', 'tags' => 'সাফল্য, গবেষণা'],
            ['cat' => 'সাফল্যের গল্প', 'title' => 'রিকশাচালকের মেয়ে সরকারি মেডিকেল কলেজে প্রথম স্থানে', 'excerpt' => 'দিনরাত পরিশ্রম আর শিক্ষকদের সহায়তায় ভর্তি পরীক্ষায় অসাধারণ ফল করেছেন তানিয়া আক্তার।', 'tags' => 'সাফল্য, মেডিকেল'],
            ['cat' => 'সাফল্যের গল্প', 'title' => 'প্রতিবন্ধিতা জয় করে আন্তর্জাতিক দাবায় স্বর্ণপদক জিতলেন আরিফ', 'excerpt' => 'শারীরিক সীমাবদ্ধতাকে পেছনে ফেলে মাত্র ষোলো বছর বয়সে আন্তর্জাতিক আসরে দেশের নাম উজ্জ্বল করলেন তিনি।', 'tags' => 'সাফল্য, দাবা'],
            ['cat' => 'সাফল্যের গল্প', 'title' => 'চা-বাগানের শ্রমিকের সন্তান এবার বিসিএস ক্যাডার', 'excerpt' => 'চতুর্থ প্রচেষ্টায় সফল হয়ে নিজের এলাকার প্রথম প্রশাসন ক্যাডার হওয়ার গৌরব অর্জন করলেন সুমন।', 'tags' => 'সাফল্য, বিসিএস'],
            ['cat' => 'সাফল্যের গল্প', 'title' => 'প্রবাসী শ্রমিক থেকে কোটিপতি উদ্যোক্তা: হাসানের অবিশ্বাস্য যাত্রা', 'excerpt' => 'সৌদি আরবে দশ বছর কাজ করে দেশে ফিরে গড়েছেন আধুনিক ডেইরি ফার্ম, কর্মসংস্থান দিয়েছেন তিনশো জনকে।', 'tags' => 'সাফল্য, প্রবাসী'],
            ['cat' => 'সাফল্যের গল্প', 'title' => 'বস্তির শিশুদের পড়ানো কলেজছাত্রী পেলেন জাতীয় যুব পুরস্কার', 'excerpt' => 'নিজের পকেটমানি থেকে শুরু করা বিনা মূল্যের স্কুল এখন শতাধিক শিশুর ভরসা।', 'tags' => 'সাফল্য, সমাজসেবা'],
            ['cat' => 'স্কলারশিপ', 'title' => 'শিক্ষার্থী মারিয়া পেলেন অক্সফোর্ডের পূর্ণ বৃত্তি', 'excerpt' => 'মাস্টার্স প্রোগ্রামে পড়ার জন্য টিউশন ফি ও থাকা-খাওয়াসহ সম্পূর্ণ ব্যয় বহন করবে বিশ্ববিদ্যালয়।', 'tags' => 'স্কলারশিপ, যুক্তরাজ্য'],
            ['cat' => 'স্কলারশিপ', 'title' => 'জাপান সরকারের মনবুশো বৃত্তি পেলেন দেশের ১২ শিক্ষার্থী', 'excerpt' => 'প্রকৌশল ও তথ্যপ্রযুক্তিতে উচ্চশিক্ষার জন্য নির্বাচিতরা আগামী বসন্তে টোকিও যাবেন।', 'tags' => 'স্কলারশিপ, জাপান'],
            ['cat' => 'স্কলারশিপ', 'title' => 'গ্রামের স্কুলছাত্র জিতল জার্মানির পূর্ণ অর্থায়নের বৃত্তি', 'excerpt' => 'বিজ্ঞান অলিম্পিয়াডে সাফল্যের সূত্র ধরে ব্যাচেলর প্রোগ্রামে ভর্তির সুযোগ পেয়েছে রাকিব।', 'tags' => 'স্কলারশিপ, জার্মানি'],
            ['cat' => 'স্কলারশিপ', 'title' => 'ফুলব্রাইট স্কলারশিপের আবেদন শুরু, যা জানা জরুরি', 'excerpt' => 'আবেদনের যোগ্যতা, প্রয়োজনীয় কাগজপত্র ও সময়সীমা নিয়ে সংক্ষিপ্ত নির্দেশিকা।', 'tags' => 'স্কলারশিপ, ফুলব্রাইট'],
            ['cat' => 'স্কলারশিপ', 'title' => 'কমনওয়েলথ বৃত্তি: আবেদনের আগে যে ভুলগুলো এড়াবেন', 'excerpt' => 'সফল আবেদনকারীদের অভিজ্ঞতা থেকে গুছিয়ে সাজানো কয়েকটি পরামর্শ।', 'tags' => 'স্কলারশিপ, পরামর্শ'],
            ['cat' => 'স্কলারশিপ', 'title' => 'মেধাবৃত্তি পেয়ে কানাডায় পিএইচডি করতে যাচ্ছেন নুসরাত', 'excerpt' => 'জলবায়ু বিজ্ঞানে গবেষণার জন্য পূর্ণ অর্থায়নসহ সুযোগ পেয়েছেন তিনি।', 'tags' => 'স্কলারশিপ, কানাডা'],
            ['cat' => 'শিক্ষা', 'title' => 'মাধ্যমিকে বিজ্ঞান শিক্ষায় নতুন ল্যাব চালু হচ্ছে ৫০০ স্কুলে', 'excerpt' => 'হাতে-কলমে শেখার সুযোগ বাড়াতে উপজেলা পর্যায়ের স্কুলকে অগ্রাধিকার দেওয়া হচ্ছে।', 'tags' => 'শিক্ষা, বিজ্ঞান'],
            ['cat' => 'শিক্ষা', 'title' => 'অনলাইন ক্লাসে শিক্ষার্থীদের মনোযোগ ধরে রাখার সহজ কৌশল', 'excerpt' => 'শিক্ষকদের অভিজ্ঞতা থেকে পাওয়া কয়েকটি কার্যকর উপায় তুলে ধরা হলো।', 'tags' => 'শিক্ষা, অনলাইন'],
            ['cat' => 'শিক্ষা', 'title' => 'পাবলিক বিশ্ববিদ্যালয়ে গবেষণা অনুদান দ্বিগুণ করার সিদ্ধান্ত', 'excerpt' => 'মৌলিক গবেষণায় তরুণ শিক্ষকদের উৎসাহ দিতেই এই উদ্যোগ।', 'tags' => 'শিক্ষা, গবেষণা'],
            ['cat' => 'শিক্ষা', 'title' => 'বিনা মূল্যের পাঠাগার গড়ে তুলছেন অবসরপ্রাপ্ত শিক্ষক', 'excerpt' => 'নিজের বাড়ির একটি ঘর ছেড়ে দিয়ে গড়েছেন দুই হাজার বইয়ের পাঠাগার।', 'tags' => 'শিক্ষা, পাঠাগার'],
            ['cat' => 'উচ্চশিক্ষা', 'title' => 'মাস্টার্সে ভর্তির আগে গবেষণা প্রস্তাব লেখার সহজ নিয়ম', 'excerpt' => 'কীভাবে সুপারভাইজার নির্বাচন করবেন ও প্রস্তাব সাজাবেন, তার ধাপে ধাপে নির্দেশনা।', 'tags' => 'উচ্চশিক্ষা'],
            ['cat' => 'বিদেশে পড়াশোনা', 'title' => 'বিদেশে পড়তে গিয়ে খরচ কমানোর ১০টি বাস্তব উপায়', 'excerpt' => 'আবাসন, খাওয়া ও যাতায়াত খরচ সামলাতে সাম্প্রতিক শিক্ষার্থীদের অভিজ্ঞতা।', 'tags' => 'বিদেশে পড়াশোনা'],
            ['cat' => 'ক্যারিয়ার', 'title' => 'প্রথম চাকরির ইন্টারভিউতে আত্মবিশ্বাসী হওয়ার সাত পরামর্শ', 'excerpt' => 'নিয়োগকর্তারা কী দেখতে চান, কীভাবে প্রস্তুতি নেবেন—অভিজ্ঞদের মতামত।', 'tags' => 'ক্যারিয়ার, ইন্টারভিউ'],
            ['cat' => 'ক্যারিয়ার', 'title' => 'ফ্রিল্যান্সিং থেকে মাসে ২ লাখ আয়: তরুণীর অভিজ্ঞতা', 'excerpt' => 'ঘরে বসে আন্তর্জাতিক ক্লায়েন্টের কাজ করছেন রুবিনা, শেয়ার করলেন নিজের পথচলা।', 'tags' => 'ক্যারিয়ার, ফ্রিল্যান্সিং'],
            ['cat' => 'ক্যারিয়ার', 'title' => '২০২৭ সালের সবচেয়ে চাহিদাসম্পন্ন ৫ পেশা', 'excerpt' => 'প্রযুক্তি ও স্বাস্থ্যসেবায় নতুন চাকরির সুযোগ বাড়ছে বলে জানাচ্ছেন বিশেষজ্ঞরা।', 'tags' => 'ক্যারিয়ার, চাকরি'],
            ['cat' => 'ক্যারিয়ার', 'title' => 'সরকারি চাকরির প্রস্তুতিতে সময় ব্যবস্থাপনার কৌশল', 'excerpt' => 'দৈনিক রুটিন কীভাবে সাজালে পড়া এগোবে নিয়মিত, জানালেন সফল প্রার্থীরা।', 'tags' => 'ক্যারিয়ার, প্রস্তুতি'],
            ['cat' => 'স্বাস্থ্য', 'title' => 'নিয়মিত হাঁটার অভ্যাসে কমে হৃদরোগের ঝুঁকি', 'excerpt' => 'দিনে মাত্র ত্রিশ মিনিট হাঁটলেই শরীরে ইতিবাচক পরিবর্তন আসে, বলছেন চিকিৎসকরা।', 'tags' => 'স্বাস্থ্য, হাঁটা'],
            ['cat' => 'স্বাস্থ্য', 'title' => 'শীতে শিশুদের সর্দি-কাশি থেকে বাঁচাতে করণীয়', 'excerpt' => 'পুষ্টিকর খাবার ও পরিচ্ছন্নতার কয়েকটি সহজ নিয়ম মেনে চললেই সুরক্ষা সম্ভব।', 'tags' => 'স্বাস্থ্য, শিশু'],
            ['cat' => 'স্বাস্থ্য', 'title' => 'গ্রামের স্বাস্থ্যকেন্দ্রে টেলিমেডিসিন সেবায় বদলে যাচ্ছে চিত্র', 'excerpt' => 'ভিডিও কলে বিশেষজ্ঞ চিকিৎসকের পরামর্শ পাচ্ছেন প্রত্যন্ত এলাকার রোগীরা।', 'tags' => 'স্বাস্থ্য, টেলিমেডিসিন'],
            ['cat' => 'স্বাস্থ্য', 'title' => 'ঘুমের সমস্যা কাটাতে বিশেষজ্ঞদের ছয় পরামর্শ', 'excerpt' => 'ঘুমের নির্দিষ্ট সময় ও পরিবেশ ঠিক রাখলে মানসিক ও শারীরিক সুস্থতা বাড়ে।', 'tags' => 'স্বাস্থ্য, ঘুম'],
            ['cat' => 'উদ্যোক্তা', 'title' => 'মাশরুম চাষে স্বাবলম্বী নারীরা, গ্রামে গড়ে উঠছে নতুন বাজার', 'excerpt' => 'মাত্র দশ হাজার টাকা পুঁজি নিয়ে শুরু, এখন মাসে লাখ টাকার বেশি বিক্রি।', 'tags' => 'উদ্যোক্তা, কৃষি'],
            ['cat' => 'উদ্যোক্তা', 'title' => 'হস্তশিল্পের অনলাইন দোকান থেকে ইউরোপে রপ্তানি করছেন মিতা', 'excerpt' => 'ফেসবুক পেজ দিয়ে শুরু করা ব্যবসা এখন আন্তর্জাতিক বাজারে পৌঁছেছে।', 'tags' => 'উদ্যোক্তা, ই-কমার্স'],
            ['cat' => 'উদ্যোক্তা', 'title' => 'তরুণ উদ্যোক্তাদের জন্য সহজ শর্তে ঋণ চালু', 'excerpt' => 'ব্যাংক ও সরকারি তহবিলের যৌথ উদ্যোগে নতুন ব্যবসায় মূলধন পাবেন আগ্রহীরা।', 'tags' => 'উদ্যোক্তা, ঋণ'],
            ['cat' => 'উদ্যোক্তা', 'title' => 'পাটের ব্যাগে বিশ্ববাজার ধরার স্বপ্ন দেখছে তিন বন্ধু', 'excerpt' => 'পরিবেশবান্ধব পণ্যের চাহিদা কাজে লাগিয়ে গড়েছেন নিজেদের ব্র্যান্ড।', 'tags' => 'উদ্যোক্তা, পাট'],
            ['cat' => 'উদ্যোক্তা', 'title' => 'কৃষি-প্রযুক্তি স্টার্টআপে কৃষকের আয় বাড়ছে ৩০ শতাংশ', 'excerpt' => 'মোবাইল অ্যাপে আবহাওয়া ও বাজারদরের তথ্য পেয়ে লাভবান হচ্ছেন কৃষকরা।', 'tags' => 'উদ্যোক্তা, কৃষিপ্রযুক্তি'],
            ['cat' => 'প্রযুক্তি', 'title' => 'কৃত্রিম বুদ্ধিমত্তা শেখার বিনা মূল্যের কোর্স চালু', 'excerpt' => 'তরুণদের দক্ষতা বাড়াতে সহজ বাংলায় তৈরি অনলাইন কোর্স উন্মুক্ত হলো।', 'tags' => 'প্রযুক্তি, এআই'],
            ['cat' => 'প্রযুক্তি', 'title' => 'স্মার্টফোনে ব্যাটারি বাঁচানোর সহজ কিছু উপায়', 'excerpt' => 'সেটিংসের ছোট পরিবর্তনেই বাড়তে পারে ব্যাটারির আয়ু।', 'tags' => 'প্রযুক্তি, মোবাইল'],
            ['cat' => 'প্রযুক্তি', 'title' => 'সাইবার নিরাপত্তায় পাসওয়ার্ড ম্যানেজার কেন জরুরি', 'excerpt' => 'একই পাসওয়ার্ড বারবার ব্যবহারের ঝুঁকি ও সমাধান নিয়ে বিশেষজ্ঞদের পরামর্শ।', 'tags' => 'প্রযুক্তি, নিরাপত্তা'],
            ['cat' => 'প্রযুক্তি', 'title' => 'গ্রামের স্কুলে ইন্টারনেট পৌঁছাতে নতুন প্রকল্প', 'excerpt' => 'হাজারো শিক্ষার্থী পাবে ডিজিটাল শেখার সুযোগ।', 'tags' => 'প্রযুক্তি, ইন্টারনেট'],
            ['cat' => 'স্টার্টআপ', 'title' => 'ঢাকার স্টার্টআপ পেল ৫০ লাখ ডলারের বিনিয়োগ', 'excerpt' => 'শিক্ষাপ্রযুক্তি খাতে নতুন সম্ভাবনার দরজা খুলল এই বিনিয়োগ।', 'tags' => 'স্টার্টআপ, বিনিয়োগ'],
            ['cat' => 'খেলা', 'title' => 'অনূর্ধ্ব-১৯ ক্রিকেটে এশিয়া কাপের ফাইনালে বাংলাদেশ', 'excerpt' => 'দুর্দান্ত বোলিংয়ে সেমিফাইনালে জয় পেয়ে শিরোপার লড়াইয়ে যুবারা।', 'tags' => 'খেলা, ক্রিকেট'],
            ['cat' => 'খেলা', 'title' => 'জাতীয় অ্যাথলেটিকসে নতুন রেকর্ড গড়লেন গ্রামের কিশোরী', 'excerpt' => 'একশো মিটারে আগের রেকর্ড ভেঙে স্বর্ণ জিতেছেন তিনি।', 'tags' => 'খেলা, অ্যাথলেটিকস'],
            ['cat' => 'খেলা', 'title' => 'নারী ফুটবলে সাফল্যের ধারাবাহিকতা, ভক্তদের উচ্ছ্বাস', 'excerpt' => 'টানা তৃতীয় জয়ে পয়েন্ট তালিকার শীর্ষে উঠল দল।', 'tags' => 'খেলা, ফুটবল'],
            ['cat' => 'খেলা', 'title' => 'দাবায় গ্র্যান্ডমাস্টার নর্ম পূরণ করলেন তরুণ খেলোয়াড়', 'excerpt' => 'আন্তর্জাতিক টুর্নামেন্টে ধারাবাহিক পারফরম্যান্সের স্বীকৃতি।', 'tags' => 'খেলা, দাবা'],
            ['cat' => 'খেলা', 'title' => 'স্কুল পর্যায়ে ক্রীড়া প্রতিযোগিতা, মাঠে নামছে ১০ হাজার শিক্ষার্থী', 'excerpt' => 'তৃণমূল থেকে প্রতিভা খুঁজে বের করাই আয়োজকদের লক্ষ্য।', 'tags' => 'খেলা, স্কুল'],
            ['cat' => 'বিনোদন', 'title' => 'তরুণ নির্মাতার প্রথম চলচ্চিত্র পেল আন্তর্জাতিক উৎসবের আমন্ত্রণ', 'excerpt' => 'স্বল্প বাজেটের ছবিটি আলোচনায় এসেছে অসাধারণ গল্প বলার ভঙ্গিতে।', 'tags' => 'বিনোদন, সিনেমা'],
            ['cat' => 'বিনোদন', 'title' => 'লোকসংগীত উৎসবে মুগ্ধ শ্রোতারা', 'excerpt' => 'তিন দিনের আয়োজনে দেশের নানা অঞ্চলের শিল্পীরা পরিবেশন করেছেন।', 'tags' => 'বিনোদন, সংগীত'],
            ['cat' => 'বিনোদন', 'title' => 'নতুন ওয়েব সিরিজের শুটিং শুরু, থাকছে ভিন্নধর্মী গল্প', 'excerpt' => 'তরুণ অভিনয়শিল্পীদের নিয়ে সাজানো হচ্ছে সিরিজটি।', 'tags' => 'বিনোদন, ওয়েব সিরিজ'],
            ['cat' => 'বিনোদন', 'title' => 'বইমেলায় নতুন বইয়ের ভিড়, তরুণ লেখকদের উপস্থিতি বাড়ছে', 'excerpt' => 'প্রকাশকরা বলছেন, পাঠকের আগ্রহ আবার ফিরছে।', 'tags' => 'বিনোদন, বই'],
            ['cat' => 'মতামত', 'title' => 'সাফল্যের গল্প কেন গুরুত্বপূর্ণ: অনুপ্রেরণার সামাজিক শক্তি', 'excerpt' => 'একজনের অর্জন যখন সবার সামনে আসে, তখন অসংখ্য তরুণের মনে নতুন স্বপ্নের জন্ম হয়।', 'tags' => 'মতামত, অনুপ্রেরণা'],
            ['cat' => 'মতামত', 'title' => 'শুধু ফলাফল নয়, প্রক্রিয়াকেও গুরুত্ব দিন', 'excerpt' => 'সফল মানুষদের পথচলার ব্যর্থতার অংশটুকুও আমাদের শেখায়।', 'tags' => 'মতামত, শিক্ষা'],
            ['cat' => 'মতামত', 'title' => 'গ্রাম থেকে শহরে প্রতিভার প্রবাহ: নীতি কী হওয়া উচিত', 'excerpt' => 'সুযোগের সমতা নিশ্চিত করতে স্থানীয় পর্যায়ে বিনিয়োগ বাড়ানো দরকার।', 'tags' => 'মতামত, সমাজ'],
        ];
    }

    /** One closing sentence per category keeps the demo bodies readable without 48 hand-written essays. */
    private function closing(string $cat): string
    {
        return match ($cat) {
            'সাফল্যের গল্প' => 'তাঁর এই অর্জন এলাকার তরুণদের নতুন করে স্বপ্ন দেখাচ্ছে। পরিবার ও প্রতিবেশীরা জানিয়েছেন, কঠিন সময়েও তিনি কখনো হাল ছাড়েননি।',
            'স্কলারশিপ' => 'আবেদনের প্রক্রিয়া ও প্রস্তুতি নিয়ে আগ্রহীদের জন্য নিয়মিত পরামর্শ প্রকাশ করা হবে। সময়মতো কাগজপত্র গুছিয়ে রাখাই সাফল্যের চাবিকাঠি।',
            'শিক্ষা' => 'শিক্ষাবিদদের মতে, নিয়মিত অনুশীলন ও সঠিক দিকনির্দেশনা শিক্ষার্থীদের সাফল্যের পথ সহজ করে।',
            'উচ্চশিক্ষা' => 'শিক্ষাবিদদের মতে, নিয়মিত অনুশীলন ও সঠিক দিকনির্দেশনা শিক্ষার্থীদের সাফল্যের পথ সহজ করে।',
            'বিদেশে পড়াশোনা' => 'শিক্ষাবিদদের মতে, নিয়মিত অনুশীলন ও সঠিক দিকনির্দেশনা শিক্ষার্থীদের সাফল্যের পথ সহজ করে।',
            'ক্যারিয়ার' => 'দক্ষতা বাড়ানো ও নিয়মিত নতুন কিছু শেখার অভ্যাসই দীর্ঘমেয়াদে ক্যারিয়ারে এগিয়ে রাখে, বলছেন বিশেষজ্ঞরা।',
            'স্বাস্থ্য' => 'যেকোনো স্বাস্থ্য সমস্যায় নিজে নিজে সিদ্ধান্ত না নিয়ে নিবন্ধিত চিকিৎসকের পরামর্শ নেওয়ার কথা বলা হয়েছে।',
            'উদ্যোক্তা' => 'ছোট পরিসরে শুরু করে ধাপে ধাপে বড় হওয়াই তাঁদের সাফল্যের মূল মন্ত্র। নতুন উদ্যোক্তাদের জন্য তাঁদের অভিজ্ঞতা অনুপ্রেরণার উৎস।',
            'প্রযুক্তি' => 'প্রযুক্তি দ্রুত বদলাচ্ছে, তাই নিয়মিত হালনাগাদ থাকা এবং নতুন কিছু শেখার অভ্যাস গড়ে তোলা জরুরি।',
            'স্টার্টআপ' => 'প্রযুক্তি দ্রুত বদলাচ্ছে, তাই নিয়মিত হালনাগাদ থাকা এবং নতুন কিছু শেখার অভ্যাস গড়ে তোলা জরুরি।',
            'খেলা' => 'ক্রীড়া সংশ্লিষ্টরা মনে করেন, তৃণমূলে সুযোগ ও সুবিধা বাড়ালে আরও অনেক প্রতিভা উঠে আসবে।',
            'বিনোদন' => 'দর্শক ও শ্রোতাদের ইতিবাচক সাড়া আয়োজক ও শিল্পীদের নতুন উদ্যমে কাজ করার প্রেরণা জোগাচ্ছে।',
            'মতামত' => 'লেখাটিতে প্রকাশিত মতামত লেখকের নিজস্ব; সাইটের সম্পাদকীয় নীতির সঙ্গে এটি সবসময় মিলতে হবে এমন নয়।',
            default => '',
        };
    }
}
