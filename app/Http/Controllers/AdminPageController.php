<?php

namespace App\Http\Controllers;

use App\Models\ContentPage;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminPageController extends Controller
{
    /**
     * روابط محجوزة لمسارات النظام لا يجوز استخدامها كـ slug لصفحة محتوى.
     *
     * @var array<int, string>
     */
    private const RESERVED_SLUGS = [
        'admin',
        'login',
        'register',
        'logout',
        'forgot-password',
        'reset-password',
        'verify-email',
        'confirm-password',
        'password',
        'products',
        'cart',
        'checkout',
        'wishlist',
        'dashboard',
        'profile',
        'addresses',
        'my-orders',
        'my-points',
        'my-referrals',
        'my-gift-cards',
        'orders',
        'reviews',
        'r',
        'sitemap.xml',
        'robots.txt',
    ];

    public function index()
    {
        $pages = ContentPage::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.pages.index', compact('pages'));
    }

    public function create()
    {
        $page = new ContentPage([
            'is_published' => true,
            'show_in_footer' => true,
            'sort_order' => ((int) ContentPage::max('sort_order')) + 1,
        ]);

        return view('admin.pages.create', compact('page'));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $this->validateData($request);
        $slug = $this->resolveSlug($data['slug'] ?? null, $data['title']);

        $page = ContentPage::create([
            'slug' => $slug,
            'title' => trim((string) $data['title']),
            'meta_title' => $this->nullableString($data['meta_title'] ?? null),
            'meta_description' => $this->nullableString($data['meta_description'] ?? null),
            'content' => $this->nullableString($data['content'] ?? null),
            'is_published' => $request->boolean('is_published'),
            'show_in_footer' => $request->boolean('show_in_footer'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        $logger->created($page, $page->title);

        return redirect()
            ->route('admin.pages.index')
            ->with('success', 'تمت إضافة الصفحة «' . $page->title . '» بنجاح.');
    }

    public function edit(ContentPage $page)
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, ContentPage $page, ActivityLogger $logger)
    {
        $data = $this->validateData($request, $page);
        $slug = $this->resolveSlug($data['slug'] ?? null, $data['title'], $page);
        $before = $page->getAttributes();

        $page->update([
            'slug' => $slug,
            'title' => trim((string) $data['title']),
            'meta_title' => $this->nullableString($data['meta_title'] ?? null),
            'meta_description' => $this->nullableString($data['meta_description'] ?? null),
            'content' => $this->nullableString($data['content'] ?? null),
            'is_published' => $request->boolean('is_published'),
            'show_in_footer' => $request->boolean('show_in_footer'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        $logger->updated($page, $before, $page->title);

        return redirect()
            ->route('admin.pages.index')
            ->with('success', 'تم تحديث الصفحة «' . $page->title . '» بنجاح.');
    }

    public function destroy(ContentPage $page, ActivityLogger $logger)
    {
        $title = $page->title;
        $page->delete();

        $logger->deleted($page, $title);

        return redirect()
            ->route('admin.pages.index')
            ->with('success', 'تم حذف الصفحة «' . $title . '» بنجاح.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateData(Request $request, ?ContentPage $page = null): array
    {
        if ($request->filled('slug')) {
            $request->merge(['slug' => Str::lower(trim((string) $request->input('slug')))]);
        }

        $data = $request->validate([
            'title' => 'required|string|max:180',
            'slug' => [
                'nullable',
                'string',
                'max:120',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('pages', 'slug')->ignore($page?->id),
            ],
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
            'content' => 'nullable|string|max:200000',
            'sort_order' => 'nullable|integer|min:0|max:100000',
            'is_published' => 'nullable|boolean',
            'show_in_footer' => 'nullable|boolean',
        ], [
            'title.required' => 'يرجى إدخال عنوان الصفحة.',
            'title.max' => 'عنوان الصفحة يجب ألا يتجاوز 180 حرفاً.',
            'slug.max' => 'رابط الصفحة يجب ألا يتجاوز 120 حرفاً.',
            'slug.regex' => 'استخدم أحرفاً إنجليزية صغيرة وأرقاماً وشرطات فقط في رابط الصفحة (مثال: about-us).',
            'slug.unique' => 'هذا الرابط مستخدم لصفحة أخرى.',
            'meta_title.max' => 'عنوان SEO يجب ألا يتجاوز 255 حرفاً.',
            'meta_description.max' => 'وصف SEO يجب ألا يتجاوز 1000 حرف.',
            'content.max' => 'محتوى الصفحة طويل جداً.',
            'sort_order.integer' => 'ترتيب العرض يجب أن يكون رقماً صحيحاً.',
        ], [
            'title' => 'عنوان الصفحة',
            'slug' => 'رابط الصفحة (Slug)',
            'meta_title' => 'عنوان SEO',
            'meta_description' => 'وصف SEO',
            'content' => 'محتوى الصفحة',
            'sort_order' => 'ترتيب العرض',
            'is_published' => 'نشر الصفحة',
            'show_in_footer' => 'إظهار في الفوتر',
        ]);

        $slugInput = trim((string) ($data['slug'] ?? ''));

        if ($slugInput !== '' && in_array($slugInput, self::RESERVED_SLUGS, true) && $slugInput !== $page?->slug) {
            throw ValidationException::withMessages([
                'slug' => 'هذا الرابط محجوز لصفحة نظام ولا يمكن استخدامه.',
            ]);
        }

        return $data;
    }

    private function resolveSlug(?string $input, string $title, ?ContentPage $page = null): string
    {
        $slug = Str::lower(trim((string) $input));

        if ($slug === '') {
            $slug = $page?->slug ?: Str::slug($title);
        }

        if ($slug === '') {
            $slug = 'page';
        }

        $base = Str::limit($slug, 110, '');
        $candidate = $base;
        $counter = 2;

        while ($this->slugTaken($candidate, $page)) {
            $candidate = $base . '-' . $counter;
            $counter++;
        }

        return $candidate;
    }

    private function slugTaken(string $slug, ?ContentPage $page = null): bool
    {
        if (in_array($slug, self::RESERVED_SLUGS, true) && $slug !== $page?->slug) {
            return true;
        }

        $query = ContentPage::query()->where('slug', $slug);

        if ($page?->exists) {
            $query->where('id', '!=', $page->getKey());
        }

        return $query->exists();
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }
}
