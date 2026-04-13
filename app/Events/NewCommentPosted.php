<?php

namespace App\Events;

use App\Models\Comment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewCommentPosted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Comment $comment)
    {
    }

    // 商品詳細を見ている全員に配信（ゲストも含む公開チャンネル）
    public function broadcastOn(): array
    {
        return [new Channel("item.{$this->comment->item_id}")];
    }

    public function broadcastWith(): array
    {
        return [
            'id'           => $this->comment->id,
            'body'         => $this->comment->body,
            'user_name'    => $this->comment->user->name,
            'user_avatar'  => $this->comment->user->profileImageUrl(),
            'created_at'   => $this->comment->created_at->diffForHumans(),
        ];
    }
}
