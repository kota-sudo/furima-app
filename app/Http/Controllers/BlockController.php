<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class BlockController extends Controller
{
    public function store(User $user)
    {
        if (Auth::id() === $user->id) {
            return back()->with('error', '自分をブロックすることはできません。');
        }

        Block::firstOrCreate([
            'blocker_id' => Auth::id(),
            'blocked_id' => $user->id,
        ]);

        return back()->with('success', "このユーザーをブロックしました。");
    }

    public function destroy(User $user)
    {
        Block::where('blocker_id', Auth::id())
            ->where('blocked_id', $user->id)
            ->delete();

        return back()->with('success', 'ブロックを解除しました。');
    }
}
