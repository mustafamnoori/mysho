<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminBannerController extends Controller
{
    public function index()
    {
        $banners = Banner::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.banners.index', compact('banners'));
    }

    public function create()
    {
        $banner = new Banner([
            'is_active' => true,
            'sort_order' => ((int) Banner::max('sort_order')) + 1,
        ]);

        return view('admin.banners.create', compact('banner'));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate($this->rules(imageRequired: true), [], $this->attributes());

        $banner = Banner::create([
            'image' => $request->file('image')->store('banners', 'public'),
            'title' => trim($data['title']),
            'badge' => filled($data['badge'] ?? null) ? trim($data['badge']) : null,
            'button_text' => filled($data['button_text'] ?? null) ? trim($data['button_text']) : null,
            'link_url' => filled($data['link_url'] ?? null) ? trim($data['link_url']) : null,
            'sort_order' => (int) $data['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        $logger->created($banner, $banner->title);

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'تمت إضافة البانر «' . $banner->title . '» بنجاح!');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.edit', compact('banner'));
    }

    public function update(Request $request, Banner $banner, ActivityLogger $logger)
    {
        $data = $request->validate($this->rules(imageRequired: false), [], $this->attributes());

        $imagePath = $banner->image;

        // لقطة من القيم قبل التعديل لسجل النشاطات
        $before = $banner->getAttributes();

        if ($request->hasFile('image')) {
            $this->deleteLocalImage($banner);
            $imagePath = $request->file('image')->store('banners', 'public');
        }

        $banner->update([
            'image' => $imagePath,
            'title' => trim($data['title']),
            'badge' => filled($data['badge'] ?? null) ? trim($data['badge']) : null,
            'button_text' => filled($data['button_text'] ?? null) ? trim($data['button_text']) : null,
            'link_url' => filled($data['link_url'] ?? null) ? trim($data['link_url']) : null,
            'sort_order' => (int) $data['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        $logger->updated($banner, $before, $banner->title);

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'تم تحديث البانر «' . $banner->title . '» بنجاح!');
    }

    public function destroy(Banner $banner, ActivityLogger $logger)
    {
        $title = $banner->title;

        $this->deleteLocalImage($banner);
        $banner->delete();

        $logger->deleted($banner, $title);

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'تم حذف البانر «' . $title . '» بنجاح!');
    }

    public function toggle(Banner $banner, ActivityLogger $logger)
    {
        $before = $banner->getAttributes();

        $banner->update(['is_active' => ! $banner->is_active]);

        $logger->updated($banner, $before, $banner->title);

        $status = $banner->is_active ? 'مفعّل' : 'معطّل';

        return back()->with('success', 'أصبح البانر «' . $banner->title . '» الآن ' . $status . '.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(bool $imageRequired): array
    {
        return [
            'image' => ($imageRequired ? 'required' : 'nullable')
                . '|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
            'title' => 'required|string|max:255',
            'badge' => 'nullable|string|max:100',
            'button_text' => 'nullable|string|max:50',
            'link_url' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $value = trim((string) $value);

                    if ($value === '') {
                        return;
                    }

                    $allowed = Str::startsWith($value, '#')
                        || (Str::startsWith($value, '/') && ! Str::startsWith($value, '//'))
                        || preg_match('#^https?://[^\s]+$#i', $value) === 1;

                    if (! $allowed) {
                        $fail('الرابط يجب أن يبدأ بـ # أو / أو http(s)://');
                    }
                },
            ],
            'sort_order' => 'required|integer|min:0|max:100000',
            'is_active' => 'nullable|boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'image' => 'الصورة',
            'title' => 'العنوان',
            'badge' => 'الشارة',
            'button_text' => 'نص الزر',
            'link_url' => 'رابط الزر',
            'sort_order' => 'الترتيب',
            'is_active' => 'حالة التفعيل',
        ];
    }

    private function deleteLocalImage(Banner $banner): void
    {
        if ($banner->isLocalImage()) {
            Storage::disk('public')->delete($banner->image);
        }
    }
}
