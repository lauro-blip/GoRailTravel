<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_old_wordpress_addresses_redirect_to_the_new_pages(): void
    {
        foreach ([
            '/package-rail/ultimate-train-tour-of-scotland/' => '/package/ultimate-train-tour-of-scotland/',
            '/famous-train-list/jacobite-steam-train/' => '/famous-train/jacobite-steam-train/',
            '/category/top-deals/' => '/blogs/',
            '/map_travel_style/luxury/' => '/travel-style/luxury/',
        ] as $from => $to) {
            $this->get($from)->assertStatus(301)->assertRedirect($to);
            $this->get($to)->assertOk();
        }
    }

    public function test_popular_trains_menu_lists_the_jacobite(): void
    {
        $this->get('/')->assertOk()->assertSee('Jacobite Steam Train')->assertSee('Iconic Scottish steam journey');
    }
}
