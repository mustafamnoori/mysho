<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\GiftCardService;
use App\Services\LoyaltyService;
use App\Services\ReferralService;
use App\Services\StoreMailer;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdminOrderController extends Controller
{
    // عرض جميع الطلبات في لوحة التحكم
    public function index(Request $request)
    {
        $statuses = ['pending', 'paid', 'shipped', 'delivered', 'cancelled'];
        $status = in_array($request->status, $statuses, true) ? $request->status : null;
        $unread = $request->boolean('unread');
        $search = trim((string) $request->q);

        $query = Order::with('user')->latest();

        if ($status) {
            $query->where('status', $status);
        }

        if ($unread) {
            $query->whereNull('admin_read_at');
        }

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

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
        $unreadCount = Order::whereNull('admin_read_at')->count();

        return view('admin.orders.index', compact('orders', 'counts', 'status', 'search', 'unread', 'unreadCount'));
    }

    // عرض تفاصيل طلب معين
    public function show(Order $order)
    {
        // فتح الطلب يعني أن المدير قرأه، فيختفي مؤشر «غير مقروء».
        $order->markAsRead();
        $order->load('items.product', 'user', 'statusEvents');

        return view('admin.orders.show', compact('order'));
    }

    // تعليم جميع الطلبات غير المقروءة كمقروءة
    public function markAllRead()
    {
        $updated = Order::whereNull('admin_read_at')->update(['admin_read_at' => now()]);

        if ($updated === 0) {
            return redirect()->back()->with('success', 'لا توجد طلبات غير مقروءة حالياً.');
        }

        return redirect()->back()->with('success', 'تم تحديد '.$updated.' طلب كمقروء.');
    }

    // تحديث حالة الطلب
    public function updateStatus(Request $request, Order $order, StoreMailer $mailer, WhatsAppNotifier $whatsapp, ActivityLogger $logger, LoyaltyService $loyalty, ReferralService $referrals, GiftCardService $giftCards)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,paid,shipped,delivered,cancelled',
            'note' => 'nullable|string|max:255',
        ]);

        $newStatus = $data['status'];
        $note = $data['note'] ?? null;
        $oldStatus = $order->status;

        try {
            DB::transaction(function () use ($order, $newStatus, $note, $logger, $loyalty, $referrals, $giftCards) {
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $oldStatus = $order->status;

                if ($oldStatus === $newStatus) {
                    // ملاحظة إدارية دون تغيير الحالة تُضاف للسجل الزمني فقط.
                    if ($note) {
                        $order->recordStatusEvent($oldStatus, $note, Auth::id());
                    }

                    return;
                }

                // إلغاء الطلب يُرجع الكميات للمخزون، وإعادة تفعيله تخصمها من جديد
                if ($oldStatus !== 'cancelled' && $newStatus === 'cancelled') {
                    $this->restoreStock($order);
                    $this->releaseCoupon($order);
                    $loyalty->reverseOrder($order, Auth::id());
                    $referrals->reverseForOrder($order, Auth::id());
                    $giftCards->reverseForOrder($order, Auth::id());
                } elseif ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                    $this->deductStock($order);
                    $this->consumeCoupon($order);
                    $loyalty->restoreOrder($order, Auth::id());
                    $referrals->restoreForOrder($order, Auth::id());
                    $giftCards->restoreForOrder($order, Auth::id());
                }

                $order->update(['status' => $newStatus]);
                $order->recordStatusEvent($newStatus, $note, Auth::id());

                if (in_array($newStatus, ['paid', 'delivered'], true)) {
                    $loyalty->rewardOrder($order, Auth::id());
                    $referrals->rewardForOrder($order, Auth::id());
                }

                $logger->updated($order, ['status' => $oldStatus], $order->order_number);
            });
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        // بريد تغيير الحالة يُرسل بعد نجاح المعاملة فقط، وليس عند إضافة ملاحظة إدارية.
        if ($oldStatus !== $newStatus) {
            $order->refresh();
            $mailer->orderStatusChanged($order, $oldStatus, $note);
            $whatsapp->orderStatusChanged($order, $note);
        }

        return redirect()->back()->with('success', 'تم تحديث حالة الطلب بنجاح!');
    }

    // حذف طلب نهائياً
    public function destroy(Order $order, ActivityLogger $logger, LoyaltyService $loyalty, ReferralService $referrals, GiftCardService $giftCards)
    {
        $orderNumber = $order->order_number;

        DB::transaction(function () use ($order, $loyalty, $referrals, $giftCards) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->load('items');

            // الطلب الملغي أُرجع مخزونه عند إلغائه، أما غيره فنُرجع كمياته الآن
            if ($order->status !== 'cancelled') {
                $this->restoreStock($order);
                $this->releaseCoupon($order);
                $loyalty->reverseOrder($order, Auth::id());
                $referrals->reverseForOrder($order, Auth::id());
                $giftCards->reverseForOrder($order, Auth::id());
            }

            $order->items()->delete();
            $order->statusEvents()->delete();
            $order->delete();
        });

        $logger->deleted($order, $orderNumber);

        return redirect()->route('admin.orders.index')
            ->with('success', 'تم حذف الطلب '.$order->order_number.' بنجاح.');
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
