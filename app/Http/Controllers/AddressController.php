<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AddressController extends Controller
{
    private const MAX_ADDRESSES = 10;

    public function index(): View
    {
        $user = Auth::user();

        return view('addresses.index', [
            'addresses' => $user->addresses()
                ->with('shippingZone')
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get(),
            'zones' => ShippingZone::where('is_active', true)->orderBy('city')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->addresses()->count() >= self::MAX_ADDRESSES) {
            return redirect()->route('addresses.index')
                ->with('error', 'وصلت للحد الأقصى (' . self::MAX_ADDRESSES . ' عناوين). احذف عنواناً قديماً لإضافة عنوان جديد.');
        }

        $data = $this->validated($request);

        $isDefault = $request->boolean('is_default') || ! $user->addresses()->exists();

        DB::transaction(function () use ($user, $data, $isDefault) {
            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create($data + ['is_default' => $isDefault]);
        });

        return redirect()->route('addresses.index')
            ->with('success', $isDefault ? 'تم إضافة العنوان وتعيينه كافتراضي.' : 'تم إضافة العنوان بنجاح.');
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        $this->ensureOwner($address);

        $data = $this->validated($request);
        $makeDefault = $request->boolean('is_default');

        DB::transaction(function () use ($address, $data, $makeDefault) {
            $user = $address->user;

            if ($makeDefault) {
                $user->addresses()
                    ->whereKeyNot($address->getKey())
                    ->update(['is_default' => false]);
            }

            $address->update($data);
            $address->forceFill(['is_default' => $makeDefault])->save();

            // نضمن بقاء عنوان افتراضي واحد على الأقل بعد التعديل.
            $this->ensureDefault($user, $address);
        });

        return redirect()->route('addresses.index')->with('success', 'تم تحديث العنوان بنجاح.');
    }

    public function destroy(Address $address): RedirectResponse
    {
        $this->ensureOwner($address);

        $user = $address->user;
        $wasDefault = $address->is_default;

        DB::transaction(function () use ($address, $user, $wasDefault) {
            $address->delete();

            if ($wasDefault) {
                $this->ensureDefault($user);
            }
        });

        return redirect()->route('addresses.index')->with('success', 'تم حذف العنوان.');
    }

    public function setDefault(Address $address): RedirectResponse
    {
        $this->ensureOwner($address);

        DB::transaction(function () use ($address) {
            $address->user->addresses()
                ->whereKeyNot($address->getKey())
                ->update(['is_default' => false]);

            $address->forceFill(['is_default' => true])->save();
        });

        return redirect()->route('addresses.index')->with('success', 'تم تعيين «' . $address->display_label . '» كعنوان افتراضي.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'label' => 'nullable|string|max:50',
            'recipient_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'shipping_zone_id' => 'required|exists:shipping_zones,id',
            'address' => 'required|string|max:1000',
            'is_default' => 'nullable|boolean',
        ], [], [
            'label' => 'اسم العنوان',
            'recipient_name' => 'اسم المستلم',
            'phone' => 'رقم الهاتف',
            'shipping_zone_id' => 'المحافظة',
            'address' => 'تفاصيل العنوان',
        ]);

        $zone = ShippingZone::where('id', $data['shipping_zone_id'])
            ->where('is_active', true)
            ->first();

        if (! $zone) {
            throw ValidationException::withMessages([
                'shipping_zone_id' => 'المحافظة المحددة غير متاحة للتوصيل حالياً.',
            ]);
        }

        unset($data['is_default']);
        $data['city'] = $zone->city;
        $data['label'] = filled($data['label'] ?? null) ? trim($data['label']) : null;

        return $data;
    }

    private function ensureOwner(Address $address): void
    {
        abort_unless((int) $address->user_id === (int) Auth::id(), 404);
    }

    private function ensureDefault(User $user, ?Address $exclude = null): void
    {
        if ($user->addresses()->where('is_default', true)->exists()) {
            return;
        }

        $fallback = $user->addresses()
            ->when($exclude, fn ($query) => $query->whereKeyNot($exclude->getKey()))
            ->orderBy('id')
            ->first() ?? $exclude;

        $fallback?->update(['is_default' => true]);
    }
}
