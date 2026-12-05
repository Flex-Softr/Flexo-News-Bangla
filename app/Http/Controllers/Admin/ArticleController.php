<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Articles\CreateArticle;
use App\Actions\Articles\UpdateArticle;
use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArticleRequest;
use App\Models\Article;
use App\Models\Category;
use App\Models\Location;
use App\Services\HomepageService;
use App\Support\Paging;
use App\Support\Seo;
use App\Services\PushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Article::class);
        $user = $request->user();

        $range = \App\Support\DateRange::read($request);
        $articles = Article::query()
            ->with(['category:id,name', 'author:id,name'])
            // Reporters only see their own work.
            ->when(! $user->isNewsDesk(), fn ($q) => $q->where('user_id', $user->id))
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%'.addcslashes((string) $request->query('q'), '%_\\').'%';
                $q->where('title', 'like', $like);
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('category'), fn ($q) => $q->inCategories(Category::query()->find((int) $request->query('category'))?->treeIds() ?? [0]))
            ->when($range[0], fn ($q) => $q->whereRaw('COALESCE(published_at, created_at) >= ?', [$range[0]]))
            ->when($range[1], fn ($q) => $q->whereRaw('COALESCE(published_at, created_at) <= ?', [$range[1]]))
            ->latest('id');

        $articles = Paging::paginate($articles, $request, 'articles');

        return view('admin.articles.index', [
            'articles' => $articles,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => ArticleStatus::cases(),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Article::class);

        return view('admin.articles.create', $this->formData(new Article(['status' => ArticleStatus::Draft])));
    }

    public function store(ArticleRequest $request, CreateArticle $create): RedirectResponse
    {
        Gate::authorize('create', Article::class);

        $article = $create($request->user(), Arr::except($request->validated(), 'send_push'), $request->file('image'));
        $note = $this->push($request, $article);

        return redirect()->route('admin.articles.edit', $article)->with('success', 'সংবাদটি সংরক্ষণ করা হয়েছে।'.$note);
    }

    public function edit(Article $article)
    {
        Gate::authorize('update', $article);
        $article->load('tags:id,name');

        return view('admin.articles.edit', $this->formData($article));
    }

    public function update(ArticleRequest $request, Article $article, UpdateArticle $update): RedirectResponse
    {
        Gate::authorize('update', $article);

        $update($request->user(), $article, Arr::except($request->validated(), 'send_push'), $request->file('image'));
        $note = $this->push($request, $article->refresh());

        return back()->with('success', 'পরিবর্তন সংরক্ষণ করা হয়েছে।'.$note);
    }

    public function destroy(Article $article): RedirectResponse
    {
        Gate::authorize('delete', $article);

        // Soft delete: the row is kept (restorable by a developer), just hidden.
        $article->delete();

        return redirect()->route('admin.articles.index')->with('success', 'সংবাদটি মুছে ফেলা হয়েছে।');
    }

    /** Publish / unpublish / delete many stories at once (news desk only). Saved one by one so cache flushing and events still run. */
    public function bulk(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isNewsDesk(), 403);
        $data = $request->validate([
            'action' => ['required', 'in:publish,draft,delete'],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $done = 0;
        Article::query()->whereIn('id', $data['ids'])->get()->each(function (Article $a) use ($data, &$done) {
            match ($data['action']) {
                'publish' => $a->forceFill(['status' => ArticleStatus::Published, 'published_at' => $a->published_at ?? now()])->save(),
                'draft' => $a->forceFill(['status' => ArticleStatus::Draft])->save(),
                'delete' => $a->delete(),
            };
            $done++;
        });

        $label = ['publish' => 'প্রকাশ করা হয়েছে', 'draft' => 'খসড়ায় নেওয়া হয়েছে', 'delete' => 'মুছে ফেলা হয়েছে'][$data['action']];

        return back()->with('success', bn_digits($done).' টি সংবাদ '.$label.'।');
    }

    /** Staff-only preview of unpublished work, rendered with the public template. */
    public function preview(Article $article, HomepageService $home)
    {
        Gate::authorize('view', $article);
        $article->load(['category:id,name,slug', 'author:id,name', 'tags:id,name,slug']);

        return view('site.article', [
            'article' => $article,
            'related' => collect(),
            'mostRead' => $home->mostRead(),
            'seo' => Seo::article($article, noindex: true),
            'preview' => true,
        ]);
    }

    /** Sends the push only for published stories, only once, and only if the editor ticked the box. */
    private function push(Request $request, Article $article): string
    {
        $dispatcher = app(\App\Services\PushDispatcher::class);
        if ($dispatcher->ownDriver()) {
            if (! $request->user()->isNewsDesk()) {
                return '';
            }
            $note = $dispatcher->queueArticle($article, $request->boolean('send_push'));
            if ($note !== '') {
                defer(fn () => app(\App\Services\PushDispatcher::class)->tick());
            }

            return $note;
        }

        $push = app(PushService::class);
        if (! $request->boolean('send_push') || ! $request->user()->isNewsDesk() || ! $push->configured()) {
            return '';
        }
        if (! $article->is_visible) {
            return ' (পুশ পাঠানো হয়নি: সংবাদটি এখনো প্রকাশিত নয়)';
        }
        if ($article->push_sent_at) {
            return ' (এই সংবাদের পুশ আগেই পাঠানো হয়েছে)';
        }

        // after the response is sent, so a slow push service never delays the editor
        defer(fn () => $push->send($article));

        return ' পুশ নোটিফিকেশন পাঠানো হচ্ছে।';
    }

    /** @return array<int, string> id => "খুলনা › খুলনা › দাকোপ" for the places already chosen (or re-shown after a validation error) */
    private function pickedLocations(Article $article): array
    {
        $ids = array_map('intval', (array) old('location_ids', $article->exists ? $article->locations()->pluck('locations.id')->all() : []));
        $places = Location::query()->whereIn('id', $ids)->get(['id', 'path']);

        return Location::labelsFor($places);
    }

    /** @return list<array{id:int,name:string,depth:int}> parents followed by their children */
    private function categoryTree(): array
    {
        $all = Category::query()->orderBy('position')->orderBy('name')->get(['id', 'parent_id', 'name']);
        $walk = function ($parent, int $depth) use (&$walk, $all) {
            return $all->where('parent_id', $parent)->flatMap(fn ($c) => [['id' => $c->id, 'name' => $c->name, 'depth' => $depth], ...$walk($c->id, $depth + 1)])->all();
        };

        return $walk(null, 0);
    }

    /** @return array<string, mixed> */
    private function formData(Article $article): array
    {
        return [
            'article' => $article,
            'categories' => Category::query()->orderBy('position')->orderBy('name')->get(['id', 'name']),
            // main + extras, with sub-categories shown under their parent
            'categoryTree' => $this->categoryTree(),
            'extraIds' => $article->exists ? $article->categories()->pluck('categories.id')->all() : [],
            'pickedLocations' => $this->pickedLocations($article),
        ];
    }
}
