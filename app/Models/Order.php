<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Order extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'paid', 'shipped', 'delivered', 'cancelled'];

    protected $fillable = [
        'user_id',
        'order_number',
        'total',
        'shipping_cost',
        'status',
        'shipping_address',
        'payment_method',
        'coupon_id',
        'coupon_code',
        'coupon_discount',
        'coupon_free_shipping',
        'gift_card_id',
        'gift_card_code',
        'gift_card_discount',
        'whatsapp_opt_in',
        'points_earned',
        'points_redeemed',
        'points_discount',
        'loyalty_rewarded_at',
    ];

    protected $attributes = [
        'points_earned' => 0,
        'points_redeemed' => 0,
        'points_discount' => 0,
        'gift_card_discount' => 0,
        'coupon_free_shipping' => false,
    ];

    protected $casts = [
        'shipping_address' => 'array',
        'whatsapp_opt_in' => 'boolean',
        'admin_read_at' => 'datetime',
        'points_earned' => 'integer',
        'points_redeemed' => 'integer',
        'points_discount' => 'float',
        'loyalty_rewarded_at' => 'datetime',
        'gift_card_id' => 'integer',
        'gift_card_discount' => 'float',
        'coupon_id' => 'integer',
        'coupon_discount' => 'float',
        'coupon_free_shipping' => 'boolean',
    ];

    public static function statusLabels(): array
    {
        return [
            'pending' => 'قيد الانتظار',
            'paid' => 'تم الدفع',
            'shipped' => 'تم الشحن',
            'delivered' => 'تم التوصيل',
            'cancelled' => 'ملغي',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->status] ?? (string) $this->status;
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400',
            'paid' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
            'shipped' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400',
            'delivered' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
            'cancelled' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
            default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
        };
    }

    // الطلبات التي لم يفتحها المدير بعد (تظهر بنقطة مميزة وعدّاد في اللوحة)
    public function scopeUnread($query)
    {
        return $query->whereNull('admin_read_at');
    }

    public function getIsUnreadAttribute(): bool
    {
        return $this->admin_read_at === null;
    }

    // تعليم الطلب كمقروء عند فتح تفاصيله في لوحة التحكم
    public function markAsRead(): bool
    {
        if ($this->admin_read_at !== null) {
            return false;
        }

        $this->forceFill(['admin_read_at' => now()])->save();

        return true;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(OrderStatusEvent::class);
    }

    public function loyaltyTransactions()
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function giftCard()
    {
        return $this->belongsTo(GiftCard::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * سجل الحالات مرتّباً زمنياً، مع توليد سجل مبسّط للطلبات القديمة.
     *
     * @return Collection<int, OrderStatusEvent>
     */
    public function timelineEvents(): Collection
    {
        $events = $this->relationLoaded('statusEvents')
            ? $this->statusEvents->sortBy('created_at')->values()
            : $this->statusEvents()->orderBy('created_at')->get();

        if ($events->isNotEmpty()) {
            return $events;
        }

        $timeline = collect();

        $created = new OrderStatusEvent(['status' => 'pending', 'note' => 'تم إنشاء الطلب']);
        $created->created_at = $this->created_at;
        $timeline->push($created);

        if ($this->status && $this->status !== 'pending') {
            $current = new OrderStatusEvent(['status' => $this->status]);
            $current->created_at = $this->updated_at ?? $this->created_at;
            $timeline->push($current);
        }

        return $timeline;
    }

    public function recordStatusEvent(string $status, ?string $note = null, ?int $userId = null): OrderStatusEvent
    {
        return $this->statusEvents()->create([
            'status' => $status,
            'note' => $note,
            'created_by' => $userId,
        ]);
    }
}
