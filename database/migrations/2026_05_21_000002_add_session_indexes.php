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
        Schema::table('sessions', function (Blueprint $table) {
            $table->index('user_id', 'idx_sessions_user_id');
            $table->index('refresh_token_hash', 'idx_sessions_refresh_hash');
            $table->index('revoked_at', 'idx_sessions_revoked_at');
            $table->index('last_activity', 'idx_sessions_last_activity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sessions', function (Blueprint $table) {
            $table->dropIndex('idx_sessions_user_id');
            $table->dropIndex('idx_sessions_refresh_hash');
            $table->dropIndex('idx_sessions_revoked_at');
            $table->dropIndex('idx_sessions_last_activity');
        });
    }
};
