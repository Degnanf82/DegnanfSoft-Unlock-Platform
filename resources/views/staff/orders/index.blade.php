@extends('layouts.auth')

@section('title', 'Staff order queue')

@section('content')
    <h1>Staff order queue</h1>
    @forelse ($orders as $order)
        <article>
            <h2><a href="{{ route('staff.orders.show', $order) }}">{{ $order->order_number }}</a></h2>
            <p>{{ $order->service_name_snapshot }} · {{ $order->customer->name }} · {{ $order->status->label() }}</p>
        </article>
    @empty
        <p>No customer orders have been submitted.</p>
    @endforelse
    {{ $orders->links() }}
    <div class="links"><a href="{{ route('admin.home') }}">Administration</a></div>
@endsection
