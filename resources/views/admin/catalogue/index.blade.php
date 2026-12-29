@extends('layouts.auth')

@section('title', 'Catalogue management')

@section('content')
    <h1>Service catalogue management</h1>
    @if (session('status')) <p class="status">{{ session('status') }}</p> @endif
    @if ($errors->any()) <div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

    <h2>Categories</h2>
    <ul>@forelse ($categories as $category)<li>{{ $category->name }} ({{ $category->slug }}) — {{ $category->is_active ? 'active' : 'inactive' }}</li>@empty<li>No categories yet.</li>@endforelse</ul>
    <form method="POST" action="{{ route('admin.catalogue.categories.store') }}">
        @csrf
        <label for="category_name">Category name</label>
        <input id="category_name" name="name" required maxlength="120">
        <label for="category_slug">Slug</label>
        <input id="category_slug" name="slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*">
        <label for="category_description">Description</label>
        <textarea id="category_description" name="description"></textarea>
        <button type="submit">Add category</button>
    </form>

    <h2>Providers</h2>
    <ul>
        @forelse ($providers as $provider)
            <li>
                {{ $provider->name }} — {{ $provider->isAuthorizedForPublication() ? 'verified and active' : 'not currently verified/active' }}
                @if (! $provider->isAuthorizedForPublication())
                    <form method="POST" action="{{ route('admin.catalogue.providers.verify', $provider) }}">
                        @csrf
                        <label><input type="checkbox" name="confirmed_authorized" value="1" required style="width:auto"> I have checked the provider's authorization evidence.</label>
                        <label>Verification reference</label>
                        <input name="verification_reference" required maxlength="190">
                        <label>Verification expiry (optional)</label>
                        <input name="authorization_expires_at" type="date">
                        <button type="submit">Verify provider</button>
                    </form>
                @endif
                @if ($provider->is_active)
                    <form method="POST" action="{{ route('admin.catalogue.providers.disable', $provider) }}">@csrf<button type="submit">Disable provider</button></form>
                @endif
            </li>
        @empty<li>No providers yet.</li>@endforelse
    </ul>
    <form method="POST" action="{{ route('admin.catalogue.providers.store') }}">
        @csrf
        <label for="provider_name">Provider name</label>
        <input id="provider_name" name="name" required maxlength="160">
        <label for="provider_slug">Slug</label>
        <input id="provider_slug" name="slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*">
        <label for="provider_email">Contact email (optional)</label>
        <input id="provider_email" name="contact_email" type="email">
        <button type="submit">Add unverified provider</button>
    </form>

    <h2>Service offerings</h2>
    <ul>@forelse ($offerings as $offering)<li>{{ $offering->name }} — {{ $offering->status }} — {{ $offering->currency }} {{ number_format((float) $offering->price, 2) }}</li>@empty<li>No offerings yet.</li>@endforelse</ul>
    <form method="POST" action="{{ route('admin.catalogue.offerings.store') }}">
        @csrf
        <label for="offering_name">Service name</label>
        <input id="offering_name" name="name" required maxlength="160">
        <label for="offering_slug">Slug</label>
        <input id="offering_slug" name="slug" required pattern="[a-z0-9]+(-[a-z0-9]+)*">
        <label for="offering_category">Category</label>
        <select id="offering_category" name="service_category_id" required>
            @foreach ($categories->where('is_active', true) as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
        </select>
        <label for="offering_provider">Provider</label>
        <select id="offering_provider" name="service_provider_id" required>
            @foreach ($providers as $provider)<option value="{{ $provider->id }}">{{ $provider->name }}{{ $provider->isAuthorizedForPublication() ? ' (verified)' : ' (unverified)' }}</option>@endforeach
        </select>
        <label for="offering_description">Description</label>
        <textarea id="offering_description" name="description" required maxlength="20000"></textarea>
        <label for="offering_price">Price</label>
        <input id="offering_price" name="price" type="number" min="0" step="0.01" required>
        <label for="offering_currency">Currency (ISO 4217)</label>
        <input id="offering_currency" name="currency" value="GBP" minlength="3" maxlength="3" pattern="[A-Z]{3}" required>
        <label for="turnaround_min_hours">Minimum turnaround (hours)</label>
        <input id="turnaround_min_hours" name="turnaround_min_hours" type="number" min="0" max="8760">
        <label for="turnaround_max_hours">Maximum turnaround (hours)</label>
        <input id="turnaround_max_hours" name="turnaround_max_hours" type="number" min="0" max="8760">
        <label for="offering_status">Status</label>
        <select id="offering_status" name="status" required><option value="draft">Draft</option><option value="published">Published</option><option value="paused">Paused</option></select>
        <p>Customer authorization is mandatory for every offering.</p>
        <button type="submit">Save service offering</button>
    </form>
    <div class="links"><a href="{{ route('admin.home') }}">Back to administration</a><a href="{{ route('services.index') }}">View public catalogue</a></div>
@endsection
