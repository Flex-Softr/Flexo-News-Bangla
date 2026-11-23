# ১. আর্কিটেকচার — কোন ফাইল কী করে, আর কেন

## মূল ডিজাইন সিদ্ধান্ত (এগুলো না বুঝে বদলাবেন না)

| সিদ্ধান্ত | কারণ |
|---|---|
| **পাবলিক সাইটে session/cookie নেই** (`routes/public.php`, গ্রুপ `public`) | cookie থাকলে Cloudflare ও আমাদের নিজস্ব ক্যাশ পেজ সংরক্ষণ করতে পারে না। cookie নেই = সবার জন্য একই HTML = ক্যাশযোগ্য |
| **ফুল-পেজ ক্যাশ** (`CachePublicPages`) | শেয়ার্ড হোস্টে ট্রাফিক স্পাইক সামলানোর সবচেয়ে সস্তা উপায়। হিট হলে কন্ট্রোলার/কোয়েরি/Blade কিছুই চলে না |
| **ভার্সন-স্ট্যাম্প ক্যাশ ইনভ্যালিডেশন** (`PageCache`) | ফাইল ক্যাশ ড্রাইভারে "ট্যাগ" নেই। তাই প্রতিটি ক্যাশ কী-তে একটা ভার্সন থাকে; সংবাদ সেভ হলে ভার্সন বদলে যায়, পুরনো সব ক্যাশ আপনা-আপনি অচল |
| **URL-এ আইডি + স্লাগ** (`/news/{id}/{slug}`) | বাংলা স্লাগ লম্বা ও শিরোনাম বদলায়। আইডি আসল চাবি, তাই শিরোনাম বদলালেও পুরনো লিংক ভাঙে না (ভুল স্লাগে 301 রিডাইরেক্ট) |
| **ভিউ কাউন্টার JS বিকন** (`public/js/site.js`) | ক্যাশড পেজে PHP চলে না, তাই ভিজিটর পেজ লোডের ৩ সেকেন্ড পর একটা ছোট POST পাঠায় |
| **ছবি `public/uploads`-এ** (symlink নয়) | cPanel-এ `storage:link` (symlink) অনেক সময় বন্ধ থাকে |
| **Redis/queue নেই** | session = file, cache = file, queue = sync। শেয়ার্ডে ডেমন চালানো যায় না |
| **Filament/Livewire নেই** | ভারী প্যাকেজ = বেশি RAM ও জটিলতা। নিজস্ব হালকা অ্যাডমিন যথেষ্ট |

## একটা রিকোয়েস্টের যাত্রা

```
ব্রাউজার ── GET /news/12/শিরোনাম
   │
   ▼ public/index.php  →  bootstrap/app.php
   │
   ▼ গ্রুপ "public":  SecurityHeaders → CachePublicPages ─┬─ ক্যাশ আছে? → সরাসরি HTML ফেরত  (HIT)
   │                                                       └─ নেই → এগিয়ে যাও (MISS)
   ▼ SubstituteBindings   ({category:slug} থেকে মডেল খোঁজা)
   ▼ Site\ArticleController@show   (পাতলা: শুধু ডেটা জোগাড় + ভিউ)
   ▼ resources/views/site/article.blade.php  → HTML তৈরি → ক্যাশে রাখো
```

অ্যাডমিন রিকোয়েস্ট যায় `routes/web.php` দিয়ে — সেখানে session, CSRF, `auth`, `active`, `role` মিডলওয়্যার আছে।

## ফোল্ডার ম্যাপ

```
app/
├── Actions/Articles/        প্রতিটি ফিচার = একটা ক্লাস (এক কাজ)
│   ├── CreateArticle.php        নতুন সংবাদ সেভ (ট্রানজ্যাকশনে)
│   ├── UpdateArticle.php        সম্পাদনা, পুরনো ছবি মোছা
│   ├── BuildArticleAttributes.php  ← ব্যবসায়িক নিয়ম এখানে (রিপোর্টার publish করতে পারবে না ইত্যাদি)
│   ├── SyncArticleTags.php      "ক, খ, গ" → ট্যাগ টেবিল
│   └── IncrementArticleViews.php
├── Console/Commands/        portal:doctor, portal:flush
├── Enums/                   UserRole, ArticleStatus (স্ট্রিং-টাইপো এড়াতে)
├── Http/
│   ├── Controllers/Site/    পাবলিক পেজ (Home, Article, Category, Tag, Search, Sitemap, Feed)
│   ├── Controllers/Admin/   অ্যাডমিন (Dashboard, Article, Category, User, Password)
│   ├── Controllers/Auth/    LoginController
│   ├── Middleware/          CachePublicPages, SecurityHeaders, EnsureUserHasRole, EnsureUserIsActive
│   └── Requests/            ফর্ম ভ্যালিডেশন (বাংলা মেসেজসহ)
├── Models/                  Article, Category, Tag, User
├── Observers/               সংবাদ/বিভাগ সেভ হলে ক্যাশ ভার্সন বদলায়
├── Policies/ArticlePolicy   কে কোন সংবাদ এডিট/মুছতে পারবে
├── Providers/AppServiceProvider  Gate, rate limit, proxy, ভিউ কম্পোজার
├── Services/                HomepageService (ক্যাশড কোয়েরি), ImageService (GD → WebP), PageCache
└── Support/                 Bangla (সংখ্যা/তারিখ), Slug, HtmlSanitizer (XSS), Seo, helpers.php

config/portal.php            সাইটের নাম, ক্যাশ সময়, ছবির মাপ, পেজিনেশন — সব এক জায়গায়
database/migrations/         টেবিল ডিজাইন (নিচে দেখুন)
resources/views/             layouts/ site/ admin/ auth/ partials/ components/ feeds/ errors/
routes/public.php            পাবলিক URL  |  routes/web.php  স্টাফ URL
public/                      css/ js/ vendor/trix/ uploads/ .htaccess OneSignalSDKWorker.js
scripts/                     build-release.sh (ZIP), deploy-ssh.sh (SSH আপডেট)
tests/                       ৪৮টি টেস্ট
```

### "Controller → Action" ভাগ কেন?

কন্ট্রোলার শুধু বলে "রিকোয়েস্ট এসেছে, `CreateArticle` কে ডাকো"। আসল লজিক Action-এ। ফলে (১) লজিক একটা ফাইলেই, (২) পরে API/ইমপোর্ট স্ক্রিপ্ট একই Action ব্যবহার করতে পারে, (৩) টেস্ট সহজ।

## ডাটাবেস

| টেবিল | মূল কলাম | মন্তব্য |
|---|---|---|
| `users` | role, is_active, bio | শুধু স্টাফ। পাবলিক রেজিস্ট্রেশন নেই |
| `categories` | name, slug (unique), position, show_in_menu, show_on_home | |
| `articles` | title, slug, excerpt, body, image_path, status, published_at, is_featured, is_breaking, views_count, **deleted_at** | soft delete: মুছলে লুকায়, রো থাকে |
| `tags`, `article_tag` | | বহু-থেকে-বহু |

**ইনডেক্স** (দ্রুত কোয়েরির জন্য, `articles` মাইগ্রেশনে): `(status, published_at)`, `(category_id, status, published_at)`, `(is_featured, status, published_at)`, `(status, views_count)`। প্রতিটা ইনডেক্স একটা আসল কোয়েরির সাথে মেলে (হোম, বিভাগ, সর্বাধিক পঠিত)।

**প্রকাশের নিয়ম:** `status = published` **এবং** `published_at <= এখন`। ভবিষ্যৎ সময় দিলে সেটা শিডিউলড — সময় এলে নিজে থেকে দেখা যায় (cron লাগে না; ক্যাশ TTL ≤ ৫ মিনিট)।

## পারফরম্যান্স — কী কী করা আছে

- লিস্ট পেজে `body` কলাম লোড হয় না (`Article::forListing()`)।
- N+1 কোয়েরি রোধে লোকাল/টেস্টে lazy-loading নিষিদ্ধ (`Model::preventLazyLoading`) — ভুল করলে সাথে সাথে এরর।
- ছবি আপলোডে একবারই রিসাইজ + WebP (১২০০px ও ৪৮০px থাম্বনেইল)।
- CSS/JS-এ `?v=ফাইল-টাইম` — ফাইল বদলালে URL বদলায়, তাই ১ বছরের ব্রাউজার ক্যাশ নিরাপদ।
- `.htaccess`-এ gzip + static ফাইলের Expires।
- ফন্ট: সিস্টেম/বাংলা ফন্ট স্ট্যাক (শূন্য ডাউনলোড)। নির্দিষ্ট ফন্ট চাইলে `public/fonts/`-এ WOFF2 রেখে `site.css`-এ `@font-face` দিন।

## ক্যাশ কীভাবে কাজ করে (সবচেয়ে গুরুত্বপূর্ণ ধারণা)

```
সংবাদ সেভ → ArticleObserver → PageCache::flush() → নতুন ভার্সন "k9Xa2"
পরের রিকোয়েস্ট: কী = portal:k9Xa2:page:... → নেই → MISS → নতুন HTML বানাও
```

- ক্যাশ ডিফল্টে ৫ মিনিট (`PORTAL_PAGE_CACHE_TTL`)। `0` দিলে বন্ধ।
- Cloudflare-এ s-maxage=৩০০: সংশোধনী জরুরি হলে Cloudflare ড্যাশবোর্ডে "Purge" করুন।
- **ক্যাশ হয় না:** `?q=` সার্চ, অজানা কোয়েরি স্ট্রিং (`?utm_...`), POST, অ্যাডমিন।
- ক্যাশে মডেল রাখতে হলে `config/cache.php`-এর `serializable_classes`-এ ক্লাস যোগ করতে হবে (নইলে `__PHP_Incomplete_Class` ত্রুটি — এটা আমরা টেস্টে ধরেছিলাম)।
