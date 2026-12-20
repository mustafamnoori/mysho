<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusEvent extends Model
{
    // السجل غير قابل للتعديل؛ نكتفي بتاريخ الإنشاء.
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'status',
        'note',
        'created_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return Order::statusLabels()[$this->status] ?? (string) $this->status;
    }

    public function getStatusIconAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'fa-receipt',
            'paid' => 'fa-credit-card',
            'shipped' => 'fa-truck-fast',
            'delivered' => 'fa-box-open',
            'cancelled' => 'fa-ban',
            default => 'fa-circle',
        };
    }
}
