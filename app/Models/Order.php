<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'client_id',
        'service_name',
        'service_type',
        'purchase_date',
        'expiry_date',
        'billing_cycle',
        'amount',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'expiry_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * Scope a query to only include active orders.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope a query to orders expiring within given days.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopeExpiringInDays(Builder $query, int $days = 30): Builder
    {
        $today = Carbon::today();
        $targetDate = Carbon::today()->addDays($days);

        return $query->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$today, $targetDate]);
    }

    /**
     * Get the client that owns the order.
     *
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Get the custom values for the order.
     *
     * @return HasMany<OrderCustomValue, $this>
     */
    public function customValues(): HasMany
    {
        return $this->hasMany(OrderCustomValue::class);
    }

    /**
     * Get the invoice items for the order.
     *
     * @return HasMany<InvoiceItem, $this>
     */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
