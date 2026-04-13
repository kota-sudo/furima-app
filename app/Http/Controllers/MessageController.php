<?php

namespace App\Http\Controllers;

use App\Events\NewMessageSent;
use App\Http\Requests\StoreMessageRequest;
use App\Models\Message;
use App\Models\Purchase;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    public function show(Purchase $purchase)
    {
        $user = Auth::user();
        $purchase->load(['item.user', 'messages.sender', 'review']);

        $isBuyer  = $purchase->user_id === $user->id;
        $isSeller = $purchase->item->user_id === $user->id;

        if (!$isBuyer && !$isSeller) abort(403);

        return view('messages.show', compact('purchase', 'isBuyer', 'isSeller'));
    }

    public function store(StoreMessageRequest $request, Purchase $purchase)
    {
        $user = Auth::user();

        $isBuyer  = $purchase->user_id === $user->id;
        $isSeller = $purchase->item->user_id === $user->id;

        if (!$isBuyer && !$isSeller) abort(403);

        $message = Message::create([
            'purchase_id' => $purchase->id,
            'sender_id'   => $user->id,
            'body'        => $request->validated()['body'],
        ]);

        $message->load('sender');

        // ① リアルタイムBroadcast（プライベートチャンネル）
        broadcast(new NewMessageSent($message))->toOthers();

        if ($request->expectsJson()) {
            return response()->json([
                'id'          => $message->id,
                'body'        => $message->body,
                'sender_id'   => $message->sender_id,
                'sender_name' => $message->sender->name,
                'created_at'  => $message->created_at->format('m/d H:i'),
            ]);
        }

        return back()->with('success', 'メッセージを送信しました。');
    }
}
