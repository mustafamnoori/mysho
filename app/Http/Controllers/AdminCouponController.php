<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\CouponService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminCouponController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->q);

        $query = Coupon::withCount('usages')->latest();

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('code', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        $coupons = $query->paginate(15)->withQueryString();

        $allCoupons = Coupon::all();

        $stats = [
            'total' => $allCoupons->count(),
            'active' => $allCoupons->where('status', 'active')->count(),
            'inactive' => $allCoupons->whereIn('status', ['disabled', 'expired', 'scheduled', 'exhausted'])->count(),
            'usages' => (int) $allCoupons->sum('used_count'),
            'saved' => (float) CouponUsage::sum('discount_amount') + (float) CouponUsage::sum('shipping_discount'),
        ];

        return view('admin.coupons.index', compact('coupons', 'stats', 'search'));
    }

    public function create()
    {
        $coupon = new Coupon([
            'discount_type' => Coupon::TYPE_PERCENT,
            'apply_to' => Coupon::SCOPE_ALL,
            'is_active' => true,
            'first_order_only' => false,
            'min_order' => 0,
        ]);

        return view('admin.coupons.create', $this->formData($coupon, [], []));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $this->validateCoupon($request);

        $coupon = Coupon::create($this->payload($request, $data));

        $this->syncScope($coupon, $data);

        $logger->created($coupon, $coupon->code);

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'تم إضافة الكوبون «' . $coupon->code . '» بنجاح!');
    }

    public function show(Coupon $coupon)
    {
        $coupon->load(['products', 'categories', 'usages' => fn ($query) => $query->with(['user', 'order'])->latest('id')]);

        return view('admin.coupons.show', compact('coupon'));
    }

    public function edit(Coupon $coupon)
    {
        $coupon->load('products', 'categories');

        return view('admin.coupons.edit', $this->formData(
            $coupon,
            $coupon->products->pluck('id')->all(),
            $coupon->categories->pluck('id')->all()
        ));
    }

    public function update(Request $request, Coupon $coupon, ActivityLogger $logger)
    {
        $data = $this->validateCoupon($request, $coupon);

        $before = $coupon->getAttributes();

        $coupon->update($this->payload($request, $data, $coupon));

        $this->syncScope($coupon, $data);

        $logger->updated($coupon, $before, $coupon->code);

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'تم تحديث الكوبون «' . $coupon->code . '» بنجاح!');
    }

    public function toggle(Coupon $coupon, ActivityLogger $logger)
    {
        $before = $coupon->getAttributes();

        $coupon->update(['is_active' => ! $coupon->is_active]);

        $logger->updated($coupon, $before, $coupon->code);

        $status = $coupon->is_active ? 'مفعّل' : 'معطّل';

        return back()->with('success', 'أصبح الكوبون «' . $coupon->code . '» الآن ' . $status . '.');
    }

    public function destroy(Coupon $coupon, ActivityLogger $logger)
    {
        $code = $coupon->code;

        CouponUsage::where('coupon_id', $coupon->id)->delete();
        Order::where('coupon_id', $coupon->id)->update(['coupon_id' => null]);

        $coupon->products()->detach();
        $coupon->categories()->detach();
        $coupon->delete();

        $logger->deleted($coupon, $code);

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'تم حذف الكوبون «' . $code . '» بنجاح!');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Coupon $coupon, array $selectedProducts, array $selectedCategories): array
    {
        return [
            'coupon' => $coupon,
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'categories' => Category::with('parent')->orderBy('name')->get(['id', 'name', 'parent_id']),
            'selectedProducts' => array_map('intval', $selectedProducts),
            'selectedCategories' => array_map('intval', $selectedCategories),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCoupon(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge(['code' => CouponService::normalizeCode($request->input('code'))]);

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('coupons', 'code')->ignore($coupon?->id),
            ],
            'description' => 'nullable|string|max:255',
            'discount_type' => 'required|in:percent,fixed,free_shipping',
            'value' => [
                'nullable',
                'required_unless:discount_type,free_shipping',
                'numeric',
                'min:1',
                $request->input('discount_type') === Coupon::TYPE_PERCENT ? 'max:100' : 'max:1000000',
            ],
            'min_order' => 'nullable|numeric|min:0',
            'starts_at' => 'nullable|date',
            'expires_at' => [
                'nullable',
                'date',
                function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                    if ($value && $request->filled('starts_at')
                        && Carbon::parse($value)->lt(Carbon::parse((string) $request->input('starts_at')))) {
                        $fail('تاريخ الانتهاء يجب أن يكون في تاريخ البداية أو بعده.');
                    }
                },
            ],
            'max_discount' => 'nullable|numeric|min:1',
            'usage_limit' => 'nullable|integer|min:1',
            'max_uses_per_user' => 'nullable|integer|min:1',
            'first_order_only' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'apply_to' => 'nullable|in:all,products,categories',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'integer|exists:products,id',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:categories,id',
        ], [
            'code.required' => 'أدخل كود الكوبون.',
            'code.unique' => 'هذا الكود مستخدم لكوبون آخر.',
            'code.max' => 'كود الكوبون لا يتجاوز 50 حرفاً.',
            'description.max' => 'الوصف لا يتجاوز 255 حرفاً.',
            'discount_type.required' => 'اختر نوع الخصم.',
            'discount_type.in' => 'نوع الخصم المحدد غير صالح.',
            'value.required_unless' => 'أدخل قيمة الخصم.',
            'value.numeric' => 'قيمة الخصم يجب أن تكون رقماً.',
            'value.min' => 'قيمة الخصم يجب أن تكون أكبر من صفر.',
            'value.max' => 'قيمة الخصم تتجاوز الحد المسموح.',
            'min_order.numeric' => 'الحد الأدنى للطلب يجب أن يكون رقماً.',
            'min_order.min' => 'الحد الأدنى للطلب لا يمكن أن يكون سالباً.',
            'starts_at.date' => 'تاريخ البداية غير صالح.',
            'expires_at.date' => 'تاريخ الانتهاء غير صالح.',
            'max_discount.numeric' => 'الحد الأقصى للخصم يجب أن يكون رقماً.',
            'max_discount.min' => 'الحد الأقصى للخصم يجب أن يكون أكبر من صفر.',
            'usage_limit.integer' => 'حد الاستخدام الإجمالي يجب أن يكون رقماً صحيحاً.',
            'usage_limit.min' => 'حد الاستخدام الإجمالي يجب أن يكون 1 على الأقل.',
            'max_uses_per_user.integer' => 'حد الاستخدام لكل عميل يجب أن يكون رقماً صحيحاً.',
            'max_uses_per_user.min' => 'حد الاستخدام لكل عميل يجب أن يكون 1 على الأقل.',
            'apply_to.in' => 'نطاق تطبيق الكوبون غير صالح.',
            'product_ids.*.exists' => 'أحد المنتجات المحددة غير موجود.',
            'category_ids.*.exists' => 'أحد التصنيفات المحددة غير موجود.',
        ], [
            'code' => 'كود الكوبون',
            'description' => 'الوصف',
            'discount_type' => 'نوع الخصم',
            'value' => 'قيمة الخصم',
            'min_order' => 'الحد الأدنى للطلب',
            'starts_at' => 'تاريخ البداية',
            'expires_at' => 'تاريخ الانتهاء',
            'max_discount' => 'الحد الأقصى للخصم',
            'usage_limit' => 'حد الاستخدام الإجمالي',
            'max_uses_per_user' => 'حد الاستخدام لكل عميل',
            'first_order_only' => 'الطلب الأول فقط',
            'is_active' => 'حالة التفعيل',
            'apply_to' => 'نطاق التطبيق',
            'product_ids' => 'المنتجات',
            'category_ids' => 'التصنيفات',
        ]);

        if (($data['apply_to'] ?? null) === Coupon::SCOPE_PRODUCTS && empty($data['product_ids'])) {
            throw ValidationException::withMessages([
                'product_ids' => 'اختر منتجاً واحداً على الأقل عند تخصيص الكوبون لمنتجات محددة.',
            ]);
        }

        if (($data['apply_to'] ?? null) === Coupon::SCOPE_CATEGORIES && empty($data['category_ids'])) {
            throw ValidationException::withMessages([
                'category_ids' => 'اختر تصنيفاً واحداً على الأقل عند تخصيص الكوبون لتصنيفات محددة.',
            ]);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(Request $request, array $data, ?Coupon $coupon = null): array
    {
        $type = (string) $data['discount_type'];
        $applyTo = $type === Coupon::TYPE_FREE_SHIPPING
            ? Coupon::SCOPE_ALL
            : (string) ($data['apply_to'] ?? Coupon::SCOPE_ALL);

        $isActive = $request->has('is_active')
            ? $request->boolean('is_active')
            : ($coupon?->is_active ?? true);

        return [
            'code' => $data['code'],
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'discount_type' => $type,
            'value' => $type === Coupon::TYPE_FREE_SHIPPING ? 0 : (float) $data['value'],
            'min_order' => (float) ($data['min_order'] ?? 0),
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'max_discount' => $type === Coupon::TYPE_PERCENT && filled($data['max_discount'] ?? null)
                ? (float) $data['max_discount']
                : null,
            'usage_limit' => filled($data['usage_limit'] ?? null) ? (int) $data['usage_limit'] : null,
            'max_uses_per_user' => filled($data['max_uses_per_user'] ?? null) ? (int) $data['max_uses_per_user'] : null,
            'first_order_only' => $request->boolean('first_order_only'),
            'apply_to' => $applyTo,
            'is_active' => $isActive,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncScope(Coupon $coupon, array $data): void
    {
        $applyTo = $coupon->apply_to;

        if ($applyTo === Coupon::SCOPE_PRODUCTS) {
            $ids = array_map('intval', (array) ($data['product_ids'] ?? []));
            $coupon->products()->sync($ids);
            $coupon->categories()->detach();
        } elseif ($applyTo === Coupon::SCOPE_CATEGORIES) {
            $ids = array_map('intval', (array) ($data['category_ids'] ?? []));
            $coupon->categories()->sync($ids);
            $coupon->products()->detach();
        } else {
            $coupon->products()->detach();
            $coupon->categories()->detach();
        }
    }
}
