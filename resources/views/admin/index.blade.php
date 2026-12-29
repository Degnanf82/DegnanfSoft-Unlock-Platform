@extends('layouts.auth')

@section('title', 'Administration')

@section('content')
    <h1>Administration</h1>
    <p>Administrative tools are protected by server-side permissions.</p>
    <ul>
        @if (auth()->user()->hasPermissionTo('licenses.manage'))
            <li><a href="{{ route('admin.licenses.index') }}">Software licences</a></li>
        @endif
        @if (auth()->user()->hasPermissionTo('catalogue.manage'))
            <li><a href="{{ route('admin.catalogue.index') }}">Service catalogue</a></li>
        @endif
        @if (auth()->user()->hasPermissionTo('settings.manage'))
            <li><a href="{{ route('admin.settings') }}">Platform settings</a></li>
        @endif
    </ul>
    <p><a href="{{ route('dashboard') }}">Back to account</a></p>
@endsection
