@extends('layouts.auth')

@section('title', 'Reset password')

@section('content')
    <h1>Reset password</h1>
    <p>Enter your email address. If an account matches, reset instructions will be sent.</p>
    @if (session('status')) <p class="status">{{ session('status') }}</p> @endif
    @if ($errors->any()) <div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
        <button type="submit">Send reset instructions</button>
    </form>
    <div class="links"><a href="{{ route('login') }}">Back to sign in</a></div>
@endsection
