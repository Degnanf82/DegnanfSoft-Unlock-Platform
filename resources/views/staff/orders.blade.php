@extends('layouts.auth')

@section('title', 'Staff order queue')

@section('content')
    <h1>Staff order queue</h1>
    <p>This route requires the explicit <code>orders.manage</code> permission. Order processing will arrive in a later phase.</p>
    <a href="{{ route('dashboard') }}">Back to account</a>
@endsection
