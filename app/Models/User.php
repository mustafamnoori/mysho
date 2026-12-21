<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'whatsapp_opt_in_at',
        'password',
    ];

    protected $attributes = [
        'loyalty_points' => 0,
    ];

    public function wishlist()
    {
        return $this->hasMany(Wishlist::class);
    }
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'whatsapp_opt_in_at' => 'datetime',
            'password' => 'hashed',
            'loyalty_points' => 'integer',
            'referred_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (! filled($user->referral_code)) {
                $user->referral_code = static::generateReferralCode();
            }
        });
    }

    /**
     * توليد كود إحالة فريد من 8 أحرف كبيرة/أرقام.
     */
    public static function generateReferralCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (static::query()->where('referral_code', $code)->exists());

        return $code;
    }

    public function loyaltyTransactions()
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    // الإحالات التي دعا إليها هذا العميل
    public function referralsMade()
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    // الإحالة التي وصل بها هذا العميل (إن وُجدت)
    public function referralReceived()
    {
        return $this->hasOne(Referral::class, 'referred_id');
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    // بطاقات الهدايا التي اشتراها هذا العميل
    public function giftCardsPurchased()
    {
        return $this->hasMany(GiftCard::class, 'purchaser_id');
    }

    // بطاقات الهدايا التي وصلته من آخرين
    public function giftCardsReceived()
    {
        return $this->hasMany(GiftCard::class, 'recipient_user_id');
    }

    // علاقة المستخدم بطلباته
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // عناوين الشحن المحفوظة في دفتر العناوين
    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function defaultAddress(): ?Address
    {
        return $this->addresses()->where('is_default', true)->first()
            ?? $this->addresses()->orderBy('id')->first();
    }
}