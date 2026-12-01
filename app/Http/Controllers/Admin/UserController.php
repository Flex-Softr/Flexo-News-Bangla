<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Services\ImageService;
use App\Services\PageCache;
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

    public function store(UserRequest $request, ImageService $images): RedirectResponse
    {
        $data = $this->withAvatar($request, $images);
        $data['is_active'] = $request->boolean('is_active');

        User::create($data); // password is hashed by the model cast

        return redirect()->route('admin.users.index')->with('success', 'নতুন স্টাফ যোগ করা হয়েছে।');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', ['roles' => UserRole::cases(), 'user' => $user]);
    }

    public function update(UserRequest $request, User $user, ImageService $images, PageCache $cache): RedirectResponse
    {
        $data = $this->withAvatar($request, $images, $user);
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
        $cache->flush(); // the author's photo, name and title show on every story

        return redirect()->route('admin.users.index')->with('success', 'তথ্য হালনাগাদ হয়েছে।');
    }

    public function destroy(Request $request, User $user, ImageService $images): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'নিজের অ্যাকাউন্ট মোছা যাবে না।']);
        }

        // Articles must keep their author. Deactivate instead of deleting.
        if ($user->articles()->withTrashed()->exists()) {
            return back()->withErrors(['user' => 'এই স্টাফের লেখা সংবাদ আছে, তাই মোছা যাবে না। বরং "নিষ্ক্রিয়" করুন।']);
        }

        $images->delete($user->avatar_path);
        $user->delete();

        return back()->with('success', 'স্টাফ মুছে ফেলা হয়েছে।');
    }

    /**
     * Validated data without the upload fields, plus avatar_path when a photo was sent or removed.
     * The old photo file is deleted so uploads do not pile up.
     *
     * @return array<string, mixed>
     */
    private function withAvatar(UserRequest $request, ImageService $images, ?User $user = null): array
    {
        $data = $request->validated();
        unset($data['avatar'], $data['remove_avatar']);

        if ($request->hasFile('avatar')) {
            try {
                $data['avatar_path'] = $images->storeImage($request->file('avatar'), 'avatars', 400);
            } catch (\RuntimeException $e) {
                throw \Illuminate\Validation\ValidationException::withMessages(['avatar' => $e->getMessage()]);
            }
            $images->delete($user?->avatar_path);
        } elseif ($request->boolean('remove_avatar') && $user?->avatar_path) {
            $images->delete($user->avatar_path);
            $data['avatar_path'] = null;
        }

        return $data;
    }
}
