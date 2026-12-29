@extends('layouts.auth')

@section('title', 'Place order')

@section('content')
    <h1>Place order</h1>
    <h2>{{ $offering->name }}</h2>
    <p>{{ $offering->currency }} {{ number_format((float) $offering->price, 2) }}</p>
    <p>{{ $offering->description }}</p>
    @if ($errors->any()) <div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <form method="POST" action="{{ route('orders.store', $offering->slug) }}">
        @csrf
        <label for="device_make">Device make (optional)</label>
        <input id="device_make" name="device_make" value="{{ old('device_make') }}" maxlength="80">
        <label for="device_model">Device model (optional)</label>
        <input id="device_model" name="device_model" value="{{ old('device_model') }}" maxlength="120">
        <label for="customer_notes">Additional details (optional)</label>
        <textarea id="customer_notes" name="customer_notes" rows="4" maxlength="2000">{{ old('customer_notes') }}</textarea>
        <label><input type="checkbox" name="authorized_by_owner" value="1" required style="width:auto" @checked(old('authorized_by_owner'))> I confirm that I own this device or have explicit permission from its owner to request this service.</label>
        <p>We only collect basic device make/model at this stage. Do not enter passwords, account credentials or unnecessary personal information.</p>
        <button type="submit">Submit order</button>
    </form>
    <div class="links"><a href="{{ route('services.show', $offering->slug) }}">Back to service</a></div>
@endsection
