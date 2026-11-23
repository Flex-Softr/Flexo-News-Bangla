<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ config('portal.name') }}</title>
    {{-- Standalone on purpose: error pages must never touch the database or session. --}}
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f5f6f8;color:#1b1f24;
             font-family:"Noto Sans Bengali","Kalpurush","SolaimanLipi","Segoe UI",system-ui,sans-serif;text-align:center;padding:1rem}
        .code{font-size:4.5rem;font-weight:700;color:#c8102e;line-height:1}
        h1{font-size:1.4rem;margin:.6rem 0}
        p{color:#555;margin:.3rem 0 1.4rem}
        a{display:inline-block;background:#c8102e;color:#fff;padding:.6rem 1.2rem;border-radius:6px;text-decoration:none}
    </style>
</head>
<body>
<div>
    <div class="code">@yield('code')</div>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <a href="{{ url('/') }}">প্রচ্ছদে ফিরে যান</a>
</div>
</body>
</html>
