<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdminOrderController extends Controller
{
    // عرض جميع الطلبات في لوحة التحكم
    public function index(Request $request)
    {
        $statuses = ['pending', 'paid', 'shipped', 'delivered', 'cancelled'];
        $status = in_array($request->status, $statuses, true) ? $request->status : null;
        $search = trim((string) $request->q);

        $query = Order::with('user')->latest();

        if ($status) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('order_number', 'like', $like)
                  ->orWhere('shipping_address', 'like', $like)
                  ->orWhereHas('user', function ($u) use ($like) {
                      $u->where('name', 'like', $like)->orWhere('email', 'like', $like);
                  });
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        // عدد الطلبات لكل حالة (للتبويبات)
        $counts = Order::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.orders.index', compact('orders', 'counts', 'status', 'search'));
    }

    // عرض تفاصيل طلب معين
    public function show(Order $order)
    {
        $order->load('items.product', 'user');
        return view('admin.orders.show', compact('order'));
    }

    // تحديث حالة الطلب
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,paid,shipped,delivered,cancelled'
        ]);

        $newStatus = $request->status;

        try {
            DB::transaction(function () use ($order, $newStatus) {
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $oldStatus = $order->status;

                // إلغاء الطلب يُرجع الكميات للمخزون، وإعادة تفعيله تخصمها من جديد
                if ($oldStatus !== 'cancelled' && $newStatus === 'cancelled') {
                    $this->restoreStock($order);
                    $this->releaseCoupon($order);
                } elseif ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                    $this->deductStock($order);
                    $this->consumeCoupon($order);
                }

                $order->update(['status' => $newStatus]);
            });
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'تم تحديث حالة الطلب بنجاح!');
    }

    // حذف طلب نهائياً
    public function destroy(Order $order)
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->load('items');

            // الطلب الملغي أُرجع مخزونه عند إلغائه، أما غيره فنُرجع كمياته الآن
            if ($order->status !== 'cancelled') {
                $this->restoreStock($order);
                $this->releaseCoupon($order);
            }

            $order->items()->delete();
            $order->delete();
        });

        return redirect()->route('admin.orders.index')
            ->with('success', 'تم حذف الطلب ' . $order->order_number . ' بنجاح.');
    }

    // الطلب الملغي/المحذوف لا يُحسب ضمن استخدامات الكوبون
    private function releaseCoupon(Order $order): void
    {
        if ($order->coupon_code) {
            $coupon = Coupon::where('code', $order->coupon_code)
                ->lockForUpdate()
                ->first();

            if ($coupon && $coupon->used_count > 0) {
                $coupon->decrement('used_count');
            }
        }
    }

    private function consumeCoupon(Order $order): void
    {
        if ($order->coupon_code) {
            $coupon = Coupon::where('code', $order->coupon_code)->lockForUpdate()->first();

            if (! $coupon) {
                throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن الكوبون المرتبط لم يعد موجوداً.');
            }

            if ($coupon->isExpired()) {
                throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن الكوبون المرتبط منتهي الصلاحية.');
            }

            if ($coupon->isExhausted()) {
                throw new RuntimeException('لا يمكن إعادة تفعيل الطلب لأن الكوبون المرتبط استنفد حد الاستخدام.');
            }

            $coupon->increment('used_count');
        }
    }

    private function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            // withTrashed: قد يكون المنتج محذوفاً حذفاً ناعماً
            Product::withTrashed()->where('id', $item->product_id)->increment('stock', $item->quantity);
        }
    }

    private function deductStock(Order $order): void
    {
        foreach ($order->items as $item) {
            $product = Product::withTrashed()->lockForUpdate()->find($item->product_id);

            if (! $product || $product->stock < $item->quantity) {
                $name = $product ? $product->name : 'منتج محذوف';
                throw new RuntimeException("لا يمكن إعادة تفعيل الطلب: الكمية المتوفرة من «{$name}» لا تكفي.");
            }

            $product->decrement('stock', $item->quantity);
        }
    }
}
