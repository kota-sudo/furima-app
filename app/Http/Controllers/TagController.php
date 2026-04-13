<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    // タグ名オートコンプリート用
    public function search(Request $request)
    {
        $q = $request->input('q', '');

        $tags = Tag::where('name', 'like', "%{$q}%")
            ->withCount('items')
            ->orderByDesc('items_count')
            ->limit(10)
            ->pluck('name');

        return response()->json($tags);
    }
}
