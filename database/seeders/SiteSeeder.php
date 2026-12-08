<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SiteSeeder extends Seeder
{
    public function run(): void
    {
        // Values shown on the previous site. The legal company name is still unconfirmed.
        $settings = [
            'brand_name' => 'Go Rail Travel',
            'legal_name' => null,
            'phone' => '+1 866-217-8104',
            'phone_international' => '+1 773-232-1992',
            'email' => 'info@gorailtravel.com',
            'address' => 'Kilroys House, Patrick Street, Mullingar, Co. Westmeath, N91 N6CW',
            'facebook_url' => 'https://www.facebook.com/GoRailTravel',
            'gtm_id' => null,
        ];
        foreach ($settings as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        // Seeded unverified, so none of these are displayed until confirmed in the admin.
        $claims = [
            ['tour_locations', '161', 'Tour Locations'],
            ['train_tours', '129', 'Train Tours'],
            ['guides', '18', 'Professional Guides'],
            ['support_days', '7', 'Days Support'],
            ['travellers', '10,000+', 'Trusted by Luxury Travelers'],
            ['google_rating', '4.9/5', 'Rated on Google'],
            ['since', '2010', 'Tailored Luxury Since'],
        ];
        foreach ($claims as $order => [$key, $value, $label]) {
            Claim::firstOrCreate(['key' => $key], ['value' => $value, 'label' => $label, 'sort_order' => $order]);
        }
    }
}
