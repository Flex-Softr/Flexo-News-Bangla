<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Bangla number / date formatting without any extra package or PHP intl
 * dependency (so it behaves the same on every shared host).
 */
final class Bangla
{
    private const DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    private const MONTHS = [
        1 => 'জানুয়ারি', 2 => 'ফেব্রুয়ারি', 3 => 'মার্চ', 4 => 'এপ্রিল',
        5 => 'মে', 6 => 'জুন', 7 => 'জুলাই', 8 => 'আগস্ট',
        9 => 'সেপ্টেম্বর', 10 => 'অক্টোবর', 11 => 'নভেম্বর', 12 => 'ডিসেম্বর',
    ];

    private const WEEKDAYS = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

    /** e.g. "সোমবার, ২৩ নভেম্বর ২০২৬" */
    public static function fullDate(?DateTimeInterface $date): string
    {
        if (! $date) {
            return '';
        }

        return self::WEEKDAYS[(int) Carbon::instance($date)->format('w')].', '.self::date($date);
    }

    public static function digits(string $value): string
    {
        return strtr($value, array_combine(range(0, 9), self::DIGITS) ?: []);
    }

    public static function date(?DateTimeInterface $date): string
    {
        if (! $date) {
            return '';
        }

        $c = Carbon::instance($date);

        return self::digits($c->format('j')).' '.self::MONTHS[(int) $c->format('n')].' '.self::digits($c->format('Y'));
    }

    public static function dateTime(?DateTimeInterface $date): string
    {
        if (! $date) {
            return '';
        }

        $c = Carbon::instance($date);
        $hour = (int) $c->format('G');
        $period = match (true) {
            $hour < 6 => 'ভোর',
            $hour < 12 => 'সকাল',
            $hour < 15 => 'দুপুর',
            $hour < 18 => 'বিকাল',
            $hour < 20 => 'সন্ধ্যা',
            default => 'রাত',
        };

        return self::date($c).', '.self::digits($c->format('h:i')).' '.$period;
    }

    public static function ago(?DateTimeInterface $date): string
    {
        if (! $date) {
            return '';
        }

        $c = Carbon::instance($date);
        $seconds = max(0, $c->diffInSeconds(now(), true));

        return match (true) {
            $seconds < 60 => 'এইমাত্র',
            $seconds < 3600 => self::digits((string) intdiv((int) $seconds, 60)).' মিনিট আগে',
            $seconds < 86400 => self::digits((string) intdiv((int) $seconds, 3600)).' ঘণ্টা আগে',
            $seconds < 86400 * 7 => self::digits((string) intdiv((int) $seconds, 86400)).' দিন আগে',
            default => self::date($c),
        };
    }
}
