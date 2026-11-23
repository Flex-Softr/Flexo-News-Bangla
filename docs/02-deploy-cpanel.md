# ২. cPanel-এ প্রথমবার ডিপ্লয়

## সবচেয়ে সহজ পথ: ব্রাউজার ইনস্টলার (ক্লায়েন্টের জন্য প্রস্তাবিত)

কোনো কমান্ড, SSH বা `.env` এডিট লাগে না।

1. cPanel → **MultiPHP Manager** → ডোমেইনের জন্য **PHP 8.3+**।
2. cPanel → **MySQL® Databases** → নতুন ডাটাবেস + ইউজার বানান, ইউজারকে **ALL PRIVILEGES** দিন (নাম, ইউজার, পাসওয়ার্ড লিখে রাখুন)।
3. **File Manager** → `public_html`-এ রিলিজ ZIP আপলোড → **Extract**।
4. ব্রাউজারে `https://আপনার-ডোমেইন` খুলুন → নিজে থেকে **সাইট সেটআপ** উইজার্ড আসবে → ৪টি ধাপ (সার্ভার চেক → ডাটাবেস → সাইট ও অ্যাডমিন → ইনস্টল)।
5. শেষ। অ্যাডমিন প্যানেলে লগইন করুন।

> **জরুরি:** ZIP এক্সট্র্যাক্ট করার পর **সঙ্গে সঙ্গে** সেটআপ করে ফেলুন, কারণ সেটআপ শেষ হওয়ার আগে পেজটি যে-কেউ খুলতে পারে। সেটআপ শেষ হলে ইনস্টলার নিজে বন্ধ (404) হয়ে যায়।
> ব্যর্থ হলে কিছুই আধা-করা থাকে না: ডাটাবেস নিজে পরিষ্কার হয়, `.env` তৈরি হয় না, আবার চেষ্টা করা যায়।
> `https://আপনার-ডোমেইন/.env` খুলে দেখুন **403/404** আসছে কিনা (নিরাপত্তা)। ডোমেইনের Document Root `public` ফোল্ডারে দেওয়া গেলে আরও ভালো (নিচে ধাপ ৪)।

পরে আপডেট: নতুন ZIP-এর ফাইল রিপ্লেস করে অ্যাডমিন → **সিস্টেম** → "ডাটাবেস আপডেট চালান"।

নিচের ম্যানুয়াল ধাপগুলো শুধু ডেভেলপার/SSH ব্যবহারকারীদের জন্য।

---

# ম্যানুয়াল ডিপ্লয় (ধাপে ধাপে)

## ধাপ ০ — রিলিজ ZIP তৈরি

দুইটার একটা:

- **GitHub থেকে (সহজ):** কোড `main`-এ পুশ করে ট্যাগ দিন: `git tag v1.0.0 && git push origin v1.0.0`। GitHub Actions টেস্ট চালিয়ে **Releases** পেজে `news-portal-v1.0.0.zip` দেবে। ডাউনলোড করুন।
- **নিজের কম্পিউটারে:** `bash scripts/build-release.sh v1.0.0` → `dist/` ফোল্ডারে ZIP।

ZIP-এ `vendor/` (প্যাকেজ) আছে, তাই সার্ভারে Composer লাগে না। `.env` ও ছবি ZIP-এ নেই (আপডেটে মুছে যাওয়ার ভয় নেই)।

## ধাপ ১ — PHP 8.3 সিলেক্ট করুন

cPanel → **MultiPHP Manager** → আপনার ডোমেইন → **PHP 8.3** (বা নতুন) → Apply।

তারপর **Select PHP Version → Extensions**-এ নিশ্চিত করুন চালু আছে: `mbstring, gd, pdo_mysql, xml, dom, fileinfo, tokenizer, ctype, json, openssl`। (সাধারণত ডিফল্টেই থাকে।)

## ধাপ ২ — ডাটাবেস

cPanel → **MySQL® Databases**:

1. নতুন ডাটাবেস বানান, যেমন `news` → আসল নাম হবে `cpuser_news`।
2. নতুন ইউজার বানান (শক্ত পাসওয়ার্ড দিন — **কপি করে রাখুন**)।
3. **Add User To Database** → ইউজার + ডাটাবেস → **ALL PRIVILEGES**।

## ধাপ ৩ — ফাইল আপলোড

cPanel → **File Manager**:

1. `/home/cpuser/` (public_html-এর **বাইরে**) এ গিয়ে ফোল্ডার বানান: `news-portal`।
2. ZIP আপলোড করুন → **Extract**।

## ধাপ ৪ — ডোমেইন `public` ফোল্ডারে পয়েন্ট করুন

### পদ্ধতি A (প্রস্তাবিত — নিরাপদ)

cPanel → **Domains** → আপনার ডোমেইনের **Manage** → **Document Root** = `/home/cpuser/news-portal/public` → Save।
(পুরনো cPanel-এ: Addon Domain/Subdomain বানানোর সময় Document Root এভাবে দিন।)

এতে অ্যাপের কোড, `.env`, `vendor` ইন্টারনেট থেকে **পুরোপুরি অগম্য**।

### পদ্ধতি B (যদি Document Root বদলানো না যায়)

ZIP-এর সব ফাইল সরাসরি `public_html`-এ এক্সট্র্যাক্ট করুন। রুটের `.htaccess` সবকিছু `public/`-এ পাঠায় এবং `app/`, `.env`, `vendor` ইত্যাদি ব্লক করে। কাজ করে, কিন্তু পদ্ধতি A-ই ভালো।
ব্রাউজারে `https://আপনার-ডোমেইন/.env` খুলে দেখুন — অবশ্যই **403/404** আসতে হবে।

## ধাপ ৫ — `.env` তৈরি

File Manager-এ `.env.example` কপি করে নাম দিন `.env` → Edit। এগুলো বদলান:

```ini
APP_NAME="আপনার সাইটের নাম"
APP_URL=https://yourdomain.com          # https সহ, শেষে / ছাড়া
APP_ENV=production
APP_DEBUG=false                          # কখনোই true রাখবেন না

DB_DATABASE=cpuser_news
DB_USERNAME=cpuser_dbuser
DB_PASSWORD=ধাপ-২-এর-পাসওয়ার্ড

ADMIN_NAME="আপনার নাম"
ADMIN_EMAIL=you@yourdomain.com
ADMIN_PASSWORD=অন্তত-১০-অক্ষরের-শক্ত-পাসওয়ার্ড
```

**APP_KEY** (এনক্রিপশন চাবি): Terminal থাকলে ধাপ ৬-এ `php artisan key:generate` চালান। না থাকলে নিজের কম্পিউটারে `php -r "echo 'base64:'.base64_encode(random_bytes(32));"` চালিয়ে ফলাফল `APP_KEY=` এর পরে বসান। **এই চাবি হারালে/বদলালে সবার লগইন সেশন বাতিল হবে — সংরক্ষণ করুন।**

## ধাপ ৬ — মাইগ্রেশন ও সিডার (টেবিল তৈরি)

### যদি cPanel-এ **Terminal** থাকে (Advanced → Terminal)

```bash
cd ~/news-portal
# cPanel-এ ডিফল্ট `php` পুরনো হতে পারে। নতুন ভার্সনের পথ:
/opt/cpanel/ea-php83/root/usr/bin/php artisan key:generate --force   # যদি ধাপ ৫-এ না করে থাকেন
/opt/cpanel/ea-php83/root/usr/bin/php artisan migrate --force --seed
/opt/cpanel/ea-php83/root/usr/bin/php artisan optimize
/opt/cpanel/ea-php83/root/usr/bin/php artisan portal:doctor
```

### যদি Terminal **না** থাকে — Cron কৌশল

cPanel → **Cron Jobs** → প্রতি মিনিটে চলবে এমন একটা জব যোগ করুন:

```
cd /home/cpuser/news-portal && /opt/cpanel/ea-php83/root/usr/bin/php artisan migrate --force --seed >> storage/logs/setup.log 2>&1
```

১–২ মিনিট পর **জবটি মুছে দিন**, `storage/logs/setup.log` খুলে দেখুন সফল হয়েছে কিনা। (একইভাবে `optimize`, `portal:doctor` একটা একটা করে চালান।)

> `--seed` শুধু ৯টি ডিফল্ট বিভাগ ও প্রথম অ্যাডমিন বানায়। আবার চালালে ডুপ্লিকেট হয় না।

`portal:doctor`-এর সব লাইন ✓ হওয়া চাই। ✗ থাকলে নিচে লেখা সমাধান পড়ুন।

## ধাপ ৭ — ফোল্ডার পারমিশন

File Manager → ফোল্ডারে রাইট-ক্লিক → Change Permissions: `storage`, `bootstrap/cache`, `public/uploads` → **755** (কাজ না করলে 775)। (Recursive ঘর টিক দিন।)

## ধাপ ৮ — প্রথম লগইন

`https://yourdomain.com/admin/login` → `.env`-এর `ADMIN_EMAIL` ও `ADMIN_PASSWORD`।

তারপর:
1. **পাসওয়ার্ড** মেনু থেকে নিজের পাসওয়ার্ড বদলান।
2. `.env` থেকে `ADMIN_PASSWORD` লাইনের মান মুছে দিন, তারপর `php artisan optimize` চালান।
3. **বিভাগ** পেজে বিভাগ ঠিক করুন, **স্টাফ** পেজে সম্পাদক/রিপোর্টার যোগ করুন।
4. একটা টেস্ট সংবাদ প্রকাশ করে হোম পেজে দেখুন।

## ধাপ ৯ — Cloudflare (ফ্রি) — ট্রাফিক স্পাইকের ঢাল

1. Cloudflare-এ ডোমেইন যোগ → নেমসার্ভার বদলান → **SSL/TLS = Full (strict)**।
2. `.env`: `PORTAL_BEHIND_CLOUDFLARE=true` (তারপর `php artisan optimize`)।
3. **Rules → Cache Rules → নতুন:**
   - যদি: Hostname = আপনার ডোমেইন **এবং** URI Path **does not start with** `/admin` 
   - তাহলে: **Eligible for cache**, Edge TTL = **Use cache-control header if present**।
   - (Cloudflare ডিফল্টে HTML ক্যাশ করে না — এই রুল ছাড়া আমাদের `s-maxage` হেডার কাজ করবে না।)
4. **Speed → Optimization:** Brotli ও Early Hints চালু; Auto Minify দরকার নেই।

ফল: ভাইরাল খবরেও অধিকাংশ রিকোয়েস্ট Cloudflare-ই সামলাবে, আপনার শেয়ার্ড সার্ভার প্রায় বসে থাকবে।

## ধাপ ১০ — লাইভ হওয়ার আগে চেকলিস্ট

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL` সঠিক
- [ ] `https://ডোমেইন/.env` → 403/404
- [ ] `php artisan portal:doctor` সব ✓
- [ ] robots.txt নিজে তৈরি হয় (`/robots.txt`), ডোমেইন বদলাতে হয় না। শুধু `.env`-এ আসল `APP_URL` দিন
- [ ] ডেমো ডেটা সিড করা হয়নি (`DemoContentSeeder` শুধু লোকালে)
- [ ] Google Search Console-এ সাইটম্যাপ জমা: `/sitemap.xml` ও `/sitemap-news.xml`
- [ ] ব্যাকআপ: cPanel **Backup** বা phpMyAdmin Export — নিয়মিত (সপ্তাহে অন্তত একবার, ছবির ফোল্ডারসহ)
- [ ] SSL (AutoSSL / Cloudflare) চালু
- [ ] `public/images/default-share.jpg` (১২০০×৬৩০) বসান — ছবিহীন সংবাদ শেয়ারে এটা দেখাবে
- [ ] favicon: `public/favicon.ico` বদলান

## সমস্যা হলে

| লক্ষণ | সম্ভাব্য কারণ ও সমাধান |
|---|---|
| সাদা পেজ / 500 | `storage/logs/laravel-*.log` শেষ লাইন পড়ুন। সাধারণত `.env` ভুল বা `storage` পারমিশন |
| "No application encryption key" | `APP_KEY` ফাঁকা — ধাপ ৫ |
| "could not find driver" | `pdo_mysql` এক্সটেনশন বন্ধ — ধাপ ১ |
| ডাটাবেস কানেক্ট হচ্ছে না | `DB_DATABASE`/`DB_USERNAME`-এ cPanel প্রিফিক্স (`cpuser_`) আছে কি? ইউজারকে ডাটাবেসে যোগ করেছেন? |
| 404 শুধু হোম ছাড়া সব পেজে | `.htaccess` নেই/কাজ করছে না (hidden file দেখান) বা Document Root ভুল |
| `.env` বদলালাম কিন্তু কাজ হচ্ছে না | কনফিগ ক্যাশড! `php artisan optimize` আবার চালান ([বিস্তারিত](03-updating-and-migrations.md)) |
| ছবি আপলোড ফেইল | `public/uploads` পারমিশন, বা php.ini-র `upload_max_filesize`/`post_max_size` (Select PHP Version → Options) ≥ 8M করুন |
| সংবাদ প্রকাশ করলাম কিন্তু সাইটে নেই | ক্যাশ — Cloudflare থাকলে ৫ মিনিট পর বা Purge করুন; প্রকাশের সময় ভবিষ্যতে দেওয়া নেই তো? |
| Terminal-এ `php` ভার্সন পুরনো | পুরো পথ ব্যবহার করুন: `/opt/cpanel/ea-php83/root/usr/bin/php` |

## SSH থাকলে (বিকল্প, আরও দ্রুত আপডেট)

```bash
cd ~ && git clone https://github.com/Flex-Softr/Flexo-News-Bangla.git news-portal
cd news-portal && composer install --no-dev --optimize-autoloader
cp .env.example .env   # সম্পাদনা করুন
php artisan key:generate && php artisan migrate --force --seed && php artisan optimize
```
পরের আপডেট: `bash scripts/deploy-ssh.sh` ([বিস্তারিত](03-updating-and-migrations.md))।
> সতর্কতা: গিট ক্লোনের ক্ষেত্রে `.git` ফোল্ডার যেন ওয়েব থেকে অগম্য থাকে — পদ্ধতি A (Document Root = `public`) এটাই নিশ্চিত করে।
