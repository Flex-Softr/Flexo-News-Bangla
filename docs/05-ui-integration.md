# ৫. আপনার নিজের UI/ডিজাইন বসানো

বর্তমান ডিজাইন একটা **পরিষ্কার স্টার্টার** — কাঠামো ও ডেটা ঠিক রেখে চেহারা সহজে বদলানো যায়। আপনি UI (Figma/HTML/স্ক্রিনশট) দিলে সেটা এই কাঠামোতে বসানো হবে। নিজে করতে চাইলে নিয়মগুলো:

## কোন ফাইল কোন পেজ

| পেজ | ফাইল | কী কী ডেটা পায় |
|---|---|---|
| সব পাবলিক পেজের কাঠামো (হেডার, মেনু, ফুটার) | `resources/views/layouts/site.blade.php` | `$seo`, `$menuCategories` |
| হোম | `site/home.blade.php` | `$breaking`, `$featured`, `$latest`, `$blocks` (প্রতিটিতে `->homeArticles`), `$mostRead` |
| সংবাদ | `site/article.blade.php` | `$article` (+`category`, `author`, `tags`), `$related`, `$mostRead` |
| বিভাগ / ট্যাগ / সার্চ | `site/category.blade.php`, `tag`, `search` | `$articles` (paginator), `$category`/`$tag`/`$term` |
| সংবাদ কার্ড (সবখানে ব্যবহৃত) | `components/article-card.blade.php` | `size`: `lg` `md` `sm` `row` |
| সাইডবার | `partials/sidebar.blade.php` | `$mostRead` |
| পেজিনেশন | `partials/pagination.blade.php` | |
| SEO ট্যাগ (title/OG/JSON-LD) | `partials/seo.blade.php` | **এটা বদলাবেন না** (সার্চ ইঞ্জিনের জন্য) |
| ত্রুটি পেজ | `errors/*.blade.php` | স্বয়ংসম্পূর্ণ (DB লাগে না) |
| অ্যাডমিন | `layouts/admin.blade.php`, `admin/**` | |

## একটা সংবাদ অবজেক্টে যা পাওয়া যায়

```blade
{{ $article->title }}          {{ $article->summary }}       {{-- সারসংক্ষেপ বা বডির প্রথম ১৬০ অক্ষর --}}
{{ $article->url }}            {{-- সম্পূর্ণ লিংক --}}
{{ $article->image_url }}      {{ $article->thumb_url }}     {{-- ১২০০px / ৪৮০px, ছবি না থাকলে null --}}
{{ $article->category->name }} {{ $article->author->name }}
{{ bn_date($article->published_at) }}  {{ bn_datetime(...) }}  {{ bn_ago(...) }}  {{ bn_digits(123) }}
{!! $article->body !!}         {{-- sanitised HTML; একমাত্র জায়গা যেখানে {!! !!} ঠিক --}}
```

## ডিজাইন বদলানোর নিয়ম

1. **রং/ফন্ট/মাপ:** `public/css/site.css`-এর শুরুর `:root { --brand: …; --font: … }` বদলান — পুরো সাইট বদলে যাবে।
2. **HTML কাঠামো:** ব্লেড ফাইলের মার্কআপ বদলান, কিন্তু `{{ … }}`, `@foreach`, `@include` অংশ রাখুন।
3. **Tailwind/Bootstrap চাইলে:** লোকালে (আপনার কম্পিউটারে) build করে ফলাফল CSS `public/css/site.css`-এ রাখুন এবং **কমিট করুন**। সার্ভারে Node/npm লাগে না — এটাই "মিনিমাম কনফিগ"-এর শর্ত। CDN-এর CSS/JS এড়িয়ে চলুন (গতি + গোপনীয়তা)।
4. **ফন্ট:** `public/fonts/`-এ WOFF2 + `site.css`-এ `@font-face { font-display: swap; }`। (Noto Sans Bengali / Hind Siliguri ভালো; শুধু যা লাগে সেই weight।)
5. **ছবি:** `<img>`-এ `width/height` বা CSS `aspect-ratio` রাখুন (লেআউট জাম্প রোধ), হিরো ছবিতে `fetchpriority="high"`, বাকিতে `loading="lazy"` — বর্তমান কম্পোনেন্ট এটা করে।
6. **JS:** যতটা সম্ভব কম। `public/js/site.js` (০.৫ KB) বাদে কিছু নেই; ভারী লাইব্রেরি পেজ ধীর করে ও Core Web Vitals নষ্ট করে।
7. **বিজ্ঞাপন (Google AdSense ইত্যাদি):** `layouts/site.blade.php`-এর `<head>` ও কনটেন্টে স্ক্রিপ্ট যোগ করুন; `async` রাখুন; ক্যাশের কারণে বিজ্ঞাপন সবার জন্য একই কোড — ঠিক আছে।

## বদলানোর পর

```bash
php artisan portal:flush     # পুরনো ক্যাশড HTML বাতিল
php artisan optimize         # ভিউ ক্যাশ নতুন করে (প্রোডাকশনে)
```
CSS/JS ফাইল বদলালে ব্রাউজারের জন্য আলাদা কিছু লাগে না (`?v=` স্বয়ংক্রিয়)।

## নিয়ম: পাবলিক টেমপ্লেটে যা করা যাবে না

`resources/views/layouts/site.blade.php` ও `site/*` ক্যাশ হয় এবং সবাইকে একই কপি দেওয়া হয়। তাই এখানে:
- ✘ `auth()`, `session()`, `request()->user()`, `csrf_field()`, `old()`, `$errors` — ব্যবহার করবেন না (লগইন-নির্ভর বা ভিজিটর-নির্ভর কিছু ক্যাশে ঢুকে অন্যদের দেখা যাবে)।
- ✘ `now()` দিয়ে ভিজিটর-নির্ভর হিসাব নয় (তারিখ-দেখানো ঠিক আছে, ক্যাশ ৫ মিনিটের)।
- ✔ ব্যক্তিগত/গতিশীল কিছু লাগলে JavaScript দিয়ে ক্লায়েন্ট-সাইডে লোড করুন।
