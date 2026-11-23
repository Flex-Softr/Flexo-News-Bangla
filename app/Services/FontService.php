<?php

namespace App\Services;

use App\Models\CustomFont;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * One list of fonts for the whole portal: the built-in ones (config/fonts.php)
 * plus whatever the admin uploaded. Used by the settings dropdowns, the CSS
 * variables in the layouts, and the photo card.
 */
class FontService
{
    /** @return array<string, array{label: string, family: string, kind: string, custom: bool}> */
    public function all(): array
    {
        $list = [];
        foreach (config('fonts.families') as $key => $f) {
            $list[$key] = $f + ['custom' => false];
        }
        foreach ($this->custom() as $c) {
            $list['custom-'.$c['id']] = ['label' => $c['name'].' (আপলোড)', 'family' => $c['family'], 'kind' => 'custom', 'custom' => true];
        }

        return $list;
    }

    /** @return array<string, array<string, string>> kind label => [key => label], for <optgroup> dropdowns */
    public function grouped(): array
    {
        $kinds = config('fonts.kinds') + ['custom' => 'আপনার আপলোড করা ফন্ট'];
        $out = [];
        foreach ($this->all() as $key => $f) {
            $out[$kinds[$f['kind']] ?? $f['kind']][$key] = $f['label'];
        }

        return $out;
    }

    /** CSS family name for a setting value; falls back to the default font if it was deleted. */
    public function family(?string $key): string
    {
        $all = $this->all();

        return ($all[$key] ?? $all[config('fonts.default')])['family'];
    }

    /** Full font-family value, always ending with safe fallbacks. */
    public function stack(?string $key): string
    {
        return '"'.$this->family($key).'","Noto Sans Bengali","Nirmala UI",system-ui,sans-serif';
    }

    public function exists(string $key): bool
    {
        return isset($this->all()[$key]);
    }

    /** @return list<array{id:int,name:string,family:string,url:string,format:string}> */
    public function custom(): array
    {
        try {
            return Cache::rememberForever('custom_fonts', function () {
                if (! Schema::hasTable('custom_fonts')) {
                    return [];
                }

                return CustomFont::query()->orderBy('id')->get()->map(fn (CustomFont $f) => [
                    'id' => $f->id, 'name' => $f->name, 'family' => $f->family(),
                    'url' => upload_url($f->path), 'format' => $f->format,
                ])->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    /** @font-face rules for uploaded fonts (built-in ones are in public/css/fonts.css). */
    public function customFaceCss(): string
    {
        $css = '';
        foreach ($this->custom() as $c) {
            $css .= '@font-face{font-family:"'.$c['family'].'";font-weight:100 900;font-display:swap;src:url("'.$c['url'].'") format("'.$c['format'].'")}';
        }

        return $css;
    }

    public function forget(): void
    {
        Cache::forget('custom_fonts');
    }
}
