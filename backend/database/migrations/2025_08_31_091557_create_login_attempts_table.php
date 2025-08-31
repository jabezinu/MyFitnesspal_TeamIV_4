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
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id('attempt_id');
            $table->string('email');
            $table->string('ip_address');
            $table->boolean('success');
            $table->timestamp('attempted_at');
            $table->text('user_agent');
            $table->timestamps();
            
            // Indexes for security monitoring
            $table->index(['email', 'success']);
            $table->index(['ip_address']);
            $table->index(['attempted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};
