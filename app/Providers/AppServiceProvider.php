<?php

namespace App\Providers;

use App\Models\User;
use App\Services\HomepageService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Older MySQL/MariaDB on some cPanel hosts limit index size; 191 is the safe default.
        Schema::defaultStringLength(191);

        // In local/testing, accidentally lazy-loading a relation throws, which
        // exposes N+1 query bugs early. Disabled in production for safety.
        Model::preventLazyLoading(! $this->app->isProduction());

        $this->configureProxies();
        $this->configureAuthorization();
        $this->configureRateLimiting();
        $this->configureResetMail();

        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        // Public layout needs the category menu on every page.
        View::composer('layouts.site', function ($view) {
            $view->with('menuCategories', $this->app->make(HomepageService::class)->menu());
            $view->with('navTree', $this->app->make(\App\Services\NavigationService::class)->tree());
        });
    }

    /** Trust Cloudflare's forwarded headers ONLY when explicitly enabled in .env */
    private function configureProxies(): void
    {
        if (config('portal.behind_cloudflare')) {
            TrustProxies::at('*');
            TrustProxies::withHeaders(
                Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO
            );
        }
    }

    private function configureAuthorization(): void
    {
        // Article rules live in App\Policies\ArticlePolicy (auto-discovered).
        Gate::define('manage-categories', fn (User $user) => $user->isNewsDesk());
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());
        Gate::define('manage-ads', fn (User $user) => $user->isNewsDesk());
        Gate::define('manage-inbox', fn (User $user) => $user->isNewsDesk());
        Gate::define('manage-reporters', fn (User $user) => $user->isNewsDesk());
        Gate::define('manage-push', fn (User $user) => $user->isNewsDesk());
        Gate::define('manage-pages', fn (User $user) => $user->isNewsDesk());
        Gate::define('manage-videos', fn (User $user) => $user->isNewsDesk());
    }

    /** Bangla wording for the reset email (Laravel's default is English). */
    private function configureResetMail(): void
    {
        \Illuminate\Auth\Notifications\ResetPassword::toMailUsing(function ($user, string $token) {
            $url = url(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false));

            return (new \Illuminate\Notifications\Messages\MailMessage)
                ->subject('পাসওয়ার্ড রিসেট — '.setting('site_name'))
                ->greeting('আসসালামু আলাইকুম '.$user->name)
                ->line('আপনার অ্যাকাউন্টের পাসওয়ার্ড রিসেটের অনুরোধ পাওয়া গেছে। নিচের বাটন চেপে নতুন পাসওয়ার্ড দিন।')
                ->action('নতুন পাসওয়ার্ড দিন', $url)
                ->line('লিংকটি ১ ঘণ্টা পর্যন্ত কাজ করবে।')
                ->line('আপনি অনুরোধ না করে থাকলে এই ইমেইল উপেক্ষা করুন, কিছু বদলাবে না।')
                ->salutation(setting('site_name'));
        });
    }

    private function configureRateLimiting(): void
    {
        // Brute-force protection: 5 login attempts per minute per email+IP.
        // + a second wall per IP (30 / 10 min) so one machine cannot try thousands of different accounts.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) ($request->input('login') ?? $request->input('email'))).'|'.$request->ip()),
            Limit::perMinutes(10, 30)->by('ip|'.$request->ip()),
        ]);

        // "Forgot password" sends email: keep it slow so nobody can spam a mailbox.
        RateLimiter::for('reset', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));

        // Public contact / send-news forms: a handful per hour per visitor.
        RateLimiter::for('submit', fn (Request $request) => Limit::perHour(6)->by($request->ip()));

        // Public search is the most expensive public query.
        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
    }
}
