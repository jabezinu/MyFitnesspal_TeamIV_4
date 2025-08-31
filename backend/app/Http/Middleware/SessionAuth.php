<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\UserSession;
use Carbon\Carbon;

class SessionAuth
{
    public function handle(Request $request, Closure $next)
    {
        $sessionToken = $request->bearerToken();

        if (!$sessionToken) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication token required'
            ], 401);
        }

        $session = UserSession::where('session_id', $sessionToken)
            ->where('is_active', true)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired session'
            ], 401);
        }

        $user = User::where('user_id', $session->user_id)
            ->where('is_active', true)
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found or inactive'
            ], 401);
        }

        // Extend session expiry
        $session->update([
            'expires_at' => Carbon::now()->addHours(24)
        ]);

        // Add user to request
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $next($request);
    }
}