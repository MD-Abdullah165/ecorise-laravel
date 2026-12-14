<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support', function (Blueprint $table) {
            $table->string('payment_gateway', 20)->default('sslcommerz');
            $table->string('gateway_payment_id', 100)->nullable();
            $table->string('gateway_signature')->nullable();
            $table->unique(['payment_gateway', 'gateway_payment_id'], 'support_gateway_payment_unique');
        });
    }

    public function down(): void
    {
        Schema::table('support', function (Blueprint $table) {
            $table->dropUnique('support_gateway_payment_unique');
            $table->dropColumn(['payment_gateway', 'gateway_payment_id', 'gateway_signature']);
        });
    }
};
