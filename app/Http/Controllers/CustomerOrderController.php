<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class CustomerOrderController extends Controller
{
    // عرض قائمة طلبات العميل
    public function index()
    {
        $orders = Order::where('user_id', Auth::id())->latest()->get();
        return view('customer.orders.index', compact('orders'));
    }

    // عرض تفاصيل طلب معين
    public function show($id)
    {
        // تأكد أن الطلب يخص هذا العميل وليس عميلاً آخر
        $order = Order::with(['items.product', 'statusEvents'])
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('customer.orders.show', compact('order'));
    }

    // صفحة تتبع الطلب (شريط زمني)
    public function track($id)
    {
        $order = Order::with(['items.product', 'statusEvents'])
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('customer.orders.track', compact('order'));
    }
}
