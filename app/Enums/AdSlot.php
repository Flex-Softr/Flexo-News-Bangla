<?php

namespace App\Enums;

/**
 * Places where an advertisement can appear. Each slot has a recommended size so
 * the sales team knows what to ask advertisers for.
 *
 * mode "all"    : every active ad of the slot is shown (stacked)
 * mode "rotate" : one ad is shown; a list of ads is cycled between positions
 */
enum AdSlot: string
{
    case HeaderBanner = 'header_banner';
    case HomeHero = 'home_hero';
    case HomeBetween = 'home_between';
    case Sidebar = 'sidebar';
    case SidebarTwo = 'sidebar_2';
    case ArticleTop = 'article_top';
    case ArticleBottom = 'article_bottom';
    case FooterBanner = 'footer_banner';

    public function label(): string
    {
        return match ($this) {
            self::HeaderBanner => 'হেডার ব্যানার (লোগোর পাশে)',
            self::HomeHero => 'হোম – লিড সংবাদের পাশে',
            self::HomeBetween => 'হোম – সেকশনের মাঝের ব্যানার',
            self::Sidebar => 'সাইডবার (সব পেজ)',
            self::SidebarTwo => 'সাইডবার – বিজ্ঞাপন ২ (সব পেজ)',
            self::ArticleTop => 'সংবাদের শুরুতে',
            self::ArticleBottom => 'সংবাদের শেষে',
            self::FooterBanner => 'ফুটারের উপরে ব্যানার',
        };
    }

    public function size(): string
    {
        return match ($this) {
            self::HeaderBanner => '728 × 90',
            self::HomeHero => '300 × 400',
            self::HomeBetween => '970 × 90 (বা 1200 × 120)',
            self::Sidebar, self::SidebarTwo => '300 × 250',
            self::ArticleTop, self::ArticleBottom => '728 × 90',
            self::FooterBanner => '970 × 90',
        };
    }

    public function mode(): string
    {
        return match ($this) {
            self::HomeBetween, self::HomeHero, self::HeaderBanner => 'rotate',
            default => 'all',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label().' — '.$s->size()])->all();
    }
}
