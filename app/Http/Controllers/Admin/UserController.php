<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Support\Paging;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.users.index', [
            'users' => Paging::paginate(User::query()->withCount('articles')->orderBy('name')->orderBy('id'), $request, 'users'),
        ]);
    }

    public function create()
    {
        return view('admin.users.create', ['roles' => UserRole::cases(), 'user' => new User(['is_active' => true])]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        User::create($data); // password is hashed by the model cast

        return redirect()->route('admin.users.index')->with('success', 'নতুন স্টাফ যোগ করা হয়েছে।');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', ['roles' => UserRole::cases(), 'user' => $user]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        if (blank($data['password'] ?? null)) {
            unset($data['password']); // blank = keep the old password
        }

        // Safety: an admin can not lock themselves out of the system.
        if ($user->is($request->user())) {
            $data['role'] = UserRole::Admin->value;
            $data['is_active'] = true;
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'তথ্য হালনাগাদ হয়েছে।');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'নিজের অ্যাকাউন্ট মোছা যাবে না।']);
        }

        // Articles must keep their author. Deactivate instead of deleting.
        if ($user->articles()->withTrashed()->exists()) {
            return back()->withErrors(['user' => 'এই স্টাফের লেখা সংবাদ আছে, তাই মোছা যাবে না। বরং "নিষ্ক্রিয়" করুন।']);
        }

        $user->delete();

        return back()->with('success', 'স্টাফ মুছে ফেলা হয়েছে।');
    }
}
