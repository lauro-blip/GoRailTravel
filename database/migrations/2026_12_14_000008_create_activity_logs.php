<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_user_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('actor_name', 120)->nullable();      // kept even if the account is later removed; null = the website itself
            $table->string('category', 30)->index();            // content, enquiry, media, settings, security, website
            $table->string('action', 40);                       // created, updated, deleted, signed_in ...
            $table->string('description', 500);
            $table->string('subject_label', 250)->nullable();
            $table->string('subject_url', 300)->nullable();
            $table->json('changes')->nullable();                // field => [from, to]
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
