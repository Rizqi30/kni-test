<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use DomainException;

class OrderStateMachine
{
    /**
     * @var array<string, list<OrderStatus>>
     */
    private const TRANSITIONS = [
        OrderStatus::DRAFT->value => [
            OrderStatus::CONFIRMED,
            OrderStatus::CANCELLED,
        ],
        OrderStatus::CONFIRMED->value => [
            OrderStatus::PARTIALLY_SHIPPED,
            OrderStatus::COMPLETED,
            OrderStatus::CANCELLED,
        ],
        OrderStatus::PARTIALLY_SHIPPED->value => [
            OrderStatus::COMPLETED,
        ],
        OrderStatus::COMPLETED->value => [],
        OrderStatus::CANCELLED->value => [],
    ];

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from->value] ?? [], true);
    }

    public function transition(Order $order, OrderStatus $to): Order
    {
        if (! $this->canTransition($order->status, $to)) {
            throw new DomainException(
                "Invalid order status transition from {$order->status->value} to {$to->value}."
            );
        }

        $order->update(['status' => $to]);

        return $order;
    }
}
