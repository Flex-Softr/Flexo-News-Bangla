@extends('layouts.admin')
@section('title', 'নতুন স্টাফ')

@section('content')
    <h1>নতুন স্টাফ</h1>
    <form method="post" action="{{ route('admin.users.store') }}" class="form form--narrow" enctype="multipart/form-data">
        @csrf
        @include('admin.users._form')
    </form>
@endsection
