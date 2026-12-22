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
        $role = (string) $this->role;

        if ($role === '' || in_array($role, ['customer', 'vendor'], true)) {
            return false;
        }

        if ($role === self::ROLE_ADMIN) {
            return true;
        }

        if (in_array($role, (array) config('permissions.staff_roles', []), true)) {
            return true;
        }

        return Role::query()->where('key', $role)->exists();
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

        $source = is_array($this->permissions)
            ? $this->permissions
            : Role::permissionsForKey((string) $this->role);

        $permissions = self::normalizePermissionList($source);

        return array_values(array_diff($permissions, (array) config('permissions.admin_only_permissions', [])));
    }

    /**
     * تطبيع قائمة صلاحيات: توسيع الصلاحيات القديمة، حذف غير المعروف،
     * وإضافة صلاحية العرض تلقائياً عند منح أي صلاحية أخرى في نفس القسم.
     *
     * @param  array<int, mixed>  $raw
     * @return array<int, string>
     */
    public static function normalizePermissionList(array $raw): array
    {
        $legacy = (array) config('permissions.legacy_map', []);
        $all = self::allPermissionKeys();
        $result = [];

        foreach ($raw as $value) {
            $value = (string) $value;

            if (isset($legacy[$value])) {
                foreach ($legacy[$value] as $expanded) {
                    $result[] = (string) $expanded;
                }
            } elseif (in_array($value, $all, true)) {
                $result[] = $value;
            }
        }

        $result = array_values(array_unique($result));
        $prefixes = [];

        foreach ($result as $permission) {
            $prefixes[explode('.', $permission, 2)[0]] = true;
        }

        foreach (array_keys($prefixes) as $prefix) {
            $view = $prefix . '.view';

            if (in_array($view, $all, true) && ! in_array($view, $result, true)) {
                $result[] = $view;
            }
        }

        return array_values(array_unique($result));
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->isStaff() || ! $this->is_active) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        if (in_array($permission, (array) config('permissions.admin_only_permissions', []), true)) {
            return false;
        }

        $legacy = (array) config('permissions.legacy_map', []);

        if (isset($legacy[$permission])) {
            return $this->hasAnyPermission($legacy[$permission]);
        }

        return in_array($permission, $this->effectivePermissions(), true);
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
        if ($this->role) {
            $stored = Role::query()->where('key', $this->role)->value('label');

            if ($stored) {
                return (string) $stored;
            }
        }

        $label = config("permissions.role_labels.{$this->role}");

        if ($label !== null) {
            return (string) $label;
        }

        return (string) ($this->role ?: 'عميل');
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