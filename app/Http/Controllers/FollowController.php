<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FollowController extends Controller
{
    public function store(User $user)
    {
        if (Auth::id() === $user->id) {
            return back()->with('error', '自分自身はフォローできません');
        }

        Auth::user()->followings()->syncWithoutDetaching([$user->id]);

        return back()->with('success', "{$user->name} さんをフォローしました");
    }

    public function destroy(User $user)
    {
        Auth::user()->followings()->detach($user->id);

        return back()->with('success', "フォローを解除しました");
    }

    public function feed(Request $request)
    {
        $followingIds = Auth::user()->followings()->pluck('users.id');

        $items = \App\Models\Item::whereIn('user_id', $followingIds)
            ->with(['user', 'category'])
            ->withCount('favorites')
            ->available()
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('items.feed', compact('items'));
    }
}
