<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CouponController extends Controller
{
    /**
     * クーポンコードの検証（Ajax）
     */
    public function validate(Request $request)
    {
        $request->validate(['code' => 'required|string', 'price' => 'required|integer|min:1']);

        $coupon = Coupon::where('code', strtoupper($request->code))->first();

        if (!$coupon || !$coupon->isValid()) {
            return response()->json(['valid' => false, 'message' => '無効なクーポンコードです'], 422);
        }

        // 既に使用済みか
        $alreadyUsed = $coupon->uses()->where('user_id', Auth::id())->exists();
        if ($alreadyUsed) {
            return response()->json(['valid' => false, 'message' => 'このクーポンは既に使用済みです'], 422);
        }

        if ($request->price < $coupon->min_amount) {
            return response()->json([
                'valid'   => false,
                'message' => "このクーポンは¥" . number_format($coupon->min_amount) . "以上のお買い物に利用できます",
            ], 422);
        }

        $discount = $coupon->calcDiscount($request->price);

        return response()->json([
            'valid'    => true,
            'coupon_id' => $coupon->id,
            'discount' => $discount,
            'label'    => $coupon->formattedDiscount(),
            'name'     => $coupon->name,
        ]);
    }
}
