{{--
    "Choose from the media library" for an image field (the picker window also uploads new photos).
    Usage: @include('admin.partials.media-field', ['name' => 'image_media', 'file' => 'image', 'big' => true, 'current' => $url])
      name    = hidden input that receives the chosen media id
      file    = name of the file <input> it replaces (cleared when a library image is chosen)
      big     = show a large clickable preview box instead of a small button
      current = URL of the image already saved (shown until a new one is chosen)
--}}
@php($oldMedia = old($name) ? \App\Models\Media::query()->find((int) old($name)) : null)
<div class="media-field" data-media-field data-file="{{ $file }}" data-current="{{ $current ?? '' }}"
     @if ($oldMedia) data-old-id="{{ $oldMedia->id }}" data-old-thumb="{{ $oldMedia->thumb_url }}" data-old-name="{{ $oldMedia->original_name ?? '' }}" @endif>
    <input type="hidden" name="{{ $name }}" value="{{ old($name) }}">
    @if (! empty($big))
        <button type="button" class="imgbox" data-media-pick title="ছবি বাছুন বা আপলোড করুন">
            <img class="media-field__preview" alt="" hidden>
            <span class="imgbox__empty">🖼 ক্লিক করে ছবি বাছুন বা আপলোড করুন</span>
        </button>
    @else
        <img class="media-field__preview thumb" alt="" hidden>
    @endif
    <div class="media-field__btns">
        <button type="button" class="btn btn--ghost btn--sm" data-media-pick>🖼 {{ ! empty($big) ? 'ছবি বদলান / আপলোড' : 'লাইব্রেরি থেকে বাছুন' }}</button>
        <button type="button" class="link-danger" data-media-clear hidden>বাছাই বাতিল</button>
        <span class="muted media-field__name" hidden></span>
    </div>
</div>
