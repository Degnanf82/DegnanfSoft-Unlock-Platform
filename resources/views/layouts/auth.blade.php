<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Account') · {{ config('app.name') }}</title>
    <style>
        :root { color-scheme: dark; font-family: system-ui, sans-serif; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; background: #101827; color: #edf2f7; }
        main { width: min(28rem, 100%); padding: 2rem; border: 1px solid #34445d; border-radius: 1rem; background: #172338; }
        label { display: block; margin: 1rem 0 .35rem; color: #d5deeb; }
        input { box-sizing: border-box; width: 100%; padding: .8rem; border: 1px solid #50627d; border-radius: .5rem; background: #0e1726; color: white; }
        button { margin-top: 1.2rem; padding: .8rem 1rem; border: 0; border-radius: .5rem; background: #70d6c2; color: #10202a; font-weight: 700; cursor: pointer; }
        a { color: #8bd5ca; } p { color: #bac8da; line-height: 1.5; }
        .error { color: #ffaaaa; } .status { color: #8bd5ca; }
        .links { display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 1rem; }
    </style>
</head>
<body>
<main>
    <a href="{{ route('home') }}">← DegnanfSoft Unlock Platform</a>
    @yield('content')
</main>
</body>
</html>
