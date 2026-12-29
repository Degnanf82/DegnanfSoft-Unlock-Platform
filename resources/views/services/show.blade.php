<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index,follow">
    <title>{{ $offering->name }} · {{ config('app.name') }}</title>
    <style>
        :root { color-scheme: dark; font-family: system-ui, sans-serif; }
        body { margin: 0; min-height: 100vh; background: #101827; color: #edf2f7; }
        main { width: min(48rem, calc(100% - 2rem)); margin: 3rem auto; padding: 2rem; border: 1px solid #34445d; border-radius: 1rem; background: #172338; }
        a { color: #8bd5ca; } p { color: #bac8da; line-height: 1.65; }
        .price { font-size: 1.5rem; font-weight: 700; color: #edf2f7; }
        .notice { padding: 1rem; border-left: 3px solid #70d6c2; background: #203448; }
    </style>
</head>
<body>
<main>
    <a href="{{ route('services.index') }}">← All services</a>
    <p>{{ $offering->category->name }}</p>
    <h1>{{ $offering->name }}</h1>
    <p>{{ $offering->description }}</p>
    <p class="price">{{ $offering->currency }} {{ number_format((float) $offering->price, 2) }}</p>
    <p>Provider: {{ $offering->provider->name }}</p>
    @if ($offering->turnaround_min_hours !== null || $offering->turnaround_max_hours !== null)
        <p>Estimated turnaround: {{ $offering->turnaround_min_hours ?? '—' }} to {{ $offering->turnaround_max_hours ?? '—' }} hours.</p>
    @endif
    <p class="notice">Before an order can be placed, you will need to confirm that you own the device or are authorised by its owner. This listing does not override provider or legal eligibility requirements.</p>
    @auth
        <a href="{{ route('orders.create', $offering->slug) }}">Place order</a>
    @else
        <a href="{{ route('login') }}">Sign in to place an order</a>
    @endauth
</main>
</body>
</html>
