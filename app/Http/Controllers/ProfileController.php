<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // لا يجوز حذف آخر حساب مشرف (يُقفل المتجر بلا إدارة)
        if ($user->role === 'admin' && User::where('role', 'admin')->where('id', '!=', $user->id)->doesntExist()) {
            return back()->withErrors(['password' => 'لا يمكن حذف حساب المشرف الوحيد.'], 'userDeletion');
        }

        Auth::logout();

        // الطلبات مرتبطة بالمستخدم بمفتاح أجنبي: نفصلها عنه (تبقى للسجلات) ثم نحذف الحساب
        DB::transaction(function () use ($user) {
            Order::where('user_id', $user->id)->update(['user_id' => null]);
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
