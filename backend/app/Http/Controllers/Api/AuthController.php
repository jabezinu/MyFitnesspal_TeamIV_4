<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserSession;
use App\Models\LoginAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'required|date|before:today',
            'gender' => 'required|in:male,female,other',
            'height_cm' => 'required|numeric|min:50|max:300',
            'activity_level' => 'required|in:sedentary,lightly_active,moderately_active,very_active,extremely_active',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = User::create([
                'email' => $request->email,
                'password_hash' => Hash::make($request->password),
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'date_of_birth' => $request->date_of_birth,
                'gender' => $request->gender,
                'height_cm' => $request->height_cm,
                'activity_level' => $request->activity_level,
                'role' => 'user',
                'is_active' => true,
            ]);

            // Create session
            $sessionId = Str::random(64);
            UserSession::create([
                'session_id' => $sessionId,
                'user_id' => $user->user_id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'expires_at' => Carbon::now()->addHours(24),
                'is_active' => true,
            ]);

            // Log successful registration
            LoginAttempt::create([
                'email' => $request->email,
                'ip_address' => $request->ip(),
                'success' => true,
                'attempted_at' => now(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User registered successfully',
                'data' => [
                    'user' => [
                        'user_id' => $user->user_id,
                        'email' => $user->email,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'role' => $user->role,
                    ],
                    'session_token' => $sessionId,
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        // Log login attempt
        LoginAttempt::create([
            'email' => $request->email,
            'ip_address' => $request->ip(),
            'success' => false, // Will update if successful
            'attempted_at' => now(),
            'user_agent' => $request->userAgent(),
        ]);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Check if account is locked
        if ($user->isAccountLocked()) {
            return response()->json([
                'success' => false,
                'message' => 'Account is temporarily locked. Please try again later.'
            ], 423);
        }

        // Check if account is active
        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Account is deactivated'
            ], 403);
        }

        // Verify password
        if (!Hash::check($request->password, $user->password_hash)) {
            // Increment failed attempts
            $user->increment('failed_login_attempts');
            
            // Lock account after 5 failed attempts
            if ($user->failed_login_attempts >= 5) {
                $user->update([
                    'account_locked_until' => Carbon::now()->addMinutes(30)
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Successful login - reset failed attempts
        $user->update([
            'failed_login_attempts' => 0,
            'account_locked_until' => null,
            'last_login' => now(),
        ]);

        // Create new session
        $sessionId = Str::random(64);
        UserSession::create([
            'session_id' => $sessionId,
            'user_id' => $user->user_id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'expires_at' => Carbon::now()->addHours(24),
            'is_active' => true,
        ]);

        // Update login attempt to successful
        LoginAttempt::where('email', $request->email)
            ->where('ip_address', $request->ip())
            ->latest()
            ->first()
            ->update(['success' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => [
                    'user_id' => $user->user_id,
                    'email' => $user->email,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'role' => $user->role,
                ],
                'session_token' => $sessionId,
            ]
        ]);
    }

    public function logout(Request $request)
    {
        $sessionToken = $request->bearerToken();
        
        if ($sessionToken) {
            UserSession::where('session_id', $sessionToken)
                ->update(['is_active' => false]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        
        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'user_id' => $user->user_id,
                    'email' => $user->email,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'date_of_birth' => $user->date_of_birth,
                    'gender' => $user->gender,
                    'height_cm' => $user->height_cm,
                    'activity_level' => $user->activity_level,
                    'role' => $user->role,
                    'daily_calories' => $user->calculateDailyCalories(),
                ]
            ]
        ]);
    }
}