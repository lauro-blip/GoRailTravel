<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The tours a listing page shows, as package ids in the order it shows them.
        Schema::table('url_paths', fn (Blueprint $table) => $table->json('listing')->nullable());
    }

    public function down(): void
    {
        Schema::table('url_paths', fn (Blueprint $table) => $table->dropColumn('listing'));
    }
};
