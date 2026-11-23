<?php

namespace App\Enums;

/**
 * Designs a category block can use on the home page.
 * The Blade partial for each one lives in resources/views/site/blocks/{value}.blade.php
 * -> to add a design: add a case here + create that one Blade file. Nothing else.
 */
enum HomeLayout: string
{
    case LeadSide = 'lead_side';     // big lead on the left, list with thumbnails on the right
    case LeadCards = 'lead_cards';   // big lead + 2x2 small cards
    case Grid = 'grid';              // one row of equal cards
    case Compact = 'compact';        // small column; 3 in a row

    public function label(): string
    {
        return match ($this) {
            self::LeadSide => 'বড় লিড + পাশে তালিকা',
            self::LeadCards => 'বড় লিড + ৪টি কার্ড',
            self::Grid => 'সমান কার্ডের সারি',
            self::Compact => 'ছোট কলাম (৩টি পাশাপাশি)',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $l) => [$l->value => $l->label()])->all();
    }
}
