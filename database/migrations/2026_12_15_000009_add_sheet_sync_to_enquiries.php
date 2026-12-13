<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('sheet_status', 20)->default('pending')->index();
            $table->text('sheet_error')->nullable();
            $table->timestamp('sheet_synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', fn (Blueprint $table) => $table->dropColumn(['sheet_status', 'sheet_error', 'sheet_synced_at']));
    }
};
