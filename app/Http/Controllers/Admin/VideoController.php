<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Media\SaveVideo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VideoRequest;
use App\Models\Video;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class VideoController extends Controller
{
    public function index()
    {
        Gate::authorize('manage-videos');

        return view('admin.videos.index', ['videos' => Video::query()->ordered()->get()]);
    }

    public function create()
    {
        Gate::authorize('manage-videos');

        return view('admin.videos.form', ['video' => new Video(['is_published' => true, 'show_on_home' => true])]);
    }

    public function store(VideoRequest $request, SaveVideo $save): RedirectResponse
    {
        try {
            $save($request->validated(), $request->file('thumbnail'));
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['thumbnail' => $e->getMessage()]);
        }

        return redirect()->route('admin.videos.index')->with('success', 'ভিডিও যোগ হয়েছে।');
    }

    public function edit(Video $video)
    {
        Gate::authorize('manage-videos');

        return view('admin.videos.form', ['video' => $video]);
    }

    public function update(VideoRequest $request, Video $video, SaveVideo $save): RedirectResponse
    {
        try {
            $save($request->validated(), $request->file('thumbnail'), $video);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['thumbnail' => $e->getMessage()]);
        }

        return redirect()->route('admin.videos.index')->with('success', 'ভিডিও হালনাগাদ হয়েছে।');
    }

    public function destroy(Video $video): RedirectResponse
    {
        Gate::authorize('manage-videos');
        $video->delete();

        return back()->with('success', 'ভিডিও মুছে ফেলা হয়েছে।');
    }
}
