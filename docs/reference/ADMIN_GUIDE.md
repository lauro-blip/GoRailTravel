# Admin guide

Address: `/admin`

## First account
Run `php artisan admin:create you@example.com` and type a password of 12 characters or more. (Or set `ADMIN_SEED_EMAIL` and `ADMIN_SEED_PASSWORD` in `.env` before seeding.) Running it again resets that password. Five wrong passwords block sign-in for five minutes. There is no email password reset.

## Screens
| Screen | What you can do |
|---|---|
| Enquiries | Search, filter, set New / Contacted / Quoted / Won / Lost, add notes, see consent, campaign and CRM details, resend to CRM, export CSV, delete |
| Packages | Create, edit, itinerary days, duplicate, publish, feature, trending, offer, order |
| Regions, Countries, Cities, Styles & experiences | Names, text, images, publishing, SEO |
| Pages, Blog | Titles, publishing, SEO, article text |
| Offers, Testimonials, Statistics | Hidden on the site until you tick "verified" |
| FAQs, Partners, Gallery, Menus, Redirects | Edit and order |
| Media | Upload images (saved as resized WebP), alt text, credit and licence |
| Settings | Contact details, legal name, GTM ID, notification emails, your password |

## Page content
Open a record and choose "Edit page content". Each web address has its own blocks; the first block is the banner. You can edit headings, text, bullet points, cards and questions. Homepage text is under Pages → Home, as JSON.

## Web addresses
Changing an address adds a redirect from the old one automatically. Deleting a record removes its address; add a redirect if the page had visitors.

## Verification
Tick "verified" only when you hold evidence for the figure, price, review or offer.
