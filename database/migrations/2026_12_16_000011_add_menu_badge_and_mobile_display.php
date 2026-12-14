<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('badge_text', 20)->nullable()->after('is_visible');
            $table->string('badge_color', 10)->nullable()->after('badge_text');
            $table->string('mobile_display', 10)->default('list')->after('badge_color');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $table) => $table->dropColumn(['badge_text', 'badge_color', 'mobile_display']));
    }
};
