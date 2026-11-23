{{--
    "Choose from the media library" button for an image field.
    Usage: @include('admin.partials.media-field', ['name' => 'image_media', 'file' => 'image', 'current' => $url])
      name    = hidden input that receives the chosen media id
      file    = name of the file <input> it replaces (cleared when a library image is chosen)
--}}
<div class="media-field" data-media-field data-file="{{ $file }}">
    <input type="hidden" name="{{ $name }}" value="{{ old($name) }}">
    <img class="media-field__preview thumb" alt="" hidden>
    <div class="media-field__btns">
        <button type="button" class="btn btn--ghost btn--sm" data-media-pick>🖼 লাইব্রেরি থেকে বাছুন</button>
        <button type="button" class="link-danger" data-media-clear hidden>বাছাই বাতিল</button>
    </div>
</div>
