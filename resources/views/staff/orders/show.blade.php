@extends('layouts.auth')

@section('title', 'Staff order '.$order->order_number)

@section('content')
    <h1>{{ $order->order_number }}</h1>
    @if (session('status')) <p class="status">{{ session('status') }}</p> @endif
    @if ($errors->any()) <div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <p>Customer: {{ $order->customer->name }} ({{ $order->customer->email }})</p>
    <p>Service: {{ $order->service_name_snapshot }} · Provider: {{ $order->provider_name_snapshot }}</p>
    <p>Price snapshot: {{ $order->currency_snapshot }} {{ number_format((float) $order->price_snapshot, 2) }}</p>
    <p>Status: {{ $order->status->label() }}</p>
    <p>Device: {{ $order->device_make }} {{ $order->device_model }}</p>
    <p>Customer notes: {{ $order->customer_notes ?: 'None' }}</p>
    <p>Owner authority confirmed: {{ $order->authorized_by_owner ? 'Yes' : 'No' }} ({{ $order->authorization_statement_version }})</p>

    <h2>Update status</h2>
    <form method="POST" action="{{ route('staff.orders.status', $order) }}">
        @csrf
        <label for="status">New status</label>
        <select id="status" name="status" required>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $order->status->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <label for="note">Update note</label>
        <textarea id="note" name="note" rows="3" maxlength="2000">{{ old('note') }}</textarea>
        <label><input type="checkbox" name="customer_visible" value="1" style="width:auto" @checked(old('customer_visible'))> Show this note to the customer</label>
        <button type="submit">Save status update</button>
    </form>

    <h2>Complete status history (staff only)</h2>
    <ul>
        @foreach ($order->statusHistory as $entry)
            <li>{{ $entry->changed_at->toDayDateTimeString() }} — {{ str($entry->to_status)->replace('_', ' ')->title() }} — {{ $entry->customer_visible ? 'customer visible' : 'internal' }}
                @if ($entry->note)<p>{{ $entry->note }}</p>@endif
            </li>
        @endforeach
    </ul>
    <div class="links"><a href="{{ route('staff.orders') }}">Back to order queue</a></div>
@endsection
