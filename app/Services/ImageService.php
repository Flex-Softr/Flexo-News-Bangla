<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores an uploaded photo as a resized WebP (JPEG fallback) plus a thumbnail.
 *
 * Why: phone photos are 3-8 MB. News sites live and die by page weight, so we
 * shrink on upload ONCE instead of making every visitor download the original.
 * Uses PHP's built-in GD extension (available on practically every cPanel host).
 */
class ImageService
{
    private const DISK = 'uploads';

    /** Reject absurd images before decoding (GD needs ~5 bytes per pixel in RAM). */
    private const MAX_PIXELS = 24_000_000;

    /**
     * @return string path relative to public/uploads, e.g. articles/2026/11/ab12.webp
     *
     * @throws RuntimeException when the image cannot be processed
     */
    public function storeArticleImage(UploadedFile $file): string
    {
        $info = @getimagesize($file->getRealPath());
        if ($info === false) {
            throw new RuntimeException('ছবিটি পড়া যায়নি।');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('ছবির রেজোলিউশন অনেক বেশি। ছোট করে আবার আপলোড করুন।');
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source instanceof GdImage) {
            throw new RuntimeException('ছবির ফরম্যাট সাপোর্টেড নয়।');
        }
        $source = $this->fixOrientation($source, $file);

        $webp = function_exists('imagewebp');
        $ext = $webp ? 'webp' : 'jpg';
        $base = 'articles/'.now()->format('Y/m').'/'.Str::lower(Str::random(16));

        $this->write($source, config('portal.images.main_width'), "$base.$ext", $webp);
        $this->write($source, config('portal.images.thumb_width'), "$base-thumb.$ext", $webp);

        return "$base.$ext";
    }

    /**
     * Store a single resized image (logo, favicon, ad banner, video thumbnail).
     * Transparent PNG/WebP keep their transparency (important for logos).
     *
     * @return string path relative to public/uploads, e.g. branding/ab12.webp
     */
    public function storeImage(UploadedFile $file, string $dir, int $maxWidth): string
    {
        $info = @getimagesize($file->getRealPath());
        if ($info === false) {
            throw new RuntimeException('ছবিটি পড়া যায়নি।');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('ছবির রেজোলিউশন অনেক বেশি। ছোট করে আবার আপলোড করুন।');
        }
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source instanceof GdImage) {
            throw new RuntimeException('ছবির ফরম্যাট সাপোর্টেড নয়।');
        }
        $source = $this->fixOrientation($source, $file);

        $w = imagesx($source);
        $h = imagesy($source);
        $newW = min($w, $maxWidth);
        $newH = max(1, (int) round($h * ($newW / $w)));

        $canvas = imagecreatetruecolor($newW, $newH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $w, $h);

        $webp = function_exists('imagewebp');
        ob_start();
        $webp ? imagewebp($canvas, null, 85) : imagepng($canvas);
        $binary = (string) ob_get_clean();

        $path = trim($dir, '/').'/'.Str::lower(Str::random(16)).($webp ? '.webp' : '.png');
        Storage::disk(self::DISK)->put($path, $binary);

        return $path;
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }
        $disk = Storage::disk(self::DISK);
        $disk->delete([$path, self::thumbPath($path)]);
    }

    public static function thumbPath(string $path): string
    {
        return preg_replace('/\.(webp|jpg)$/', '-thumb.$1', $path) ?? $path;
    }

    private function write(GdImage $source, int $maxWidth, string $target, bool $webp): void
    {
        $w = imagesx($source);
        $h = imagesy($source);
        $newW = min($w, $maxWidth);
        $newH = (int) round($h * ($newW / $w));

        $canvas = imagecreatetruecolor($newW, $newH);
        // White background protects transparent PNGs when saving as JPEG.
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $w, $h);

        ob_start();
        $quality = (int) config('portal.images.quality');
        $webp ? imagewebp($canvas, null, $quality) : imagejpeg($canvas, null, $quality);
        $binary = (string) ob_get_clean();

        Storage::disk(self::DISK)->put($target, $binary);
    }

    private function fixOrientation(GdImage $image, UploadedFile $file): GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg'], true)) {
            return $image;
        }
        $exif = @exif_read_data($file->getRealPath());
        $rotated = match ($exif['Orientation'] ?? 1) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}
