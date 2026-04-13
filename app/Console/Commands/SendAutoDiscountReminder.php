<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SendAutoDiscountReminder extends Command
{
    protected $signature   = 'items:remind-unsold';
    protected $description = '長期未販売商品の出品者にリマインド通知を送る';

    public function handle(): int
    {
        // 30日以上売れていない商品の出品者に通知
        \App\Models\Item::available()
            ->where('created_at', '<=', now()->subDays(30))
            ->with('user')
            ->chunk(100, function ($items) {
                foreach ($items as $item) {
                    $item->user->notifications()->create([
                        'type'    => 'unsold_reminder',
                        'data'    => json_encode([
                            'item_id'   => $item->id,
                            'item_name' => $item->name,
                            'days'      => $item->created_at->diffInDays(now()),
                        ]),
                        'read_at' => null,
                    ]);
                }
            });

        $this->info('リマインド通知を送信しました。');
        return Command::SUCCESS;
    }
}
