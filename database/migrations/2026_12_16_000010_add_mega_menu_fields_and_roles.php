<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('layout', 20)->nullable()->after('icon');
            $table->longText('content')->nullable()->after('layout');
            $table->string('panel_heading')->nullable()->after('content');
            $table->string('panel_accent')->nullable()->after('panel_heading');
            $table->string('panel_text', 500)->nullable()->after('panel_accent');
            $table->string('panel_image', 500)->nullable()->after('panel_text');
            $table->boolean('new_tab')->default(false)->after('panel_image');
            $table->boolean('is_visible')->default(true)->after('new_tab');
        });

        // Until now the mega menu layout was kept in "icon" on top-level items.
        DB::table('menu_items')->whereNull('parent_id')->whereIn('icon', ['destinations', 'columns', 'cards'])
            ->update(['layout' => DB::raw('icon'), 'icon' => null]);
        DB::table('menu_items')->where('layout', 'cards')->update([
            'panel_heading' => 'Extraordinary Rail journeys.',
            'panel_accent' => 'Unforgettable Rail experiences.',
            'panel_text' => 'Curated Rail adventures to the world’s most breathtaking Rail destinations.',
        ]);
        DB::table('menu_items')->where('layout', 'cards')->where('label', 'Travel Style')->update(['panel_image' => '/images/site/menu/style-panel.webp']);

        Schema::table('admin_users', function (Blueprint $table) {
            $table->string('role', 20)->default('admin')->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('admin_users', fn (Blueprint $table) => $table->dropColumn('role'));
        Schema::table('menu_items', fn (Blueprint $table) => $table->dropColumn(['layout', 'content', 'panel_heading', 'panel_accent', 'panel_text', 'panel_image', 'new_tab', 'is_visible']));
    }
};
