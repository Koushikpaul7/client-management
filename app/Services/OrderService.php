<?php

namespace App\Services;

use App\Models\CustomField;
use App\Models\Order;
use App\Models\OrderCustomValue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;

class OrderService
{
    /**
     * Recalculate and update the order status based on billing cycle and expiry date.
     */
    public function recalculateStatus(Order $order): Order
    {
        if ($order->status === 'cancelled' || $order->status === 'suspended') {
            return $order;
        }

        if ($order->billing_cycle === 'one_time') {
            if ($order->status !== 'suspended') {
                $order->update(['status' => 'active']);
            }

            return $order;
        }

        if (! $order->expiry_date) {
            $order->update(['status' => 'active']);

            return $order;
        }

        $today = Carbon::today();
        $expiry = Carbon::parse($order->expiry_date)->startOfDay();

        if ($expiry->isPast() && ! $expiry->isToday()) {
            $daysPast = $expiry->diffInDays($today);

            if ($daysPast > 7) {
                $newStatus = 'suspended';
            } else {
                $newStatus = 'expired';
            }
        } else {
            $daysRemaining = $today->diffInDays($expiry);

            if ($daysRemaining <= 30) {
                $newStatus = 'expiring_soon';
            } else {
                $newStatus = 'active';
            }
        }

        if ($order->status !== $newStatus) {
            $order->update(['status' => $newStatus]);
        }

        return $order;
    }

    /**
     * Recalculate statuses for all non-cancelled orders.
     */
    public function recalculateAllOrders(): void
    {
        Order::where('status', '!=', 'cancelled')->get()->each(function (Order $order) {
            $this->recalculateStatus($order);
        });
    }

    /**
     * Manually toggle an order's status between active and suspended.
     */
    public function toggleStatus(Order $order): Order
    {
        $newStatus = $order->status === 'suspended' ? 'active' : 'suspended';
        $order->update(['status' => $newStatus]);

        return $order;
    }

    /**
     * Renew an expiring or expired recurring order by extending its expiry date and resetting status to active.
     */
    public function renewOrder(Order $order): Order
    {
        if ($order->billing_cycle === 'one_time') {
            $order->update(['status' => 'active']);

            return $order;
        }

        $baseDate = ($order->expiry_date && Carbon::parse($order->expiry_date)->isFuture())
            ? Carbon::parse($order->expiry_date)
            : Carbon::today();

        if ($order->billing_cycle === 'yearly') {
            $newExpiry = $baseDate->copy()->addYear();
        } else {
            $newExpiry = $baseDate->copy()->addMonth();
        }

        $order->update([
            'expiry_date' => $newExpiry,
            'status' => 'active',
        ]);

        return $order;
    }

    /**
     * Revert an order's expiry date back by one billing cycle (e.g. when payment is voided)
     * and recalculate its status.
     */
    public function revertOrderRenewal(Order $order): Order
    {
        if ($order->billing_cycle === 'one_time' || ! $order->expiry_date) {
            return $order;
        }

        $currentExpiry = Carbon::parse($order->expiry_date);

        if ($order->billing_cycle === 'yearly') {
            $newExpiry = $currentExpiry->copy()->subYear();
        } else {
            $newExpiry = $currentExpiry->copy()->subMonth();
        }

        $order->update(['expiry_date' => $newExpiry]);

        return $this->recalculateStatus($order);
    }

    /**
     * Save dynamic custom values for an order.
     *
     * @param  array<int, mixed>  $customValues  Map of custom_field_id => value
     */
    public function saveCustomValues(Order $order, array $customValues): void
    {
        foreach ($customValues as $fieldId => $rawValue) {
            $customField = CustomField::find($fieldId);
            if (! $customField) {
                continue;
            }

            $valueToStore = $rawValue;
            if ($customField->field_type === 'encrypted_password' && ! empty($rawValue)) {
                $valueToStore = Crypt::encryptString($rawValue);
            }

            OrderCustomValue::updateOrCreate(
                [
                    'order_id' => $order->id,
                    'custom_field_id' => $customField->id,
                ],
                [
                    'value' => $valueToStore,
                ]
            );
        }
    }
}
