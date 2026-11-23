@extends('layouts.admin')
@section('title', 'স্টাফ')

@section('content')
    <div class="page-head">
        <h1>স্টাফ</h1>
        <a class="btn" href="{{ route('admin.users.create') }}">+ নতুন স্টাফ</a>
    </div>

    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>নাম</th><th>ইউজারনেম</th><th>ইমেইল</th><th>ভূমিকা</th><th>সংবাদ</th><th>অবস্থা</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->username }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->role->label() }}</td>
                <td>{{ bn_digits($user->articles_count) }}</td>
                <td>{{ $user->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}</td>
                <td class="actions">
                    <a href="{{ route('admin.users.edit', $user) }}">সম্পাদনা</a>
                    @unless ($user->is(auth()->user()))
                        <form method="post" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('মুছে ফেলবেন?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="link-danger">মুছুন</button>
                        </form>
                    @endunless
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <x-admin.pager :paginator="$users" />
@endsection
