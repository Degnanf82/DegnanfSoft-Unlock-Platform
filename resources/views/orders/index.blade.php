@extends('layouts.auth')

@section('title', 'My orders')

@section('content')
    <h1>My orders</h1>
    @forelse ($orders as $order)
        <article>
            <h2><a href="{{ route('orders.show', $order) }}">{{ $order->order_number }}</a></h2>
            <p>{{ $order->service_name_snapshot }} · {{ $order->currency_snapshot }} {{ number_format((float) $order->price_snapshot, 2) }}</p>
            <p>Status: {{ $order->status->label() }}</p>
        </article>
    @empty
        <p>You have not placed any orders yet.</p>
        <a href="{{ route('services.index') }}">Browse services</a>
    @endforelse
    {{ $orders->links() }}
    <div class="links"><a href="{{ route('dashboard') }}">Account dashboard</a><a href="{{ route('services.index') }}">Browse services</a></div>
@endsection
