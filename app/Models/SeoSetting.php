<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoSetting extends Model
{
    protected $table = 'seo_settings';

    protected $fillable = [
        'allow_indexing',
        'site_name',
        'site_title',
        'site_description',
        'site_keywords',
        'og_image',
        'twitter_handle',
        'google_site_verification',
        'contact_phone',
        'contact_email',
        'social_facebook',
        'social_instagram',
        'social_tiktok',
    ];

    protected $casts = [
        'allow_indexing' => 'boolean',
    ];

    /**
     * الإعدادات الافتراضية لتحسين محركات البحث.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'allow_indexing' => true,
            'site_name' => 'متجري',
            'site_title' => 'متجري | أحدث صيحات الموضة',
            'site_description' => 'تسوق أحدث صيحات الموضة والأزياء والإلكترونيات ومستلزمات المنزل بأسعار مناسبة، مع خصومات وعروض وتوصيل سريع لجميع المحافظات.',
            'site_keywords' => 'متجري, تسوق أونلاين, أحدث صيحات الموضة, أزياء, إلكترونيات, عروض, توصيل سريع',
            'og_image' => null,
            'twitter_handle' => null,
            'google_site_verification' => null,
            'contact_phone' => null,
            'contact_email' => null,
            'social_facebook' => null,
            'social_instagram' => null,
            'social_tiktok' => null,
        ];
    }

    /**
     * الإعدادات الحالية أو نسخة غير محفوظة بالقيم الافتراضية.
     */
    public static function current(): self
    {
        return static::query()->orderBy('id')->first() ?? new static(static::defaults());
    }

    public function allowIndexing(): bool
    {
        return (bool) $this->allow_indexing;
    }

    /**
     * قيمة وسم robots العامة حسب إعداد السماح بالفهرسة.
     */
    public function robots(): string
    {
        return $this->allowIndexing() ? 'index, follow' : 'noindex, nofollow';
    }
}
