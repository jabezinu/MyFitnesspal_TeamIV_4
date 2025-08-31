<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FoodDiaryEntry;
use App\Models\QuickFoodEntry;
use App\Models\CardioExerciseEntry;
use App\Models\StrengthExerciseEntry;
use App\Models\QuickExerciseEntry;
use App\Models\WeightCheckin;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function getOverview(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today();
        
        // Today's nutrition
        $todayNutrition = $this->calculateDayNutrition($user->user_id, $today);
        
        // Today's exercise
        $todayExercise = $this->calculateDayExercise($user->user_id, $today);
        
        // Current weight and goal
        $currentWeight = $user->weightCheckins()->latest('checkin_date')->first();
        $activeGoal = $user->activeGoal;
        
        // Weekly progress
        $weekStart = Carbon::now()->startOfWeek();
        $weeklyProgress = $this->getWeeklyProgress($user->user_id, $weekStart);

        return response()->json([
            'success' => true,
            'data' => [
                'today' => [
                    'nutrition' => $todayNutrition,
                    'exercise' => $todayExercise,
                ],
                'current_weight' => $currentWeight?->weight_kg,
                'weight_goal' => $activeGoal?->weight_goal_kg,
                'daily_calorie_goal' => $activeGoal?->daily_calories_target ?? $user->calculateDailyCalories(),
                'weekly_progress' => $weeklyProgress,
            ]
        ]);
    }

    public function getProgress(Request $request)
    {
        $user = $request->user();
        $days = $request->get('days', 30);
        $startDate = Carbon::now()->subDays($days);

        // Weight progress
        $weightProgress = $user->weightCheckins()
            ->where('checkin_date', '>=', $startDate)
            ->orderBy('checkin_date')
            ->get(['checkin_date', 'weight_kg']);

        // Daily calorie intake
        $calorieProgress = FoodDiaryEntry::where('user_id', $user->user_id)
            ->where('entry_date', '>=', $startDate)
            ->select(
                'entry_date',
                DB::raw('SUM(calories_consumed) as total_calories')
            )
            ->groupBy('entry_date')
            ->orderBy('entry_date')
            ->get();

        // Add quick food entries
        $quickCalories = QuickFoodEntry::where('user_id', $user->user_id)
            ->where('entry_date', '>=', $startDate)
            ->select(
                'entry_date',
                DB::raw('SUM(calories) as total_calories')
            )
            ->groupBy('entry_date')
            ->get();

        // Merge calorie data
        $mergedCalories = $calorieProgress->concat($quickCalories)
            ->groupBy('entry_date')
            ->map(function ($group) {
                return [
                    'entry_date' => $group->first()->entry_date,
                    'total_calories' => $group->sum('total_calories')
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'weight_progress' => $weightProgress,
                'calorie_progress' => $mergedCalories,
                'period_days' => $days,
            ]
        ]);
    }

    public function getNutritionSummary(Request $request)
    {
        $user = $request->user();
        $date = $request->get('date', Carbon::today()->toDateString());
        
        $nutrition = $this->calculateDayNutrition($user->user_id, $date);
        $activeGoal = $user->activeGoal;

        $goals = [
            'calories' => $activeGoal?->daily_calories_target ?? $user->calculateDailyCalories(),
            'protein' => $activeGoal?->daily_protein_target ?? 0,
            'carbs' => $activeGoal?->daily_carbs_target ?? 0,
            'fat' => $activeGoal?->daily_fat_target ?? 0,
        ];

        $percentages = [
            'calories' => $goals['calories'] > 0 ? ($nutrition['calories'] / $goals['calories']) * 100 : 0,
            'protein' => $goals['protein'] > 0 ? ($nutrition['protein'] / $goals['protein']) * 100 : 0,
            'carbs' => $goals['carbs'] > 0 ? ($nutrition['carbs'] / $goals['carbs']) * 100 : 0,
            'fat' => $goals['fat'] > 0 ? ($nutrition['fat'] / $goals['fat']) * 100 : 0,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'consumed' => $nutrition,
                'goals' => $goals,
                'percentages' => $percentages,
            ]
        ]);
    }

    public function getExerciseSummary(Request $request)
    {
        $user = $request->user();
        $date = $request->get('date', Carbon::today()->toDateString());
        
        $exercise = $this->calculateDayExercise($user->user_id, $date);

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'exercise_summary' => $exercise,
            ]
        ]);
    }

    private function calculateDayNutrition($userId, $date)
    {
        // Regular food diary entries
        $diaryNutrition = FoodDiaryEntry::where('user_id', $userId)
            ->where('entry_date', $date)
            ->select(
                DB::raw('SUM(calories_consumed) as calories'),
                DB::raw('SUM(protein_consumed) as protein'),
                DB::raw('SUM(carbs_consumed) as carbs'),
                DB::raw('SUM(fat_consumed) as fat')
            )
            ->first();

        // Quick food entries
        $quickCalories = QuickFoodEntry::where('user_id', $userId)
            ->where('entry_date', $date)
            ->sum('calories');

        return [
            'calories' => ($diaryNutrition->calories ?? 0) + $quickCalories,
            'protein' => $diaryNutrition->protein ?? 0,
            'carbs' => $diaryNutrition->carbs ?? 0,
            'fat' => $diaryNutrition->fat ?? 0,
        ];
    }

    private function calculateDayExercise($userId, $date)
    {
        // Cardio exercises
        $cardioCalories = CardioExerciseEntry::where('user_id', $userId)
            ->where('entry_date', $date)
            ->sum('calories_burned');

        $cardioMinutes = CardioExerciseEntry::where('user_id', $userId)
            ->where('entry_date', $date)
            ->sum('duration_minutes');

        // Strength exercises
        $strengthCalories = StrengthExerciseEntry::where('user_id', $userId)
            ->where('entry_date', $date)
            ->sum('calories_burned');

        // Quick exercises
        $quickExercise = QuickExerciseEntry::where('user_id', $userId)
            ->where('entry_date', $date)
            ->select(
                DB::raw('SUM(calories_burned) as calories'),
                DB::raw('SUM(duration_minutes) as minutes')
            )
            ->first();

        return [
            'total_calories_burned' => $cardioCalories + $strengthCalories + ($quickExercise->calories ?? 0),
            'total_minutes' => $cardioMinutes + ($quickExercise->minutes ?? 0),
            'cardio_calories' => $cardioCalories,
            'strength_calories' => $strengthCalories,
        ];
    }

    private function getWeeklyProgress($userId, $weekStart)
    {
        $weekEnd = $weekStart->copy()->endOfWeek();
        
        $dailyData = [];
        for ($date = $weekStart->copy(); $date <= $weekEnd; $date->addDay()) {
            $dateStr = $date->toDateString();
            $dailyData[] = [
                'date' => $dateStr,
                'nutrition' => $this->calculateDayNutrition($userId, $dateStr),
                'exercise' => $this->calculateDayExercise($userId, $dateStr),
            ];
        }

        return $dailyData;
    }
}