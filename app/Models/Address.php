<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'user_id',
        'label',
        'recipient_name',
        'phone',
        'shipping_zone_id',
        'city',
        'address',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    public function getDisplayLabelAttribute(): string
    {
        return $this->label ?: 'عنوان الشحن';
    }

    public function getIconAttribute(): string
    {
        $label = mb_strtolower((string) $this->label, 'UTF-8');

        return match (true) {
            str_contains($label, 'عمل') || str_contains($label, 'العمل') => 'fa-briefcase',
            str_contains($label, 'منزل') || str_contains($label, 'بيت') => 'fa-house',
            default => 'fa-location-dot',
        };
    }
}
