@extends('layouts.admin')
@section('title', 'স্টাফ সম্পাদনা')

@section('content')
    <h1>স্টাফ সম্পাদনা</h1>
    <form method="post" action="{{ route('admin.users.update', $user) }}" class="form form--narrow" enctype="multipart/form-data">
        @csrf @method('PUT')
        @include('admin.users._form')
    </form>
@endsection
