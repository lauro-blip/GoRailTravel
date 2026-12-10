<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Claim;
use App\Models\Country;
use App\Models\Offer;
use App\Models\Package;
use App\Models\UrlPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function export(string $name): array
    {
        return json_decode(file_get_contents(database_path("data/{$name}.json")), true);
    }

    public function test_every_exported_package_page_and_post_has_its_original_url(): void
    {
        $paths = UrlPath::pluck('path')->flip();

        foreach (['packages', 'pages', 'posts'] as $file) {
            foreach ($this->export($file) as $row) {
                $this->assertTrue($paths->has($row['path']), "Missing URL {$row['path']}");
            }
        }

        $this->assertSame(count($this->export('packages')), Package::count());
    }

    public function test_public_urls_resolve_and_leftover_test_pages_do_not(): void
    {
        $this->withoutVite();

        $this->get('/package/highland-majesty/')->assertOk()->assertSee('Highland Majesty');
        $this->get('/regions/the-alps/switzerland/')->assertOk()->assertSee('Switzerland');
        $this->get('/testing-page/')->assertNotFound();
        $this->get('/no-such-page/')->assertNotFound();
    }

    public function test_homepage_destinations_are_the_twelve_featured_countries(): void
    {
        $featured = Country::where('is_featured', true)->orderBy('sort_order')->pluck('slug');

        $this->assertCount(12, $featured);
        $this->assertSame('ireland', $featured->first());
        $this->assertSame('switzerland', $featured->last());
    }

    public function test_unverified_claims_are_hidden(): void
    {
        // The seeders mark the owner-confirmed claims as verified; switching that off must hide them again.
        Claim::query()->update(['verified_at' => null]);
        Package::query()->update(['discount_verified_at' => null]);
        $this->assertSame(0, Claim::visible()->count());

        $package = Package::whereNotNull('original_price')->whereColumn('original_price', '>', 'price')->firstOrFail();
        $this->assertNull($package->verifiedOriginalPrice());

        $package->discount_verified_at = now();
        $this->assertNotNull($package->verifiedOriginalPrice());

        $offer = Offer::create(['title' => 'Old', 'is_active' => true, 'verified_at' => now(), 'ends_at' => now()->subDay()]);
        $this->assertFalse(Offer::visible()->whereKey($offer->id)->exists());
    }

    public function test_admin_is_seeded_only_from_environment_values_and_password_is_hashed(): void
    {
        AdminUser::query()->delete();
        config(['site.admin_seed' => ['email' => 'owner@example.test', 'password' => 'a-long-test-password']]);

        $this->seed(\Database\Seeders\AdminUserSeeder::class);

        $this->assertNotSame('a-long-test-password', AdminUser::firstOrFail()->password);
        $this->assertTrue(auth('admin')->attempt(['email' => 'owner@example.test', 'password' => 'a-long-test-password']));
    }

    public function test_a_missing_price_is_never_stored_as_zero(): void
    {
        $this->assertSame(0, \App\Models\Package::where('price', 0)->orWhere('original_price', 0)->count());
    }
}
