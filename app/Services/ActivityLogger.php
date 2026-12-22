<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * يسجّل عمليات الإضافة والتعديل والحذف التي يقوم بها المدير.
 * أي فشل في التسجيل لا يُفشل عملية الإدارة نفسها.
 */
class ActivityLogger
{
    private const IGNORED_FIELDS = [
        'created_at',
        'updated_at',
        'deleted_at',
        'password',
        'remember_token',
        'access_token',
        'instance_token',
        'verify_token',
        'api_key',
        'secret',
        'client_secret',
        'low_stock_notified_at',
        'admin_read_at',
    ];

    private const PRICE_FIELDS = [
        'price',
        'sale_price',
        'flash_sale_price',
        'cost',
        'total',
        'shipping_cost',
        'min_order',
        'points_discount',
        'initial_balance',
        'balance',
        'gift_card_discount',
        'min_amount',
        'max_amount',
    ];

    public function created(Model $subject, ?string $label = null): ?ActivityLog
    {
        return $this->record('created', $subject, $label);
    }

    /**
     * @param array<string, mixed> $before لقطة من قيم النموذج قبل التعديل (getAttributes)
     */
    public function updated(Model $subject, array $before, ?string $label = null): ?ActivityLog
    {
        $changes = $this->diff($subject, $before);

        if ($changes === []) {
            return null;
        }

        return $this->record('updated', $subject, $label, $changes);
    }

    public function deleted(Model $subject, ?string $label = null): ?ActivityLog
    {
        return $this->record('deleted', $subject, $label);
    }

    /**
     * @param array<string, array{old: string|null, new: string|null}> $changes
     */
    public function record(string $action, Model $subject, ?string $label = null, array $changes = []): ?ActivityLog
    {
        try {
            $request = app()->runningInConsole() ? null : request();

            return ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'subject_label' => Str::limit($label ?? $this->labelFor($subject), 190, '…'),
                'changes' => $changes === [] ? null : $changes,
                'ip_address' => $request?->ip(),
                'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
            ]);
        } catch (Throwable $e) {
            // السجل لا يجب أن يُفشل عملية الإدارة.
            Log::warning('Activity log failed: ' . $e->getMessage(), ['exception' => $e]);

            return null;
        }
    }

    /**
     * يقارن لقطة ما قبل التعديل بقيم النموذج الحالية، ويعيد الحقول المتغيّرة فقط.
     *
     * @param array<string, mixed> $before
     * @return array<string, array{old: string|null, new: string|null}>
     */
    public function diff(Model $subject, array $before): array
    {
        $changes = [];
        $after = $subject->getAttributes();

        foreach ($before as $field => $oldValue) {
            if (in_array($field, self::IGNORED_FIELDS, true)) {
                continue;
            }

            $newValue = $after[$field] ?? null;

            if ($this->sameValue($oldValue, $newValue)) {
                continue;
            }

            $changes[$field] = [
                'old' => $this->displayValue($field, $oldValue),
                'new' => $this->displayValue($field, $newValue),
            ];
        }

        return $changes;
    }

    public function labelFor(Model $subject): string
    {
        foreach (['name', 'title', 'order_number', 'code', 'city', 'label'] as $attribute) {
            $value = $subject->getAttribute($attribute);

            if (filled($value)) {
                return (string) $value;
            }
        }

        return '#' . $subject->getKey();
    }

    private function sameValue(mixed $old, mixed $new): bool
    {
        if (is_array($old) || is_array($new)) {
            return json_encode($old) === json_encode($new);
        }

        if ($old === null && $new === null) {
            return true;
        }

        if (is_bool($old) || is_bool($new)) {
            return (bool) $old === (bool) $new;
        }

        return (string) $old === (string) $new;
    }

    private function displayValue(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value ? 'نعم' : 'لا';
        }

        if ($field === 'role' && is_string($value)) {
            return (string) (config("permissions.role_labels.$value") ?? $value);
        }

        if ($field === 'permissions') {
            $decoded = is_array($value) ? $value : json_decode((string) $value, true);

            if (! is_array($decoded)) {
                return null;
            }

            $labels = [];

            foreach (config('permissions.groups', []) as $group) {
                $labels += $group['permissions'] ?? [];
            }

            $names = array_map(fn ($key) => $labels[$key] ?? (string) $key, $decoded);

            return $names === [] ? 'بدون صلاحيات إضافية' : Str::limit(implode('، ', $names), 160, '…');
        }

        if (is_array($value) || (is_string($value) && $this->looksLikeJson($value))) {
            $decoded = is_array($value) ? $value : json_decode($value, true);

            if ($field === 'images') {
                $count = is_array($decoded) ? count($decoded) : 0;

                return $count > 0 ? $count . ' صورة' : 'لا توجد صور';
            }

            if ($field === 'attributes') {
                return 'تم تحديث المواصفات';
            }

            return Str::limit((string) json_encode($decoded, JSON_UNESCAPED_UNICODE), 120, '…');
        }

        if (in_array($field, self::PRICE_FIELDS, true) && is_numeric($value)) {
            return number_format((float) $value, 0) . ' د.ع';
        }

        if (in_array($field, ['is_active', 'is_featured', 'is_enabled', 'whatsapp_opt_in'], true)) {
            return (bool) $value ? 'نعم' : 'لا';
        }

        if (Str::endsWith($field, '_at') && strtotime((string) $value) !== false) {
            return date('Y-m-d H:i', strtotime((string) $value));
        }

        return Str::limit((string) $value, 160, '…');
    }

    private function looksLikeJson(string $value): bool
    {
        $value = trim($value);

        return str_starts_with($value, '[') || str_starts_with($value, '{');
    }
}
