<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Item;
use App\Models\Block;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    // 出品者プロフィールページ（ゲスト閲覧可）
    public function show(User $user): View
    {
        $items = Item::where('user_id', $user->id)
            ->published()
            ->latest()
            ->paginate(12);

        $isBlocked = Auth::check()
            ? Block::where('blocker_id', Auth::id())->where('blocked_id', $user->id)->exists()
            : false;

        $reviewsReceived = \App\Models\Review::whereHas('purchase.item', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })->with('reviewer')->latest()->take(10)->get();

        $avgRating = $reviewsReceived->count() > 0 ? round($reviewsReceived->avg('rating'), 1) : 0;

        return view('profile.show', compact('user', 'items', 'isBlocked', 'reviewsReceived', 'avgRating'));
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image) {
                Storage::disk('public')->delete($user->profile_image);
            }
            $data['profile_image'] = $request->file('profile_image')->store('profiles', 'public');
        }

        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
