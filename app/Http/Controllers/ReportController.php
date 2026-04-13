<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'reportable_type' => ['required', 'in:item,comment,user'],
            'reportable_id'   => ['required', 'integer'],
            'reason'          => ['required', 'in:' . implode(',', array_keys(Report::$reasons))],
            'body'            => ['nullable', 'string', 'max:500'],
        ]);

        $typeMap = [
            'item'    => Item::class,
            'comment' => Comment::class,
            'user'    => User::class,
        ];

        $modelClass = $typeMap[$request->reportable_type];
        $reportable = $modelClass::findOrFail($request->reportable_id);

        // 自分への通報防止
        $ownerId = match (true) {
            $reportable instanceof Item    => $reportable->user_id,
            $reportable instanceof Comment => $reportable->user_id,
            $reportable instanceof User    => $reportable->id,
            default => null,
        };

        if ($ownerId === Auth::id()) {
            return back()->with('error', '自分自身への通報はできません。');
        }

        // 重複通報防止
        $exists = Report::where('reporter_id', Auth::id())
            ->where('reportable_type', $modelClass)
            ->where('reportable_id', $request->reportable_id)
            ->exists();

        if ($exists) {
            return back()->with('error', 'すでに通報済みです。');
        }

        $reportable->reports()->create([
            'reporter_id' => Auth::id(),
            'reason'      => $request->reason,
            'body'        => $request->body,
        ]);

        return back()->with('success', '通報を受け付けました。内容を確認いたします。');
    }
}
