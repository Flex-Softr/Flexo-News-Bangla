@extends('layouts.admin')
@section('title', 'বিভাগ সম্পাদনা')

@section('content')
    <h1>বিভাগ সম্পাদনা</h1>
    <form method="post" action="{{ route('admin.categories.update', $category) }}" class="form form--narrow">
        @csrf @method('PUT')
        <label>নাম *
            <input type="text" name="name" value="{{ old('name', $category->name) }}" required maxlength="80">
        </label>
        <label>স্লাগ (URL অংশ; ফাঁকা রাখলে নাম থেকে তৈরি হবে)
            <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="100">
        </label>
        <label>বিবরণ
            <input type="text" name="description" value="{{ old('description', $category->description) }}" maxlength="255">
        </label>
        <label>ক্রম
            <input type="number" name="position" min="0" value="{{ old('position', $category->position) }}">
        </label>
        <label class="check"><input type="checkbox" name="show_in_menu" value="1" @checked(old('show_in_menu', $category->show_in_menu))> মেনুতে দেখান</label>
        <label class="check"><input type="checkbox" name="show_on_home" value="1" @checked(old('show_on_home', $category->show_on_home))> হোম পেজে দেখান</label>
        <button class="btn" type="submit">সংরক্ষণ</button>
    </form>
@endsection
