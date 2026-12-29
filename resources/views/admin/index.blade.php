@extends('layouts.auth')

@section('title', 'Administration')

@section('content')
    <h1>Administration</h1>
    <p>Access is protected by the server-side <code>admin.access</code> permission.</p>
    <p>The administration modules will be delivered in later milestones.</p>
    <div class="links"><a href="{{ route('dashboard') }}">Back to account</a></div>
@endsection
