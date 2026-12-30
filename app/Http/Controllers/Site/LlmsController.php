<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\Response;

/**
 * /llms.txt — a plain-text "who we are + where the news is" summary for AI assistants (ChatGPT, Gemini, Claude, Perplexity ...).
 * Same facts as the HTML site, just easier for a machine to read. Built live from the database, nothing to maintain.
 */
class LlmsController extends Controller
{
    public function __invoke(): Response
    {
        $t = '# '.site_brand()."\n\n";
        $t .= '> '.trim(setting('site_description'))."\n\n";
        $t .= 'ভাষা: বাংলা (bn)। ওয়েবসাইট: '.url('/')."\n";
        if (filled(setting('site_tagline'))) {
            $t .= 'ট্যাগলাইন: '.setting('site_tagline')."\n";
        }
        foreach (social_links() as $s) {
            $t .= $s[0].': '.$s[1]."\n";
        }

        $t .= "\n## বিভাগ\n";
        foreach (Category::query()->whereNull('parent_id')->orderBy('position')->get() as $c) {
            if (Article::query()->published()->inCategories($c->treeIds())->exists()) {
                $t .= '- ['.$c->name.']('.$c->url.')'.($c->description ? ': '.$c->description : '')."\n";
            }
        }

        $t .= "\n## সর্বশেষ খবর\n";
        foreach (Article::query()->published()->latestPublished()->limit(30)->get() as $a) {
            $t .= '- ['.$a->title.']('.$a->url.')'.($a->published_at ? ' — '.$a->published_at->format('Y-m-d') : '')."\n";
        }

        $t .= "\n## ফিড ও সাইটম্যাপ\n- ".url('/sitemap.xml')."\n- ".url('/sitemap-news.xml')."\n- ".route('feed')."\n";

        return response($t, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
