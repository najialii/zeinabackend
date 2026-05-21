<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For MySQL, we need to alter the enum
        DB::statement("ALTER TABLE banners MODIFY COLUMN type ENUM('hero', 'promotional') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore original enum values
        DB::statement("ALTER TABLE banners MODIFY COLUMN type ENUM('hero_slider', 'promotional', 'category_banner', 'sidebar_banner', 'footer_banner') NOT NULL");
    }
};
