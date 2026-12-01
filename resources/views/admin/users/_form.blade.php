@php($isEdit = $user->exists)
<label>নাম *
    <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="100">
</label>
<label>ইমেইল *
    <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="150">
</label>
<label>ইউজারনেম * — লগইনের সময় ইমেইলের বদলে এটাও চলবে (ইংরেজি অক্ষর/সংখ্যা)
    <input type="text" name="username" value="{{ old('username', $user->username) }}" required minlength="3" maxlength="30" pattern="[A-Za-z0-9][A-Za-z0-9._\-]{2,29}" autocomplete="off" autocapitalize="none">
</label>
<label>ভূমিকা *
    <select name="role">
        @foreach ($roles as $role)
            <option value="{{ $role->value }}" @selected(old('role', $user->role?->value ?? 'reporter') === $role->value)>{{ $role->label() }}</option>
        @endforeach
    </select>
</label>
<label>পাসওয়ার্ড {{ $isEdit ? '(বদলাতে না চাইলে ফাঁকা রাখুন)' : '*' }} — কমপক্ষে ১০ অক্ষর
    <input type="password" name="password" autocomplete="new-password" @required(! $isEdit)>
</label>
<label>পদবি — সংবাদের নিচে নামের সাথে দেখাবে (যেমন: নিজস্ব প্রতিনিধি, ঢাকা বিশ্ববিদ্যালয় প্রতিনিধি)
    <input type="text" name="designation" value="{{ old('designation', $user->designation) }}" maxlength="120">
</label>
<div class="avatar-field">
    <span class="avatar-field__pic">@if ($user->avatar_url)<img src="{{ $user->avatar_url }}" alt="">@else{{ mb_substr($user->name ?: '?', 0, 1) }}@endif</span>
    <div>
        <label>ছবি (সংবাদে লেখকের পাশে দেখাবে) — JPG/PNG/WebP, সর্বোচ্চ ৪ MB, চৌকো ছবি ভালো
            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
        </label>
        @if ($user->avatar_url)<label class="check"><input type="checkbox" name="remove_avatar" value="1"> ছবি মুছে ফেলুন</label>@endif
    </div>
</div>
<label>পরিচিতি (ছোট বায়ো, ঐচ্ছিক)
    <input type="text" name="bio" value="{{ old('bio', $user->bio) }}" maxlength="255">
</label>
<label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> সক্রিয় (লগইন করতে পারবে)</label>
<button class="btn" type="submit">সংরক্ষণ</button>
