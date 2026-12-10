<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Package;
use App\Models\UrlPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_the_sitemap_lists_public_pages_only(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();

        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('/package/highland-majesty/</loc>', $xml);
        $this->assertStringContainsString('/regions/the-alps/switzerland/</loc>', $xml);
        foreach (['/testing-page/', '/thank-you/', '/admin', '/travel-butler'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $xml);
        }
    }

    public function test_robots_blocks_everything_until_indexing_is_allowed(): void
    {
        $this->get('/robots.txt')->assertSee("Disallow: /\n", false);

        config(['site.allow_indexing' => true]);
        $this->get('/robots.txt')->assertSee('Sitemap:')->assertSee('Disallow: /admin');
    }

    public function test_every_public_address_renders_with_one_h1_and_a_canonical(): void
    {
        $failures = [];

        foreach (UrlPath::with('routable')->get() as $row) {
            if (! $row->routable?->is_published) {
                continue;
            }
            $response = $this->get($row->path);
            $html = $response->getContent();
            if ($response->status() !== 200) {
                $failures[] = "{$row->path}: {$response->status()}";
            } elseif (preg_match_all('/<h1[\s>]/', $html) !== 1) {
                $failures[] = "{$row->path}: ".preg_match_all('/<h1[\s>]/', $html).' h1';
            } elseif (! str_contains($html, 'rel="canonical"')) {
                $failures[] = "{$row->path}: no canonical";
            }
        }

        $this->assertSame([], $failures);
    }

    public function test_package_structured_data_has_no_unverified_ratings(): void
    {
        Package::query()->update(['counts_verified_at' => null, 'discount_verified_at' => null]);
        $package = Package::where('slug', 'highland-majesty')->firstOrFail();
        $html = $this->get('/package/highland-majesty/')->getContent();

        $this->assertStringContainsString('"@type":"TouristTrip"', $html);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);
        $this->assertStringNotContainsString('AggregateRating', $html);
        $this->assertStringNotContainsString('booked this', $html);
        $this->assertStringContainsString($package->title, $html);
    }

    public function test_imported_page_wording_has_no_made_up_countdown_or_other_business_copy(): void
    {
        $content = file_get_contents(database_path('data/page_content.json'));

        $this->assertDoesNotMatchRegularExpression('~arandomnumber|days left|Go Irish Tours provide|behind the word mountains~i', $content);
    }

    public function test_support_promises_leave_packages_when_the_figure_is_not_confirmed(): void
    {
        Claim::where('key', 'support_days')->update(['verified_at' => null]);

        foreach (Package::where('includes', 'like', '%24/7%')->get() as $package) {
            $this->assertStringNotContainsString('24/7', (string) $package->publicIncludes(), $package->slug);
        }
    }

    public function test_package_lists_can_be_filtered_and_paged_on_the_same_address(): void
    {
        $this->get('/regions/the-alps/switzerland/?sort=price')->assertOk()
            ->assertSee('rel="canonical" href="'.url('/').'/regions/the-alps/switzerland/"', false)
            ->assertSee('/regions/the-alps/switzerland/?sort=price&amp;pg=2', false);
        $this->get('/regions/the-alps/switzerland/?days[]=x&budget=abc&pg=99')->assertOk();
    }
}
