<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'campaign_id']);
        });

        Schema::table('support', function (Blueprint $table) {
            $table->index(['supported_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('support', function (Blueprint $table) {
            $table->dropIndex(['supported_at', 'id']);
        });

        Schema::dropIfExists('campaign_user');
    }
};
