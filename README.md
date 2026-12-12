# কেস ডায়েরি (Case Diary)

বাংলাদেশের আইনজীবীদের জন্য মামলা, শুনানি, ক্লায়েন্ট, কাগজপত্র ও ফি ব্যবস্থাপনার মোবাইল-বান্ধব ওয়েব অ্যাপ (PWA)। একাধিক চেম্বার (multi-tenant SaaS), বাংলা ডিফল্ট, ইংরেজিও আছে।

A mobile-first PWA for Bangladeshi lawyers: cases, hearings, clients, documents, fees, SMS/WhatsApp reminders and a client portal. Multi-tenant (one install, many chambers), Bangla by default with English.

Laravel 13 · PHP 8.3+ · MySQL · Blade + Tailwind + Alpine. `vendor/` and built assets (`public/build`) are committed, so it runs on shared hosting with no Terminal.

---

## Features

**Super admin**
- Chambers: create, edit, activate / suspend, change package, add SMS credit, delete
- Packages (trial / monthly / yearly) with limits on cases, storage, team members and SMS
- Subscription payments (bKash / Nagad / bank etc.): approve or reject, package extends automatically
- Site settings: name, logo, favicon, header image, footer address / phone / Google Map / social links
- Appearance: Tiro Bangla default, separate heading and body fonts, custom font upload, ready themes, custom colours, theme from logo, live preview, reset to default, font sizes for phone and computer, A- A A+ buttons (on/off), line height, Bangla/English numerals, Bangla dates with optional বঙ্গাব্দ, dark mode
- Service SMS gateway and WhatsApp Cloud API, message log, test send
- Court list (2,467 Bangladesh courts built in), public holidays, lawyers directory, activity log, cron and cache tools, backup, 2FA

**Chamber (lawyer owner, junior, munshi/clerk, accountant)**
- Dashboard cards: today's / tomorrow's hearings, pending updates, running cases, dues, notes, tasks
- Clients with SMS / WhatsApp / portal switches per client
- Cases: filters, search, print and PDF, timeline, notes, documents, fees, drafts
- Hearings: today / tomorrow / upcoming / pending tabs. Saving a result with a next date creates the next hearing and schedules reminders automatically
- Calendar: month / week / day, court holidays shown
- Daily notes and tasks, lawyers directory with Excel import
- Court picker: Bangla/English autocomplete, division → district → court, custom courts, most used first
- SMS + WhatsApp: reminder X days before and 1 day before, result message with next date, editable Bangla templates (`{client_name}`, `{case_no}`, `{court}`, `{date}`, `{purpose}`), send log with delivery status, per-chamber SMS balance, manual and bulk send, wa.me fallback
- Document scanner: phone camera, auto edge detect and crop, enhance (magic / grey / black & white), rotate, reorder, combine into one PDF, OCR in Bangla + English (on the phone), folders, tags, versions, preview, private signed links, storage quota
- Fees & accounts: payments with printable / PDF money receipts, dues, expenses, income report
- Draft templates (ওকালতনামা, হাজিরা, সময়ের দরখাস্ত, জামিনের দরখাস্ত, জামিননামা, নকলের দরখাস্ত, আপোষনামা, আইনি নোটিশ, হলফনামা) filled from case data
- Reports: cause list, by court, by status, client-wise, income — HTML, print, PDF and Excel
- Notifications: bell, phone push (PWA), morning summary
- Team roles with an editable permission matrix, Excel import for clients and cases, full Excel backup, 2FA, rate limiting

**Client portal** — mobile number + OTP, read-only: their cases, hearing dates, shared documents, payments and receipts.

---

## Install (web installer)

1. Upload the files and point the domain (or subdomain) to the project folder. The root `.htaccess` sends requests into `public/`. If you can set the document root, point it to `public/` instead.
2. Create a MySQL database and user with all privileges.
3. Open `https://your-domain/install` and follow the steps:
   - **Requirements** check (PHP 8.3+, extensions, writable folders)
   - **Database**: site name, URL and database details. The installer writes `.env`, creates `APP_KEY` and a cron token
   - **Install**: creates all tables and loads courts, holidays, packages and draft templates. Tick *demo data* to add a sample chamber
   - **Admin**: create the super admin account
   - **Done**: the installer locks itself (`storage/installed`)
4. Add the cron job below.

Demo logins (only if demo data was ticked; password `password` for all):
- Super admin: `admin@casediary.test`
- Chamber owner: `demo@casediary.test` (also `junior@`, `clerk@`, `accounts@casediary.test`)

When demo data is installed, *client portal demo mode* is on: if no SMS gateway is set, the portal login code is shown on screen. Turn it off in **Super admin → SMS & WhatsApp** once SMS works.

## Cron (one line runs everything)

Reminders, morning summaries, the database queue and cleanups all run from Laravel's scheduler. Add **one** of these, every minute:

```
* * * * * php /home/USER/case-diary/artisan schedule:run >> /dev/null 2>&1
```

If the host does not allow PHP commands in cron, call the cron URL every 5 minutes instead (the token is shown in **Super admin → System & cron**):

```
*/5 * * * * wget -q -O /dev/null "https://your-domain/cron/YOUR_CRON_TOKEN"
```

## SMS gateway setup

**Super admin → SMS & WhatsApp → SMS gateway** (service gateway used by every chamber; each SMS deducts from the chamber's SMS balance).

- Choose a preset (BulkSMSBD, Alpha SMS / sms.net.bd, Greenweb, Elitbuzz…) or *Other (custom HTTP API)*.
- Enter your **API key** and **sender ID**. For a custom API set the method (GET / POST / POST JSON), URL and fields one per line, e.g. `api_key={api_key}`, `to={number}`, `message={message}`. Placeholders: `{api_key}`, `{sender_id}`, `{number}` (8801…), `{number_local}` (01…), `{message}`, `{uid}`.
- *Success text in reply* marks a message as sent when the gateway reply contains it.
- Delivery reports: give the gateway the webhook address shown on the page (`/webhooks/sms/{token}`).
- A chamber can use its own gateway account in **Settings → SMS gateway**; then its SMS balance is not used.

## WhatsApp Cloud API setup

**Super admin → SMS & WhatsApp → WhatsApp** (or per chamber in **Settings → WhatsApp**):

1. In Meta for Developers create an app with WhatsApp, add your business number.
2. Copy the **Phone number ID** and a **permanent access token** (System user token).
3. Create and get approved message templates for the reminder and the result. Enter the template names and the variable order (default `client_name,case_no,court,date,purpose`) and the language code (`bn`).
4. Webhook (optional, for delivery status): callback URL `https://your-domain/webhooks/whatsapp`, verify token as set on the page, and the app secret for signature checks.

Without WhatsApp credentials, the app shows an *Open in WhatsApp* button (wa.me link with the message ready).

## Phone push notifications

VAPID keys are generated during install. Users tap **Turn on phone notifications** in the app. Push needs HTTPS.

## Good to know

- Lunar holidays (Eid, Shab-e-Barat, Ashura etc.) and the civil court winter vacation are seeded with approximate dates. Check them each year in **Super admin → Holidays**.
- Documents are stored privately in `storage/app/private` and opened through short-lived signed links.
- OCR runs on the phone (Tesseract.js, Bangla + English). If Tesseract is installed on the server it is also used for uploaded images.
- PDFs use the FreeSerif font bundled with mPDF for Bangla.

## Development

```
composer install
npm install && npm run build
php artisan migrate --seed
php artisan test
```
