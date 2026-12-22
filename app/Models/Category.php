<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('sitemap.xml'));
        static::deleted(fn () => Cache::forget('sitemap.xml'));
    }

    protected $fillable = ['name', 'slug', 'parent_id', 'image'];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('name');
    }

    // أبناء متداخلون بكل المستويات (للتصنيفات الفرعية والفرعية جداً)
    public function childrenRecursive()
    {
        return $this->children()->with('childrenRecursive');
    }

    // علاقة التصنيف بالمنتجات
    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /**
     * جميع معرّفات التصنيفات الفرعية (بكل المستويات) تحت هذا التصنيف.
     */
    public function descendantIds(): array
    {
        $children = $this->children()->get(['id', 'parent_id']);
        $ids = [];

        foreach ($children as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $child->descendantIds());
        }

        return $ids;
    }
}