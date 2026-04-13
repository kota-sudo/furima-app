<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserApiController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user()->load('addresses');
        return response()->json([
            'id'            => $user->id,
            'name'          => $user->name,
            'email'         => $user->email,
            'point_balance' => $user->pointBalance(),
            'cart_count'    => $user->cartCount(),
            'addresses'     => $user->addresses,
        ]);
    }

    public function notifications(Request $request)
    {
        $notifications = $request->user()->notifications()
            ->latest()
            ->paginate(20);
        return response()->json($notifications);
    }

    public function readAllNotifications(Request $request)
    {
        $request->user()->notifications()->whereNull('read_at')->update(['read_at' => now()]);
        return response()->json(['message' => 'ok']);
    }

    public function cart(Request $request)
    {
        $items = $request->user()->cartItems()->with('item')->get();
        return response()->json($items);
    }

    /**
     * APIトークン発行 (email + password)
     */
    public function issueToken(Request $request)
    {
        $request->validate([
            'email'       => 'required|email',
            'password'    => 'required',
            'device_name' => 'required|string|max:100',
        ]);

        $user = \App\Models\User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['メールアドレスまたはパスワードが正しくありません。'],
            ]);
        }

        $token = $user->createToken($request->device_name)->plainTextToken;

        return response()->json(['token' => $token]);
    }

    /**
     * 現在のトークンを失効
     */
    public function revokeToken(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'トークンを無効化しました。']);
    }
}
