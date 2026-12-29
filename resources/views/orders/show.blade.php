@extends('layouts.auth')

@section('title', 'Order '.$order->order_number)

@section('content')
    <h1>Order {{ $order->order_number }}</h1>
    @if (session('status')) <p class="status">{{ session('status') }}</p> @endif
    <p><strong>{{ $order->service_name_snapshot }}</strong></p>
    <p>{{ $order->currency_snapshot }} {{ number_format((float) $order->price_snapshot, 2) }}</p>
    <p>Status: {{ $order->status->label() }}</p>
    <p>Device: {{ $order->device_make ?: 'Not specified' }} {{ $order->device_model }}</p>
    <p>Submitted: {{ $order->created_at->toDayDateTimeString() }}</p>
    <h2>Status history</h2>
    <ul>
        @foreach ($order->statusHistory as $entry)
            <li>{{ $entry->changed_at->toDayDateTimeString() }} — {{ str($entry->to_status)->replace('_', ' ')->title() }}
                @if ($entry->note)<p>{{ $entry->note }}</p>@endif
            </li>
        @endforeach
    </ul>
    @if (in_array($order->status, [\App\Enums\OrderStatus::Submitted, \App\Enums\OrderStatus::UnderReview], true))
        <form method="POST" action="{{ route('orders.cancel', $order) }}">@csrf<button type="submit">Cancel order</button></form>
    @endif
    <div class="links"><a href="{{ route('orders.index') }}">My orders</a><a href="{{ route('services.index') }}">Browse services</a></div>
@endsection
