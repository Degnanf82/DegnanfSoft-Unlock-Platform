@extends('layouts.auth')

@section('title', 'Administration')

@section('content')
    <h1>Administration</h1>
    <p>Administrative tools are protected by server-side permissions.</p>
    <ul>
        @can('licenses.manage')
            <li><a href="{{ route('admin.licenses.index') }}">Software licences</a></li>
        @endcan
        @can('catalogue.manage')
            <li><a href="{{ route('admin.catalogue.index') }}">Service catalogue</a></li>
        @endcan
        @can('settings.manage')
            <li><a href="{{ route('admin.settings') }}">Platform settings</a></li>
        @endcan
    </ul>
    <p><a href="{{ route('dashboard') }}">Back to account</a></p>
@endsection
