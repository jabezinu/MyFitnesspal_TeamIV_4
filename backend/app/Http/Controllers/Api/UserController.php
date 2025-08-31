<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserGoal;
use App\Models\WeightCheckin;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class UserController extends Controller
{
    public function getProfile(Request $request)
    {
        $user = $request->user();
        $activeGoal = $user->activeGoal;
        $latestWeight = $user->weightCheckins()->latest('checkin_date')->first();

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
                    'daily_calories' => $user->calculateDailyCalories(),
                ],
                'active_goal' => $activeGoal,
                'current_weight' => $latestWeight?->weight_kg,
                'last_weight_checkin' => $latestWeight?->checkin_date,
            ]
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'date_of_birth' => 'sometimes|date|before:today',
            'gender' => 'sometimes|in:male,female,other',
            'height_cm' => 'sometimes|numeric|min:50|max:300',
            'activity_level' => 'sometimes|in:sedentary,lightly_active,moderately_active,very_active,extremely_active',
            'current_password' => 'required_with:new_password|string',
            'new_password' => 'sometimes|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Handle password change
        if ($request->has('new_password')) {
            if (!Hash::check($request->current_password, $user->password_hash)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ], 422);
            }
            $user->password_hash = Hash::make($request->new_password);
        }

        // Update other fields
        $user->fill($request->only([
            'first_name', 'last_name', 'date_of_birth', 
            'gender', 'height_cm', 'activity_level'
        ]));

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => $user
        ]);
    }

    // Goals Management
    public function getGoals(Request $request)
    {
        $user = $request->user();
        $goals = $user->goals()->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $goals
        ]);
    }

    public function createGoal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'daily_calories_target' => 'required|integer|min:800|max:5000',
            'daily_protein_target' => 'required|numeric|min:0',
            'daily_carbs_target' => 'required|numeric|min:0',
            'daily_fat_target' => 'required|numeric|min:0',
            'weight_goal_kg' => 'required|numeric|min:30|max:300',
            'goal_type' => 'required|in:lose_weight,gain_weight,maintain_weight',
            'target_date' => 'required|date|after:today',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Deactivate current active goal
        UserGoal::where('user_id', $request->user()->user_id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        $goal = UserGoal::create([
            'user_id' => $request->user()->user_id,
            'daily_calories_target' => $request->daily_calories_target,
            'daily_protein_target' => $request->daily_protein_target,
            'daily_carbs_target' => $request->daily_carbs_target,
            'daily_fat_target' => $request->daily_fat_target,
            'weight_goal_kg' => $request->weight_goal_kg,
            'goal_type' => $request->goal_type,
            'target_date' => $request->target_date,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Goal created successfully',
            'data' => $goal
        ], 201);
    }

    public function updateGoal(Request $request, $id)
    {
        $goal = UserGoal::where('goal_id', $id)
            ->where('user_id', $request->user()->user_id)
            ->first();

        if (!$goal) {
            return response()->json([
                'success' => false,
                'message' => 'Goal not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'daily_calories_target' => 'sometimes|integer|min:800|max:5000',
            'daily_protein_target' => 'sometimes|numeric|min:0',
            'daily_carbs_target' => 'sometimes|numeric|min:0',
            'daily_fat_target' => 'sometimes|numeric|min:0',
            'weight_goal_kg' => 'sometimes|numeric|min:30|max:300',
            'goal_type' => 'sometimes|in:lose_weight,gain_weight,maintain_weight',
            'target_date' => 'sometimes|date|after:today',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // If setting this goal as active, deactivate others
        if ($request->is_active === true) {
            UserGoal::where('user_id', $request->user()->user_id)
                ->where('goal_id', '!=', $id)
                ->update(['is_active' => false]);
        }

        $goal->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Goal updated successfully',
            'data' => $goal
        ]);
    }

    // Weight Checkins
    public function getWeightCheckins(Request $request)
    {
        $user = $request->user();
        $limit = $request->get('limit', 30);
        
        $checkins = $user->weightCheckins()
            ->orderBy('checkin_date', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $checkins
        ]);
    }

    public function addWeightCheckin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'weight_kg' => 'required|numeric|min:30|max:300',
            'checkin_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Check if checkin already exists for this date
        $existingCheckin = WeightCheckin::where('user_id', $request->user()->user_id)
            ->where('checkin_date', $request->checkin_date)
            ->first();

        if ($existingCheckin) {
            return response()->json([
                'success' => false,
                'message' => 'Weight checkin already exists for this date'
            ], 422);
        }

        $checkin = WeightCheckin::create([
            'user_id' => $request->user()->user_id,
            'weight_kg' => $request->weight_kg,
            'checkin_date' => $request->checkin_date,
            'notes' => $request->notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Weight checkin added successfully',
            'data' => $checkin
        ], 201);
    }

    public function updateWeightCheckin(Request $request, $id)
    {
        $checkin = WeightCheckin::where('checkin_id', $id)
            ->where('user_id', $request->user()->user_id)
            ->first();

        if (!$checkin) {
            return response()->json([
                'success' => false,
                'message' => 'Weight checkin not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'weight_kg' => 'required|numeric|min:30|max:300',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $checkin->update($request->only(['weight_kg', 'notes']));

        return response()->json([
            'success' => true,
            'message' => 'Weight checkin updated successfully',
            'data' => $checkin
        ]);
    }

    public function deleteWeightCheckin(Request $request, $id)
    {
        $checkin = WeightCheckin::where('checkin_id', $id)
            ->where('user_id', $request->user()->user_id)
            ->first();

        if (!$checkin) {
            return response()->json([
                'success' => false,
                'message' => 'Weight checkin not found'
            ], 404);
        }

        $checkin->delete();

        return response()->json([
            'success' => true,
            'message' => 'Weight checkin deleted successfully'
        ]);
    }

    // Notifications
    public function getNotifications(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $notifications
        ]);
    }

    public function markNotificationRead(Request $request, $id)
    {
        $notification = UserNotification::where('notification_id', $id)
            ->where('user_id', $request->user()->user_id)
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found'
            ], 404);
        }

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    }

    // Admin functions
    public function getAllUsers(Request $request)
    {
        $users = User::with(['activeGoal', 'weightCheckins' => function($query) {
            $query->latest('checkin_date')->limit(1);
        }])
        ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    public function updateUserStatus(Request $request, $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'is_active' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user->update(['is_active' => $request->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'User status updated successfully',
            'data' => $user
        ]);
    }
}