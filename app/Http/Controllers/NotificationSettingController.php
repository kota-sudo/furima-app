<?php

namespace App\Http\Controllers;

use App\Models\NotificationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationSettingController extends Controller
{
    public function edit()
    {
        $settings = NotificationSetting::getForUser(Auth::user());
        $types    = NotificationSetting::$types;
        return view('notifications.settings', compact('settings', 'types'));
    }

    public function update(Request $request)
    {
        $user  = Auth::user();
        $types = array_keys(NotificationSetting::$types);

        foreach ($types as $type) {
            $user->notificationSettings()->updateOrCreate(
                ['type' => $type],
                [
                    'in_app' => $request->boolean("in_app_{$type}"),
                    'email'  => $request->boolean("email_{$type}"),
                ]
            );
        }

        return back()->with('success', '通知設定を保存しました。');
    }
}
