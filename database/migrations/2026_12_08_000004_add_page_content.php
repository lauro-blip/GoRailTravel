<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each public URL keeps its own page blocks, because one record can have two differently written pages.
        Schema::table('url_paths', fn (Blueprint $table) => $table->json('sections')->nullable());
        Schema::table('packages', fn (Blueprint $table) => $table->json('gallery')->nullable());
        // Some listing pages are not a destination or category, yet show their own set of tours.
        Schema::create('package_page', function (Blueprint $table) {
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->primary(['page_id', 'package_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_page');
        Schema::table('url_paths', fn (Blueprint $table) => $table->dropColumn('sections'));
        Schema::table('packages', fn (Blueprint $table) => $table->dropColumn('gallery'));
    }
};
