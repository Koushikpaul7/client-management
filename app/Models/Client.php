<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'company_name',
        'email',
        'phone',
        'billing_address',
        'status',
        'notes',
    ];

    /**
     * Scope a query to only include active clients.
     *
     * @param  Builder<Client>  $query
     * @return Builder<Client>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Get the orders for the client.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the invoices for the client.
     *
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Get the mail logs for the client.
     *
     * @return HasMany<MailLog, $this>
     */
    public function mailLogs(): HasMany
    {
        return $this->hasMany(MailLog::class);
    }

    /**
     * Calculate total unpaid dues for the client.
     * Total Billable = max(Total Non-Cancelled Orders Amount, Total Invoices Amount).
     * Total Paid = sum of amount_paid across client's invoice payments.
     */
    public function getUnpaidDuesAttribute(): float
    {
        $ordersTotal = (float) ($this->relationLoaded('orders')
            ? $this->orders->where('status', '!=', 'cancelled')->sum('amount')
            : $this->orders()->where('status', '!=', 'cancelled')->sum('amount'));

        $invoicesTotal = (float) ($this->relationLoaded('invoices')
            ? $this->invoices->sum('total_amount')
            : $this->invoices()->sum('total_amount'));

        $totalBillable = max($ordersTotal, $invoicesTotal);

        $totalPaid = (float) Payment::whereHas('invoice', function ($q) {
            $q->where('client_id', $this->id);
        })->sum('amount_paid');

        return max(0.0, $totalBillable - $totalPaid);
    }
}
