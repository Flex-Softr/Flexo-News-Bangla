<?php

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Database\Migrations\Migration;

/**
 * Sites that switched the header menu to "custom" would never show the new standard menu
 * (সর্বশেষ, categories, ভিডিও). Put them back on the automatic menu; the custom items stay saved
 * and can be switched on again from the menu page.
 */
return new class extends Migration
{
    public function up(): void
    {
        $row = Setting::query()->where('key', 'menu_mode')->first();
        if ($row && $row->value === 'custom') {
            $row->value = 'auto';
            $row->save();
        }
        app(SettingsService::class)->forgetCache();
        app(\App\Services\PageCache::class)->flush();
    }

    public function down(): void {}
};
