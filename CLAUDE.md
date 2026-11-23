# Laravel Bangla News Portal — notes for Claude Code

Laravel 13 / PHP 8.3 Bangla news portal built for **cPanel shared hosting + MySQL** (no Redis, no Node on the server, no queue worker). Owner is new to Laravel: keep code idiomatic, explain non-obvious decisions in comments, and keep `docs/` (Bengali) in sync when behaviour changes.

## Commands
- `php artisan test` — must stay green (48+ tests, SQLite in-memory)
- `php artisan portal:doctor` — environment health check
- `php artisan portal:flush` — invalidate cached public pages
- `bash scripts/build-release.sh vX.Y.Z` — upload-ready ZIP in `dist/`

## Architecture rules (do not break)
1. **Public routes (`routes/public.php`, middleware group `public`) have NO session/cookies/CSRF.** Never use `auth()`, `session()`, `old()`, `$errors`, `csrf_field()` in `layouts/site` or `site/*` views — pages are cached and shared by all visitors.
2. Staff area (`routes/web.php`) uses the normal `web` group.
3. Thin controllers; business logic in `app/Actions/*` (one class per use-case); validation in `app/Http/Requests`; permissions in `app/Policies` + Gates in `AppServiceProvider`. Business rules that must hold on every entry path live in `BuildArticleAttributes`.
4. Content changes flush the public cache via model Observers (`PageCache::flush()` bumps a version stamp; file cache has no tags).
5. Anything cached via `PageCache::remember` that is an object must be allow-listed in `config/cache.php` → `serializable_classes` (otherwise `__PHP_Incomplete_Class` with the file driver; the array driver used in tests hides this — see the file-driver regression test).
6. `env()` only inside `config/*.php` (config is cached in production). Add new settings to `config/portal.php`.
7. Article body HTML is sanitised on save by `App\Support\HtmlSanitizer`; `{!! $article->body !!}` is the only allowed raw output.
8. Uploads go to `public/uploads` (disk `uploads`), no symlinks. Use `ImageService`.
9. Slugs are Unicode (`App\Support\Slug`) — `Str::slug` would drop Bangla. Article URLs are `/news/{id}/{slug}` (id is the key).
10. Use named route parameters (`route('x', ['category' => $slug])`); `SubstituteBindings` is registered on the `public` group in `bootstrap/app.php`.
11. Never edit an already-deployed migration; add a new one. Never run `migrate:fresh` on production.
12. No Vite/npm build step. CSS is plain files in `public/css`.

## Conventions
- UI text is Bangla (script, never romanised). Dates/numbers via `bn_date()`, `bn_digits()` etc.
- Every new feature = its own Action/Request/Controller file + a test.
- Lazy loading is disabled outside production (`Model::preventLazyLoading`): eager-load relations used in views.


## Customisation rules (added with the dashboard features)
- Site-editable values live in `config/settings.php` and are read with `setting('key')`; never hard-code names/colours/page sizes in views.
- Home page sections are built in `HomepageService::sections()`, not in Blade. New block design = `HomeLayout` case + `site/blocks/<value>.blade.php`.
- Ads are rendered only through `partials/ad.blade.php` (AdService). Code-type ads: admin only.
- Do NOT mix inline `@php(...)` with `@php ... @endphp` in the same Blade file (breaks compilation).
- Drag-and-drop order goes through `ReorderRecords` whitelist; add new sortable models there.

## Editor & media (Phase 1/2)
- Article editor is Quill 2 (self-hosted in `public/vendor/quill`, BSD). Custom blocks (figure/gallery/embed) live in `public/js/editor.js`; output is cleaned again by `HtmlSanitizer` (only `/uploads/` images, whitelisted classes, YouTube-nocookie/Facebook iframes). Change one => change the other + `tests/Unit/EditorHtmlTest.php`.
- Every uploaded image is a row in `media` (library). `ImageService::delete()` never deletes library files; only the library does. Forms pick with `data-media-field` + hidden `image_media` / `thumbnail_media` / `{key}_media`.
- Login accepts email OR username (`users.username`, lower-case, unique, no `@`). Forgot-password uses Laravel's broker + `MailConfig::apply()` (SMTP from settings group `mail`); `portal:reset-password` is the CLI fallback. `public/js/passfield.js` adds show/hide to every password input.
