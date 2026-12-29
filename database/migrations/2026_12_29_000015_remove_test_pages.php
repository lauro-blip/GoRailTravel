<?php

use App\Models\Page;
use App\Models\Term;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Leftover test pages and the empty "Test" tour type from the old WordPress site. */
return new class extends Migration
{
    private const PAGES = ['mobile-menu-test', 'search-location-by-map-test', 'mega-menu-test', 'testing-page-2', 'testing-page', 'test'];

    public function up(): void
    {
        $pageIds = DB::table('pages')->whereIn('slug', self::PAGES)->pluck('id');
        DB::table('url_paths')->where('routable_type', Page::class)->whereIn('routable_id', $pageIds)->delete();
        DB::table('pages')->whereIn('id', $pageIds)->delete();

        $termIds = DB::table('terms')->where('type', 'tour-type')->where('slug', 'test')->pluck('id');
        DB::table('url_paths')->where('routable_type', Term::class)->whereIn('routable_id', $termIds)->delete();
        if (DB::getSchemaBuilder()->hasTable('package_term')) {
            DB::table('package_term')->whereIn('term_id', $termIds)->delete();
        }
        DB::table('terms')->whereIn('id', $termIds)->delete();
    }

    public function down(): void
    {
        // Test content, deliberately not restorable.
    }
};
