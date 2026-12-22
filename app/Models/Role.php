<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const ADMIN_KEY = 'admin';

    protected $fillable = [
        'key',
        'label',
        'description',
        'permissions',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_locked' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'key');
    }

    /**
     * الأدوار المتاحة للموظفين (المدير أولاً ثم بقية الأدوار حسب الترتيب).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Role>
     */
    public static function staffRoles()
    {
        return static::query()
            ->orderByDesc('is_locked')
            ->orderBy('id')
            ->get();
    }

    /**
     * خيارات الأدوار: المفتاح => الاسم العربي.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = static::query()
            ->orderByDesc('is_locked')
            ->orderBy('id')
            ->pluck('label', 'key')
            ->all();

        // ضمان ظهور الأدوار الأساسية حتى لو لم تُزرع بعد.
        foreach ((array) config('permissions.role_labels', []) as $key => $label) {
            if (in_array($key, (array) config('permissions.staff_roles', []), true) && ! array_key_exists($key, $options)) {
                $options[$key] = (string) $label;
            }
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function keyLabels(): array
    {
        $labels = static::query()->pluck('label', 'key')->all();

        return array_merge((array) config('permissions.role_labels', []), $labels);
    }

    /**
     * صلاحيات دور معيّن (المدير يحصل على جميع الصلاحيات).
     *
     * @return array<int, string>
     */
    public static function permissionsForKey(string $key): array
    {
        if ($key === self::ADMIN_KEY) {
            return User::allPermissionKeys();
        }

        $role = static::query()->where('key', $key)->first();

        $raw = $role
            ? (is_array($role->permissions) ? $role->permissions : [])
            : (array) config("permissions.roles.$key", []);

        return User::normalizePermissionList($raw);
    }

    public static function findForKey(string $key): ?self
    {
        return static::query()->where('key', $key)->first();
    }

    public function isAdmin(): bool
    {
        return $this->key === self::ADMIN_KEY;
    }

    public function isEditable(): bool
    {
        return ! $this->is_locked && ! $this->isAdmin();
    }
}
