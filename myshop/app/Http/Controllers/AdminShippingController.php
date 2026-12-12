<?php

namespace App\Http\Controllers;

use App\Models\ShippingZone;
use Illuminate\Http\Request;

class AdminShippingController extends Controller
{
    public function index()
    {
        $zones = ShippingZone::orderBy('city')->get();
        return view('admin.shipping.index', compact('zones'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'city' => 'required|string|max:100|unique:shipping_zones,city',
            'cost' => 'required|numeric|min:0',
        ]);

        ShippingZone::create([
            'city'      => $request->city,
            'cost'      => $request->cost,
            'is_active' => true,
        ]);

        return back()->with('success', 'تمت إضافة المحافظة بنجاح.');
    }

    public function update(Request $request, ShippingZone $shippingZone)
    {
        $request->validate([
            'cost'      => 'required|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $shippingZone->update([
            'cost'      => $request->cost,
            'is_active' => $request->has('is_active'),
        ]);

        return back()->with('success', 'تم تحديث سعر التوصيل بنجاح.');
    }

    public function destroy(ShippingZone $shippingZone)
    {
        $shippingZone->delete();
        return back()->with('success', 'تم حذف المحافظة.');
    }
}
