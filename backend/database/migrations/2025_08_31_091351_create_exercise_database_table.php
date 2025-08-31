<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('exercise_database', function (Blueprint $table) {
            $table->id('exercise_id');
            $table->string('exercise_name');
            $table->foreignId('category_id')->constrained('exercise_categories', 'category_id');
            $table->enum('exercise_type', ['cardiovascular', 'strength', 'flexibility', 'sports']);
            $table->decimal('calories_per_minute', 8, 2)->nullable();
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->json('muscle_groups')->nullable(); // JSON array of muscle groups
            $table->string('equipment_needed')->nullable();
            $table->enum('difficulty_level', ['beginner', 'intermediate', 'advanced']);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_public')->default(true);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users', 'user_id')->onDelete('set null');
            $table->timestamps();
            
            // Indexes
            $table->index(['exercise_name']);
            $table->index(['category_id']);
            $table->index(['exercise_type']);
            $table->index(['is_verified', 'is_public']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercise_database');
    }
};
