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
<label>পরিচিতি
    <input type="text" name="bio" value="{{ old('bio', $user->bio) }}" maxlength="255">
</label>
<label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> সক্রিয় (লগইন করতে পারবে)</label>
<button class="btn" type="submit">সংরক্ষণ</button>
