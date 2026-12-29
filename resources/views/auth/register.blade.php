@extends('layouts.auth')

@section('title', 'Create account')

@section('content')
    <h1>Create customer account</h1>
    <p>Registration creates a customer account only. Staff permissions are assigned by an administrator.</p>
    @if ($errors->any()) <div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <label for="name">Full name</label>
        <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
        <label for="password">Password (minimum 12 characters)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
        <button type="submit">Create account</button>
    </form>
    <div class="links"><a href="{{ route('login') }}">Already registered? Sign in</a></div>
@endsection
