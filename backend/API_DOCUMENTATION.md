# Fitness Tracking API Documentation

## Base URL
```
http://localhost:8000/api
```

## Authentication
All protected endpoints require a Bearer token in the Authorization header:
```
Authorization: Bearer {session_token}
```

## API Endpoints

### Authentication

#### Register User
```http
POST /auth/register
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "first_name": "John",
  "last_name": "Doe",
  "date_of_birth": "1990-01-01",
  "gender": "male",
  "height_cm": 175.5,
  "activity_level": "moderately_active"
}
```

#### Login
```http
POST /auth/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123"
}
```

#### Get Current User
```http
GET /auth/me
Authorization: Bearer {token}
```

#### Logout
```http
POST /auth/logout
Authorization: Bearer {token}
```

### User Management

#### Get User Profile
```http
GET /user/profile
Authorization: Bearer {token}
```

#### Update Profile
```http
PUT /user/profile
Authorization: Bearer {token}
Content-Type: application/json

{
  "first_name": "John",
  "last_name": "Smith",
  "height_cm": 180,
  "activity_level": "very_active"
}
```

#### Create Goal
```http
POST /user/goals
Authorization: Bearer {token}
Content-Type: application/json

{
  "daily_calories_target": 2000,
  "daily_protein_target": 150,
  "daily_carbs_target": 200,
  "daily_fat_target": 70,
  "weight_goal_kg": 75,
  "goal_type": "lose_weight",
  "target_date": "2025-12-31"
}
```

#### Add Weight Checkin
```http
POST /user/weight-checkins
Authorization: Bearer {token}
Content-Type: application/json

{
  "weight_kg": 78.5,
  "checkin_date": "2025-08-31",
  "notes": "Feeling good today"
}
```

### Food Management

#### Search Food Items
```http
GET /food/items/search?search=apple&category_id=1
Authorization: Bearer {token}
```

#### Get Food Categories
```http
GET /food/categories
Authorization: Bearer {token}
```

#### Get Food Diary
```http
GET /food/diary?date=2025-08-31
Authorization: Bearer {token}
```

#### Add Food Diary Entry
```http
POST /food/diary
Authorization: Bearer {token}
Content-Type: application/json

{
  "food_id": 1,
  "meal_type": "breakfast",
  "serving_amount": 1.5,
  "entry_date": "2025-08-31"
}
```

#### Add Quick Food Entry
```http
POST /food/quick
Authorization: Bearer {token}
Content-Type: application/json

{
  "food_name": "Homemade smoothie",
  "meal_type": "snack",
  "calories": 250,
  "entry_date": "2025-08-31",
  "notes": "Banana and protein powder"
}
```

### Exercise Management

#### Get Exercise Categories
```http
GET /exercise/categories
Authorization: Bearer {token}
```

#### Search Exercises
```http
GET /exercise/database/search?search=running&category_id=1
Authorization: Bearer {token}
```

#### Add Cardio Exercise
```http
POST /exercise/cardio
Authorization: Bearer {token}
Content-Type: application/json

{
  "exercise_id": 1,
  "entry_date": "2025-08-31",
  "duration_minutes": 30,
  "calories_burned": 300,
  "distance": 5.0,
  "distance_unit": "km",
  "intensity_level": "moderate",
  "notes": "Morning run in the park"
}
```

#### Add Strength Exercise
```http
POST /exercise/strength
Authorization: Bearer {token}
Content-Type: application/json

{
  "exercise_id": 2,
  "entry_date": "2025-08-31",
  "sets": 3,
  "reps_per_set": [12, 10, 8],
  "weight_per_set": [50, 55, 60],
  "weight_unit": "kg",
  "rest_time_seconds": 90,
  "calories_burned": 150
}
```

### Dashboard & Analytics

#### Get Dashboard Overview
```http
GET /dashboard/overview
Authorization: Bearer {token}
```

#### Get Progress Data
```http
GET /dashboard/progress?days=30
Authorization: Bearer {token}
```

#### Get Nutrition Summary
```http
GET /dashboard/nutrition-summary?date=2025-08-31
Authorization: Bearer {token}
```

## Response Format

### Success Response
```json
{
  "success": true,
  "message": "Operation completed successfully",
  "data": {
    // Response data here
  }
}
```

### Error Response
```json
{
  "success": false,
  "message": "Error description",
  "errors": {
    // Validation errors (if applicable)
  }
}
```

## Status Codes
- `200` - Success
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `422` - Validation Error
- `500` - Internal Server Error

## Data Types

### User Activity Levels
- `sedentary`
- `lightly_active`
- `moderately_active`
- `very_active`
- `extremely_active`

### Meal Types
- `breakfast`
- `lunch`
- `dinner`
- `snack`

### Goal Types
- `lose_weight`
- `gain_weight`
- `maintain_weight`

### Exercise Types
- `cardiovascular`
- `strength`
- `flexibility`
- `sports`

### Intensity Levels
- `low`
- `moderate`
- `high`

## Sample Data

The system comes pre-seeded with:
- 10 food categories (Fruits, Vegetables, Proteins, etc.)
- 8 exercise categories (Running, Weight Training, Cycling, etc.)

You can create custom food items and exercises through the API, which will require admin verification before becoming publicly available.