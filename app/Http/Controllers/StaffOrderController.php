<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderWorkflow;
use App\Notifications\OrderStatusUpdatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffOrderController extends Controller
{
    public function index(): View
    {
        $orders = Order::query()->with('customer')->latest()->paginate(25);

        return view('staff.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'offering', 'provider', 'statusHistory.actor']);

        return view('staff.orders.show', [
            'order' => $order,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function updateStatus(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
            'customer_visible' => ['sometimes', 'boolean'],
        ]);

        $updatedOrder = $workflow->transition(
            $order,
            OrderStatus::from($data['status']),
            $request->user(),
            $data['note'] ?? null,
            (bool) ($data['customer_visible'] ?? false),
        );

        if ((bool) ($data['customer_visible'] ?? false)) {
            try {
                $updatedOrder->load('customer');
                $updatedOrder->customer->notify(new OrderStatusUpdatedNotification(
                    $updatedOrder,
                    $updatedOrder->status->label(),
                    $data['note'] ?? null,
                ));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return back()->with('status', 'Order status updated.');
    }
}
