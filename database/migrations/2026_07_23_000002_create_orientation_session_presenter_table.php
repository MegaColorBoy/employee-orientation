<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orientation_session_presenter', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orientation_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('presenter_id')->constrained()->restrictOnDelete();
            $table->string('presenter_employee_id');
            $table->string('presenter_name_en');
            $table->string('presenter_name_ar');
            $table->timestamps();
            $table->unique(
                ['orientation_session_id', 'presenter_id'],
                'orientation_session_presenter_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orientation_session_presenter');
    }
};
