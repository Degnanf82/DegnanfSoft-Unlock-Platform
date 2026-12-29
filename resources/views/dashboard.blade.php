@extends('layouts.auth')

@section('title', 'Account dashboard')

@section('content')
    <h1>Welcome, {{ $user->name }}</h1>
    <p>Your customer account is active. Order history and service catalogue will be added in later phases.</p>
    @if ($user->hasPermissionTo('admin.access'))
        <p><a href="{{ route('admin.home') }}">Open administration</a></p>
    @endif
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
@endsection
