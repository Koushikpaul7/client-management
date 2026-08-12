<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomField extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'field_label',
        'field_type',
        'field_options',
        'is_required',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'field_options' => 'array',
            'is_required' => 'boolean',
        ];
    }

    /**
     * Get the custom values associated with this custom field.
     *
     * @return HasMany<OrderCustomValue, $this>
     */
    public function orderCustomValues(): HasMany
    {
        return $this->hasMany(OrderCustomValue::class);
    }
}
