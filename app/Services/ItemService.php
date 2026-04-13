<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Tag;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ItemService
{
    /**
     * 商品を出品する
     */
    public function create(array $data, ?UploadedFile $image, array $subImages, ?string $tagsRaw, int $userId): Item
    {
        $data['user_id']  = $userId;
        $data['is_draft'] = $data['is_draft'] ?? false;

        if ($image) {
            $data['image_path'] = $this->storeImage($image, 'items');
        }

        unset($data['image'], $data['sub_images'], $data['tags']);

        $item = Item::create($data);

        $this->syncTags($item, $tagsRaw);
        $this->storeSubImages($item, $subImages);

        Cache::forget('popular_tags');

        return $item;
    }

    /**
     * 商品を更新する
     */
    public function update(Item $item, array $data, ?UploadedFile $image, array $subImages, ?string $tagsRaw): Item
    {
        $data['is_draft'] = $data['is_draft'] ?? false;

        if ($image) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $data['image_path'] = $this->storeImage($image, 'items');
        }

        unset($data['image'], $data['sub_images'], $data['tags']);

        $item->update($data);
        $this->syncTags($item, $tagsRaw);
        $this->storeSubImages($item, $subImages, $item->images()->count());

        Cache::forget('popular_tags');

        return $item;
    }

    /**
     * 商品を削除する（ソフトデリート + ストレージ削除）
     */
    public function delete(Item $item): void
    {
        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }
        foreach ($item->images as $img) {
            Storage::disk('public')->delete($img->image_path);
        }
        $item->delete();
    }

    private function storeImage(UploadedFile $file, string $directory): string
    {
        $path     = $file->store($directory, 'public');
        $fullPath = storage_path('app/public/' . $path);
        $this->stripExif($fullPath, $file->getMimeType());
        return $path;
    }

    private function stripExif(string $filePath, string $mimeType): void
    {
        if (!in_array($mimeType, ['image/jpeg', 'image/jpg'])) return;
        $content = file_get_contents($filePath);
        if (!$content) return;

        $soi     = substr($content, 0, 2);
        $rest    = substr($content, 2);
        $cleaned = $soi;
        $i = 0; $len = strlen($rest);

        while ($i < $len - 1) {
            if ($rest[$i] !== "\xFF") { $cleaned .= substr($rest, $i); break; }
            $marker = $rest[$i + 1];
            if ($marker === "\xDA") { $cleaned .= substr($rest, $i); break; }
            if (in_array($marker, ["\xD8", "\xD9"])) { $cleaned .= $rest[$i] . $rest[$i + 1]; $i += 2; continue; }
            if ($i + 3 >= $len) break;
            $segLen = (ord($rest[$i + 2]) << 8) | ord($rest[$i + 3]);
            if ($marker === "\xE1" && $i + 5 < $len && substr($rest, $i + 4, 4) === 'Exif') { $i += 2 + $segLen; continue; }
            $cleaned .= substr($rest, $i, 2 + $segLen);
            $i += 2 + $segLen;
        }

        file_put_contents($filePath, $cleaned);
    }

    private function syncTags(Item $item, ?string $tagsRaw): void
    {
        if ($tagsRaw === null || trim($tagsRaw) === '') {
            $item->tags()->detach();
            return;
        }
        $tagNames = array_unique(array_filter(array_map('trim', explode(',', $tagsRaw))));
        $tagNames = array_slice($tagNames, 0, 10);
        $tagIds   = collect($tagNames)->map(fn($name) => Tag::firstOrCreate(['name' => $name])->id);
        $item->tags()->sync($tagIds);
    }

    private function storeSubImages(Item $item, array $files, int $startOrder = 0): void
    {
        foreach ($files as $idx => $file) {
            if (!$file instanceof UploadedFile) continue;
            ItemImage::create([
                'item_id'    => $item->id,
                'image_path' => $this->storeImage($file, 'items'),
                'sort_order' => $startOrder + $idx,
            ]);
        }
    }
}
