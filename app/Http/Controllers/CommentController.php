<?php

namespace App\Http\Controllers;

use App\Events\NewCommentPosted;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Item;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Item $item)
    {
        $comment = Comment::create([
            'user_id' => Auth::id(),
            'item_id' => $item->id,
            'body'    => $request->validated()['body'],
        ]);

        $comment->load('user');

        // 出品者への通知
        if ($item->user_id !== Auth::id()) {
            Notification::create([
                'user_id' => $item->user_id,
                'type'    => 'new_comment',
                'data'    => [
                    'item_id'        => $item->id,
                    'item_name'      => $item->name,
                    'commenter_name' => Auth::user()->name,
                    'comment_body'   => mb_substr($comment->body, 0, 50),
                ],
            ]);
        }

        // ① リアルタイムBroadcast（商品ページ全員に配信）
        broadcast(new NewCommentPosted($comment))->toOthers();

        return back()->with('success', 'コメントを投稿しました。');
    }

    public function destroy(Comment $comment)
    {
        if (Auth::id() !== $comment->user_id) {
            abort(403);
        }

        $comment->delete();

        return back()->with('success', 'コメントを削除しました。');
    }
}
