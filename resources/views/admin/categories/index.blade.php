@extends('layouts.admin')
@section('title', 'বিভাগ')

@section('content')
    <h1>বিভাগ</h1>

    <form method="post" action="{{ route('admin.categories.store') }}" class="form form--inline">
        @csrf
        <input type="text" name="name" placeholder="নতুন বিভাগের নাম" required maxlength="80">
        <input type="number" name="position" placeholder="ক্রম" min="0" style="width:90px">
        <label class="check"><input type="checkbox" name="show_in_menu" value="1" checked> মেনুতে</label>
        <label class="check"><input type="checkbox" name="show_on_home" value="1" checked> হোমে</label>
        <button class="btn" type="submit">যোগ করুন</button>
    </form>

    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>ক্রম</th><th>নাম</th><th>স্লাগ</th><th>সংবাদ</th><th>মেনু</th><th>হোম</th><th></th></tr></thead>
        <tbody>
        @foreach ($categories as $category)
            <tr>
                <td>{{ bn_digits($category->position) }}</td>
                <td>{{ $category->name }}</td>
                <td class="muted">{{ $category->slug }}</td>
                <td>{{ bn_digits($category->articles_count) }}</td>
                <td>{{ $category->show_in_menu ? '✓' : '—' }}</td>
                <td>{{ $category->show_on_home ? '✓' : '—' }}</td>
                <td class="actions">
                    <a href="{{ route('admin.categories.edit', $category) }}">সম্পাদনা</a>
                    <form method="post" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('মুছে ফেলবেন?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="link-danger">মুছুন</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
@endsection
