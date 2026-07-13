<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique()->nullable();
            $table->string('phone')->nullable();
            $table->enum('status', ['active', 'inactive', 'churned'])->default('active');
            $table->enum('fitness_level', ['fundamentals', 'beginner', 'mid_level', 'advanced'])->nullable();
            $table->enum('population_class', ['general', 'special'])->default('general');
            $table->foreignId('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('enrollment_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};