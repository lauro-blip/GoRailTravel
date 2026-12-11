<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A country page lists more tours than carry its tag. Those links stay (the page needs them) but are marked,
        // so a tour's own country (cards, breadcrumb, related tours) comes only from its real tags.
        Schema::table('country_package', fn (Blueprint $table) => $table->boolean('listed_only')->default(false));

        $dir = database_path('data/');
        if (! is_file($dir.'packages.json') || ! is_file($dir.'terms.json')) {
            return;
        }

        $countryIds = DB::table('countries')->whereNotNull('wp_id')->pluck('id', 'wp_id');
        $packageIds = DB::table('packages')->pluck('id', 'slug');

        $own = [];
        foreach (json_decode(file_get_contents($dir.'packages.json'), true) as $row) {
            $id = $packageIds[$row['slug']] ?? null;
            foreach ($row['terms']['country'] ?? [] as $wpId) {
                if ($id && isset($countryIds[$wpId])) {
                    $own[$id.'-'.$countryIds[$wpId]] = true;
                }
            }
        }

        foreach (DB::table('country_package')->get() as $link) {
            if (! isset($own[$link->package_id.'-'.$link->country_id])) {
                DB::table('country_package')
                    ->where('package_id', $link->package_id)->where('country_id', $link->country_id)
                    ->update(['listed_only' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('country_package', fn (Blueprint $table) => $table->dropColumn('listed_only'));
    }
};
