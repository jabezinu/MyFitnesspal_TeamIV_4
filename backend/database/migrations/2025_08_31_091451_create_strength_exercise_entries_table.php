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
        Schema::create('strength_exercise_entries', function (Blueprint $table) {
            $table->id('entry_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->onDelete('cascade');
            $table->foreignId('exercise_id')->constrained('exercise_database', 'exercise_id');
            $table->date('entry_date');
            $table->integer('sets');
            $table->json('reps_per_set'); // JSON array: [12, 10, 8]
            $table->json('weight_per_set'); // JSON array: [50, 55, 60]
            $table->enum('weight_unit', ['kg', 'lbs'])->default('kg');
            $table->integer('rest_time_seconds')->nullable();
            $table->decimal('calories_burned', 8, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Indexes
            $table->index(['user_id', 'entry_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('strength_exercise_entries');
    }
};
