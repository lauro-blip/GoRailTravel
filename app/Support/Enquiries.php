<?php

namespace App\Support;

use App\Models\Setting;

/** The forms the site offers, the answers each may collect, and the consent wording. */
class Enquiries
{
    public const FORMS = [
        'quote' => 'Get a quote',
        'instant' => 'Instant quote (season survey)',
        'destination' => 'Destination enquiry',
        'style' => 'Travel style enquiry',
        'package' => 'Tour package enquiry',
        'question' => 'Ask us a question',
        'butler' => 'Travel Butler',
        'contact' => 'Contact',
    ];

    /** Short forms ask only for contact details and a message. */
    public const SHORT_FORMS = ['question', 'contact'];

    public const CONSENT_VERSION = '2026-12-08';

    /** answer key => [label, choices or input type] */
    public const FIELDS = [
        'departure_date' => ['Proposed travel date', 'date'],
        'flexible_dates' => ['My dates are flexible', 'checkbox'],
        'travellers' => ['Approx. group size', ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '21+']],
        'nights' => ['Number of nights', ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '21+']],
        'countries' => ['Which countries would you like to visit?', 'text'],
        'destinations' => ['Places you would like to see', 'text'],
        'travel_style' => ['Travel style', 'styles'],
        'rail_experience' => ['Rail experience', ['First rail holiday', 'Travelled by rail before', 'Frequent rail traveller']],
        'budget' => ['Budget per person', ['1k pp', '2k pp', '3k pp']],
        'accommodation' => ['Accommodation level', ['3 star', '4 star', '5 star', 'Mix']],
        'season' => ['Season', ['Spring', 'Summer', 'Autumn', 'Winter']],
        'flights_booked' => ['Have you booked flights?', ['Yes', 'No']],
        'booking_likelihood' => ['How likely are you to book?', ['I’m 80% sure that I’m going.', 'I’m 50/50 on going.', 'Unsure just researching']],
        'age_range' => ['Age range', ['Under 30', '30–40', '40–50', '50–60+']],
        'message' => ['Any special requests?', 'textarea'],
    ];

    /** Which of the fields above each form shows. */
    public static function fields(string $form): array
    {
        $trip = ['countries', 'travellers', 'departure_date', 'flexible_dates', 'nights'];

        return match ($form) {
            'question' => ['message'],
            'contact' => ['countries', 'message'],
            'instant' => ['season', 'travellers', 'nights', 'flights_booked', 'budget', 'booking_likelihood', 'age_range', 'departure_date', 'flexible_dates', 'message'],
            'butler' => [...$trip, 'destinations', 'travel_style', 'rail_experience', 'budget', 'accommodation', 'message'],
            'style' => [...$trip, 'travel_style', 'budget', 'message'],
            default => [...$trip, 'message'],
        };
    }

    public static function companyName(): string
    {
        return Setting::get('legal_name') ?: Setting::get('brand_name', config('app.name'));
    }

    public static function consentText(): string
    {
        return str_replace('[Company Name]', self::companyName(),
            'I agree to the Terms and Conditions and Privacy Policy provided by [Company Name]. By providing my phone number, I consent to receive SMS messages from [Company Name] regarding my enquiry, booking updates, itinerary updates, reminders, and customer support. Message and data rates may apply. Reply STOP to unsubscribe or HELP for assistance. Consent is not a condition of purchase.');
    }
}
