<?php

namespace App\Support;

/**
 * Unicode-safe slug generator.
 *
 * Laravel's Str::slug() drops Bangla letters (the result would be empty), so
 * we keep any Unicode letter / number / combining mark and replace the rest
 * with a dash.  "বাংলাদেশ জিতেছে!" -> "বাংলাদেশ-জিতেছে"
 */
final class Slug
{
    public static function make(string $text, int $maxLength = 90): string
    {
        $text = trim(mb_strtolower($text));
        // \p{L} letters, \p{M} marks (Bangla vowel signs!), \p{N} numbers
        $text = preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', $text) ?? '';
        $text = trim($text, '-');
        $text = mb_substr($text, 0, $maxLength);

        return trim($text, '-') ?: 'news';
    }
}
