<?php

namespace Tests\Feature;

use App\Enums\LicenseStatus;
use App\Models\AuditEvent;
use App\Models\LicenseActivation;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SoftwareLicense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LicenseAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_access_license_administration(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer)
            ->withSession(['auth.session_version' => $customer->session_version])
            ->get('/admin/licenses')
            ->assertForbidden();
    }

    public function test_administrator_can_suspend_revoke_and_deactivate_installations_with_audit_events(): void
    {
        $admin = User::factory()->create();
        $role = Role::query()->create(['name' => 'Administrator', 'slug' => 'administrator']);
        $adminAccess = Permission::query()->create(['name' => 'Access administration', 'slug' => 'admin.access']);
        $permission = Permission::query()->create(['name' => 'Manage software licences', 'slug' => 'licenses.manage']);
        $role->permissions()->attach([$adminAccess->getKey(), $permission->getKey()]);
        $admin->roles()->attach($role);

        $license = SoftwareLicense::query()->create([
            'license_id' => (string) Str::ulid(),
            'license_key_hash' => hash('sha256', Str::random(40)),
            'key_prefix' => 'DUS-TEST',
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.test',
            'plan_code' => 'standard',
            'status' => LicenseStatus::Active,
            'starts_at' => now()->subDay(),
            'expires_at' => null,
            'max_installations' => 2,
            'features' => ['catalogue'],
            'signed_payload' => ['license_id' => (string) Str::ulid()],
            'signature' => 'test-signature',
            'key_id' => 'test-key',
            'issued_at' => now(),
        ]);

        $activation = LicenseActivation::query()->create([
            'activation_id' => (string) Str::ulid(),
            'software_license_id' => $license->getKey(),
            'installation_fingerprint_hash' => hash('sha256', Str::random(48)),
            'installation_name' => 'Test server',
            'activation_secret_hash' => hash('sha256', Str::random(64)),
            'status' => 'active',
            'activated_at' => now(),
            'last_seen_at' => now(),
        ]);

        $this->actingAs($admin)
            ->withSession(['auth.session_version' => $admin->session_version])
            ->get('/admin/licenses')
            ->assertOk()
            ->assertSee('Test Customer');

        $this->post(route('admin.licenses.suspend', $license), ['reason' => 'Customer requested hold'])
            ->assertRedirect();
        $this->assertDatabaseHas('software_licenses', [
            'id' => $license->getKey(),
            'status' => LicenseStatus::Suspended->value,
        ]);

        $this->post(route('admin.licenses.revoke', $license), ['reason' => 'Confirmed fraudulent issuance'])
            ->assertRedirect();
        $this->assertDatabaseHas('software_licenses', [
            'id' => $license->getKey(),
            'status' => LicenseStatus::Revoked->value,
            'revocation_reason' => 'Confirmed fraudulent issuance',
        ]);
        $this->assertDatabaseHas('license_activations', [
            'id' => $activation->getKey(),
            'status' => 'revoked',
        ]);

        $this->assertSame(2, AuditEvent::query()
            ->whereIn('event_key', ['licensing.license.suspended', 'licensing.license.revoked'])
            ->count());
    }

    public function test_administrator_can_deactivate_one_installation_for_transfer(): void
    {
        $admin = User::factory()->create();
        $role = Role::query()->create(['name' => 'Administrator', 'slug' => 'administrator']);
        $adminAccess = Permission::query()->create(['name' => 'Access administration', 'slug' => 'admin.access']);
        $permission = Permission::query()->create(['name' => 'Manage software licences', 'slug' => 'licenses.manage']);
        $role->permissions()->attach([$adminAccess->getKey(), $permission->getKey()]);
        $admin->roles()->attach($role);

        $license = SoftwareLicense::query()->create([
            'license_id' => (string) Str::ulid(),
            'license_key_hash' => hash('sha256', Str::random(40)),
            'key_prefix' => 'DUS-TEST',
            'customer_name' => 'Transfer Customer',
            'customer_email' => 'transfer@example.test',
            'plan_code' => 'standard',
            'status' => LicenseStatus::Active,
            'starts_at' => now()->subDay(),
            'features' => [],
            'signed_payload' => ['license_id' => (string) Str::ulid()],
            'signature' => 'test-signature',
            'key_id' => 'test-key',
            'issued_at' => now(),
        ]);
        $activation = LicenseActivation::query()->create([
            'activation_id' => (string) Str::ulid(),
            'software_license_id' => $license->getKey(),
            'installation_fingerprint_hash' => hash('sha256', Str::random(48)),
            'activation_secret_hash' => hash('sha256', Str::random(64)),
            'status' => 'active',
            'activated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->withSession(['auth.session_version' => $admin->session_version])
            ->post(route('admin.licenses.activations.deactivate', $activation), ['reason' => 'Customer moved to new server'])
            ->assertRedirect();

        $this->assertDatabaseHas('license_activations', [
            'id' => $activation->getKey(),
            'status' => 'deactivated',
        ]);
        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'licensing.activation.admin_deactivated',
            'subject_id' => $activation->getKey(),
        ]);
    }
}
