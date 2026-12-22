<?php

namespace App\Http\Controllers;

use App\Models\ContentPage;
use App\Models\Faq;
use App\Services\SeoService;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * عرض صفحة محتوى منشورة مع بيانات SEO الخاصة بها (وأسئلة FAQ إن كانت صفحة الأسئلة الشائعة).
     */
    public function show(string $slug, SeoService $seo): View
    {
        $page = ContentPage::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $faqs = $page->slug === 'faq'
            ? Faq::query()->published()->ordered()->get()
            : null;

        return view('pages.show', [
            'page' => $page,
            'faqs' => $faqs,
            'seo' => $seo->forPage($page, $faqs),
            'settings' => $seo->settings(),
        ]);
    }
}
