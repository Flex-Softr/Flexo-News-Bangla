<?php

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;

/** SMTP password / API keys / push private key were stored as plain text: encrypt what is already saved. */
return new class extends Migration
{
    public function up(): void
    {
        $svc = app(SettingsService::class);
        Setting::query()->get()->each(function (Setting $row) use ($svc) {
            if ($svc->isSecret($row->key) && is_string($row->value) && $row->value !== '' && ! str_starts_with($row->value, 'enc:')) {
                $row->value = 'enc:'.Crypt::encryptString($row->value);
                $row->save();
            }
        });
        $svc->forgetCache();
    }

    public function down(): void {}
};
