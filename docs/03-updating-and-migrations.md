# ৩. আপডেট ও ডাটাবেস মাইগ্রেশন — কী করবেন, কী করবেন না

## সোনালি নিয়ম (মুখস্থ করুন)

1. **আপডেটের আগে সবসময় ডাটাবেস ব্যাকআপ** (phpMyAdmin → Export, অথবা cPanel Backup)।
2. **আগে লোকালে চালান, তারপর সার্ভারে।**
3. **প্রোডাকশনে কখনও `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe` চালাবেন না** — এগুলো **সব ডেটা মুছে ফেলে**।
4. **ডেপ্লয় হয়ে যাওয়া মাইগ্রেশন ফাইল কখনও এডিট করবেন না।** বদল দরকার হলে **নতুন** মাইগ্রেশন লিখুন।
5. সার্ভারে **`composer update` চালাবেন না।** লোকালে আপডেট → টেস্ট → `composer.lock` কমিট → সার্ভারে শুধু ইনস্টল।
6. `.env` বদলালে **`php artisan optimize`** আবার চালান (নইলে পুরনো কনফিগ চলতে থাকবে)।

## সাধারণ আপডেট প্রবাহ (কোড বদলেছে)

### পদ্ধতি ১: ZIP দিয়ে (SSH ছাড়া)

1. লোকালে: `php artisan test` সব পাস?
2. কমিট → ট্যাগ (`git tag v1.0.1 && git push origin main v1.0.1`) → GitHub Releases থেকে নতুন ZIP নামান।
3. **ব্যাকআপ নিন** (ডাটাবেস + `.env` + `public/uploads`)।
4. cPanel → File Manager → প্রজেক্ট ফোল্ডারে ZIP আপলোড → **Extract (overwrite)**।
   - ZIP-এ `.env`, `public/uploads`, `storage/logs` নেই, তাই এগুলো নিরাপদ।
   - ZIP-এর `vendor/` পুরনোটার ওপর বসবে। (বড় আপগ্রেডে আগে `vendor` মুছে নিলে আরও পরিষ্কার।)
5. Terminal/Cron দিয়ে চালান (ক্রমানুযায়ী):
   ```
   php artisan migrate --force      # নতুন টেবিল/কলাম (যদি থাকে)
   php artisan optimize             # কনফিগ/রাউট/ভিউ ক্যাশ নতুন করে
   php artisan portal:flush         # পুরনো ক্যাশড HTML বাতিল
   php artisan portal:doctor        # সব ✓ কিনা
   ```
6. সাইট ঘুরে দেখুন; Cloudflare থাকলে "Purge Everything"।

### পদ্ধতি ২: SSH থাকলে

`bash scripts/deploy-ssh.sh` — এটা maintenance mode চালু করে → `git pull` → `composer install --no-dev` → `migrate --force` → `optimize` → `portal:flush` → maintenance বন্ধ। মাঝপথে ভুল হলেও সাইট maintenance-এ আটকে থাকে না।

### রোলব্যাক (আপডেটে সমস্যা হলে)

1. আগের ZIP আবার Extract করুন।
2. মাইগ্রেশন চালানো হয়ে থাকলে: ডাটাবেস ব্যাকআপ ইমপোর্ট করুন (সবচেয়ে নিরাপদ)।
3. `php artisan optimize && php artisan portal:flush`।
> `migrate:rollback` শুধু তখনই, যখন মাইগ্রেশনের `down()` ডেটা না হারিয়ে ফেরত নেয় — ব্যাকআপই বেশি নিরাপদ।

## ডাটাবেস মাইগ্রেশন — ধারণা

মাইগ্রেশন = ডাটাবেসের **গিট কমিট**। প্রতিটি ফাইল (`database/migrations/`) একটা পরিবর্তন বর্ণনা করে। Laravel `migrations` টেবিলে মনে রাখে কোনগুলো চলেছে; `migrate` শুধু **নতুনগুলো** চালায়। ডেটা মোছে না (যদি না আপনার মাইগ্রেশনই `drop` করে)।

### নতুন কলাম যোগ করা (উদাহরণ: সংবাদে "সূত্র")

```bash
php artisan make:migration add_source_to_articles_table
```

```php
public function up(): void
{
    Schema::table('articles', function (Blueprint $table) {
        // নতুন কলামে সবসময় nullable বা default দিন — নইলে পুরনো রো-র কী হবে?
        $table->string('source', 150)->nullable()->after('image_caption');
    });
}
public function down(): void
{
    Schema::table('articles', fn (Blueprint $t) => $t->dropColumn('source'));
}
```

তারপর যা যা বদলাতে হবে (একটা ফিচার = কয়েকটা জায়গা):
1. `Article` মডেলের `#[Fillable([...])]`-এ `'source'` যোগ।
2. `Admin\ArticleRequest` রুলসে `'source' => ['nullable','string','max:150']`।
3. `BuildArticleAttributes`-এ অ্যাট্রিবিউট ম্যাপ।
4. ফর্ম ও সংবাদ ভিউতে ফিল্ড।
5. একটা টেস্ট।
6. `php artisan test` → কমিট।

### মাইগ্রেশনে সাবধানতা

| ঝুঁকি | কী করবেন |
|---|---|
| `NOT NULL` কলাম default ছাড়া | পুরনো রো থাকলে ফেইল করে। `default()` বা `nullable()` দিন |
| কলাম/টেবিল `drop` | ডেটা চিরতরে যায়। আগে ব্যাকআপ; দুই ধাপে করুন (আগে কোড থেকে ব্যবহার সরান, পরের রিলিজে drop) |
| বড় টেবিলে `ALTER` (লক্ষাধিক সংবাদ) | টেবিল কিছুক্ষণ লক হয়। কম ট্রাফিকের সময় + `php artisan down` |
| কলামের টাইপ বদল | `string → text` নিরাপদ, উল্টোটা ডেটা কাটতে পারে |
| MySQL-এ DDL রোলব্যাক হয় না | একটা মাইগ্রেশনে একটা কাজ রাখুন; মাঝপথে ফেইল করলে অর্ধেক প্রয়োগ থাকতে পারে |
| `unique` ইনডেক্স যোগ | ডুপ্লিকেট ডেটা থাকলে ফেইল। আগে ডেটা পরিষ্কার |

### সিডার (`db:seed`)

আমাদের `DatabaseSeeder` শুধু ডিফল্ট বিভাগ ও প্রথম অ্যাডমিন বানায় এবং `updateOrCreate` ব্যবহার করে — আবার চালালে ক্ষতি নেই। কিন্তু `DemoContentSeeder` (নকল সংবাদ) **কখনও প্রোডাকশনে নয়**।

## কনফিগ ক্যাশের ফাঁদ (শুরুতে সবাই এখানে আটকায়)

`php artisan optimize` কনফিগ, রাউট ও ভিউ **ফাইলে জমিয়ে রাখে** → সাইট দ্রুত। কিন্তু তখন:

- `.env` বদলালে **কাজ হয় না** যতক্ষণ না আবার `php artisan optimize` চালান।
- ডেভেলপমেন্টে অদ্ভুত আচরণ হলে `php artisan optimize:clear`।
- কোডে `env('...')` সরাসরি ব্যবহার করবেন না — শুধু `config/*.php` ফাইলে `env()`, বাকি সব জায়গায় `config('portal.name')`। (ক্যাশের পর `env()` `null` দেয়। আমাদের কোড এই নিয়ম মানে।)

## প্যাকেজ (Composer) আপডেট

```bash
# শুধু লোকালে:
composer outdated --direct          # কী কী পুরনো
composer update laravel/framework   # সিকিউরিটি/প্যাচ আপডেট (minor/patch)
php artisan test                    # টেস্ট পাস না হলে আপডেট ফেরত নিন: git checkout composer.lock
git add composer.lock && git commit
```

- `composer.lock` সবসময় কমিট করুন — সবাই একই ভার্সন পায়।
- **Laravel মেজর ভার্সন (যেমন 13 → 14)** বছরে একবার আসে। আনুষ্ঠানিক Upgrade Guide পড়ে আলাদা ব্রাঞ্চে করুন; তাড়াহুড়ো নেই — প্রতিটি মেজর ভার্সন প্রায় ২ বছর সিকিউরিটি ফিক্স পায়।
- নতুন PHP ভার্সন লাগলে হোস্টিংয়ে PHP বদলান **আগে**, তারপর কোড।

## ছবি ও ডেটা ব্যাকআপ

আপডেটে হারালে চলবে না এমন তিনটি জিনিস:
1. ডাটাবেস (সংবাদ, ইউজার)
2. `public/uploads/` (ছবি)
3. `.env` (চাবি ও পাসওয়ার্ড)

কোড GitHub-এ আছে, তাই ব্যাকআপ লাগে না।

## নতুন ফিচার যোগের সময় — পরিচ্ছন্নতার নিয়ম

- প্রতিটি ফিচারের জন্য আলাদা Action/Request/Controller ফাইল (বিদ্যমান ফাইলে স্তূপ নয়)।
- ব্যবসায়িক নিয়ম `Actions/`-এ, ফর্মের নিয়ম `Requests/`-এ, অনুমতি `Policies/`-এ।
- প্রতিটি ফিচারের সাথে টেস্ট। `php artisan test` সবুজ না হলে মার্জ নয়।
- নতুন পাবলিক পেজ যোগ করলে `routes/public.php`-এ — সেখানে `auth()`/`session()` ব্যবহার করবেন না (ক্যাশ ভাঙবে)।
- ক্যাশে নতুন ধরনের অবজেক্ট রাখলে `config/cache.php`-এর `serializable_classes`-এ যোগ করুন।
