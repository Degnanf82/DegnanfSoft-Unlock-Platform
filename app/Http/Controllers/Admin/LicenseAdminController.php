<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Enums\\LicenseStatus;
use App\\Http\\Controllers\\Controller;
use App\\Models\\AuditEvent;
use App\\Models\\LicenseActivation;
use App\\Models\\SoftwareLicense;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\View\\View;

class LicenseAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.licenses.index', [
            'licenses' => SoftwareLicense::query()
                ->withCount(['activations as active_activations_count' => fn ($query) => $query->where('status', 'active')])
                ->latest('issued_at')
                ->paginate(25),
        ]);
    }

    public function suspend(Request $request, SoftwareLicense $license): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);

        $license->getConnection()->transaction(function () use ($request, $license, $data): void {
            $locked = SoftwareLicense::query()->whereKey($license->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === LicenseStatus::Active, 409, 'Only active licenses can be suspended.');
            $locked->update(['status' => LicenseStatus::Suspended]);
            $this->audit($request, 'licensing.license.suspended', $locked, ['reason' => $data['reason']]);
        });

        return back()->with('status', 'License suspended. Existing activations can no longer pass heartbeat validation.');
    }

    public function revoke(Request $request, SoftwareLicense $license): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);

        $license->getConnection()->transaction(function () use ($request, $license, $data): void {
            $locked = SoftwareLicense::query()->whereKey($license->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($locked->status !== LicenseStatus::Revoked, 409, 'This license is already revoked.');
            $locked->update([
                'status' => LicenseStatus::Revoked,
                'revoked_at' => now(),
                'revocation_reason' => $data['reason'],
            ]);
            $locked->activations()->where('status', 'active')->update([
                'status' => 'revoked',
                'deactivated_at' => now(),
            ]);
            $this->audit($request, 'licensing.license.revoked', $locked, [
                'reason' => $data['reason'],
                'activations_revoked' => $locked->activations()->where('status', 'revoked')->count(),
            ]);
        });

        return back()->with('status', 'License revoked and active installations disabled.');
    }

    public function deactivateInstallation(Request $request, LicenseActivation $activation): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);

        $activation->getConnection()->transaction(function () use ($request, $activation, $data): void {
            $locked = LicenseActivation::query()->whereKey($activation->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'active', 409, 'This installation is not active.');
            $locked->update(['status' => 'deactivated', 'deactivated_at' => now()]);
            $this->audit($request, 'licensing.activation.admin_deactivated', $locked, [
                'license_id' => $locked->license()->value('license_id'),
                'reason' => $data['reason'],
            ]);
        });

        return back()->with('status', 'Installation deactivated; its slot is available for a transfer.');
    }

    private function audit(Request $request, string $event, object $subject, array $metadata): void
    {
        AuditEvent::query()->create([
            'event_key' => $event,
            'actor_type' => $request->user()::class,
            'actor_id' => $request->user()->getKey(),
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);
    }
}
