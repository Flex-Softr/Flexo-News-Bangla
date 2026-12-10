<?php

namespace App\Http\Controllers\Site;

use App\Actions\Articles\RecordArticleEvent;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\HomepageService;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class ArticleController extends Controller
{
    public function show(int $article, HomepageService $home, ?string $slug = null): Response|RedirectResponse|\Illuminate\Contracts\View\View
    {
        $model = Article::query()
            ->with(['category:id,name,slug', 'author:id,name,designation,avatar_path', 'reporter', 'tags:id,name,slug', 'categories:id,name,slug'])
            ->findOrFail($article);

        // Drafts, pending and still-scheduled articles do not exist for the public.
        abort_unless($model->is_visible, 404);

        // Old links that still carry a slug (/news/123/some-title) -> permanent redirect to the short URL (SEO safe).
        if ($slug !== null) {
            return redirect()->to($model->url, 301);
        }

        return view('site.article', [
            'article' => $model,
            'related' => $home->related($model),
            'mostRead' => $home->mostRead(),
            'seo' => Seo::article($model),
        ]);
    }

    /** View counter beacon - see RecordArticleEvent for why this exists. */
    public function hit(int $article, RecordArticleEvent $record, string $type = 'view'): Response
    {
        $record($article, $type);

        return response()->noContent();
    }
}
