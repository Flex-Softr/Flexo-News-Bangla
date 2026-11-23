@extends('layouts.admin')
@section('title', 'নতুন সংবাদ')

@section('content')
    <h1>নতুন সংবাদ</h1>
    <form method="post" action="{{ route('admin.articles.store') }}" enctype="multipart/form-data" class="form">
        @csrf
        @include('admin.articles._form')
    </form>
@endsection
