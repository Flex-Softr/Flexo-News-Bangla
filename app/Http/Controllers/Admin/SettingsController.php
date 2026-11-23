<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Settings\UpdateSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class SettingsController extends Controller
{
    public function edit()
    {
        Gate::authorize('manage-settings');

        return view('admin.settings.edit', [
            'groups' => config('settings.groups'),
            'fields' => config('settings.fields'),
        ]);
    }

    public function update(SettingsRequest $request, UpdateSettings $update): RedirectResponse
    {
        try {
            $update($request);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['settings' => $e->getMessage()]);
        }

        return back()->with('success', 'সেটিংস সংরক্ষণ হয়েছে। সাইটে এখনই কার্যকর।');
    }
}
