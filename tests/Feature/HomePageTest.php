<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\MenuItem;
use App\Models\Offer;
use App\Models\Package;
use App\Models\Testimonial;
use App\Models\UrlPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_homepage_renders_with_one_h1_and_its_sections(): void
    {
        $response = $this->get('/')->assertOk()->assertSeeTextInOrder([
            'Find the Best Value', 'Our Train Destinations', 'Why Choose Go Rail Travel?', 'Our Selection Tour',
            'Popular Trending Vacations', 'Enjoy Best Rail Travel Experiences', 'Our Partners', 'Gallery', 'Explore Our Articles',
        ]);

        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_trending_vacations_show_six_a_page_with_ajax_paging(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(6, substr_count($this->get('/?fragment=1')->getContent(), '<article'));
        $this->assertStringContainsString('?trending_page=2', $html);

        $page2 = $this->get('/?trending_page=2&fragment=1')->assertOk()->getContent();
        $this->assertStringNotContainsString('<html', $page2);
        $this->assertSame(6, substr_count($page2, '<article'));
        $this->assertStringContainsString('aria-current="page"', $page2);
        $this->assertNotSame(
            $this->get('/?trending_page=1&fragment=1')->getContent(),
            $page2,
        );
    }

    public function test_homepage_has_the_previous_sites_title_and_description(): void
    {
        $this->get('/')
            ->assertSee('<title>Best Train Tours &amp; Rail Vacations Worldwide | GoRail Travel</title>', false)
            ->assertSee('<meta name="description" content="Book the best train tours', false);
    }

    public function test_the_claims_the_owner_confirmed_are_shown_but_never_a_made_up_countdown(): void
    {
        $this->get('/')->assertSee('Professional Guides')->assertSee('10,000+')->assertSee('Sarah B.')
            ->assertSeeText('Special offers for all travelers')->assertSee('24/7 Support')
            ->assertDontSee('Days Left')->assertDontSee('arandomnumber');
    }

    public function test_unverified_claims_offers_and_reviews_are_not_on_the_homepage(): void
    {
        $this->unverifyEverything();
        $response = $this->get('/');

        foreach (['Professional Guides', '10,000+', '4.9/5', 'Special offers for all travelers', '$1,000',
            'What Our Customers Are Saying', 'Sarah B.', 'booked this', 'Days Left', '24/7 Support', 'Certified Tour Guides'] as $hidden) {
            $response->assertDontSee($hidden);
        }
    }

    private function unverifyEverything(): void
    {
        Claim::query()->update(['verified_at' => null]);
        Testimonial::query()->update(['verified_at' => null]);
        Offer::query()->update(['verified_at' => null]);
        Package::query()->update(['counts_verified_at' => null, 'discount_verified_at' => null]);

        $home = UrlPath::firstWhere('path', '/')->routable;
        $sections = $home->sections;
        $sections['features'] = array_map(fn (array $f) => ['verified' => ! preg_match('/certified|24/i', $f['title'])] + $f, $sections['features']);
        $home->forceFill(['sections' => $sections])->save();
    }

    public function test_verified_items_appear(): void
    {
        $this->unverifyEverything();
        Claim::where('key', 'guides')->update(['verified_at' => now()]);
        Testimonial::where('author', 'Sarah B.')->update(['verified_at' => now(), 'is_published' => true]);

        $this->get('/')->assertSee('Professional Guides')->assertSee('Sarah B.')->assertDontSee('Linda M.');
    }

    public function test_search_engines_are_blocked_unless_indexing_is_switched_on(): void
    {
        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        config(['site.allow_indexing' => true]);
        $this->get('/')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_old_addresses_redirect_in_one_hop_keeping_the_trailing_slash(): void
    {
        $response = $this->get('/regions/central-europe/poland-test/')->assertStatus(301);

        $this->assertSame('/regions/central-europe/poland/', $response->headers->get('Location'));
    }

    public function test_every_internal_menu_link_resolves(): void
    {
        $broken = MenuItem::whereNotNull('url')->distinct()->pluck('url')
            ->reject(fn (string $url) => in_array($this->get($url)->getStatusCode(), [200, 301, 302], true));

        $this->assertSame([], $broken->values()->all());
    }

    public function test_every_local_image_on_the_homepage_exists(): void
    {
        preg_match_all('#(?:src|href)="(/images/[^"]+)"#', $this->get('/')->getContent(), $matches);

        $this->assertNotEmpty($matches[1]);
        foreach (array_unique($matches[1]) as $path) {
            $this->assertFileExists(public_path(ltrim($path, '/')));
        }
    }
}
