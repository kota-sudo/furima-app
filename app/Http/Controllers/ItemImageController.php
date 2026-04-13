<?php

namespace App\Http\Controllers;

use App\Models\ItemImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ItemImageController extends Controller
{
    // サブ画像の削除
    public function destroy(ItemImage $image)
    {
        // 出品者本人のみ
        if ($image->item->user_id !== Auth::id()) {
            abort(403);
        }

        Storage::disk('public')->delete($image->image_path);
        $image->delete();

        return response()->json(['ok' => true]);
    }

    // drag&drop後の並び替え
    public function reorder(Request $request)
    {
        $request->validate([
            'orders'          => ['required', 'array'],
            'orders.*.id'     => ['required', 'exists:item_images,id'],
            'orders.*.order'  => ['required', 'integer', 'min:0'],
        ]);

        foreach ($request->input('orders') as $entry) {
            $image = ItemImage::find($entry['id']);

            if ($image && $image->item->user_id === Auth::id()) {
                $image->update(['sort_order' => $entry['order']]);
            }
        }

        return response()->json(['ok' => true]);
    }
}
