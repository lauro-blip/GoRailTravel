<?php

namespace App\Support;

/** The small label above a heading, chosen from what the heading is about. Pages can still set their own. */
class Eyebrow
{
    /** pattern => label, first match wins. A null label means "leave this heading plain". */
    private const RULES = [
        '/\b(terms|privacy|policy|cookie|disclaimer)\b|^\s*\d+\.\s/i' => null,
        '/faq|frequently|questions/i' => 'FAQs',
        '/testimonial|customers are saying|stories from|reviews/i' => 'Testimonials',
        '/articles|blog/i' => 'From the Blog',
        '/also love|might also|you may also/i' => 'More Journeys',
        '/gallery|photos|pictures/i' => 'Gallery',
        '/partner/i' => 'Partners',
        '/itinerary/i' => 'Day by Day',
        '/included|includes/i' => 'Your Journey',
        '/travel style|find your style/i' => 'Travel Styles',
        '/cities to visit|popular countries|destinations|where to go/i' => 'Where to Go',
        '/why |advantage|difference|simple|concierge|flexible|made easy|women love/i' => 'Why Travel With Us',
        '/contact|here to help|get in touch/i' => 'Get in Touch',
        '/ready to|plan your|start/i' => 'Get Started',
        '/package|tours?\b|collection/i' => 'Rail Journeys',
    ];

    public static function for(?string $title, ?string $page = null): ?string
    {
        $title = trim((string) $title);
        if ($title === '') {
            return null;
        }
        foreach (self::RULES as $pattern => $label) {
            if (preg_match($pattern, $title)) {
                return $label;
            }
        }
        // Otherwise name the page the section belongs to, unless the heading already says so.
        $page = trim((string) $page);

        return $page !== '' && mb_strtolower($page) !== mb_strtolower($title) && mb_strlen($page) <= 32 ? $page : null;
    }
}
