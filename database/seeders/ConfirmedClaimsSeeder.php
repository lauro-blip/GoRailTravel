<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\Offer;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\UrlPath;
use Illuminate\Database\Seeder;

/**
 * On 9 December 2026 the owner confirmed that the reviews, figures, prices and offer shown
 * on the previous site are true. This switches them on once; whatever is later switched off
 * in the admin stays off.
 */
class ConfirmedClaimsSeeder extends Seeder
{
    private const FLAG = 'claims_confirmed_at';

    public function run(): void
    {
        if (Setting::where('key', self::FLAG)->exists()) {
            return;
        }

        Claim::firstOrCreate(['key' => 'deals'], ['value' => '100s', 'label' => 'Search Deals', 'sort_order' => 99]);
        Claim::whereNull('verified_at')->update(['verified_at' => now()]);
        Testimonial::whereNull('verified_at')->update(['verified_at' => now(), 'is_published' => true]);
        Offer::whereNull('verified_at')->update(['verified_at' => now(), 'is_active' => true]);

        $counts = json_decode(file_get_contents(database_path('data/package_counts.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($counts as $path => $count) {
            $package = UrlPath::with('routable')->firstWhere('path', $path)?->routable;
            if ($package instanceof Package) {
                $package->update(['review_count' => $count['reviews'] ?? null, 'booked_count' => $count['booked'] ?? null, 'counts_verified_at' => now()]);
            }
        }
        Package::whereColumn('original_price', '>', 'price')->update(['discount_verified_at' => now()]);

        $home = UrlPath::with('routable')->firstWhere('path', '/')?->routable;
        if ($home?->sections) {
            $sections = $home->sections;
            $sections['features'] = array_map(fn (array $f) => ['verified' => true] + $f, $sections['features'] ?? []);
            $home->forceFill(['sections' => $sections])->save();
        }

        Setting::create(['key' => self::FLAG, 'value' => '2026-12-09']);
    }
}
