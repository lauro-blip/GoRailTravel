# SEO checklist

## Built
- [x] Previous web addresses kept, with trailing slashes
- [x] One H1 per page (checked by a test on every published address)
- [x] Title, meta description, canonical, Open Graph and Twitter tags
- [x] Structured data: TravelAgency, BreadcrumbList, FAQPage, TouristTrip, BlogPosting
- [x] `/sitemap.xml` and `/robots.txt`
- [x] Thank-you, admin and Travel Butler pages not indexed
- [x] WebP images, lazy loading, hero priority

## Before and after going live
- [ ] Set `SITE_ALLOW_INDEXING=true` and the real `APP_URL`; run `php artisan optimize`
- [ ] Make sure `public_html/robots.txt` does not exist (the app generates it)
- [ ] Compare the old sitemap against the new one
- [ ] Check the addresses used by Google Ads
- [ ] Submit the sitemap in Search Console
- [ ] Validate structured data with Google's Rich Results Test
- [ ] Run Lighthouse on the live domain (**not yet measured**)
- [ ] Write missing meta descriptions
