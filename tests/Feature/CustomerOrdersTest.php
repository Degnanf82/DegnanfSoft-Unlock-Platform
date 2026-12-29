<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\AuditEvent;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ServiceCategory;
use App\Models\ServiceOffering;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Notifications\OrderStatusUpdatedNotification;
use App\Notifications\OrderSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_place_order_with_owner_authority_and_price_snapshot(): void
    {
        $customer = User::factory()->create();
        $offering = $this->publishedOffering();

        $response = $this->actingAs($customer)->withSession(['auth.session_version' => $customer->session_version])
            ->post(route('orders.store', $offering->slug), [
                'authorized_by_owner' => '1',
                'device_make' => 'Samsung',
                'device_model' => 'Galaxy Test',
                'customer_notes' => 'Please contact me before any additional work.',
            ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame('29.99', $order->price_snapshot);
        $this->assertSame('GBP', $order->currency_snapshot);
        $this->assertTrue($order->authorized_by_owner);
        $this->assertSame('device-owner-authority-v1', $order->authorization_statement_version);
        $this->assertSame(OrderStatus::Submitted, $order->status);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'to_status' => 'submitted',
            'customer_visible' => true,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'event_key' => 'order.submitted',
            'subject_id' => $order->id,
        ]);

        $offering->update(['price' => '99.00']);
        $this->assertSame('29.99', $order->fresh()->price_snapshot);
    }

    public function test_customer_receives_order_email_without_device_identifiers_or_notes(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $offering = $this->publishedOffering();

        $this->actingAs($customer)->withSession(['auth.session_version' => $customer->session_version])
            ->post(route('orders.store', $offering->slug), [
                'authorized_by_owner' => '1',
                'device_make' => 'Samsung',
                'device_model' => 'Private Model Name',
                'customer_notes' => 'Private customer note.',
            ])->assertRedirect();

        Notification::assertSentTo($customer, OrderSubmittedNotification::class, function ($notification) use ($customer): bool {
            $mail = $notification->toMail($customer);
            $body = implode(' ', $mail->introLines);

            return ! str_contains($body, 'Private Model Name')
                && ! str_contains($body, 'Private customer note.')
                && ! str_contains($body, 'IMEI');
        });
    }

    public function test_order_cannot_be_created_without_explicit_owner_authority(): void
    {
        $customer = User::factory()->create();
        $offering = $this->publishedOffering();

        $this->actingAs($customer)->withSession(['auth.session_version' => $customer->session_version])
            ->post(route('orders.store', $offering->slug), [
                'device_make' => 'Samsung',
                'device_model' => 'Galaxy Test',
            ])
            ->assertSessionHasErrors('authorized_by_owner');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_cannot_order_unpublished_or_unverified_services(): void
    {
        $customer = User::factory()->create();
        $draft = $this->publishedOffering(status: 'draft');

        $this->actingAs($customer)->withSession(['auth.session_version' => $customer->session_version])
            ->get(route('orders.create', $draft->slug))->assertNotFound();

        $this->post(route('orders.store', $draft->slug), ['authorized_by_owner' => '1'])->assertNotFound();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $order = $this->createOrder($owner);

        $this->actingAs($other)->withSession(['auth.session_version' => $other->session_version])
            ->get(route('orders.show', $order))->assertNotFound();
    }

    public function test_customer_can_cancel_only_early_orders(): void
    {
        $customer = User::factory()->create();
        $earlyOrder = $this->createOrder($customer);

        $this->actingAs($customer)->withSession(['auth.session_version' => $customer->session_version])
            ->post(route('orders.cancel', $earlyOrder))->assertRedirect(route('orders.show', $earlyOrder));

        $this->assertSame(OrderStatus::Cancelled, $earlyOrder->fresh()->status);

        $acceptedOrder = $this->createOrder($customer, OrderStatus::Accepted);
        $this->actingAs($customer)->withSession(['auth.session_version' => $customer->session_version])
            ->post(route('orders.cancel', $acceptedOrder))->assertStatus(409);

        $this->assertSame(OrderStatus::Accepted, $acceptedOrder->fresh()->status);
    }

    public function test_staff_transitions_are_validated_and_internal_notes_are_hidden_from_customer(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $staff = $this->orderManager();
        $order = $this->createOrder($customer);

        $this->actingAs($staff)->withSession(['auth.session_version' => $staff->session_version])
            ->post(route('staff.orders.status', $order), [
                'status' => 'completed',
                'note' => 'Attempt invalid direct transition.',
            ])->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Submitted, $order->fresh()->status);

        $this->actingAs($staff)->withSession(['auth.session_version' => $staff->session_version])
            ->post(route('staff.orders.status', $order), [
                'status' => 'under_review',
                'note' => 'Internal risk review note.',
                'customer_visible' => false,
            ])->assertRedirect();

        Notification::assertNotSentTo($customer, OrderStatusUpdatedNotification::class);

        $this->actingAs($customer)->withSession(['auth.session_version' => $customer->session_version])
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Internal risk review note.');

        $this->actingAs($staff)->withSession(['auth.session_version' => $staff->session_version])
            ->post(route('staff.orders.status', $order), [
                'status' => 'accepted',
                'note' => 'Your order has been accepted.',
                'customer_visible' => true,
            ])->assertRedirect();

        Notification::assertSentTo($customer, OrderStatusUpdatedNotification::class);

        $this->actingAs($customer)->withSession(['auth.session_version' => $customer->session_version])
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Your order has been accepted.');

        $this->assertSame(3, $order->statusHistory()->count());
        $this->assertSame(2, AuditEvent::query()->where('event_key', 'order.status.changed')->count());
    }

    private function orderManager(): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create(['name' => 'Order manager', 'slug' => 'order-manager']);
        $permission = Permission::query()->create(['name' => 'Manage orders', 'slug' => 'orders.manage']);
        $role->permissions()->attach($permission);
        $user->roles()->attach($role);

        return $user;
    }

    private function publishedOffering(string $status = 'published'): ServiceOffering
    {
        $suffix = Str::lower(Str::random(6));
        $category = ServiceCategory::query()->create([
            'name' => 'Carrier network services',
            'slug' => 'carrier-network-services-'.$suffix,
            'is_active' => true,
        ]);
        $provider = ServiceProvider::query()->create([
            'name' => 'Authorized provider',
            'slug' => 'authorized-provider-'.$suffix,
            'is_active' => true,
            'authorization_verified_at' => now(),
        ]);

        return ServiceOffering::query()->create([
            'service_category_id' => $category->id,
            'service_provider_id' => $provider->id,
            'name' => 'Authorized network service',
            'slug' => 'authorized-network-service-'.$status.'-'.$suffix,
            'description' => 'A lawful service requiring owner authority.',
            'price' => '29.99',
            'currency' => 'GBP',
            'requires_customer_authorization' => true,
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);
    }

    private function createOrder(User $customer, OrderStatus $status = OrderStatus::Submitted): Order
    {
        $offering = $this->publishedOffering();

        $order = Order::query()->create([
            'order_number' => 'DSP-'.Str::upper((string) Str::ulid()),
            'customer_id' => $customer->id,
            'service_offering_id' => $offering->id,
            'service_provider_id' => $offering->service_provider_id,
            'service_name_snapshot' => $offering->name,
            'provider_name_snapshot' => 'Authorized provider',
            'price_snapshot' => $offering->price,
            'currency_snapshot' => $offering->currency,
            'status' => $status,
            'authorized_by_owner' => true,
            'authorization_statement_version' => 'device-owner-authority-v1',
            'authorized_at' => now(),
        ]);

        $order->statusHistory()->create([
            'changed_by' => $customer->id,
            'from_status' => null,
            'to_status' => $status->value,
            'note' => 'Order submitted for test.',
            'customer_visible' => true,
            'changed_at' => now(),
        ]);

        return $order;
    }
}
