# Fitness & Nutrition Tracking System - Backend API

A comprehensive Laravel-based REST API for fitness and nutrition tracking, built following the detailed database design specification.

## Features

### 🔐 Authentication & Security
- Custom session-based authentication
- Account lockout after failed login attempts
- Secure password hashing
- Session management with automatic expiry
- Login attempt tracking

### 👤 User Management
- Complete user profiles with fitness metrics
- Goal setting and tracking (weight, calories, macros)
- Weight check-in history
- Activity level-based calorie calculations
- User notifications system

### 🍎 Food Tracking
- Comprehensive food database with categories
- Detailed nutrition information (calories, protein, carbs, fat, fiber)
- Food diary with meal categorization
- Quick food entries for unlisted items
- User-created food items (pending admin verification)
- Serving size calculations

### 💪 Exercise Tracking
- Exercise database with categories and difficulty levels
- Separate tracking for cardio and strength training
- Detailed workout logging (sets, reps, weights, duration)
- Calorie burn calculations
- Quick exercise entries
- Muscle group targeting

### 📊 Analytics & Dashboard
- Daily nutrition summaries
- Progress tracking over time
- Goal achievement monitoring
- Weekly progress reports
- Exercise statistics

### 🛡️ Admin Features
- User management and status control
- Content moderation (food items, exercises)
- System analytics
- Settings management

## Technical Stack

- **Framework**: Laravel 12
- **Database**: SQLite (configurable to MySQL/PostgreSQL)
- **Authentication**: Custom session-based auth
- **API**: RESTful JSON API
- **Architecture**: MVC with comprehensive relationships

## Database Design

The system implements a robust database schema with 15+ tables covering:
- User management and authentication
- Food categories, items, and diary entries
- Exercise categories, database, and workout logs
- Progress tracking and analytics
- Security and session management
- Admin and notification systems

## Quick Start

### Prerequisites
- PHP 8.2+
- Composer
- SQLite (or MySQL/PostgreSQL)

### Installation

1. **Clone and setup**
   ```bash
   cd backend
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. **Database setup**
   ```bash
   php artisan migrate:fresh --seed
   ```

3. **Start the server**
   ```bash
   php artisan serve
   ```

The API will be available at `http://localhost:8000/api`

### Initial Data

The system comes pre-seeded with:
- 10 food categories (Fruits, Vegetables, Proteins, etc.)
- 8 exercise categories (Running, Weight Training, Cycling, etc.)

## API Documentation

See [API_DOCUMENTATION.md](API_DOCUMENTATION.md) for complete endpoint documentation.

### Quick Test

Register a new user:
```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "first_name": "Test",
    "last_name": "User",
    "date_of_birth": "1990-01-01",
    "gender": "male",
    "height_cm": 175,
    "activity_level": "moderately_active"
  }'
```

## Key Features Implementation

### 🔄 Automatic Calculations
- BMR (Basal Metabolic Rate) using Mifflin-St Jeor equation
- Daily calorie needs based on activity level
- Nutrition calculations based on serving amounts
- Progress tracking with historical data

### 🛡️ Security Features
- Password hashing with bcrypt
- Account lockout after 5 failed attempts
- Session expiry and management
- IP and user agent tracking
- Admin role separation

### 📈 Performance Optimizations
- Strategic database indexing
- Efficient query relationships
- Paginated responses
- Optimized nutrition calculations

### 🎯 Data Integrity
- Foreign key constraints
- Validation at multiple levels
- Unique constraints where needed
- Soft deletes for user data

## Architecture Highlights

### Models & Relationships
- **User**: Central model with relationships to all user data
- **Food System**: Categories → Items → Diary Entries
- **Exercise System**: Categories → Database → Workout Entries
- **Progress Tracking**: Goals, Weight Check-ins, Analytics

### Controllers
- **AuthController**: Registration, login, session management
- **UserController**: Profile, goals, weight tracking
- **FoodController**: Food database, diary management
- **ExerciseController**: Exercise database, workout logging
- **DashboardController**: Analytics and progress reports

### Middleware
- **SessionAuth**: Custom session-based authentication
- **AdminAuth**: Admin role verification

## Scalability Considerations

- **Database**: Designed for partitioning by date
- **API**: RESTful design supports microservices
- **Caching**: Ready for Redis/Memcached integration
- **Queues**: Background job processing capability

## Future Enhancements

- Social features (friends, sharing)
- Premium subscriptions
- Mobile push notifications
- Advanced analytics and ML insights
- Integration with fitness devices
- Meal planning and recipes

## Contributing

This backend is designed to work with dedicated frontend and mobile applications. The API provides comprehensive endpoints for all fitness tracking functionality while maintaining security and performance standards.

## License

MIT License - Built for Team IV Fitness Tracking Project