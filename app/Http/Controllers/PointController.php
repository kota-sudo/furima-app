<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class PointController extends Controller
{
    public function index()
    {
        $user   = Auth::user();
        $points = $user->points()->latest()->paginate(20);
        $balance = $user->pointBalance();

        return view('points.index', compact('points', 'balance'));
    }
}
