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
        Schema::create('orientation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orientation_programme_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('representative_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('representative_name')->nullable();
            $table->text('topics')->nullable();
            $table->foreignId('session_duration_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('custom_duration')->nullable();
            $table->foreignId('delivery_method_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status')->default('draft')->index();
            $table->timestamp('submitted_at')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(
                ['orientation_programme_id', 'department_id'],
                'orientation_sessions_programme_department_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orientation_sessions');
    }
};
