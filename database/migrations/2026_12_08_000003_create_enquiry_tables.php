<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('form', 40)->index();
            $table->string('status', 20)->default('new')->index();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email')->index();
            $table->string('phone', 20)->nullable();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            // Everything form-specific: dates, group size, budget, survey and Travel Butler answers.
            $table->json('answers')->nullable();
            $table->text('internal_notes')->nullable();

            $table->boolean('consent');
            $table->text('consent_text');
            $table->string('consent_version', 20);
            $table->timestamp('consented_at');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('page_url', 2000)->nullable();

            $table->json('first_touch')->nullable();
            $table->json('latest_touch')->nullable();

            $table->string('ghl_status', 20)->default('pending');
            $table->string('ghl_contact_id')->nullable();
            $table->text('ghl_error')->nullable();
            $table->timestamp('ghl_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('ip_address', 45)->nullable();
            $table->string('page_url', 2000)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscribers');
        Schema::dropIfExists('enquiries');
    }
};
