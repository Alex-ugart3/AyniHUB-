<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;


class OrderPolicy
{
    public function changeStatus(User $user, Order $order, string $newStatus): bool
    {
        if ($user->role === 'gestor' || in_array($order->status, Order::FINAL, true)) {
            return false;
        }

        if ($user->role === 'productor') {
            return $order->producer_id === $user->id
                && in_array($newStatus, ['confirmado', 'enviado', 'entregado', 'cancelado'], true);
        }

        // comprador
        return $order->user_id === $user->id
            && $order->status === 'pendiente'
            && $newStatus === 'cancelado';
    }
}
