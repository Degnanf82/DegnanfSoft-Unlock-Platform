@extends('layouts.auth')

@section('title', 'Software licences')

@section('content')
    <h1>Software licences</h1>
    <p>Administrative actions are recorded in the audit log. Revocation is permanent in this interface.</p>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @forelse ($licenses as $license)
        <section class="card" style="margin: 1rem 0; padding: 1rem;">
            <h2>{{ $license->customer_name }} — {{ $license->plan_code }}</h2>
            <p>Reference: <code>{{ $license->license_id }}</code></p>
            <p>Email: {{ $license->customer_email }} · Key prefix: <code>{{ $license->key_prefix }}</code></p>
            <p>Status: <strong>{{ $license->status->value }}</strong> · Active installations: {{ $license->active_activations_count }} / {{ $license->max_installations ?? 'Unlimited' }}</p>
            <p>Issued: {{ $license->issued_at?->toDayDateTimeString() }} · Expires: {{ $license->expires_at?->toDayDateTimeString() ?? 'No expiry configured' }}</p>

            @if ($license->status === \\App\\Enums\\LicenseStatus::Active)
                <form method="POST" action="{{ route('admin.licenses.suspend', $license) }}" style="margin: .5rem 0;">
                    @csrf
                    <label>Reason <input name="reason" maxlength="255" minlength="5" required></label>
                    <button type="submit">Suspend</button>
                </form>
            @endif

            @if ($license->status !== \\App\\Enums\\LicenseStatus::Revoked)
                <form method="POST" action="{{ route('admin.licenses.revoke', $license) }}" style="margin: .5rem 0;">
                    @csrf
                    <label>Reason <input name="reason" maxlength="255" minlength="5" required></label>
                    <button type="submit">Revoke permanently</button>
                </form>
            @endif

            @if ($license->activations->isNotEmpty())
                <h3>Installations</h3>
                @foreach ($license->activations()->orderByDesc('activated_at')->get() as $activation)
                    <p>{{ $activation->installation_name ?: 'Unnamed installation' }} · {{ $activation->status }} · Last seen: {{ $activation->last_seen_at?->toDayDateTimeString() ?? 'Never' }}</p>
                    @if ($activation->status === 'active')
                        <form method="POST" action="{{ route('admin.licenses.activations.deactivate', $activation) }}">
                            @csrf
                            <label>Transfer/deactivation reason <input name="reason" maxlength="255" minlength="5" required></label>
                            <button type="submit">Deactivate installation</button>
                        </form>
                    @endif
                @endforeach
            @endif
        </section>
    @empty
        <p>No licences have been issued yet.</p>
    @endforelse

    {{ $licenses->links() }}
    <p><a href="{{ route('admin.home') }}">Back to administration</a></p>
@endsection
