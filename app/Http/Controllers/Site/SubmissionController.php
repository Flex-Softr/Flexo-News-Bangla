<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Submission;
use App\Services\ImageService;
use App\Services\MailConfig;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Public contact form and "send us a news tip" form.
 *
 * The public site has no session / CSRF (so pages can be cached), which means:
 *  - errors are rendered straight back (no redirect + flash),
 *  - spam protection = hidden honeypot field + "page opened at least 3 s ago" stamp (set by JS) + rate limit.
 */
class SubmissionController extends Controller
{
    public function form(string $type)
    {
        return $this->render($type);
    }

    public function store(Request $request, string $type)
    {
        // Bots fill the hidden "website" field: pretend success, store nothing.
        if (filled($request->input('website'))) {
            return redirect()->route($type === 'news' ? 'news.send' : 'contact', ['sent' => 1]);
        }

        $stampMs = (int) $request->input('_t');
        $age = now()->getTimestampMs() - $stampMs;
        if ($stampMs <= 0 || $age < 3000 || $age > 86_400_000) {
            return $this->render($type, new MessageBag(['_t' => 'পাতাটি রিফ্রেশ করে (JavaScript চালু রেখে) আবার চেষ্টা করুন।']), $request->except('photos'), 422);
        }

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()০-৯]{6,40}$/u'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
        if ($type === 'news') {
            $rules['subject'] = ['required', 'string', 'max:200'];
            $rules['location'] = ['nullable', 'string', 'max:150'];
            $rules['phone'] = ['required', 'string', 'max:40', 'regex:/^[0-9+\-\s()০-৯]{6,40}$/u'];
            $rules['photos'] = ['nullable', 'array', 'max:3'];
            $rules['photos.*'] = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
        } else {
            $rules['subject'] = ['nullable', 'string', 'max:200'];
            $rules['email'] = ['required', 'email', 'max:150'];
        }

        $validator = Validator::make($request->all(), $rules, [
            'phone.regex' => 'ফোন নম্বরটি সঠিক নয়।',
            'message.min' => 'আরেকটু বিস্তারিত লিখুন (কমপক্ষে ১০ অক্ষর)।',
            'photos.max' => 'সর্বোচ্চ ৩টি ছবি দেওয়া যাবে।',
            'photos.*.image' => 'ছবি ফাইল দিন (JPG, PNG বা WebP)।',
            'photos.*.max' => 'প্রতিটি ছবি ৫ MB-এর মধ্যে হতে হবে।',
        ], [
            'name' => 'নাম', 'email' => 'ইমেইল', 'phone' => 'ফোন', 'message' => 'বার্তা',
            'subject' => 'শিরোনাম', 'location' => 'স্থান',
        ]);

        if ($validator->fails()) {
            return $this->render($type, $validator->errors(), $request->except('photos'), 422);
        }

        $data = $validator->validated();
        $paths = [];
        try {
            foreach ((array) $request->file('photos', []) as $file) {
                $paths[] = app(ImageService::class)->storeImage($file, 'submissions/'.now()->format('Y/m'), 1600);
            }
        } catch (RuntimeException $e) {
            return $this->render($type, new MessageBag(['photos' => $e->getMessage()]), $request->except('photos'), 422);
        }

        $submission = Submission::create([
            'type' => $type,
            'name' => strip_tags($data['name']),
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'subject' => isset($data['subject']) ? strip_tags($data['subject']) : null,
            'location' => isset($data['location']) ? strip_tags($data['location']) : null,
            'message' => strip_tags($data['message']),
            'photos' => $paths ?: null,
            'ip' => $request->ip(),
        ]);

        $this->notify($submission);

        return redirect()->route($type === 'news' ? 'news.send' : 'contact', ['sent' => 1]);
    }

    private function render(string $type, ?MessageBag $errors = null, array $old = [], int $status = 200)
    {
        abort_unless(in_array($type, ['contact', 'news'], true), 404);

        $title = $type === 'news' ? 'খবর পাঠান' : 'যোগাযোগ';
        $desc = $type === 'news' ? 'আপনার এলাকার খবর বা ছবি আমাদের পাঠান।' : 'আমাদের সাথে যোগাযোগ করুন।';
        $route = $type === 'news' ? route('news.send') : route('contact');

        return response()->view('site.submit', [
            'type' => $type,
            'title' => $title,
            'errs' => $errors ?? new MessageBag,
            'old' => $old,
            'sent' => request()->boolean('sent') && ! $errors,
            'seo' => Seo::page($title, $desc, $route),
        ], $status);
    }

    /** Email the newsroom when mail is configured. A mail failure must never lose or block the message. */
    private function notify(Submission $s): void
    {
        $to = setting('contact_email');
        if (blank($to) || ! filter_var($to, FILTER_VALIDATE_EMAIL) || ! MailConfig::ready()) {
            return;
        }
        try {
            MailConfig::apply();
            $body = "{$s->type_label} — {$s->name}\nফোন: {$s->phone}\nইমেইল: {$s->email}\n"
                .($s->subject ? "বিষয়: {$s->subject}\n" : '').($s->location ? "স্থান: {$s->location}\n" : '')
                ."\n{$s->message}\n\n".route('admin.inbox.show', $s);
            Mail::raw($body, function ($m) use ($to, $s) {
                $m->to($to)->subject(Str::limit("নতুন {$s->type_label}: ".($s->subject ?: $s->name), 80));
                if ($s->email) {
                    $m->replyTo($s->email, $s->name);
                }
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
