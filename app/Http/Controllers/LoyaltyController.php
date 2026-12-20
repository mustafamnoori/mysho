<?php

namespace App\Http\Controllers;

use App\Services\LoyaltyService;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    public function index(Request $request, LoyaltyService $loyalty)
    {
        $user = $request->user();
        $settings = $loyalty->settings();

        $transactions = $user->loyaltyTransactions()
            ->with('order')
            ->latest('id')
            ->paginate(15);

        $totalEarned = (int) $user->loyaltyTransactions()->where('type', 'earn')->sum('points');
        $totalRedeemed = (int) abs($user->loyaltyTransactions()->where('type', 'redeem')->sum('points'));

        return view('loyalty.index', compact('user', 'settings', 'transactions', 'totalEarned', 'totalRedeemed'));
    }
}
