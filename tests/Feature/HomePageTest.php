<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\MenuItem;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_homepage_renders_with_one_h1_and_its_sections(): void
    {
        $response = $this->get('/')->assertOk()->assertSeeInOrder([
            'Find the Best Value', 'Our Train Destinations', 'Why Choose Go Rail Travel?', 'Our Selection Tour',
            'Popular Trending Vacations', 'Enjoy Best Rail Travel Experiences', 'Our Partners', 'Gallery', 'Explore Our Articles',
        ]);

        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_homepage_has_the_previous_sites_title_and_description(): void
    {
        $this->get('/')
            ->assertSee('<title>Best Train Tours &amp; Rail Vacations Worldwide | GoRail Travel</title>', false)
            ->assertSee('<meta name="description" content="Book the best train tours', false);
    }

    public function test_unverified_claims_offers_and_reviews_are_not_on_the_homepage(): void
    {
        $response = $this->get('/');

        foreach (['Professional Guides', '10,000+', '4.9/5', 'Special offers for all travelers', '$1,000',
            'What Our Customers Are Saying', 'Sarah B.', 'booked this', 'Days Left', '24/7 Support', 'Certified Tour Guides'] as $hidden) {
            $response->assertDontSee($hidden);
        }
    }

    public function test_verified_items_appear(): void
    {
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
