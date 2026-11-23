# লারাভেল বাংলা নিউজ পোর্টাল

বাংলাদেশের জন্য হালকা, দ্রুত ও কম খরচের নিউজ পোর্টাল। **cPanel শেয়ার্ড হোস্টিং + MySQL**-এ কোনো বাড়তি সার্ভিস (Redis, Node, queue worker) ছাড়াই চলে।

| | |
|---|---|
| ফ্রেমওয়ার্ক | Laravel 13 (PHP 8.3+) |
| ডাটাবেস | MySQL / MariaDB (টেস্টে SQLite) |
| ফ্রন্টএন্ড | Blade + সাধারণ CSS — **সার্ভারে npm/build লাগে না** |
| এডিটর | Trix (প্রজেক্টের ভেতরেই আছে, CDN লাগে না) |
| টেস্ট | ৪৮টি অটোমেটিক টেস্ট (`php artisan test`) |

## ফিচার

**পাবলিক সাইট:** হোম (ব্রেকিং টিকার, হিরো, বিভাগভিত্তিক ব্লক), সংবাদ পেজ, বিভাগ, ট্যাগ, সার্চ, সর্বাধিক পঠিত, সম্পর্কিত সংবাদ, বাংলা তারিখ/সংখ্যা, RSS, XML সাইটম্যাপ, **Google News সাইটম্যাপ**, NewsArticle JSON-LD, Open Graph।

**অ্যাডমিন প্যানেল (`/admin`):** ড্যাশবোর্ড, সংবাদ CRUD (রিচ এডিটর, ছবি আপলোড → অটো WebP/রিসাইজ, শিডিউল, ড্রাফট/রিভিউ/প্রকাশিত, প্রিভিউ), বিভাগ, স্টাফ ও রোল (অ্যাডমিন / সম্পাদক / রিপোর্টার), পাসওয়ার্ড পরিবর্তন।

**পারফরম্যান্স:** পাবলিক পেজে কোনো session/cookie নেই → ফুল-পেজ HTML ক্যাশ (ক্যাশ হিটে PHP-তে কোয়েরিই হয় না) + Cloudflare-ফ্রেন্ডলি হেডার।

## লোকালে চালানো (কম্পিউটারে)

```bash
composer install
cp .env.example .env
php artisan key:generate
# .env-এ: APP_ENV=local, APP_DEBUG=true, DB_CONNECTION=sqlite  (বাকি DB_* লাইন মুছে দিন)
touch database/database.sqlite
php artisan migrate --seed          # বিভাগ + প্রথম অ্যাডমিন (.env-এর ADMIN_*)
php artisan db:seed --class=DemoContentSeeder   # ডেমো সংবাদ (শুধু লোকালে!)
php artisan serve                    # http://127.0.0.1:8000  |  অ্যাডমিন: /admin/login
php artisan test                     # সব টেস্ট
```

## দরকারি কমান্ড

| কমান্ড | কাজ |
|---|---|
| `php artisan portal:doctor` | PHP, এক্সটেনশন, পারমিশন, ডাটাবেস, `.env` চেক করে সমাধান বলে দেয় |
| `php artisan portal:flush` | সব ক্যাশড পাবলিক পেজ বাতিল (টেমপ্লেট/CSS বদলালে) |
| `php artisan migrate --force` | নতুন ডাটাবেস পরিবর্তন প্রয়োগ (ডেটা মোছে না) |
| `php artisan optimize` | কনফিগ/রাউট/ভিউ ক্যাশ (প্রোডাকশনে দ্রুত) |
| `bash scripts/build-release.sh v1.0.0` | cPanel-এ আপলোডের জন্য ZIP বানায় (~২৬ MB) |

## ডকুমেন্টেশন (পড়ার ক্রম)

1. [`docs/01-architecture.md`](docs/01-architecture.md) — কোন ফাইল কী করে, কেন এভাবে বানানো
2. [`docs/02-deploy-cpanel.md`](docs/02-deploy-cpanel.md) — cPanel-এ প্রথমবার ডিপ্লয় (ধাপে ধাপে)
3. [`docs/03-updating-and-migrations.md`](docs/03-updating-and-migrations.md) — আপডেট, ডাটাবেস মাইগ্রেশন, কী করা যাবে না
4. [`docs/04-auth-and-security.md`](docs/04-auth-and-security.md) — লগইন, রোল, নিরাপত্তা
5. [`docs/05-ui-integration.md`](docs/05-ui-integration.md) — আপনার নিজের UI/ডিজাইন বসানোর নিয়ম

## লাইসেন্স

প্রজেক্টের কোড আপনার নিজের। Laravel ও Trix MIT লাইসেন্সের।


## নতুন: ড্যাশবোর্ড থেকে পূর্ণ নিয়ন্ত্রণ
লোগো/রং/সেটিংস, বিভাগ ও মেনুর drag-and-drop ক্রম, হোম ব্লকের ডিজাইন, ভিডিও সেকশন, বিজ্ঞাপনের স্থান ও শিডিউল, ডায়নামিক পেজিনেশন, স্মুথ লোডার — বিস্তারিত: [docs/06-dashboard-and-customisation.md](docs/06-dashboard-and-customisation.md)
