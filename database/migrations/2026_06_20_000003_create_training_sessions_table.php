<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members');
            $table->foreignId('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('backup_trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('session_package_sale_id')->nullable()->constrained('session_package_sales')->nullOnDelete();
            $table->enum('program', ['pilates', 'personal_training', 'general_gym']);
            $table->enum('level', ['fundamentals', 'beginner', 'mid_level', 'advanced'])->nullable();
            $table->date('session_date');
            $table->time('session_time');
            $table->enum('status', [
                'confirmed',
                'conducted',
                'pending',
                'cancelled',
                'no_show',
                'rescheduled',
            ])->default('confirmed');
            $table->text('remarks')->nullable();             // per-session notes: absent, accommodation, etc.
            $table->timestamp('conducted_at')->nullable();  // when marked conducted
            $table->foreignId('conducted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->boolean('credit_restored')->default(false); // track if credit was given back on cancel
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_sessions');
    }
};
