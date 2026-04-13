<?php

namespace App\Http\Middleware;

use App\Listeners\LogLoginAttempt;
use Closure;
use Illuminate\Http\Request;

class CheckIpLock
{
    public function handle(Request $request, Closure $next)
    {
        if (LogLoginAttempt::isIpLocked($request->ip())) {
            return response()->json(['message' => 'アカウントが一時的にロックされています。1時間後にお試しください。'], 429);
        }
        return $next($request);
    }
}
