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
        Schema::create('cardio_exercise_entries', function (Blueprint $table) {
            $table->id('entry_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->onDelete('cascade');
            $table->foreignId('exercise_id')->constrained('exercise_database', 'exercise_id');
            $table->date('entry_date');
            $table->integer('duration_minutes');
            $table->decimal('calories_burned', 8, 2);
            $table->decimal('distance', 8, 2)->nullable();
            $table->enum('distance_unit', ['km', 'miles', 'meters'])->nullable();
            $table->enum('intensity_level', ['low', 'moderate', 'high']);
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Strategic indexes from documentation
            $table->index(['user_id', 'entry_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cardio_exercise_entries');
    }
};
