<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support', function (Blueprint $table) {
            $table->string('donor_phone', 20)->nullable();
            $table->string('payer_phone', 20)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->index(['status', 'currency', 'paid_at'], 'support_collection_date_index');
            $table->index(['campaign_id', 'status', 'currency', 'paid_at'], 'support_campaign_collection_index');
        });
    }

    public function down(): void
    {
        Schema::table('support', function (Blueprint $table) {
            $table->dropIndex('support_collection_date_index');
            $table->dropIndex('support_campaign_collection_index');
            $table->dropColumn(['donor_phone', 'payer_phone', 'paid_at']);
        });
    }
};
