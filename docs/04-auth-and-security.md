# ৪. অথেন্টিকেশন, রোল ও নিরাপত্তা

## লগইন কীভাবে কাজ করে

```
/admin/login (ফর্ম)
  → POST  →  throttle:login (মিনিটে ৫ বার/ইমেইল+IP)  →  LoginRequest (ভ্যালিডেশন)
  → LoginController@store → Auth::attempt([email, password, is_active=true])
        ✔ সফল → session regenerate (session-fixation রোধ) → /admin
        ✘ ব্যর্থ → "ইমেইল বা পাসওয়ার্ড সঠিক নয়" (ইমেইল আছে কিনা জানানো হয় না)
```

- পাসওয়ার্ড **bcrypt হ্যাশ** (`User` মডেলের `'password' => 'hashed'` cast) — আসল পাসওয়ার্ড কোথাও রাখা হয় না, কেউ (আমরাও) দেখতে পারে না।
- সেশন কুকি: `httponly`, `samesite=lax`; session ফাইলে (`storage/framework/sessions`)। মেয়াদ ৪ ঘণ্টা (`SESSION_LIFETIME=240`)। "মনে রাখুন" টিক দিলে দীর্ঘমেয়াদি।
- **পাবলিক রেজিস্ট্রেশন নেই।** শুধু অ্যাডমিন স্টাফ যোগ করে — স্প্যাম/ফেক অ্যাকাউন্টের পথই নেই।
- **পাসওয়ার্ড ভুলে গেলে:** ইমেইল রিসেট ফ্লো নেই (শেয়ার্ডে মেইল ঝামেলার)। অ্যাডমিন *স্টাফ → সম্পাদনা* থেকে নতুন পাসওয়ার্ড দেয়। **অ্যাডমিন নিজেই ভুলে গেলে** (Terminal/Cron-এ):
  ```bash
  php artisan tinker --execute="App\Models\User::where('email','you@site.com')->first()->update(['password'=>'নতুন-শক্ত-পাসওয়ার্ড']);"
  ```
- কাউকে সাথে সাথে বের করতে: *স্টাফ → সম্পাদনা → সক্রিয় টিক তুলুন* — তার পরের রিকোয়েস্টেই লগআউট (`EnsureUserIsActive`)।

## রোল ও অনুমতি

| কাজ | রিপোর্টার | সম্পাদক | অ্যাডমিন |
|---|:-:|:-:|:-:|
| সংবাদ লেখা (খসড়া / রিভিউয়ের জন্য পাঠানো) | ✔ | ✔ | ✔ |
| নিজের **অপ্রকাশিত** সংবাদ এডিট | ✔ | ✔ | ✔ |
| নিজের **প্রকাশিত** সংবাদ এডিট | ✘ | ✔ | ✔ |
| অন্যের সংবাদ দেখা/এডিট | ✘ | ✔ | ✔ |
| সরাসরি **প্রকাশ** / শিডিউল | ✘ (→ "রিভিউ"-তে যায়) | ✔ | ✔ |
| প্রধান সংবাদ / ব্রেকিং চিহ্নিত করা | ✘ | ✔ | ✔ |
| সংবাদ মোছা | ✘ | ✔ | ✔ |
| বিভাগ ম্যানেজ | ✘ | ✔ | ✔ |
| স্টাফ ম্যানেজ | ✘ | ✘ | ✔ |

নিয়মগুলো **সার্ভারে** জোর করে প্রয়োগ করা (শুধু বাটন লুকানো নয়):
- মেনু/বাটন লুকানো → `layouts/admin.blade.php` (`@can`)
- রুট গার্ড → `routes/web.php` (`role:admin,editor`)
- অবজেক্ট-লেভেল → `app/Policies/ArticlePolicy.php`
- ডেটা-লেভেল → `BuildArticleAttributes` (রিপোর্টার "published" পাঠালেও `pending` হয়ে যায়; `is_featured` চুপচাপ বাদ)
- প্রতিটির টেস্ট আছে (`tests/Feature/ArticleManagementTest.php`, `NewsroomAdminTest.php`)।

**নতুন রোল যোগ:** `Enums/UserRole.php`-এ case + label, `canPublish()` ঠিক করুন, প্রয়োজনে Policy/Gate বদলান, টেস্ট লিখুন।

## ইনপুট ও আউটপুট নিরাপত্তা

| হুমকি | সুরক্ষা |
|---|---|
| **XSS** (সংবাদের বডিতে `<script>`) | সেভের সময় `HtmlSanitizer` হোয়াইটলিস্ট ছাড়া সব ট্যাগ/অ্যাট্রিবিউট ফেলে দেয়; `javascript:` লিংক বাতিল; বাকি সব আউটপুট `{{ }}` দিয়ে escape |
| **JSON-LD ইনজেকশন** | `JSON_HEX_TAG` (শিরোনামে `</script>` থাকলেও নিরীহ) |
| **CSRF** | অ্যাডমিন ফর্মে `@csrf` (web গ্রুপে স্বয়ংক্রিয় যাচাই)। পাবলিক গ্রুপে কোনো state-পরিবর্তনকারী ফর্ম নেই |
| **SQL ইনজেকশন** | সব কোয়েরি Eloquent/বাইন্ডিং; সার্চের `%`/`_` escape করা |
| **ক্ষতিকর ফাইল আপলোড** | শুধু jpg/png/webp (`mimes` + `image` রুল), GD দিয়ে **ছবি পুনরায় এনকোড** (এম্বেড করা কোড বাদ), ফাইলের নাম র‍্যান্ডম, `public/uploads/.htaccess` PHP চালাতে দেয় না, সর্বোচ্চ ২৪ মেগাপিক্সেল |
| **ব্রুট ফোর্স** | লগইনে মিনিটে ৫, সার্চে ২০, ভিউ-বিকনে ৩০ |
| **Mass assignment** | মডেলে `#[Fillable]` তালিকা; রোল শুধু অ্যাডমিন-ফর্ম থেকে |
| **তথ্য ফাঁস** | `APP_DEBUG=false` (নইলে এরর পেজে পাসওয়ার্ড/পথ দেখা যায়); ৪০৪/৫০০ পেজ ডাটাবেস স্পর্শ করে না |
| **ক্লিকজ্যাকিং/স্নিফিং** | `SecurityHeaders`: X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy |
| **লুকানো ফাইল** (`.env`, `.git`) | `public/.htaccess` ও রুট `.htaccess` ব্লক করে; Document Root = `public` হলে তো অগম্যই |

## আপনার দায়িত্বে যা রইল

1. `APP_DEBUG=false` রাখুন, `.env` কখনও GitHub-এ তুলবেন না (`.gitignore`-এ আছে)।
2. অ্যাডমিন পাসওয়ার্ড শক্ত; প্রত্যেক স্টাফের **আলাদা অ্যাকাউন্ট** (শেয়ার নয়); কেউ চলে গেলে **নিষ্ক্রিয়** করুন।
3. নিয়মিত আপডেট (Laravel সিকিউরিটি প্যাচ) — [আপডেট গাইড](03-updating-and-migrations.md)।
4. ব্যাকআপ — সপ্তাহে অন্তত একবার, অন্য জায়গায় রাখুন।
5. Cloudflare-এ **Bot Fight Mode** ও (পারলে) `/admin`-এ IP/Access রুল।
6. হোস্টিংয়ে `open_basedir`/`disable_functions` ঠিক আছে কিনা `portal:doctor` দেখে নিন।

## ভবিষ্যতের উন্নতি (দরকার হলে)

- দ্বি-স্তর যাচাই (2FA) — রিপোর্টার বেশি হলে।
- অডিট লগ (কে কবে কোন সংবাদ বদলাল)।
- মন্তব্য থাকলে স্প্যাম ফিল্টার + মডারেশন (এখন মন্তব্য নেই, ইচ্ছা করেই — Facebook কমেন্ট প্লাগইনই সহজ)।

## Hardening checklist (v1.0.30)

Built in:
- **Dependencies:** `composer audit` is clean (Laravel/Symfony/JWT updated). The release script warns if an advisory appears; run `composer audit` before every release.
- **Two-step login (TOTP):** staff turn it on at *দুই ধাপে লগইন* (authenticator app + 8 backup codes). Secrets and codes are stored encrypted; codes are brute-force limited like passwords.
- **Secrets encrypted at rest:** SMTP password, OneSignal key and the push private key are stored as `enc:` values (Laravel encryption, key = `APP_KEY`). Never change/lose `APP_KEY` after install (secrets would have to be typed again).
- **Login:** 5 tries/min per account+IP and 30 per 10 min per IP; failed logins are written to `storage/logs/laravel.log`; session id regenerated on login; admin pages are `no-store` and `noindex`.
- **Headers:** nosniff, frame-ancestors/object-src/base-uri/form-action CSP subset, HSTS on https, COOP, Permissions-Policy.
- **Session cookie:** HttpOnly, SameSite=Lax, encrypted; `SESSION_SECURE_COOKIE=true` is set automatically by the installer when the site URL is https.
- **Files:** uploads are re-encoded images only, PHP never executes in `public/uploads`; `.sql .log .env .md .zip …` and `composer.*` are refused by `public/.htaccess`.
- **Article HTML** passes a whitelist sanitizer; all forms are CSRF-protected; staff roles/policies guard every admin action.

On the server (not code): Cloudflare in front, cPanel/WHM 2-factor, daily off-server backups, `chmod 640 .env`, keep PHP/cPanel updated, delete unused staff accounts.
