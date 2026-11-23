<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        // Reporters only ever see their own numbers.
        $scope = fn () => Article::query()->when(! $user->isNewsDesk(), fn ($q) => $q->where('user_id', $user->id));

        $counts = $scope()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', [
            'counts' => [
                'published' => (int) ($counts[ArticleStatus::Published->value] ?? 0),
                'pending' => (int) ($counts[ArticleStatus::Pending->value] ?? 0),
                'draft' => (int) ($counts[ArticleStatus::Draft->value] ?? 0),
            ],
            'views' => (int) $scope()->sum('views_count'),
            'pendingList' => $user->isNewsDesk()
                ? Article::query()->with(['category:id,name', 'author:id,name'])
                    ->where('status', ArticleStatus::Pending->value)->latest()->limit(8)->get()
                : collect(),
            'recent' => $scope()->with(['category:id,name', 'author:id,name'])->latest()->limit(8)->get(),
        ]);
    }
}
