<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\AuditEvent;\nuse App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflow
{
    public function transition(
        Order $order,
        OrderStatus $next,
        User $actor,
        ?string $note = null,
        bool $customerVisible = false,
    ): Order {
        return DB::transaction(function () use ($order, $next, $actor, $note, $customerVisible): Order {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $current = $locked->status;

            if (! in_array($next, $current->allowedTransitions(), true)) {
                throw ValidationException::withMessages([
                    'status' => "The order cannot move from {$current->value} to {$next->value}.",
                ]);
            }

            $locked->status = $next;
            $locked->save();

            OrderStatusHistory::query()->create([
                'order_id' => $locked->getKey(),
                'changed_by' => $actor->getKey(),
                'from_status' => $current->value,
                'to_status' => $next->value,
                'note' => $note,
                'customer_visible' => $customerVisible,
                'changed_at' => now(),
            ]);

            AuditEvent::query()->create([
                'event_key' => 'order.status.changed',
                'actor_type' => $actor::class,
                'actor_id' => $actor->getKey(),
                'subject_type' => Order::class,
                'subject_id' => $locked->getKey(),
                'metadata' => [
                    'order_number' => $locked->order_number,
                    'from_status' => $current->value,
                    'to_status' => $next->value,
                ],
                'occurred_at' => now(),
            ]);

            return $locked->fresh();
        });
    }
}
