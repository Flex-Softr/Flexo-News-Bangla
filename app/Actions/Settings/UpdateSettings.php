<?php

namespace App\Actions\Settings;

use App\Services\ImageService;
use App\Services\SettingsService;
use Illuminate\Http\Request;

/**
 * Saves the settings form. Every field comes from config/settings.php, so this
 * class never changes when a setting is added.
 */
class UpdateSettings
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly ImageService $images,
    ) {}

    public function __invoke(Request $request): void
    {
        $values = [];

        foreach (config('settings.fields') as $key => $field) {
            if ($field['hidden'] ?? false) {
                continue; // saved by its own page, must not be reset here
            }

            switch ($field['type']) {
                case 'toggle':
                    $values[$key] = $request->boolean($key);
                    break;

                case 'secret':
                    // never shown again, so an empty box means "keep the current one"
                    if (filled($request->input($key))) {
                        $values[$key] = $request->input($key);
                    }
                    break;

                case 'image':
                    $current = $this->settings->all()[$key] ?? null;
                    if ($request->hasFile($key)) {
                        $values[$key] = $this->images->storeImage($request->file($key), 'branding', $field['width'] ?? 800);
                        $this->images->delete($current);
                    } elseif ($request->filled("{$key}_media")) {
                        $values[$key] = app(\App\Services\MediaService::class)->pathFor($request->input("{$key}_media")) ?? $current;
                    } elseif ($request->boolean("remove_$key")) {
                        $this->images->delete($current);
                        $values[$key] = null;
                    }
                    break;

                default:
                    $values[$key] = $request->input($key);
            }
        }

        $this->settings->setMany($values);
    }
}
