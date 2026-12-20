<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Banner extends Model
{
    protected $fillable = [
        'image',
        'title',
        'badge',
        'button_text',
        'link_url',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * البانرات المفعّلة بالترتيب المخصص للعرض في المتجر.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * رابط الصورة: خارجي كما هو، أو من مجلد التخزين العام للصور المرفوعة.
     */
    public function getImageUrlAttribute(): string
    {
        if (Str::startsWith((string) $this->image, ['http://', 'https://'])) {
            return (string) $this->image;
        }

        return asset('storage/' . $this->image);
    }

    public function isLocalImage(): bool
    {
        return filled($this->image)
            && ! Str::startsWith((string) $this->image, ['http://', 'https://']);
    }
}
