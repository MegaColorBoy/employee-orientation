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
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique();
            $table->string('oidc_issuer')->nullable();
            $table->string('oidc_subject')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->boolean('local_login_enabled')->default(true);
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('invitation_sent_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_local_login_at')->nullable();
            $table->timestamp('last_oidc_login_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->unique(['oidc_issuer', 'oidc_subject']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropUnique(['username']);
            $table->dropUnique(['oidc_issuer', 'oidc_subject']);
            $table->dropColumn([
                'username',
                'oidc_issuer',
                'oidc_subject',
                'department_id',
                'is_active',
                'local_login_enabled',
                'invited_at',
                'invitation_sent_at',
                'last_login_at',
                'last_local_login_at',
                'last_oidc_login_at',
                'created_by',
                'updated_by',
                'deleted_at',
            ]);
        });
    }
};
