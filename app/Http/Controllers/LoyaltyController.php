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

        $totalEarned = $loyalty->totalEarned($user);
        $totalRedeemed = $loyalty->totalRedeemed($user);

        return view('loyalty.index', compact('user', 'settings', 'transactions', 'totalEarned', 'totalRedeemed'));
    }
}
