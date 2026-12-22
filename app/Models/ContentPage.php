<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ContentPage extends Model
{
    protected $table = 'pages';

    protected $fillable = [
        'slug',
        'title',
        'meta_title',
        'meta_description',
        'content',
        'is_published',
        'show_in_footer',
        'sort_order',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'show_in_footer' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('sitemap.xml'));
        static::deleted(fn () => Cache::forget('sitemap.xml'));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeFooter(Builder $query): Builder
    {
        return $query->published()->where('show_in_footer', true);
    }

    /**
     * تحويل محتوى الصفحة من Markdown إلى HTML آمن (مع تعقيم أي وسوم HTML خام).
     */
    public function renderedContent(): HtmlString
    {
        $html = Str::markdown((string) ($this->content ?? ''), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return new HtmlString($html);
    }

    public function plainText(): string
    {
        $text = html_entity_decode(strip_tags((string) $this->renderedContent()), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    public function excerpt(int $limit = 160): string
    {
        return Str::limit($this->plainText(), $limit);
    }
}
