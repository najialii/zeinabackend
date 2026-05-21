<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('delivery_zone_id')->nullable()->after('shipping_country')->constrained('delivery_zones')->onDelete('set null');
            $table->decimal('shipping_cost', 10, 2)->default(0)->after('discount_amount');
            $table->string('shipping_state')->nullable()->after('shipping_city');
            $table->integer('estimated_delivery_days')->nullable()->after('delivery_zone_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['delivery_zone_id']);
            $table->dropColumn(['delivery_zone_id', 'shipping_cost', 'shipping_state', 'estimated_delivery_days']);
        });
    }
};
