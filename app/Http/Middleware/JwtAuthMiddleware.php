<?php

namespace App\Http\Middleware;

use App\Helpers\JwtHelper;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class JwtAuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $authHeader = $request->header('Authorization');

        if (!$authHeader || strpos($authHeader, 'Bearer ') !== 0) {
            return response()->json([
                'result'  => '0',
                'message' => 'Unauthenticated. Token missing.',
                'data'    => [],
            ], 401);
        }

        $token   = substr($authHeader, 7);
        $payload = JwtHelper::decode($token);

        if (!$payload) {
            return response()->json([
                'result'  => '0',
                'message' => 'Invalid or expired token.',
                'data'    => [],
            ], 401);
        }

        $user = User::where('email', $payload->email)->first();

        if (!$user) {
            return response()->json([
                'result'  => '0',
                'message' => 'User not found.',
                'data'    => [],
            ], 401);
        }

        $request->merge(['auth_user' => $user]);

        return $next($request);
    }
}
