

@php
    $user = auth()->user();
    $publishedAt = old('published_at', $article->published_at?->format('Y-m-d\TH:i'));
    $currentStatus = old('status', $article->status?->value ?? 'draft');
@endphp

<div class="form__grid">
    <div class="form__main">
        <label>শিরোনাম *
            <input type="text" name="title" value="{{ old('title', $article->title) }}" maxlength="255" required>
        </label>

        <label>সারসংক্ষেপ (ঐচ্ছিক, সর্বোচ্চ ৪০০ অক্ষর)
            <textarea name="excerpt" rows="2" maxlength="400">{{ old('excerpt', $article->excerpt) }}</textarea>
        </label>

        @include('admin.partials.editor', ['value' => $article->body])

        <label>ট্যাগ (কমা দিয়ে আলাদা করুন)
            <input type="text" name="tags" maxlength="300"
                   value="{{ old('tags', $article->exists ? $article->tags->pluck('name')->implode(', ') : '') }}"
                   placeholder="বাজেট, ক্রিকেট, মেট্রোরেল">
        </label>
    </div>

    <div class="form__side">
        <div class="box">
            <label>স্ট্যাটাস
                <select name="status">
                    @foreach (\App\Enums\ArticleStatus::cases() as $status)
                        {{-- Reporters cannot publish: hide the option (server also enforces it). --}}
                        @continue($status === \App\Enums\ArticleStatus::Published && ! $user->isNewsDesk())
                        <option value="{{ $status->value }}" @selected($currentStatus === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </label>

            @if ($user->isNewsDesk())
                <label>প্রকাশের সময় (ফাঁকা = এখনই; ভবিষ্যৎ সময় = শিডিউল)
                    <input type="datetime-local" name="published_at" value="{{ $publishedAt }}">
                </label>
                <label class="check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $article->is_featured))> প্রধান সংবাদ (হিরো)</label>
                <small class="muted">টিক দিলে হোমের ওপরে আসে (সেটিংসে নির্দিষ্ট দিনের পর নিজেই সরে যায়); টিক না দিলে সর্বশেষ খবর আসে।</small>
                <label class="check"><input type="checkbox" name="is_breaking" value="1" @checked(old('is_breaking', $article->is_breaking))> ব্রেকিং নিউজ</label>
                @if ($user->isNewsDesk() && (app(\App\Services\PushDispatcher::class)->ownDriver() || app(\App\Services\PushService::class)->configured()))
                    @if ($article->push_sent_at)
                        <small class="hint">🔔 পুশ পাঠানো হয়েছে ({{ bn_fulldate($article->push_sent_at) }})</small>
                    @else
                        <label class="check"><input type="checkbox" name="send_push" value="1" @checked(old('send_push'))> 🔔 প্রকাশের সাথে পুশ নোটিফিকেশন পাঠান</label>
                    @endif
                @endif
            @endif

            @php
                $reporters = \App\Models\Reporter::query()->ordered()->get(['id', 'name', 'designation', 'is_active']);
            @endphp
            @if ($reporters->isNotEmpty())
                <label>প্রতিনিধি (সংবাদের পেজে নাম, পদবি ও ছবি দেখাবে)
                    <select name="reporter_id">
                        <option value="">— {{ setting('byline_default_name') ?: 'নেই' }} (ডিফল্ট) —</option>
                        @foreach ($reporters as $r)
                            @continue(! $r->is_active && (int) $article->reporter_id !== $r->id)
                            <option value="{{ $r->id }}" @selected((int) old('reporter_id', $article->reporter_id) === $r->id)>{{ $r->name }}@if ($r->designation) — {{ $r->designation }}@endif</option>
                        @endforeach
                    </select>
                </label>
            @endif

            <label>প্রধান বিভাগ *
                <select name="category_id" required data-main-category>
                    <option value="">— নির্বাচন করুন —</option>
                    @foreach ($categoryTree as $c)
                        <option value="{{ $c['id'] }}" @selected((int) old('category_id', $article->category_id) === $c['id'])>{{ str_repeat('— ', $c['depth']) }}{{ $c['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <fieldset class="extra-cats">
                <legend>আরও যেসব বিভাগে দেখাবে (ঐচ্ছিক)</legend>
                @php $pickedExtra = array_map('intval', (array) old('extra_categories', $extraIds)); @endphp
                @foreach ($categoryTree as $c)
                    <label class="check" style="margin-left:{{ $c['depth'] * 1.1 }}rem" data-extra-cat="{{ $c['id'] }}">
                        <input type="checkbox" name="extra_categories[]" value="{{ $c['id'] }}" @checked(in_array($c['id'], $pickedExtra, true))> {{ $c['name'] }}
                    </label>
                @endforeach
            </fieldset>
            @if (\App\Models\Location::query()->exists())
                <fieldset class="locpick" data-locpick data-url="{{ route('admin.locations.search') }}">
                    <legend>লোকেশন @if (setting('locations_required'))*@else(ঐচ্ছিক)@endif</legend>
                    <div class="locpick__chips" data-chips>
                        @foreach ($pickedLocations as $id => $label)
                            <span class="locpick__chip">{{ $label }}<input type="hidden" name="location_ids[]" value="{{ $id }}"><button type="button" data-remove aria-label="সরান">×</button></span>
                        @endforeach
                    </div>
                    <div class="locpick__steps" data-steps></div>
                    <button type="button" class="btn btn--ghost btn--sm" data-step-add hidden>+ এই জায়গাটি যোগ করুন</button>
                    <input type="search" data-q placeholder="অথবা নাম লিখে খুঁজুন (যেমন: দাকোপ)…" autocomplete="off">
                    <div class="locpick__list" data-list hidden></div>
                    <small class="hint">ড্রপডাউনে বিভাগ → জেলা → উপজেলা → ইউনিয়ন, যতদূর দরকার ততদূর বাছুন, তারপর "যোগ করুন"। একাধিক জায়গা যোগ করা যায়। উপজেলা বাছলে জেলা ও বিভাগের পেজেও সংবাদটি দেখাবে।</small>
                    @error('location_ids')<p class="error">{{ $message }}</p>@enderror
                </fieldset>
            @endif
        </div>

        <div class="box">
            <span class="lbl">প্রধান ছবি (ফিচার/থাম্বনেইল) — সর্বোচ্চ {{ bn_digits(config('portal.images.max_upload_kb') / 1024) }} MB</span>
            <small class="hint">প্রস্তাবিত সাইজ: <strong>{{ bn_digits('১৬০০×৯০০') }} পিক্সেল</strong> (১৬:৯)। ন্যূনতম {{ bn_digits('৮০০×৪৫০') }}। অন্য মাপের ছবি দিলে সংবাদ পেজে {{ bn_digits('৮০০×৪৫০') }} ফ্রেমে মাঝখান থেকে কেটে বসবে, তাই মূল অংশ ছবির মাঝে রাখুন।</small>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" hidden>
            @include('admin.partials.media-field', ['name' => 'image_media', 'file' => 'image', 'big' => true, 'current' => $article->image_path ? $article->thumb_url : null])
            @if ($article->image_path)
                <label class="check"><input type="checkbox" name="remove_image" value="1"> ছবি সরিয়ে ফেলুন</label>
            @endif
            <label>ছবির ক্যাপশন
                <input type="text" name="image_caption" maxlength="255" value="{{ old('image_caption', $article->image_caption) }}">
            </label>
        </div>

        <button type="submit" class="btn btn--block">{{ $article->exists ? 'সংরক্ষণ করুন' : 'নিউজ প্রকাশ করুন' }}</button>
    </div>
</div>
