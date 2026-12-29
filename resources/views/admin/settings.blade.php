@extends('layouts.auth')

@section('title', 'Platform settings')

@section('content')
    <h1>Platform settings</h1>
    <p>This route requires the explicit <code>settings.manage</code> permission.</p>
    <a href="{{ route('admin.home') }}">Back to administration</a>
@endsection
