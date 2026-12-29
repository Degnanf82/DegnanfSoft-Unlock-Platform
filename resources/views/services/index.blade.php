<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index,follow">
    <title>Services · {{ config('app.name') }}</title>
    <style>
        :root { color-scheme: dark; font-family: system-ui, sans-serif; }
        body { margin: 0; background: #101827; color: #edf2f7; }
        header, main { width: min(68rem, calc(100% - 2rem)); margin: auto; }
        header { padding: 1.5rem 0; display: flex; justify-content: space-between; gap: 1rem; }
        a { color: #8bd5ca; } p { color: #bac8da; line-height: 1.5; }
        .filters, .grid { display: flex; flex-wrap: wrap; gap: 1rem; }
        .card { flex: 1 1 17rem; padding: 1.25rem; border: 1px solid #34445d; border-radius: .8rem; background: #172338; }
        .price { font-size: 1.25rem; font-weight: 700; }
        .muted { color: #91a2b9; font-size: .9rem; }
    </style>
</head>
<body>
<header><a href="{{ route('home') }}">DegnanfSoft Unlock Platform</a><a href="{{ route('login') }}">Sign in</a></header>
<main>
    <h1>Service catalogue</h1>
    <p>Only services from currently verified and active providers are listed. Services require customer authority before fulfilment.</p>
    <nav class="filters" aria-label="Service categories">
        <a href="{{ route('services.index') }}">All services</a>
        @foreach ($categories as $category)
            <a href="{{ route('services.index', ['category' => $category->slug]) }}">{{ $category->name }}</a>
        @endforeach
    </nav>
    <section class="grid" aria-label="Available services">
        @forelse ($offerings as $offering)
            <article class="card">
                <p class="muted">{{ $offering->category->name }}</p>
                <h2><a href="{{ route('services.show', $offering->slug) }}">{{ $offering->name }}</a></h2>
                <p>{{ \Illuminate\Support\Str::limit($offering->description, 160) }}</p>
                <p class="price">{{ $offering->currency }} {{ number_format((float) $offering->price, 2) }}</p>
                <p class="muted">Provider: {{ $offering->provider->name }}</p>
                <p class="muted">Customer authorisation required</p>
            </article>
        @empty
            <p>No services are currently available. Please check again later.</p>
        @endforelse
    </section>
    {{ $offerings->links() }}
</main>
</body>
</html>
