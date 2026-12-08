# Forms and tracking

## Forms
Every form uses one component (`resources/views/components/enquiry-form.blade.php`), posts to `/enquiry` and is saved by `App\Services\EnquiryService`.

| Form | Where |
|---|---|
| Get a quote | Popup behind every "Get quote" button; content pages |
| Instant quote | Popup opened by the homepage season buttons |
| Destination | Region, country and city pages |
| Travel style | Travel style pages |
| Tour package | Package pages |
| Ask us a question | Popup |
| Contact | `/contact-us/` |
| Travel Butler | `/travel-butler` (not in menus, not indexed: design unconfirmed) |

Required: name, email, phone with country code, the consent box. Phone numbers are stored in international (E.164) form.

**Consent.** The box is never pre-ticked. Each enquiry stores the wording, its version, time, IP address, browser and page. Change the wording in `App\Support\Enquiries::consentText()` and update `CONSENT_VERSION` at the same time. The company name is the "Legal company name" setting, or the brand name while that is empty.

**Spam protection.** reCAPTCHA v2 checkbox checked on the server, a hidden honeypot field, CSRF protection and a limit of 5 submissions a minute (30 an hour) per IP address.

**reCAPTCHA keys (required).** Create a v2 "I'm not a robot" key at https://www.google.com/recaptcha/admin for each domain, then set in `.env`:

```
RECAPTCHA_SITE_KEY=
RECAPTCHA_SECRET_KEY=
```

Without both keys the forms are visible but cannot be sent. Run `php artisan optimize` after changing `.env` on a server. Forms need JavaScript; without it visitors are asked to phone or email.

**Notices.** Settings → "Send new-enquiry notices to". Set real `MAIL_*` values; `MAIL_MAILER=log` only writes to the log. The notice holds a link to the admin, not the visitor's details.

## Attribution
`utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, `gclid`, `gbraid`, `wbraid`, the referring site and the landing page are kept in two cookies for 30 days: first visit (never overwritten) and latest campaign or referral. Both are saved with the enquiry. The privacy policy should mention these cookies.

## Google Tag Manager
Admin → Settings → GTM ID. Nothing is loaded while it is empty. The previous site used `GTM-PZKCZ4NK`; it is not filled in for you, so test copies do not send data to it.

After a successful submission the thank-you page pushes:

```
{ event: 'enquiry_submitted', form_type: 'package', package: 'Highland Majesty' }
```

No personal details are put in the data layer. Use this event for conversions.
