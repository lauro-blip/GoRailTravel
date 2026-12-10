<?php

namespace Tests\Feature;

use App\Http\Middleware\CaptureAttribution;
use App\Jobs\SyncEnquiryToGhl;
use App\Models\Country;
use App\Models\Enquiry;
use App\Models\Package;
use App\Services\GoHighLevel;
use App\Support\Enquiries;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EnquiryTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // No test may reach a real service.
        Http::preventStrayRequests();
    }

    private function captcha(bool $success = true): void
    {
        Http::fake(['www.google.com/recaptcha/*' => Http::response(['success' => $success])]);
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'form' => 'quote', 'form_id' => 'modal-quote',
            'first_name' => 'Ada', 'last_name' => 'Traveller', 'email' => 'Ada@Example.test',
            'country_code' => '+1', 'phone' => '(312) 555-0142', 'consent' => '1',
            'g-recaptcha-response' => 'token', 'page_url' => 'http://localhost/',
        ];
    }

    private function assertThankYou($response): void
    {
        $response->assertRedirect(url('/thank-you').'/');
    }

    public function test_the_hero_quiz_keeps_every_answer(): void
    {
        $this->get('/')->assertOk()->assertSee('How many people are in your group?')->assertSee('Are your flights all set?')
            ->assertSee('id="quiz"', false);

        $this->captcha();
        $answers = ['season' => 'Autumn', 'travellers' => '4', 'nights' => '12', 'flights_booked' => 'No', 'budget' => '2k pp',
            'booking_likelihood' => 'Unsure just researching', 'age_range' => '40–50',
            'departure_date' => now()->addMonths(3)->toDateString(), 'message' => 'A window seat'];

        $this->post('/enquiry', $this->payload(['form' => 'instant', 'form_id' => 'quiz'] + $answers))->assertSessionHasNoErrors();
        $saved = Enquiry::latest('id')->firstOrFail()->answers;
        foreach (['season', 'travellers', 'nights', 'budget', 'age_range', 'message'] as $key) {
            $this->assertSame($answers[$key], $saved[$key]);
        }

        $this->post('/enquiry', $this->payload(['form' => 'instant', 'form_id' => 'quiz']))
            ->assertSessionHasErrors(['departure_date', 'message']);
    }

    public function test_an_enquiry_without_consent_is_rejected(): void
    {
        $this->captcha();
        $this->post('/enquiry', $this->payload(['consent' => null]))->assertSessionHasErrors('consent');
        $this->assertSame(0, Enquiry::count());
    }

    public function test_a_failed_recaptcha_is_rejected(): void
    {
        $this->captcha(false);
        $this->post('/enquiry', $this->payload())->assertSessionHasErrors('captcha');
        $this->assertSame(0, Enquiry::count());
    }

    public function test_it_fails_closed_without_keys_or_when_google_is_unreachable(): void
    {
        Http::fake(['www.google.com/recaptcha/*' => Http::response('', 500)]);
        $this->post('/enquiry', $this->payload())->assertSessionHasErrors('captcha');

        config(['services.recaptcha.secret' => null]);
        $this->post('/enquiry', $this->payload())->assertSessionHasErrors('captcha');
        $this->assertSame(0, Enquiry::count());
    }

    public function test_a_valid_enquiry_is_saved_with_consent_evidence(): void
    {
        $this->captcha();
        $response = $this->withHeader('User-Agent', 'TestBrowser/1.0')->post('/enquiry', $this->payload());
        $this->assertThankYou($response);
        $response->assertSessionHas('enquiry.form', 'quote');

        $enquiry = Enquiry::sole();
        $this->assertSame('ada@example.test', $enquiry->email);
        $this->assertSame('+13125550142', $enquiry->phone);
        $this->assertTrue($enquiry->consent);
        $this->assertSame(Enquiries::consentText(), $enquiry->consent_text);
        $this->assertStringContainsString('Consent is not a condition of purchase.', $enquiry->consent_text);
        $this->assertStringNotContainsString('[Company Name]', $enquiry->consent_text);
        $this->assertSame(Enquiries::CONSENT_VERSION, $enquiry->consent_version);
        $this->assertNotNull($enquiry->consented_at);
        $this->assertSame('127.0.0.1', $enquiry->ip_address);
        $this->assertSame('TestBrowser/1.0', $enquiry->user_agent);
        $this->assertSame('http://localhost/', $enquiry->page_url);
        $this->assertSame('disabled', $enquiry->ghl_status);
    }

    public function test_the_consent_box_is_never_ticked_in_advance(): void
    {
        $html = $this->get('/contact-us/')->assertOk()->getContent();

        preg_match_all('/<input[^>]*name="consent"[^>]*>/', $html, $boxes);
        $this->assertNotEmpty($boxes[0]);
        foreach ($boxes[0] as $box) {
            $this->assertStringContainsString('required', $box);
            $this->assertStringNotContainsString('checked', $box);
        }
    }

    public function test_package_and_destination_are_associated(): void
    {
        $this->captcha();
        $package = Package::published()->firstOrFail();
        $country = Country::where('slug', 'switzerland')->firstOrFail();

        $this->assertThankYou($this->post('/enquiry', $this->payload(['form' => 'package', 'package_id' => $package->id, 'country_id' => $country->id, 'travellers' => '2'])));

        $enquiry = Enquiry::sole();
        $this->assertSame($package->id, $enquiry->package_id);
        $this->assertSame($country->id, $enquiry->country_id);
        $this->assertSame('2', $enquiry->answers['travellers']);
    }

    public function test_the_package_page_sends_its_own_id(): void
    {
        $package = Package::where('slug', 'highland-majesty')->firstOrFail();

        $this->get('/package/highland-majesty/')->assertSee('name="package_id" value="'.$package->id.'"', false);
    }

    public function test_travel_butler_answers_are_kept(): void
    {
        $this->captcha();
        $this->get('/travel-butler')->assertOk();
        $this->assertThankYou($this->post('/enquiry', $this->payload([
            'form' => 'butler', 'rail_experience' => 'First rail holiday', 'accommodation' => '4 star', 'destinations' => 'Zermatt', 'flexible_dates' => '1',
        ])));

        $answers = Enquiry::sole()->answers;
        $this->assertSame('First rail holiday', $answers['rail_experience']);
        $this->assertSame('4 star', $answers['accommodation']);
        $this->assertSame('Zermatt', $answers['destinations']);
    }

    public function test_first_visit_is_kept_while_the_latest_campaign_updates(): void
    {
        $first = $this->get('/contact-us/?utm_source=google&utm_campaign=spring&gclid=abc');
        $first->assertCookie(CaptureAttribution::FIRST);
        $firstTouch = $first->getCookie(CaptureAttribution::FIRST)->getValue();

        // The test application is reused between requests; a real one starts empty.
        app('cookie')->flushQueuedCookies();
        $second = $this->withCookie(CaptureAttribution::FIRST, $firstTouch)->get('/contact-us/?utm_source=bing');
        $second->assertCookieMissing(CaptureAttribution::FIRST);
        $latest = $second->getCookie(CaptureAttribution::LATEST)->getValue();

        $this->captcha();
        $this->withCookies([CaptureAttribution::FIRST => $firstTouch, CaptureAttribution::LATEST => $latest])->post('/enquiry', $this->payload());

        $enquiry = Enquiry::sole();
        $this->assertSame('google', $enquiry->first_touch['utm_source']);
        $this->assertSame('abc', $enquiry->first_touch['gclid']);
        $this->assertSame('bing', $enquiry->latest_touch['utm_source']);
    }

    public function test_the_honeypot_saves_nothing(): void
    {
        $this->captcha();
        $this->assertThankYou($this->post('/enquiry', $this->payload(['website' => 'http://spam.test'])));
        $this->assertSame(0, Enquiry::count());
    }

    public function test_repeated_submissions_are_limited(): void
    {
        $this->captcha();
        foreach (range(1, 5) as $i) {
            $this->post('/enquiry', $this->payload());
        }
        $this->post('/enquiry', $this->payload())->assertTooManyRequests();
    }

    public function test_phone_numbers_are_stored_in_international_form(): void
    {
        $this->assertSame('+61412345678', Phone::e164('+61', '0412 345 678'));
        $this->assertSame('+353871234567', Phone::e164('+1', '+353 87 123 4567'));
        $this->assertNull(Phone::e164('+1', '12'));
        $this->assertNull(Phone::e164('+1', 'call me'));
    }

    public function test_thank_you_is_not_indexed_and_events_fire_only_after_a_submission(): void
    {
        \App\Models\Setting::updateOrCreate(['key' => 'gtm_id'], ['value' => 'GTM-TEST123']);

        $this->get('/thank-you/')->assertOk()->assertSee('noindex')->assertDontSee('enquiry_submitted');
        $this->withSession(['enquiry' => ['id' => 1, 'form' => 'quote', 'package' => null]])
            ->get('/thank-you/')->assertSee('enquiry_submitted', false);
    }

    public function test_no_tag_manager_without_an_id(): void
    {
        $this->get('/')->assertDontSee('googletagmanager');
    }

    public function test_the_crm_receives_the_contact_consent_and_campaign(): void
    {
        config(['services.ghl.token' => 'test-token', 'services.ghl.location_id' => 'loc-1']);
        $names = array_keys(GoHighLevel::fieldDefinitions());
        Http::fake([
            'www.google.com/recaptcha/*' => Http::response(['success' => true]),
            'services.leadconnectorhq.com/locations/loc-1/customFields' => Http::response(['customFields' => array_map(fn ($n, $i) => ['id' => "f{$i}", 'name' => $n], $names, array_keys($names))]),
            'services.leadconnectorhq.com/contacts/upsert' => Http::response(['contact' => ['id' => 'contact-9']]),
            'services.leadconnectorhq.com/contacts/contact-9/tags' => Http::response([]),
        ]);

        $this->post('/enquiry', $this->payload(['message' => 'Window seats please']));

        $enquiry = Enquiry::sole();
        $this->assertSame('synced', $enquiry->ghl_status);
        $this->assertSame('contact-9', $enquiry->ghl_contact_id);

        $consentId = 'f'.array_search('GRT Consent', $names, true);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/contacts/upsert')
            && $request['email'] === 'ada@example.test'
            && $request['locationId'] === 'loc-1'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && collect($request['customFields'])->contains(['id' => $consentId, 'field_value' => 'Yes'])
            && collect($request['customFields'])->contains('field_value', 'Window seats please'));
    }

    public function test_a_crm_failure_keeps_the_enquiry_and_records_the_error(): void
    {
        config(['services.ghl.token' => 'test-token', 'services.ghl.location_id' => 'loc-1']);
        Http::fake([
            'www.google.com/recaptcha/*' => Http::response(['success' => true]),
            'services.leadconnectorhq.com/*' => Http::response(['message' => 'no'], 500),
        ]);

        $this->assertThankYou($this->post('/enquiry', $this->payload()));
        $this->assertSame('failed', Enquiry::sole()->ghl_status);
        $this->assertNotNull(Enquiry::sole()->ghl_error);
    }

    public function test_with_the_crm_off_nothing_is_sent(): void
    {
        $this->captcha();
        $this->post('/enquiry', $this->payload());

        SyncEnquiryToGhl::dispatchSync(Enquiry::sole()->id);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'leadconnectorhq'));
        $this->artisan('ghl:test')->assertFailed();
    }
}
