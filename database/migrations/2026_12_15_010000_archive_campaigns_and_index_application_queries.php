<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable();
            $table->index(['archived_at', 'created_at', 'id']);
        });

        Schema::table('support', function (Blueprint $table) {
            $table->index(['user_id', 'supported_at', 'id']);
            $table->index(['user_id', 'status']);
            $table->index(['status', 'currency']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['user_type', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropIndex(['archived_at', 'created_at', 'id']);
            $table->dropColumn('archived_at');
        });

        Schema::table('support', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'supported_at', 'id']);
            $table->dropIndex(['user_id', 'status']);
            $table->dropIndex(['status', 'currency']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['user_type', 'id']);
        });
    }
};
