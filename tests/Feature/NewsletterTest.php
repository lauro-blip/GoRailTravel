<?php

namespace Tests\Feature;

use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_the_sign_up_appears_only_where_the_previous_site_had_it(): void
    {
        $this->get('/about-us/')->assertOk()->assertSee('Subscribe to Our Newsletter Today!');
        $this->get('/regions/the-alps/switzerland/')->assertDontSee('Subscribe to Our Newsletter Today!');
    }

    public function test_an_address_is_kept_once_and_only_after_the_robot_check(): void
    {
        Http::fake(['www.google.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])->push(['success' => true])]);
        $send = fn () => $this->post('/subscribe', ['newsletter_email' => 'Traveller@Example.com', 'g-recaptcha-response' => 'token']);

        $send()->assertSessionHasErrorsIn('newsletter', 'captcha');
        $this->assertSame(0, Subscriber::count());

        $send()->assertSessionHas('subscribed');
        $send()->assertSessionHas('subscribed');
        $this->assertSame(['traveller@example.com'], Subscriber::pluck('email')->all());
    }

    public function test_bots_filling_the_hidden_box_are_ignored(): void
    {
        $this->post('/subscribe', ['newsletter_email' => 'bot@example.com', 'website' => 'x'])->assertSessionHas('subscribed');
        $this->assertSame(0, Subscriber::count());
    }

    public function test_the_list_is_only_for_signed_in_administrators(): void
    {
        $this->get('/admin/subscribers')->assertRedirect();
    }
}
