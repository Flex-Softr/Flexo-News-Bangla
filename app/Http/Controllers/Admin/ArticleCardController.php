<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\PageCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Receives the photo card that the staff member's browser just drew (see public/js/photocard.js)
 * and keeps it as the article's social-share image.
 */
class ArticleCardController extends Controller
{
    public function __invoke(Request $request, Article $article, PageCache $cache): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isNewsDesk() || $article->user_id === $user->id, 403);
        abort_unless($article->is_visible, 422, 'শুধু প্রকাশিত সংবাদের কার্ড সেভ হয়।');

        $request->validate(['card' => ['required', 'file', 'mimetypes:image/jpeg', 'max:2048']]);

        // Re-encode instead of trusting the upload: only real pixels, fixed size, no hidden data.
        $source = @imagecreatefromstring((string) file_get_contents($request->file('card')->getRealPath()));
        abort_if($source === false, 422, 'কার্ড ছবিটি পড়া যায়নি।');
        $canvas = imagecreatetruecolor(1200, 630);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, 1200, 630, imagesx($source), imagesy($source));
        ob_start();
        imagejpeg($canvas, null, 90);
        $binary = (string) ob_get_clean();

        $path = "cards/{$article->id}.jpg";
        Storage::disk('uploads')->put($path, $binary);

        // Raw update: do not touch updated_at (that would make the card stale at once) or fire events.
        Article::query()->whereKey($article->id)->toBase()->update([
            'card_path' => $path,
            'card_for' => $article->updated_at->format('Y-m-d H:i:s'),
        ]);
        $cache->flush();

        return response()->json(['ok' => true]);
    }
}
