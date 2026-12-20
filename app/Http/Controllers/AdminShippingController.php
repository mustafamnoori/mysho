<?php

namespace App\Http\Controllers;

use App\Models\ShippingZone;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class AdminShippingController extends Controller
{
    public function index()
    {
        $zones = ShippingZone::orderBy('city')->get();
        return view('admin.shipping.index', compact('zones'));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $request->validate([
            'city' => 'required|string|max:100|unique:shipping_zones,city',
            'cost' => 'required|numeric|min:0',
        ]);

        $zone = ShippingZone::create([
            'city'      => trim($request->city),
            'cost'      => (float) $request->cost,
            'is_active' => true,
        ]);

        $logger->created($zone, $zone->city);

        return back()->with('success', 'تمت إضافة المحافظة بنجاح.');
    }

    public function update(Request $request, ShippingZone $shippingZone, ActivityLogger $logger)
    {
        $request->validate([
            'city'      => 'required|string|max:100|unique:shipping_zones,city,' . $shippingZone->id,
            'cost'      => 'required|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $before = $shippingZone->getAttributes();

        $shippingZone->update([
            'city'      => trim($request->city),
            'cost'      => (float) $request->cost,
            'is_active' => $request->has('is_active'),
        ]);

        $logger->updated($shippingZone, $before, $shippingZone->city);

        return back()->with('success', 'تم تحديث سعر التوصيل بنجاح.');
    }

    public function destroy(ShippingZone $shippingZone, ActivityLogger $logger)
    {
        $city = $shippingZone->city;

        $shippingZone->delete();

        $logger->deleted($shippingZone, $city);

        return back()->with('success', 'تم حذف المحافظة.');
    }
}
