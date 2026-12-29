@extends('layouts.auth')

@section('title', 'Account dashboard')

@section('content')
    <h1>Welcome, {{ $user->name }}</h1>
    <p>Your customer account is active.</p>
    <p><a href="{{ route('orders.index') }}">View my orders</a> · <a href="{{ route('services.index') }}">Browse services</a></p>
    @if ($user->hasPermissionTo('orders.manage'))
        <p><a href="{{ route('staff.orders') }}">Open staff order queue</a></p>
    @endif
    @if ($user->hasPermissionTo('admin.access'))
        <p><a href="{{ route('admin.home') }}">Open administration</a></p>
    @endif
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
@endsection
