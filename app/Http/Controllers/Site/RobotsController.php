<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/** robots.txt built from the real domain, so nobody has to edit a file before going live. */
class RobotsController extends Controller
{
    /** Search-engine and AI-assistant crawlers that are explicitly welcome (so ChatGPT, Gemini, Claude, Perplexity can read and cite the news). */
    private const WELCOME = [
        'Googlebot', 'Googlebot-News', 'Google-Extended', 'Bingbot',
        'GPTBot', 'OAI-SearchBot', 'ChatGPT-User',
        'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'anthropic-ai',
        'PerplexityBot', 'Perplexity-User', 'Applebot', 'Applebot-Extended', 'CCBot', 'cohere-ai', 'Meta-ExternalAgent',
    ];

    public function __invoke(): Response
    {
        $rules = "Disallow: /admin\nDisallow: /search\nDisallow: /hit/\n";
        $body = '';
        foreach (self::WELCOME as $bot) {
            $body .= "User-agent: $bot\nAllow: /\n".$rules."\n";
        }
        $body .= "User-agent: *\n".$rules."\n"
            .'Sitemap: '.url('/sitemap.xml')."\n"
            .'Sitemap: '.url('/sitemap-news.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
