<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\StoreCustomerOrderRequest;
use App\Models\AuditEvent;
use App\Models\Order;
use App\Models\ServiceOffering;
use App\Notifications\OrderSubmittedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class CustomerOrderController extends Controller
{
    private const AUTHORIZATION_STATEMENT_VERSION = 'device-owner-authority-v1';

    public function index(Request $request): View
    {
        $orders = Order::query()
            ->where('customer_id', $request->user()->getKey())
            ->latest()
            ->paginate(15);

        return view('orders.index', compact('orders'));
    }

    public function create(string $slug): View
    {
        $offering = ServiceOffering::query()
            ->publiclyVisible()
            ->with(['category', 'provider'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('orders.create', compact('offering'));
    }

    public function store(StoreCustomerOrderRequest $request, string $slug): RedirectResponse
    {
        $offering = ServiceOffering::query()
            ->publiclyVisible()
            ->with('provider')
            ->where('slug', $slug)
            ->firstOrFail();

        $data = $request->validated();

        $order = DB::transaction(function () use ($request, $offering, $data): Order {
            $order = Order::query()->create([
                'order_number' => 'DSP-'.Str::upper((string) Str::ulid()),
                'customer_id' => $request->user()->getKey(),
                'service_offering_id' => $offering->getKey(),
                'service_provider_id' => $offering->service_provider_id,
                'service_name_snapshot' => $offering->name,
                'provider_name_snapshot' => $offering->provider->name,
                'price_snapshot' => $offering->price,
                'currency_snapshot' => $offering->currency,
                'status' => OrderStatus::Submitted,
                'device_make' => $data['device_make'] ?? null,
                'device_model' => $data['device_model'] ?? null,
                'customer_notes' => $data['customer_notes'] ?? null,
                'authorized_by_owner' => true,
                'authorization_statement_version' => self::AUTHORIZATION_STATEMENT_VERSION,
                'authorized_at' => now(),
            ]);

            $order->statusHistory()->create([
                'changed_by' => $request->user()->getKey(),
                'from_status' => null,
                'to_status' => OrderStatus::Submitted->value,
                'note' => 'Order submitted by customer.',
                'customer_visible' => true,
                'changed_at' => now(),
            ]);

            AuditEvent::query()->create([
                'event_key' => 'order.submitted',
                'actor_type' => $request->user()::class,
                'actor_id' => $request->user()->getKey(),
                'subject_type' => Order::class,
                'subject_id' => $order->getKey(),
                'metadata' => [
                    'order_number' => $order->order_number,
                    'service_slug' => $offering->slug,
                ],
                'occurred_at' => now(),
            ]);

            return $order;
        });

        try {
            $order->customer->notify(new OrderSubmittedNotification($order));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()->route('orders.show', $order);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->getKey(), 404);

        $order->load(['offering', 'statusHistory' => fn ($query) => $query->where('customer_visible', true)]);

        return view('orders.show', compact('order'));
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->getKey(), 404);
        abort_unless(in_array($order->status, [OrderStatus::Submitted, OrderStatus::UnderReview], true), 409);

        app(\App\Services\OrderWorkflow::class)->transition(
            $order,
            OrderStatus::Cancelled,
            $request->user(),
            'Cancelled by customer.',
            true,
        );

        return redirect()->route('orders.show', $order)->with('status', 'Your order has been cancelled.');
    }
}
