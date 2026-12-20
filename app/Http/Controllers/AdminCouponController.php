<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCouponController extends Controller
{
    public function index()
    {
        $coupons = Coupon::latest()->get();
        return view('admin.coupons.index', compact('coupons'));
    }

    public function create()
    {
        return view('admin.coupons.create');
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->code))]);

        $request->validate([
            'code' => 'required|string|unique:coupons,code|max:50',
            'discount_type' => 'required|in:percent,fixed',
            // النسبة المئوية لا تتجاوز 100%
            'value' => ['required', 'numeric', 'min:1', $request->discount_type === 'percent' ? 'max:100' : 'max:1000000'],
            'min_order' => 'nullable|numeric|min:0',
            'expires_at' => 'nullable|date',
            'usage_limit' => 'nullable|integer|min:1',
        ]);

        $coupon = Coupon::create([
            'code' => $request->code,
            'discount_type' => $request->discount_type,
            'value' => $request->value,
            'min_order' => $request->min_order ?? 0,
            'expires_at' => $request->expires_at,
            'usage_limit' => $request->usage_limit,
        ]);

        $logger->created($coupon, $coupon->code);

        return redirect()->route('admin.coupons.index')->with('success', 'تم إضافة الكوبون بنجاح!');
    }

    public function destroy(Coupon $coupon, ActivityLogger $logger)
    {
        $code = $coupon->code;

        $coupon->delete();

        $logger->deleted($coupon, $code);

        return redirect()->route('admin.coupons.index')->with('success', 'تم حذف الكوبون بنجاح!');
    }
}