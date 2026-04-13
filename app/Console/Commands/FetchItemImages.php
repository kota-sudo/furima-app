<?php

namespace App\Console\Commands;

use App\Models\Item;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class FetchItemImages extends Command
{
    protected $signature   = 'items:fetch-images {--force : image_pathがある商品も上書きする}';
    protected $description = 'picsum.photos からサンプル画像を取得して全商品に設定する';

    public function handle(): int
    {
        $query = Item::withTrashed();
        if (!$this->option('force')) {
            $query->whereNull('image_path')->orWhere('image_path', '');
        }

        $items = $query->get();
        $this->info("対象商品数: {$items->count()} 件");

        Storage::disk('public')->makeDirectory('items');

        $bar = $this->output->createProgressBar($items->count());
        $bar->start();

        $failed = 0;
        foreach ($items as $item) {
            $seed     = $item->id * 7 + 13; // バリエーションを持たせるための乗数
            $url      = "https://picsum.photos/seed/{$seed}/600/600";
            $filename = "items/picsum_{$item->id}.jpg";

            try {
                $response = Http::timeout(15)->get($url);
                if ($response->successful()) {
                    Storage::disk('public')->put($filename, $response->body());
                    $item->updateQuietly(['image_path' => $filename]);
                } else {
                    $failed++;
                    $this->newLine();
                    $this->warn("ID={$item->id} 取得失敗: HTTP {$response->status()}");
                }
            } catch (\Throwable $e) {
                $failed++;
                $this->newLine();
                $this->warn("ID={$item->id} 例外: {$e->getMessage()}");
            }

            $bar->advance();
            usleep(80_000); // picsum への過負荷を避ける（80ms）
        }

        $bar->finish();
        $this->newLine();

        $success = $items->count() - $failed;
        $this->info("完了: {$success} 件成功 / {$failed} 件失敗");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
