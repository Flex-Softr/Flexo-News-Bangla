<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Video;
use App\Services\HomepageService;
use App\Support\Seo;

class VideoController extends Controller
{
    public function index(HomepageService $home)
    {
        return view('site.videos', [
            'videos' => Video::query()->visible()->ordered()->paginate(per_page('videos')),
            'mostRead' => $home->mostRead(),
            'seo' => Seo::page('ভিডিও', 'সাফল্যের গল্প ও সর্বশেষ ভিডিও', route('videos')),
        ]);
    }

    public function show(int $video, HomepageService $home, ?string $slug = null)
    {
        $model = Video::query()->visible()->findOrFail($video);

        if ($slug !== \App\Support\Slug::make($model->title, 80)) {
            return redirect()->to($model->url, 301);
        }

        return view('site.video', [
            'video' => $model,
            'more' => Video::query()->visible()->whereKeyNot($model->id)->ordered()->limit(8)->get(),
            'mostRead' => $home->mostRead(),
            'seo' => Seo::page($model->title, $model->description, $model->url, $model->thumb_url),
        ]);
    }
}
