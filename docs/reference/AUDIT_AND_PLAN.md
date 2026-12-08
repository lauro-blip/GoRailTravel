# Go Rail Travel: reference audit and build plan

Audit of https://gorailtravel.com/ on 8 December 2026. This records the site as audited before the build. For current status see the README.

Screenshots are in `audit-screenshots/` (about 120 MB, keep out of Git).

## 1. What the live site is

WordPress with Elementor and Ninja Forms, hosted on Hostinger behind a browser check.

| Content | Count (from sitemaps / public API) |
|---|---|
| Pages | 275 (186 of them under `/regions/`) |
| Tour packages | 121 |
| City entries | 155 in sitemap (222 taxonomy terms) |
| Regions | 7 |
| Travel styles | 8 (includes Wellness) |
| Famous trains | 14 listed |
| Blog posts | 10 |

## 2. Homepage section inventory (actual order)

1. Transparent header over the hero; turns solid navy and sticks on scroll
2. Hero: stats line, headline with orange "RAIL TRAVEL" badge, multi-step season survey, "Search 100s Of Deals Now", three trust badges, scrolling route ticker
3. Four-feature strip: Safety First, Certified Tour Guides, Best Deals, 24/7 Support
4. Our Train Destinations: 12-country carousel
5. Special offers banner ($1,000 off)
6. Why Choose Go Rail Travel: six benefits
7. Our Selection Tour: six collection cards
8. "Embark on Your Next Adventure": photo background, four counters, quote button
9. Popular Trending Vacations: carousel
10. Testimonials
11. Enjoy Best Rail Travel Experiences + Our Specialty (one two-column block)
12. Download Free Guides
13. Our Partners (sister-brand logos)
14. Gallery: six captioned tiles
15. Explore Our Articles
16. Footer
17. Fixed bottom bar: phone and Get Quote (all pages)

## 3. Navigation

- **Desktop:** Home, Destinations, Rail Vacations, Travel Style, Coach Tour, About Us, Contact Us
- **Destinations mega menu:** seven regions plus a 28-city "Popular Destinations" grid, with country and city fly-outs
- **Rail Vacations:** Signature Collections, By Traveler, Popular Trains
- **Travel Style:** image panel plus six styles
- **Coach Tour:** image panel plus four tours
- **About Us:** Blogs, Meet The Team, Testimonials, Terms, Privacy
- **Mobile:** full-screen navy accordion; also shows "Train Experiences"
- **Inner pages:** top bar with phone, email, "Contact Tour Advisor"

## 4. Page templates

| Template | Example | Notes |
|---|---|---|
| Home | `/` | Section 2 |
| All destinations | `/all-destinations/` | Region tiles, popular countries, city buttons |
| Region | `/regions/the-alps/` | Hero with survey, package grid, destinations |
| Country (regional) | `/regions/the-alps/switzerland/` | Paginated packages, city tiles |
| Country (UK/IE) | `/ireland/` | A different, older layout |
| City | `.../switzerland/zurich/` | Hero, package grid |
| Travel style index and detail | `/travel-style/luxury/` | FAQs, experiences, gallery |
| Famous train | `/famous-train/glacier-express/` | Route diagram, dining, FAQs |
| Traveler type / collection | `/by-traveler/solo-travelers/` | Tips, FAQs |
| Package | `/package/highland-majesty/` | Price, itinerary, accordions, enquiry form |
| About, Contact, FAQs, Testimonials, Blogs, Legal, Thank You | | |

Also in the sitemap, not yet inspected: journey types, "understand rail travel" guides, meet the team, where to stay, activities, tours for women, senior-traveler pages, individual blog posts.

## 5. Differences from the brief

| Brief | Live site |
|---|---|
| Travel Butler section and enquiry journey | Only a passing mention on Travel Style. No section, page or form seen |
| Final CTA "Make your personalized tour unique" | It is the heading of the quote popup |
| Get Instant Quote page, Special Offers page, Gallery page | None found: popup, banner and home section only |
| Phone 1-800-686-5645 | +1 866-217-8104 everywhere; international +1 773-232-1992 |
| Not mentioned | Hero survey, free-guides download, newsletter, partners, Rail Vacations, famous trains, Coach Tour |

The brief also asks for Terms and Privacy links, an "Instant Quote" flow and filters. Package listings on the pages seen are paginated grids without filters, so filters would be new design.

## 6. Forms on the live site

- **Hero survey:** season, group size, nights, flights booked, budget (1k/2k/3k pp), booking likelihood, age range, then name, email, country code, phone, travel date, requests, consent, reCAPTCHA
- **Instant quote (popup and package page):** name, email, code, phone, country (the 12), group size, date, nights, requests, consent
- **Location quote, Coach Tours, Self Drive, Chauffeur Driven, checklist/guide forms, contact form, newsletter**
- Hidden UTM and GCLID fields exist. Country codes offered: US, Canada, Australia, US Virgin Islands
- Existing tags: `GTM-PZKCZ4NK`, `G-FL1R4QMDN2`

## 7. Design system findings (first pass)

| Token | Value |
|---|---|
| Navy | `#051E34` |
| Orange | `#FF8921` |
| Blue | `#0C589D` |
| Amber | `#FF9E0D` |
| Body text / muted | `#333333` / `#5A6F89` |
| Headings and body | URW DIN (Regular, Medium, Demi, Bold, Condensed): **commercial font** |
| UI and secondary | Inter, JetBrains Mono; also Fraunces, Playfair, Jost, Raleway in places |
| Radius | 3px buttons, 8px cards |
| Common shadow | `0 4px 24px rgba(0,0,0,.08)` |

Type scale, spacing, container widths, breakpoints, hover and carousel timing still need to be measured section by section.

## 8. Problems on the live site (copy or fix?)

**Publishing risks**
- Offer says reserve **Summer 2026** travel by December 27 (home) or June 20 (package page). Summer 2026 has passed.
- "Booked this", "Days Left", review counts and strike-through prices need evidence.
- "Trusted by 10,000+", "Rated 4.9/5 on Google", "Since 2010", "18 Professional Guides", Trustpilot "456 reviews" need confirmation.
- Testimonials carry Google logos; their source needs confirmation.
- "24/7 Support" conflicts with the published support hours on Contact Us.
- Counter says 129 train tours; the sitemap has 121 packages.

**Defects**
- `/solo-tours/` shows only header and footer.
- `/faqs/` contains placeholder Latin-style filler and another business's self-drive copy; `/testimonial/` is titled "Go Iceland Tours".
- Menu links to `poland-test`, `finland-test`, `sweden-test`; Bulgaria and Amsterdam link to `#`.
- Highland Majesty (a Scotland route) is labelled "Ireland Explorer".
- Typos: "breathraking", "Contry Code".
- Duplicate URL sets (`/ireland/` and `/regions/western-europe/ireland/`; two Terms URLs).

## 9. Proposed database

- **Geography:** `regions`, `countries`, `cities`, `country_region` (many-to-many), `region_city` where a city sits directly under a region
- **Tours:** `packages`, `itinerary_days`, pivots to countries, cities, regions and taxonomies; `package_prices` fields on `packages`
- **Taxonomies:** `travel_styles`, `traveler_types`, `collections`, `famous_trains`, `journey_types`, `tour_types`
- **Content:** `pages`, `page_sections` (JSON per section type), `posts`, `faqs`, `testimonials`, `offers`, `partners`, `gallery_items`, `guides`
- **System:** `media` (polymorphic), `menus`, `menu_items`, `redirects`, `settings`, `enquiries`, `enquiry_answers`, `subscribers`, `admin_users`

## 10. Admin panel

Dashboard; Enquiries; Packages (with itinerary editor); Destinations; Taxonomies; Offers; Content (home sections, pages, FAQs, testimonials, blog, gallery, partners, guides); Menus; Media; Redirects; Settings.

## 11. Development phases

| Phase | Deliverable | Gate |
|---|---|---|
| 1 | Audit (this document) | done, partial (section 14) |
| 2 | Answers and approval | **now** |
| 3 | Laravel 12 foundation, schema, tokens, content import | data counts match |
| 4a | Header, menus, footer, homepage | you approve screenshots |
| 4b | Destination, package, style, train, content templates | per-template visual QA |
| 5 | Enquiry forms, survey, consent, reCAPTCHA | tests |
| 6 | Admin panel | tests |
| 7 | GTM, attribution, GoHighLevel | tests with GHL disabled and faked |
| 8 | SEO, redirects, performance | Lighthouse report |
| 9 | Two visual QA passes | QA checklist |
| 10 | Documentation, XAMPP verification, deployment guide | clean install |

## 12. Required assets and information

- WordPress export: database dump (or admin access) plus `wp-content/uploads`
- Logo (SVG), favicon, original photography and licence records
- URW DIN web licence
- Free-guide PDFs, partner logo permissions
- Legal company name and confirmation of the Mullingar address
- Current prices, offers, reviews and statistics with evidence
- reCAPTCHA keys, GHL location ID and token (put in `.env`, not in chat), notification emails
- Production hosting details

## 13. Technical and business risks

1. **Content migration.** The public API does not expose prices or itineraries. Without an export, they must be scraped from rendered pages, which is slow and error-prone.
2. **SEO and ads.** Replacing a site with 400+ URLs needs identical URLs or 301 redirects, including Google Ads landing pages.
3. **Font licence.** Using URW DIN without a licence is not acceptable; a substitute would visibly change the design.
4. **SMS consent.** The requested text is one required box that also says consent is not a condition of purchase. SMS carrier registration (A2P 10DLC) generally expects a separate, optional SMS box. The requested wording also drops "Message frequency may vary", which the live site has. Needs a decision or legal review.
5. **No-JavaScript fallback.** reCAPTCHA v2 needs JavaScript, so a fail-closed form cannot accept submissions without it. Proposal: show phone and email instead.
6. **Lighthouse 90+.** Carousels, large photography and GTM tags make mobile performance the hardest target.
7. **Database.** XAMPP ships MariaDB 10.4, not MySQL. Laravel supports it; production should be matched.
8. **Scale.** 275 pages share a handful of templates, but per-page copy and imagery must all be imported.

## 14. Audit coverage and gaps

**Done:** homepage at 1440, 1280, 768, 390, 360; package and Ireland pages at 1440, 768, 390; about 20 other pages at 1440; desktop dropdowns; mobile menu and Destinations accordion; quote popup; form definitions. Nothing was submitted.

**Not done**
- Multi-Country Grand Tours and Sleeper Trains pages crashed the capture browser.
- Most inner templates are not yet captured below 1440.
- Some lazy-loaded images are blank in screenshots (home destinations, collection cards, gallery); recapture before visual QA.
- Hover states, transitions, carousel timing and individual section crops.
- Package accordions and survey steps were not clicked through.

## Local environment

PHP 8.2.12 (XAMPP, `C:\xampp`), Composer 2.11.1, Node 26.13.0, npm 11.20.0, MariaDB 10.4.32, Git, Chrome. The project folder was empty before this audit.
