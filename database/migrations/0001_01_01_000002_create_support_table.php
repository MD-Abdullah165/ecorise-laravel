<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('campaign_id')->constrained('campaigns');
            $table->decimal('amount', 15, 2);

            $table->string('tran_id')->unique();
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled'])
                ->default('pending');
            $table->string('currency', 10)->default('BDT');
            $table->string('val_id')->nullable();
            $table->string('bank_tran_id')->nullable();
            $table->string('card_type')->nullable();

            $table->timestamp('supported_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'campaign_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support');
    }
};
