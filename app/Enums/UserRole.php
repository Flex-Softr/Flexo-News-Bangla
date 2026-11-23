<?php

namespace App\Enums;

/**
 * Staff roles. Public visitors have NO account - only newsroom staff log in.
 *
 *  - Admin    : everything, including managing users.
 *  - Editor   : publishes / edits any article, manages categories.
 *  - Reporter : writes articles, can only edit own unpublished ones.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Reporter = 'reporter';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'অ্যাডমিন',
            self::Editor => 'সম্পাদক',
            self::Reporter => 'রিপোর্টার',
        };
    }

    /** Can this role publish articles directly? */
    public function canPublish(): bool
    {
        return $this !== self::Reporter;
    }
}
