<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use App\Services\ImageService;
use App\Services\MediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
    }

    private function upload(User $user, string $name = 'photo.jpg', int $w = 2000, int $h = 1200)
    {
        return $this->actingAs($user)->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->image($name, $w, $h)]);
    }

    public function test_upload_creates_a_library_entry_with_optimised_files(): void
    {
        $reporter = User::factory()->reporter()->create();

        $json = $this->upload($reporter)->assertCreated()->json();

        $media = Media::query()->findOrFail($json['id']);
        $this->assertSame($reporter->id, $media->user_id);
        $this->assertSame(1600, $media->width);   // shrunk to the configured width
        Storage::disk('uploads')->assertExists($media->path);
        Storage::disk('uploads')->assertExists($media->thumb_path);
        $this->assertSame('photo.jpg', $json['name']);
    }

    public function test_non_images_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->create('evil.php', 10, 'text/x-php')])
            ->assertUnprocessable();
        $this->assertSame(0, Media::query()->count());
    }

    public function test_list_supports_search_month_mine_and_unused_filters(): void
    {
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->reporter()->create();
        $a = $this->upload($admin, 'sunrise.jpg')->json('id');
        $b = $this->upload($reporter, 'market.jpg')->json('id');
        Media::query()->whereKey($b)->update(['alt' => 'বাজারের ছবি']);

        // used by an article -> must not appear under "unused"
        Article::factory()->create(['image_path' => Media::find($a)->path]);

        $ids = fn (array $q) => collect($this->actingAs($admin)->getJson(route('admin.media.index', $q))->assertOk()->json('data'))->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$a, $b], $ids([]));
        $this->assertSame([$a], $ids(['q' => 'sunrise']));
        $this->assertSame([$b], $ids(['q' => 'বাজার']));
        $this->assertSame([$a], $ids(['mine' => 1]));
        $this->assertSame([$b], $ids(['unused' => 1]));
        $this->assertEqualsCanonicalizing([$a, $b], $ids(['month' => now()->format('Y-m')]));
        $this->assertSame([], $ids(['month' => '2001-01']));
    }

    public function test_images_inside_article_text_count_as_used(): void
    {
        $admin = User::factory()->admin()->create();
        $id = $this->upload($admin)->json('id');
        $media = Media::find($id);
        Article::factory()->create(['body' => '<p><img src="https://x.test/uploads/'.$media->path.'"></p>']);

        $this->assertSame([], $this->actingAs($admin)->getJson(route('admin.media.index', ['unused' => 1]))->json('data'));
        $uses = $this->getJson(route('admin.media.usage', $media))->assertOk()->json('uses');
        $this->assertSame('সংবাদের লেখার ভেতরে', $uses[0]['type']);
    }

    public function test_reporter_can_only_delete_own_images_but_editor_can_delete_any(): void
    {
        $reporter = User::factory()->reporter()->create();
        $other = User::factory()->reporter()->create();
        $mine = Media::find($this->upload($reporter)->json('id'));
        $theirs = Media::find($this->upload($other)->json('id'));

        $this->actingAs($reporter)->deleteJson(route('admin.media.destroy', $theirs))->assertForbidden();
        $this->actingAs($reporter)->deleteJson(route('admin.media.destroy', $mine))->assertOk();
        Storage::disk('uploads')->assertMissing($mine->path);
        Storage::disk('uploads')->assertMissing($mine->thumb_path);

        $this->actingAs(User::factory()->editor()->create())->deleteJson(route('admin.media.destroy', $theirs))->assertOk();
        $this->assertSame(0, Media::query()->count());
    }

    public function test_bulk_delete_skips_what_the_user_may_not_delete(): void
    {
        $reporter = User::factory()->reporter()->create();
        $mine = $this->upload($reporter)->json('id');
        $theirs = $this->upload(User::factory()->editor()->create())->json('id');

        $this->actingAs($reporter)->postJson(route('admin.media.bulk-delete'), ['ids' => [$mine, $theirs]])
            ->assertOk()->assertJson(['deleted' => 1, 'skipped' => 1]);
        $this->assertNotNull(Media::find($theirs));
        $this->assertNull(Media::find($mine));
    }

    public function test_alt_and_caption_can_be_edited_by_the_owner_only(): void
    {
        $owner = User::factory()->reporter()->create();
        $media = Media::find($this->upload($owner)->json('id'));

        $this->actingAs($owner)->patchJson(route('admin.media.update', $media), ['alt' => 'সূর্যোদয়', 'caption' => 'ঢাকার ভোর'])->assertOk();
        $this->assertSame('সূর্যোদয়', $media->fresh()->alt);

        $this->actingAs(User::factory()->reporter()->create())->patchJson(route('admin.media.update', $media), ['alt' => 'x'])->assertForbidden();
    }

    public function test_deleting_an_article_keeps_a_library_image_that_may_be_used_elsewhere(): void
    {
        $admin = User::factory()->admin()->create();
        $media = Media::find($this->upload($admin)->json('id'));

        app(ImageService::class)->delete($media->path);   // what an article/ad/video does when it is removed

        Storage::disk('uploads')->assertExists($media->path);
    }

    public function test_sync_brings_old_uploads_into_the_library(): void
    {
        ob_start();
        imagewebp(imagecreatetruecolor(300, 200), null, 80);
        Storage::disk('uploads')->put('articles/2025/01/old.webp', (string) ob_get_clean());
        Storage::disk('uploads')->put('articles/2025/01/old-thumb.webp', 'x');
        Storage::disk('uploads')->put('cards/9.jpg', 'x');   // generated photo cards are not library material

        $added = app(MediaService::class)->sync();

        $this->assertSame(1, $added);
        $this->assertSame('articles/2025/01/old-thumb.webp', Media::query()->first()->thumb_path);
        $this->assertSame(0, app(MediaService::class)->sync());   // idempotent
    }

    public function test_optimizer_shrinks_old_heavy_images_and_skips_already_optimised_ones(): void
    {
        $admin = User::factory()->admin()->create();
        // an old, un-optimised upload: big and high quality
        $img = imagecreatetruecolor(2400, 1600);
        for ($i = 0; $i < 400; $i++) {
            imagefilledrectangle($img, random_int(0, 2300), random_int(0, 1500), random_int(0, 2400), random_int(0, 1600), imagecolorallocate($img, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        }
        ob_start();
        imagewebp($img, null, 97);
        Storage::disk('uploads')->put('articles/2025/02/big.webp', (string) ob_get_clean());
        $media = app(MediaService::class)->record('articles/2025/02/big.webp', null, 'big.webp');
        $before = $media->size;

        $ids = $this->actingAs($admin)->getJson(route('admin.media.optimizable'))->assertOk()->json('ids');
        $this->assertSame([$media->id], $ids);

        $res = $this->postJson(route('admin.media.optimize'), ['ids' => $ids])->assertOk()->json();
        $media->refresh();
        $this->assertGreaterThan(0, $res['saved']);
        $this->assertLessThan($before, $media->size);
        $this->assertSame(1600, $media->width);

        $this->assertSame([], $this->getJson(route('admin.media.optimizable'))->json('ids'));   // done once, not again
    }

    public function test_optimizer_is_for_the_newsdesk_only(): void
    {
        $this->actingAs(User::factory()->reporter()->create())->getJson(route('admin.media.optimizable'))->assertForbidden();
        $this->postJson(route('admin.media.optimize'), ['ids' => [1]])->assertForbidden();
    }

    public function test_library_page_renders_for_every_staff_role(): void
    {
        foreach ([User::factory()->admin(), User::factory()->editor(), User::factory()->reporter()] as $factory) {
            $this->actingAs($factory->create())->get(route('admin.media.index'))->assertOk()->assertSee('মিডিয়া');
        }
    }
}
