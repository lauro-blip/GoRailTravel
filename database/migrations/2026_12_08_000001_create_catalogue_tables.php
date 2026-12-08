<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function seo(Blueprint $table): void
    {
        $table->string('seo_title')->nullable();
        $table->string('meta_description', 500)->nullable();
        $table->string('social_image', 500)->nullable();
    }

    /** Columns shared by regions, countries, cities and terms. */
    private function listing(Blueprint $table): void
    {
        $table->unsignedBigInteger('wp_id')->nullable()->index();
        $table->string('name');
        $table->string('slug');
        $table->string('tagline')->nullable();
        $table->text('intro')->nullable();
        $table->longText('body')->nullable();
        $table->string('hero_image', 500)->nullable();
        $table->boolean('is_published')->default(true);
        $table->boolean('is_featured')->default(false);
        $table->unsignedInteger('sort_order')->default(0);
        $this->seo($table);
        $table->timestamps();
    }

    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $this->listing($table);
            $table->unique('slug');
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $this->listing($table);
            $table->json('popular_cities')->nullable();
            $table->string('best_season')->nullable();
            $table->text('rail_routes')->nullable();
            $table->unique('slug');
        });

        Schema::create('country_region', function (Blueprint $table) {
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->foreignId('region_id')->constrained()->cascadeOnDelete();
            $table->primary(['country_id', 'region_id']);
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $this->listing($table);
            $table->unique('slug');
        });

        // Travel styles, traveler types, collections, famous trains, journey and tour types.
        Schema::create('terms', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40);
            $this->listing($table);
            $table->unique(['type', 'slug']);
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->unsignedSmallInteger('nights')->nullable();
            $table->string('start_city')->nullable();
            $table->string('end_city')->nullable();
            $table->json('route')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->decimal('original_price', 10, 2)->nullable();
            $table->char('currency', 3)->default('USD');
            // Claims stay hidden on the public site until the matching *_verified_at is set.
            $table->timestamp('discount_verified_at')->nullable();
            $table->unsignedInteger('review_count')->nullable();
            $table->unsignedInteger('booked_count')->nullable();
            $table->timestamp('counts_verified_at')->nullable();
            $table->longText('highlights')->nullable();
            $table->longText('overnights')->nullable();
            $table->longText('map')->nullable();
            $table->longText('includes')->nullable();
            $table->longText('excludes')->nullable();
            $table->longText('train_details')->nullable();
            $table->string('train_class')->nullable();
            $table->text('meals')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_trending')->default(false);
            $table->boolean('is_special_offer')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $this->seo($table);
            $table->timestamps();
        });

        Schema::create('itinerary_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->string('title');
            $table->string('start_location')->nullable();
            $table->string('end_location')->nullable();
            $table->string('train_route')->nullable();
            $table->string('travel_duration')->nullable();
            $table->string('rail_operator')->nullable();
            $table->boolean('has_ferry')->default(false);
            $table->string('accommodation')->nullable();
            $table->text('activities')->nullable();
            $table->string('meals')->nullable();
            $table->longText('body')->nullable();
            $table->json('images')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        foreach (['country', 'city', 'region', 'term'] as $related) {
            $pivot = $related < 'package' ? "{$related}_package" : "package_{$related}";
            Schema::create($pivot, function (Blueprint $table) use ($related) {
                $table->foreignId("{$related}_id")->constrained()->cascadeOnDelete();
                $table->foreignId('package_id')->constrained()->cascadeOnDelete();
                $table->primary(["{$related}_id", 'package_id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['city_package', 'country_package', 'package_region', 'package_term', 'itinerary_days',
            'packages', 'terms', 'cities', 'country_region', 'countries', 'regions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
