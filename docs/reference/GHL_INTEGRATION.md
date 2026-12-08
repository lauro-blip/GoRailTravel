# GoHighLevel integration

Optional. With either value empty, enquiries are saved and marked "disabled".

## Set up
1. In the GoHighLevel sub-account create a **Private Integration** with these scopes:
   - `contacts.write`
   - `contacts.readonly`
   - `locations/customFields.readonly`
   - `locations/customFields.write`
2. Put the token and location ID in `.env` only (never in Git or the admin):

```
GHL_API_TOKEN=
GHL_LOCATION_ID=
```

3. `php artisan optimize` (servers), then `php artisan ghl:test` (reads only) and `php artisan ghl:setup` (creates missing custom fields, all named `GRT …`; safe to repeat).

## What is sent
Contacts are matched by email (`/contacts/upsert`): name, email, phone, source, then the tags "website enquiry" and the form type. Custom fields hold the answers, package or destination, page, consent evidence and first and latest campaign data.

A returning visitor's custom fields show the latest enquiry. The full history stays in the website admin.

## Failures and retries
The enquiry is saved first, so a CRM problem never loses it or shows an error to the visitor. The status, contact ID and error appear on the enquiry, with a "Send to CRM again" button.

With `QUEUE_CONNECTION=sync` there is one attempt, made during the submission. For automatic retries set `QUEUE_CONNECTION=database` and add a cron job every minute:

```
php /path/to/laravel_app/artisan queue:work --stop-when-empty --max-time=50
```

Attempts are then retried after 1, 5 and 30 minutes.

**Not yet tested against a real GoHighLevel account:** only against simulated responses.
