<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ config('app.name', 'DegnanfSoft Unlock Platform') }}</title>
    <style>
        :root { color-scheme: dark; font-family: system-ui, sans-serif; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #101827; color: #edf2f7; }
        main { width: min(42rem, calc(100% - 3rem)); padding: 2rem; border: 1px solid #34445d; border-radius: 1rem; background: #172338; }
        p { color: #b9c7d9; line-height: 1.6; }
        code { color: #8bd5ca; }
    </style>
</head>
<body>
<main>
    <h1>DegnanfSoft Unlock Platform</h1>
    <p>The application foundation is running. Browse the public service catalogue or sign in to your customer/staff account.</p>
    <p><a href="{{ route('services.index') }}">Browse services</a> · <a href="{{ route('login') }}">Customer/staff sign in</a></p>
    <p>System health: <code>/up</code> · API health: <code>/api/v1/health</code></p>
</main>
</body>
</html>
