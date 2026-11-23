<?php

namespace App\Http\Controllers;

use App\Services\Installer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

/** First-run setup wizard. Routes: routes/install.php (no session needed: nothing exists yet). */
class InstallController extends Controller
{
    public function show(Request $request, Installer $installer)
    {
        return view('install.index', [
            'checks' => $installer->requirements(),
            'ok' => $installer->requirementsMet(),
            'v' => $this->defaults($request),
            'errors' => [],
            'fatal' => null,
        ]);
    }

    public function testDatabase(Request $request, Installer $installer): JsonResponse
    {
        $v = Validator::make($request->all(), $this->dbRules(), [], $this->labels());
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }

        try {
            $installer->testDatabase($this->dbFrom($v->validated()));
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'message' => 'সংযোগ সফল ✓']);
    }

    public function store(Request $request, Installer $installer)
    {
        $rules = $this->dbRules() + [
            'site_name' => ['required', 'string', 'max:80'],
            'site_tagline' => ['nullable', 'string', 'max:120'],
            'site_url' => ['required', 'url', 'max:200'],
            'admin_name' => ['required', 'string', 'max:80'],
            'admin_email' => ['required', 'email', 'max:120'],
            'admin_username' => ['nullable', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]{2,29}$/'],
            'admin_password' => ['required', 'string', 'min:10', 'max:100', 'confirmed'],
            'demo' => ['nullable', 'boolean'],
        ];
        $validator = Validator::make($request->all(), $rules, [
            'admin_password.min' => 'পাসওয়ার্ড অন্তত ১০ অক্ষরের হতে হবে।',
            'admin_password.confirmed' => 'দুই জায়গার পাসওয়ার্ড মেলেনি।',
        ], $this->labels());

        if ($validator->fails()) {
            return $this->again($request, $installer, $validator->errors()->all());
        }

        $data = $validator->validated();
        $data['db'] = $this->dbFrom($data);
        $data['demo'] = $request->boolean('demo');

        try {
            set_time_limit(180);
            $installer->install($data);
        } catch (RuntimeException $e) {
            return $this->again($request, $installer, [], $e->getMessage());
        }

        return view('install.done', ['email' => $data['admin_email'], 'url' => rtrim($data['site_url'], '/')]);
    }

    /** @param list<string> $errors */
    private function again(Request $request, Installer $installer, array $errors, ?string $fatal = null)
    {
        return response()->view('install.index', [
            'checks' => $installer->requirements(),
            'ok' => $installer->requirementsMet(),
            'v' => $request->except(['admin_password', 'admin_password_confirmation']) + $this->defaults($request),
            'errors' => $errors,
            'fatal' => $fatal,
        ], 422);
    }

    /** @return array<string, mixed> */
    private function defaults(Request $request): array
    {
        return [
            'site_name' => '', 'site_tagline' => '', 'site_url' => $request->getSchemeAndHttpHost(),
            'db_driver' => 'mysql', 'db_host' => 'localhost', 'db_port' => 3306, 'db_name' => '', 'db_user' => '', 'db_password' => '',
            'admin_name' => '', 'admin_email' => '', 'admin_username' => 'admin', 'demo' => false,
        ];
    }

    /** @return array<string, mixed> */
    private function dbRules(): array
    {
        return [
            'db_driver' => ['required', Rule::in(['mysql', 'sqlite'])],
            'db_host' => ['required_if:db_driver,mysql', 'nullable', 'string', 'max:120'],
            'db_port' => ['nullable', 'integer', 'between:1,65535'],
            'db_name' => ['required_if:db_driver,mysql', 'nullable', 'string', 'max:100'],
            'db_user' => ['required_if:db_driver,mysql', 'nullable', 'string', 'max:100'],
            'db_password' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @param array<string, mixed> $d
     * @return array<string, mixed>
     */
    private function dbFrom(array $d): array
    {
        return [
            'driver' => $d['db_driver'], 'host' => $d['db_host'] ?? 'localhost', 'port' => (int) ($d['db_port'] ?? 3306),
            'name' => $d['db_name'] ?? '', 'user' => $d['db_user'] ?? '', 'password' => $d['db_password'] ?? '',
        ];
    }

    /** @return array<string, string> */
    private function labels(): array
    {
        return [
            'db_host' => 'ডাটাবেস Host', 'db_port' => 'পোর্ট', 'db_name' => 'ডাটাবেসের নাম', 'db_user' => 'ডাটাবেস ইউজার', 'db_password' => 'ডাটাবেস পাসওয়ার্ড',
            'site_name' => 'সাইটের নাম', 'site_tagline' => 'ট্যাগলাইন', 'site_url' => 'সাইটের ঠিকানা (URL)',
            'admin_name' => 'অ্যাডমিনের নাম', 'admin_email' => 'অ্যাডমিনের ইমেইল', 'admin_username' => 'ইউজারনেম', 'admin_password' => 'পাসওয়ার্ড',
        ];
    }
}
