<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FoodCategory;
use App\Models\FoodItem;
use App\Models\FoodDiaryEntry;
use App\Models\QuickFoodEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class FoodController extends Controller
{
    // Food Categories
    public function getCategories()
    {
        $categories = FoodCategory::all();
        
        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }

    // Food Items
    public function searchFoodItems(Request $request)
    {
        $query = FoodItem::with('category')
            ->where('is_public', true)
            ->where('is_verified', true);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('food_name', 'LIKE', "%{$search}%")
                  ->orWhere('brand', 'LIKE', "%{$search}%");
            });
        }

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $foodItems = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $foodItems
        ]);
    }

    public function getFoodItem($id)
    {
        $foodItem = FoodItem::with('category')->find($id);

        if (!$foodItem) {
            return response()->json([
                'success' => false,
                'message' => 'Food item not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $foodItem
        ]);
    }

    public function createFoodItem(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'food_name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'category_id' => 'required|exists:food_categories,category_id',
            'serving_size' => 'required|string|max:255',
            'serving_unit' => 'required|string|max:50',
            'calories_per_serving' => 'required|numeric|min:0',
            'protein_per_serving' => 'required|numeric|min:0',
            'carbs_per_serving' => 'required|numeric|min:0',
            'fat_per_serving' => 'required|numeric|min:0',
            'fiber_per_serving' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $foodItem = FoodItem::create([
            'food_name' => $request->food_name,
            'brand' => $request->brand,
            'category_id' => $request->category_id,
            'serving_size' => $request->serving_size,
            'serving_unit' => $request->serving_unit,
            'calories_per_serving' => $request->calories_per_serving,
            'protein_per_serving' => $request->protein_per_serving,
            'carbs_per_serving' => $request->carbs_per_serving,
            'fat_per_serving' => $request->fat_per_serving,
            'fiber_per_serving' => $request->fiber_per_serving,
            'is_verified' => false, // Requires admin approval
            'is_public' => true,
            'created_by_user_id' => $request->user()->user_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Food item created successfully (pending verification)',
            'data' => $foodItem
        ], 201);
    }

    // Food Diary
    public function getFoodDiary(Request $request)
    {
        $date = $request->get('date', Carbon::today()->toDateString());
        $user = $request->user();

        $entries = FoodDiaryEntry::with('foodItem.category')
            ->where('user_id', $user->user_id)
            ->where('entry_date', $date)
            ->get()
            ->groupBy('meal_type');

        $quickEntries = QuickFoodEntry::where('user_id', $user->user_id)
            ->where('entry_date', $date)
            ->get()
            ->groupBy('meal_type');

        // Calculate daily totals
        $dailyTotals = [
            'calories' => 0,
            'protein' => 0,
            'carbs' => 0,
            'fat' => 0,
        ];

        foreach ($entries->flatten() as $entry) {
            $dailyTotals['calories'] += $entry->calories_consumed;
            $dailyTotals['protein'] += $entry->protein_consumed;
            $dailyTotals['carbs'] += $entry->carbs_consumed;
            $dailyTotals['fat'] += $entry->fat_consumed;
        }

        foreach ($quickEntries->flatten() as $entry) {
            $dailyTotals['calories'] += $entry->calories;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'entries' => $entries,
                'quick_entries' => $quickEntries,
                'daily_totals' => $dailyTotals,
            ]
        ]);
    }

    public function addFoodDiaryEntry(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'food_id' => 'required|exists:food_items,food_id',
            'meal_type' => 'required|in:breakfast,lunch,dinner,snack',
            'serving_amount' => 'required|numeric|min:0.1',
            'entry_date' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $foodItem = FoodItem::find($request->food_id);
        $nutrition = FoodDiaryEntry::calculateNutrition($foodItem, $request->serving_amount);

        $entry = FoodDiaryEntry::create([
            'user_id' => $request->user()->user_id,
            'food_id' => $request->food_id,
            'meal_type' => $request->meal_type,
            'serving_amount' => $request->serving_amount,
            'entry_date' => $request->entry_date,
            ...$nutrition
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Food diary entry added successfully',
            'data' => $entry->load('foodItem')
        ], 201);
    }

    public function addQuickFoodEntry(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'food_name' => 'required|string|max:255',
            'meal_type' => 'required|in:breakfast,lunch,dinner,snack',
            'calories' => 'required|numeric|min:0',
            'entry_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $entry = QuickFoodEntry::create([
            'user_id' => $request->user()->user_id,
            'food_name' => $request->food_name,
            'meal_type' => $request->meal_type,
            'calories' => $request->calories,
            'entry_date' => $request->entry_date,
            'notes' => $request->notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Quick food entry added successfully',
            'data' => $entry
        ], 201);
    }

    public function updateFoodDiaryEntry(Request $request, $id)
    {
        $entry = FoodDiaryEntry::where('entry_id', $id)
            ->where('user_id', $request->user()->user_id)
            ->first();

        if (!$entry) {
            return response()->json([
                'success' => false,
                'message' => 'Food diary entry not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'serving_amount' => 'required|numeric|min:0.1',
            'meal_type' => 'required|in:breakfast,lunch,dinner,snack',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Recalculate nutrition
        $nutrition = FoodDiaryEntry::calculateNutrition($entry->foodItem, $request->serving_amount);

        $entry->update([
            'serving_amount' => $request->serving_amount,
            'meal_type' => $request->meal_type,
            ...$nutrition
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Food diary entry updated successfully',
            'data' => $entry->load('foodItem')
        ]);
    }

    public function deleteFoodDiaryEntry(Request $request, $id)
    {
        $entry = FoodDiaryEntry::where('entry_id', $id)
            ->where('user_id', $request->user()->user_id)
            ->first();

        if (!$entry) {
            return response()->json([
                'success' => false,
                'message' => 'Food diary entry not found'
            ], 404);
        }

        $entry->delete();

        return response()->json([
            'success' => true,
            'message' => 'Food diary entry deleted successfully'
        ]);
    }
}