@extends('layouts.admin')
@section('title', 'পাসওয়ার্ড পরিবর্তন')

@section('content')
    <h1>পাসওয়ার্ড পরিবর্তন</h1>
    <form method="post" action="{{ route('admin.password.update') }}" class="form form--narrow">
        @csrf @method('PUT')
        <label>বর্তমান পাসওয়ার্ড
            <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label>নতুন পাসওয়ার্ড (কমপক্ষে ১০ অক্ষর)
            <input type="password" name="password" required autocomplete="new-password">
        </label>
        <label>নতুন পাসওয়ার্ড আবার লিখুন
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <button class="btn" type="submit">পরিবর্তন করুন</button>
    </form>
@endsection
