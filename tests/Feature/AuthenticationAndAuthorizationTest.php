<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_creates_only_a_customer_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Customer One',
            'email' => 'customer@example.test',
            'password' => 'A-secure-passphrase-2026',
            'password_confirmation' => 'A-secure-passphrase-2026',
            'role' => 'administrator',
            'is_active' => true,
        ]);

        $user = User::query()->where('email', 'customer@example.test')->firstOrFail();

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->hasRole('administrator'));
        $this->assertTrue(Hash::check('A-secure-passphrase-2026', $user->password));
        $this->assertSame(1, (int) session('auth.session_version'));
    }

    public function test_administration_is_not_available_to_guests_or_customers(): void
    {
        $this->get(route('admin.home'))->assertRedirect(route('login'));

        $customer = User::factory()->create();
        $customerRole = Role::query()->create(['name' => 'Customer', 'slug' => 'customer']);
        $customer->roles()->attach($customerRole);

        $this->actingAs($customer)->withSession(['auth.session_version' => $customer->session_version])
            ->get(route('admin.home'))->assertForbidden();
    }

    public function test_user_with_explicit_admin_permission_can_access_admin_home(): void
    {
        $admin = User::factory()->create();
        $role = Role::query()->create(['name' => 'Administrator', 'slug' => 'administrator']);
        $permission = Permission::query()->create(['name' => 'Access administration', 'slug' => 'admin.access']);
        $role->permissions()->attach($permission);
        $admin->roles()->attach($role);

        $this->actingAs($admin)->withSession(['auth.session_version' => $admin->session_version])
            ->get(route('admin.home'))->assertOk();
    }

    public function test_operator_can_access_order_queue_but_not_admin_home(): void
    {
        $operator = User::factory()->create();
        $role = Role::query()->create(['name' => 'Operator', 'slug' => 'operator']);
        $permission = Permission::query()->create(['name' => 'Manage orders', 'slug' => 'orders.manage']);
        $role->permissions()->attach($permission);
        $operator->roles()->attach($role);

        $this->actingAs($operator)->withSession(['auth.session_version' => $operator->session_version])
            ->get(route('staff.orders'))->assertOk();

        $this->actingAs($operator)->withSession(['auth.session_version' => $operator->session_version])
            ->get(route('admin.home'))->assertForbidden();
    }

    public function test_admin_access_does_not_imply_settings_permission(): void
    {
        $manager = User::factory()->create();
        $role = Role::query()->create(['name' => 'Manager', 'slug' => 'manager']);
        $permission = Permission::query()->create(['name' => 'Access administration', 'slug' => 'admin.access']);
        $role->permissions()->attach($permission);
        $manager->roles()->attach($role);

        $this->actingAs($manager)->withSession(['auth.session_version' => $manager->session_version])
            ->get(route('admin.home'))->assertOk();

        $this->actingAs($manager)->withSession(['auth.session_version' => $manager->session_version])
            ->get(route('admin.settings'))->assertForbidden();
    }

    public function test_login_rejects_inactive_users_and_sets_session_version_marker(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $user->update(['is_active' => true]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame((int) $user->fresh()->session_version, (int) session('auth.session_version'));
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), [
                'email' => 'guess@example.test',
                'password' => 'incorrect-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => 'guess@example.test',
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_disabled_account_sessions_are_invalidated(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->withSession(['auth.session_version' => $user->session_version])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_stale_session_is_invalidated_after_password_change(): void
    {
        $user = User::factory()->create(['session_version' => 2]);

        $this->actingAs($user)->withSession(['auth.session_version' => 1])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_password_reset_request_does_not_disclose_unknown_accounts(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'missing@example.test'])
            ->assertSessionHas('status');

        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_increments_session_version(): void
    {
        $user = User::factory()->create();
        $token = app('auth.password.broker')->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'A-new-secure-passphrase-2026',
            'password_confirmation' => 'A-new-secure-passphrase-2026',
        ])->assertRedirect(route('login'));

        $this->assertSame(2, (int) $user->fresh()->session_version);
        $this->assertTrue(Hash::check('A-new-secure-passphrase-2026', $user->fresh()->password));
    }
}
