<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_ORDERS = 'orders_staff';
    public const ROLE_INVENTORY = 'inventory_staff';
    public const ROLE_CONTENT = 'content_manager';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'whatsapp_opt_in_at',
        'password',
    ];

    protected $attributes = [
        'loyalty_points' => 0,
        'is_active' => true,
        'role' => self::ROLE_CUSTOMER,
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
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, config('permissions.staff_roles', [self::ROLE_ADMIN]), true);
    }

    /**
     * جميع الصلاحيات المتاحة للأدوار (تُستخدم لقائمة المدير).
     *
     * @return array<int, string>
     */
    public static function allPermissionKeys(): array
    {
        $keys = [];

        foreach (config('permissions.groups', []) as $group) {
            foreach (array_keys($group['permissions'] ?? []) as $key) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * الصلاحيات الفعلية للمستخدم (المخصصة إن وُجدت، وإلا افتراضية الدور).
     *
     * @return array<int, string>
     */
    public function effectivePermissions(): array
    {
        if (! $this->isStaff()) {
            return [];
        }

        if ($this->isAdmin()) {
            return self::allPermissionKeys();
        }

        $defaults = is_array($this->permissions)
            ? $this->permissions
            : (array) config("permissions.roles.{$this->role}", []);

        return array_values(array_diff($defaults, config('permissions.admin_only_permissions', [])));
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->isStaff() || ! $this->is_active) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        if (in_array($permission, config('permissions.admin_only_permissions', []), true)) {
            return false;
        }

        $permissions = $this->effectivePermissions();

        if (in_array($permission, $permissions, true)) {
            return true;
        }

        // صلاحية الإدارة تتضمن تلقائياً صلاحية العرض المقابلة لها.
        if (str_ends_with($permission, '.view')) {
            $manage = substr($permission, 0, -strlen('.view')) . '.manage';

            return in_array($manage, $permissions, true);
        }

        return false;
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function usesCustomPermissions(): bool
    {
        return is_array($this->permissions);
    }

    public function getRoleLabelAttribute(): string
    {
        return (string) (config("permissions.role_labels.{$this->role}") ?? $this->role ?? 'عميل');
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