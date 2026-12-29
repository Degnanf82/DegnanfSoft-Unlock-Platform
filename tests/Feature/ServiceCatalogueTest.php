<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\ServiceCategory;
use App\Models\ServiceOffering;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalogue_only_shows_published_services_from_verified_active_providers(): void
    {
        $visible = $this->makeOffering('visible-service');
        $draft = $this->makeOffering('draft-service', status: 'draft');
        $expired = $this->makeOffering('expired-provider-service', providerExpiry: now()->subDay());
        $inactiveCategory = $this->makeOffering('inactive-category-service', categoryActive: false);
        $unverified = $this->makeOffering('unverified-provider-service', providerVerified: false);

        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee($visible->name)
            ->assertDontSee($draft->name)
            ->assertDontSee($expired->name)
            ->assertDontSee($inactiveCategory->name)
            ->assertDontSee($unverified->name);

        $this->get(route('services.show', $visible->slug))->assertOk()->assertSee($visible->name);
        $this->get(route('services.show', $draft->slug))->assertNotFound();
        $this->get(route('services.show', $expired->slug))->assertNotFound();
    }

    public function test_catalogue_management_requires_explicit_permission(): void
    {
        $this->get(route('admin.catalogue.index'))->assertRedirect(route('login'));

        $customer = User::factory()->create();
        $this->actingAs($customer)->withSession(['auth.session_version' => $customer->session_version])
            ->get(route('admin.catalogue.index'))->assertForbidden();

        $admin = $this->catalogueAdmin();
        $this->actingAs($admin)->withSession(['auth.session_version' => $admin->session_version])
            ->get(route('admin.catalogue.index'))->assertOk();
    }

    public function test_provider_is_unpublished_until_authorization_is_confirmed_by_admin(): void
    {
        $admin = $this->catalogueAdmin();
        $provider = ServiceProvider::query()->create([
            'name' => 'Legitimate Service Partner',
            'slug' => 'legitimate-service-partner',
            'is_active' => false,
        ]);

        $this->actingAs($admin)->withSession(['auth.session_version' => $admin->session_version])
            ->post(route('admin.catalogue.providers.verify', $provider), [
                'confirmed_authorized' => '1',
                'verification_reference' => 'AUTH-REVIEW-2026-001',
                'authorization_expires_at' => now()->addYear()->toDateString(),
            ])->assertRedirect();

        $this->assertTrue($provider->fresh()->isAuthorizedForPublication());
    }

    public function test_published_offering_requires_a_currently_verified_provider(): void
    {
        $admin = $this->catalogueAdmin();
        $category = ServiceCategory::query()->create([
            'name' => 'Carrier services',
            'slug' => 'carrier-services',
            'is_active' => true,
        ]);
        $provider = ServiceProvider::query()->create([
            'name' => 'Pending Partner',
            'slug' => 'pending-partner',
            'is_active' => false,
        ]);

        $this->actingAs($admin)->withSession(['auth.session_version' => $admin->session_version])
            ->post(route('admin.catalogue.offerings.store'), [
                'service_category_id' => $category->id,
                'service_provider_id' => $provider->id,
                'name' => 'Pending publication',
                'slug' => 'pending-publication',
                'description' => 'A lawful service description.',
                'price' => '19.99',
                'currency' => 'GBP',
                'status' => 'published',
                'requires_customer_authorization' => false,
            ])
            ->assertSessionHasErrors('service_provider_id');

        $this->assertDatabaseMissing('service_offerings', ['slug' => 'pending-publication']);
    }

    public function test_new_provider_starts_inactive_even_if_request_tries_to_activate_it(): void
    {
        $admin = $this->catalogueAdmin();

        $this->actingAs($admin)->withSession(['auth.session_version' => $admin->session_version])
            ->post(route('admin.catalogue.providers.store'), [
                'name' => 'New Provider',
                'slug' => 'new-provider',
                'contact_email' => 'provider@example.test',
                'is_active' => true,
                'authorization_verified_at' => now()->toDateTimeString(),
            ])->assertRedirect();

        $this->assertDatabaseHas('service_providers', [
            'slug' => 'new-provider',
            'is_active' => false,
            'authorization_verified_at' => null,
        ]);
    }

    public function test_published_offering_always_requires_customer_authorization(): void
    {
        $admin = $this->catalogueAdmin();
        $category = ServiceCategory::query()->create([
            'name' => 'Authorized diagnostics',
            'slug' => 'authorized-diagnostics',
            'is_active' => true,
        ]);
        $provider = ServiceProvider::query()->create([
            'name' => 'Verified Partner',
            'slug' => 'verified-partner',
            'is_active' => true,
            'authorization_verified_at' => now(),
        ]);

        $this->actingAs($admin)->withSession(['auth.session_version' => $admin->session_version])
            ->post(route('admin.catalogue.offerings.store'), [
                'service_category_id' => $category->id,
                'service_provider_id' => $provider->id,
                'name' => 'Authorized diagnostic',
                'slug' => 'authorized-diagnostic',
                'description' => 'A lawful diagnostic service.',
                'price' => '25.00',
                'currency' => 'GBP',
                'turnaround_min_hours' => 12,
                'turnaround_max_hours' => 48,
                'status' => 'published',
                'requires_customer_authorization' => false,
            ])->assertRedirect();

        $this->assertDatabaseHas('service_offerings', [
            'slug' => 'authorized-diagnostic',
            'requires_customer_authorization' => true,
            'status' => 'published',
        ]);
    }

    public function test_offering_input_validates_price_currency_and_turnaround(): void
    {
        $admin = $this->catalogueAdmin();
        $category = ServiceCategory::query()->create([
            'name' => 'Device diagnostics',
            'slug' => 'device-diagnostics',
            'is_active' => true,
        ]);
        $provider = ServiceProvider::query()->create([
            'name' => 'Unverified Partner',
            'slug' => 'unverified-partner',
            'is_active' => false,
        ]);

        $this->actingAs($admin)->withSession(['auth.session_version' => $admin->session_version])
            ->post(route('admin.catalogue.offerings.store'), [
                'service_category_id' => $category->id,
                'service_provider_id' => $provider->id,
                'name' => 'Invalid test offering',
                'slug' => 'invalid-test-offering',
                'description' => 'A test service description.',
                'price' => '-5',
                'currency' => 'gbp',
                'turnaround_min_hours' => 48,
                'turnaround_max_hours' => 24,
                'status' => 'draft',
            ])
            ->assertSessionHasErrors(['price', 'currency', 'turnaround_max_hours']);
    }

    private function catalogueAdmin(): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create(['name' => 'Catalogue administrator', 'slug' => 'catalogue-administrator']);
        $permission = Permission::query()->create(['name' => 'Manage catalogue', 'slug' => 'catalogue.manage']);
        $adminPermission = Permission::query()->create(['name' => 'Access administration', 'slug' => 'admin.access']);
        $role->permissions()->attach([$permission->id, $adminPermission->id]);
        $user->roles()->attach($role);

        return $user;
    }

    private function makeOffering(
        string $slug,
        string $status = 'published',
        bool $categoryActive = true,
        bool $providerVerified = true,
        mixed $providerExpiry = null,
    ): ServiceOffering {
        $category = ServiceCategory::query()->create([
            'name' => 'Category '.$slug,
            'slug' => 'category-'.$slug,
            'is_active' => $categoryActive,
        ]);

        $provider = ServiceProvider::query()->create([
            'name' => 'Provider '.$slug,
            'slug' => 'provider-'.$slug,
            'is_active' => true,
            'authorization_verified_at' => $providerVerified ? now()->subDay() : null,
            'authorization_expires_at' => $providerExpiry,
        ]);

        return ServiceOffering::query()->create([
            'service_category_id' => $category->id,
            'service_provider_id' => $provider->id,
            'name' => 'Service '.$slug,
            'slug' => $slug,
            'description' => 'A lawful service requiring device-owner authorization.',
            'price' => '29.99',
            'currency' => 'GBP',
            'turnaround_min_hours' => 24,
            'turnaround_max_hours' => 72,
            'requires_customer_authorization' => true,
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);
    }
}
