<?php

namespace App\Http\Controllers;

use App\Models\PayoutRequest;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PayoutController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // 振込可能残高 = 完了取引のnet_amount合計 - 申請済み合計
        $earned = Purchase::where('payment_status', 'paid')
            ->whereHas('item', fn($q) => $q->where('user_id', $user->id))
            ->whereIn('order_status', ['completed', 'delivered'])
            ->sum('net_amount');

        $requested = $user->payoutRequests()
            ->whereIn('status', ['pending', 'approved', 'paid'])
            ->sum('amount');

        $available = max(0, $earned - $requested);

        $requests = $user->payoutRequests()->paginate(10);

        return view('payouts.index', compact('available', 'earned', 'requested', 'requests'));
    }

    public function create()
    {
        $user = Auth::user();
        $available = $this->calcAvailable($user);
        return view('payouts.create', compact('available'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $available = $this->calcAvailable($user);

        $data = $request->validate([
            'amount'              => "required|integer|min:1000|max:{$available}",
            'bank_name'           => 'required|string|max:100',
            'bank_branch'         => 'required|string|max:100',
            'bank_account_type'   => 'required|in:普通,当座',
            'bank_account_number' => 'required|string|max:20',
            'bank_account_name'   => 'required|string|max:100',
        ]);

        if ($available < $request->integer('amount')) {
            return back()->with('error', '振込可能額を超えています。');
        }

        $user->payoutRequests()->create($data + ['user_id' => $user->id]);

        return redirect()->route('payouts.index')->with('success', '振込申請を送信しました。審査後に振込されます。');
    }

    private function calcAvailable($user): int
    {
        $earned = Purchase::where('payment_status', 'paid')
            ->whereHas('item', fn($q) => $q->where('user_id', $user->id))
            ->whereIn('order_status', ['completed', 'delivered'])
            ->sum('net_amount');

        $requested = $user->payoutRequests()
            ->whereIn('status', ['pending', 'approved', 'paid'])
            ->sum('amount');

        return (int) max(0, $earned - $requested);
    }
}
