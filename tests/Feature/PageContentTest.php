<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageContentTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_inner_pages_have_the_contact_bar_survey_and_shared_sections(): void
    {
        $this->get('/regions/the-alps/switzerland/')->assertOk()
            ->assertSee('Contact Tour Advisor')
            ->assertSee('Which season would you like to book')
            ->assertSeeText('Why Choose Go Rail Travel?')
            ->assertSeeText('What Our Customers Are Saying');
    }

    public function test_a_train_page_shows_its_route_and_the_other_trains(): void
    {
        $this->get('/famous-train/glacier-express/')->assertOk()
            ->assertSee('Stations along the route')
            ->assertSee('Andermatt')
            ->assertSee('Orient Express');
    }

    public function test_a_package_page_has_its_country_and_introduction(): void
    {
        $this->get('/package/classic-scotland-loop/')->assertOk()
            ->assertSee('Scotland')
            ->assertSee('relaxed 9-day small-group journey')
            ->assertSee('Day 1: Arrival in Glasgow');
    }

    public function test_tour_cards_pass_their_details_to_the_quote_popup_and_other_buttons_do_not(): void
    {
        $html = $this->get('/austria/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression("/open-quote', \{ package: \d+, title: '[^']+', nights: \d+/", $html);
        // Buttons that are not tour cards open the popup without any tour details.
        $this->assertStringContainsString("\$dispatch('open-quote')", $this->get('/')->getContent());
    }

    public function test_a_country_page_lists_every_tour_then_its_cities_and_articles(): void
    {
        $this->get('/austria/')->assertOk()
            ->assertSee('Get a Quote')
            ->assertDontSee('Showing 1')
            ->assertSeeTextInOrder(['Top Austrian Cities to Visit by Rail', 'Free Guides', 'Explore Our Articles'])
            ->assertDontSee('Enquire Now!');
    }

    public function test_train_classes_are_compared_in_a_table_under_the_scrolling_names(): void
    {
        $this->get('/understand-rail-travel/train-classes/')->assertOk()
            ->assertSee('aria-label="Highlights"', false)
            ->assertSee('<th scope="col"', false)
            ->assertSee('Second Class')
            ->assertSee('Coach A');
    }

    public function test_the_contact_form_asks_where_the_visitor_would_like_to_go(): void
    {
        $this->get('/contact-us/')->assertOk()->assertSee('Would you like to visit?')->assertSee('name="countries"', false);
    }

    public function test_the_blog_index_and_thank_you_page_follow_the_previous_layout(): void
    {
        $this->get('/blogs/')->assertOk()->assertSee('Top 7 Rail Journeys')->assertDontSee('Wales Top Deals Highlights');
        $this->get('/thank-you/')->assertOk()->assertSee('Thank You!')->assertSee('id="downloadables"', false);
    }

    public function test_a_tour_shows_only_the_countries_it_is_tagged_with(): void
    {
        $package = \App\Models\Package::where('slug', 'full-loop-ireland')->firstOrFail();

        $this->assertSame(['Ireland'], $package->countries->pluck('name')->all());
        $this->assertGreaterThan(1, \DB::table('country_package')->where('package_id', $package->id)->count());
    }
}
