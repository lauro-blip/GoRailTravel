# Google Sheet log of form submissions

Every enquiry is also added as a new row in a Google Sheet, one tab per form (**Get a quote**, **Instant quote (season survey)**,
**Destination enquiry**, **Travel style enquiry**, **Tour package enquiry**, **Ask us a question**, **Travel Butler**, **Contact**).
Tabs are created automatically. Every stored field is a column: contact details, package and place, each answer, the consent
record (given, time, wording version, exact text, IP, browser) and all UTM / click-ID values for the first and latest visit.
New columns are added on the right when a new field appears. The sheet is a log: the enquiry is always saved in the admin
first, and a sheet failure never affects the visitor.

## Set-up (about 3 minutes, once)
1. Open the Google Sheet > **Extensions > Apps Script**.
2. Delete the sample code and paste the whole of `docs/reference/google-sheet-script.gs`.
3. Replace `PASTE_A_LONG_RANDOM_SECRET_HERE` with a long random text (at least 12 characters, no spaces). Keep a copy.
4. **Deploy > New deployment > type: Web app**. Execute as: **Me**. Who has access: **Anyone**. Deploy, and allow the permissions Google asks for.
5. Copy the **Web app URL** (starts with `https://script.google.com/macros/s/` and ends in `/exec`).
6. On the server, add to `.env` (secrets live only there, never in the database):
   ```
   GOOGLE_SHEET_WEBHOOK_URL=https://script.google.com/macros/s/.../exec
   GOOGLE_SHEET_SECRET=the-same-secret-as-in-the-script
   ```
   then `php artisan config:cache`.
7. In the admin open **Settings > Google Sheet** and press **Send a test row**. A "Connection test" tab appears in the sheet.
8. To add earlier enquiries to the sheet, run `php artisan sheets:sync` (safe to re-run: rows already in a tab are skipped).

If you ever change the script code, use **Deploy > Manage deployments > Edit > New version** so the same URL keeps working.

## Notes
- "Anyone" only means the address can be called; every call must carry the secret or it is refused.
- The sheet holds personal data (names, emails, phone numbers, IP addresses). Share it only with people who need it.
- Failed rows are retried and can be re-sent from the admin Enquiries list (select them, then "Send to CRM and sheet again").
