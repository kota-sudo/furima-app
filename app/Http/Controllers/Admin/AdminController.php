<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\PayoutRequest;
use App\Models\Purchase;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'users'          => User::count(),
            'items'          => Item::withTrashed()->count(),
            'purchases'      => Purchase::where('payment_status', 'paid')->count(),
            'revenue'        => Purchase::where('payment_status', 'paid')->sum('net_amount'),
            'pending_reports'=> Report::where('status', 'pending')->count(),
            'pending_payouts'=> PayoutRequest::where('status', 'pending')->count(),
        ];

        $recentPurchases = Purchase::with(['user', 'item'])
            ->where('payment_status', 'paid')
            ->latest()->limit(10)->get();

        $recentUsers = User::latest()->limit(10)->get();

        return view('admin.dashboard', compact('stats', 'recentPurchases', 'recentUsers'));
    }

    // ユーザー一覧
    public function users(Request $request)
    {
        $users = User::withCount(['items', 'purchases'])
            ->when($request->input('q'), fn($q, $s) =>
                $q->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")
            )
            ->latest()->paginate(30);

        return view('admin.users', compact('users'));
    }

    // ユーザー操作
    public function banUser(User $user)
    {
        $user->update(['is_admin' => false]);
        $user->tokens()->delete();
        // ソフトバン: 商品を全て非表示
        $user->items()->update(['is_banned' => true]);
        return back()->with('success', "ユーザー {$user->name} をBANしました。");
    }

    public function verifyUser(User $user)
    {
        $user->update(['is_verified_seller' => true, 'verified_at' => now()]);
        return back()->with('success', "ユーザー {$user->name} を認証済みにしました。");
    }

    // 商品一覧
    public function items(Request $request)
    {
        $items = Item::withTrashed()
            ->with(['user', 'category'])
            ->when($request->input('q'), fn($q, $s) =>
                $q->where('name', 'like', "%$s%")
            )
            ->latest()->paginate(30);

        return view('admin.items', compact('items'));
    }

    public function banItem(Item $item)
    {
        $item->update(['is_banned' => true]);
        return back()->with('success', '商品を非表示にしました。');
    }

    public function unbanItem(Item $item)
    {
        $item->update(['is_banned' => false]);
        return back()->with('success', '商品を再表示しました。');
    }

    // 通報一覧
    public function reports(Request $request)
    {
        $reports = Report::with(['reporter', 'reportable'])
            ->when($request->input('status', 'pending'), fn($q, $s) =>
                $q->where('status', $s)
            )
            ->latest()->paginate(30);

        return view('admin.reports', compact('reports'));
    }

    public function resolveReport(Report $report)
    {
        $report->update(['status' => 'resolved', 'resolved_at' => now()]);
        return back()->with('success', '通報を解決済みにしました。');
    }

    // 振込申請
    public function payouts(Request $request)
    {
        $payouts = PayoutRequest::with('user')
            ->when($request->input('status', 'pending'), fn($q, $s) =>
                $q->where('status', $s)
            )
            ->latest()->paginate(30);

        return view('admin.payouts', compact('payouts'));
    }

    public function approvePayout(PayoutRequest $payout)
    {
        $payout->update(['status' => 'approved', 'processed_at' => now()]);
        return back()->with('success', '振込申請を承認しました。');
    }

    public function rejectPayout(Request $request, PayoutRequest $payout)
    {
        $payout->update([
            'status'       => 'rejected',
            'admin_note'   => $request->input('note'),
            'processed_at' => now(),
        ]);
        return back()->with('success', '振込申請を却下しました。');
    }

    public function completePayout(PayoutRequest $payout)
    {
        $payout->update(['status' => 'paid', 'processed_at' => now()]);
        // 残高から差し引き
        $payout->user->decrement('seller_balance', $payout->amount);
        return back()->with('success', '振込完了にしました。');
    }

    // 売上CSV
    public function exportSalesCsv(Request $request)
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to   = $request->input('to',   now()->toDateString());

        $purchases = Purchase::with(['user', 'item.user'])
            ->where('payment_status', 'paid')
            ->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=sales_{$from}_{$to}.csv",
        ];

        $callback = function () use ($purchases) {
            $fp = fopen('php://output', 'w');
            fprintf($fp, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM
            fputcsv($fp, ['購入日','購入者','商品名','出品者','価格','手数料率','手数料','振込額','注文ステータス']);
            foreach ($purchases as $p) {
                fputcsv($fp, [
                    $p->created_at->format('Y-m-d'),
                    $p->user->name,
                    $p->item->name,
                    $p->item->user->name,
                    $p->item->price,
                    $p->commission_rate . '%',
                    $p->commission_amount,
                    $p->net_amount,
                    $p->orderStatusLabel(),
                ]);
            }
            fclose($fp);
        };

        return response()->stream($callback, 200, $headers);
    }
}
