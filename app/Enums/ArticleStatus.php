<?php

namespace App\Enums;

/**
 * Article life-cycle:  draft -> pending (waiting for editor) -> published.
 * A "published" article with a future published_at is treated as SCHEDULED
 * (it becomes visible automatically when the time arrives).
 */
enum ArticleStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'খসড়া',
            self::Pending => 'রিভিউয়ের অপেক্ষায়',
            self::Published => 'প্রকাশিত',
        };
    }
}
