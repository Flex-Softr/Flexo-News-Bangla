@extends('layouts.admin')
@section('title', $category->exists ? 'বিভাগ সম্পাদনা' : 'নতুন বিভাগ')

@section('content')
    <h1>{{ $category->exists ? 'বিভাগ সম্পাদনা' : 'নতুন বিভাগ' }}</h1>
    <form method="post" class="form form--narrow"
          action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <label>নাম *
            <input type="text" name="name" value="{{ old('name', $category->name) }}" required maxlength="80">
        </label>
        <label>স্লাগ (URL অংশ; ফাঁকা রাখলে নাম থেকে তৈরি হবে)
            <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="100">
        </label>
        <label>বিবরণ
            <input type="text" name="description" value="{{ old('description', $category->description) }}" maxlength="255">
        </label>
        <label>প্যারেন্ট বিভাগ (সাব-মেনু করতে)
            <select name="parent_id">
                <option value="">— নেই (প্রধান বিভাগ) —</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id) == $parent->id)>{{ $parent->name }}</option>
                @endforeach
            </select>
        </label>

        <div class="box">
            <strong>মেনু ও হোম পেজ</strong>
            <label class="check"><input type="checkbox" name="show_in_menu" value="1" @checked(old('show_in_menu', $category->show_in_menu))> মেনুতে দেখান</label>
            <label class="check"><input type="checkbox" name="show_on_home" value="1" @checked(old('show_on_home', $category->show_on_home))> হোম পেজে ব্লক হিসেবে দেখান</label>
            <label>হোম ব্লকের ডিজাইন
                <select name="home_layout">
                    @foreach ($layouts as $value => $label)
                        <option value="{{ $value }}" @selected(old('home_layout', $category->home_layout?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>হোমে কয়টি সংবাদ (১–১২)
                <input type="number" name="home_limit" min="1" max="12" value="{{ old('home_limit', $category->home_limit) }}">
            </label>
            <label>শিরোনামের রং (ফাঁকা = সাইটের প্রধান রং)
                <input type="color" name="color" value="{{ old('color', $category->color ?: setting('color_primary')) }}" class="color-input">
            </label>
        </div>

        <button class="btn" type="submit">সংরক্ষণ</button>
        <a class="btn btn--ghost" href="{{ route('admin.categories.index') }}">বাতিল</a>
    </form>
@endsection
