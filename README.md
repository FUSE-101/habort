# Hobort Shipping — Unofficial Demo

A mobile-first demo web app for a US-to-Ghana parcel shipping business. It is built with **PHP 8.4**, **Laravel 13**, **PostgreSQL**, **Blade**, and plain **CSS/JS**. No JavaScript framework, no Vite build, and no npm step are needed to run it.

> **Unofficial demo.** This project is not affiliated with, endorsed by, or connected to Hobort Shipping. All names, parcels, photos, prices, payments, messages, and dates are sample data. No real money moves. SMS, WhatsApp, and email are simulated.

A print-ready PDF of this manual is available at [`docs/Hobort-Shipping-Demo-Documentation.pdf`](docs/Hobort-Shipping-Demo-Documentation.pdf).

---

## 1. Demo accounts

All demo accounts use the password **`Demo1234!`**.

| Role | Name | Email | Phone |
|---|---|---|---|
| Admin | Demo Admin | `admin@demo.hobort.test` | +233 20 000 0001 |
| Staff | Kwesi Staff | `staff@demo.hobort.test` | +233 20 000 0002 |
| Customer | Ama Mensah | `ama@demo.hobort.test` | +233 24 000 0003 |
| Customer | Kofi Boateng | `kofi@demo.hobort.test` | +233 24 000 0004 |

You can also create a new customer account from **Create account**. Admin accounts cannot be created from the UI.

---

## 2. Run the app

### Requirements

- PHP 8.2+ (tested on PHP 8.4) with extensions: `pdo_pgsql`, `pgsql`, `gd`, `fileinfo`, `mbstring`, `openssl`, `dom`, `xml`, `xmlwriter`, `xmlreader`, `simplexml`, `tokenizer`, `ctype`
- PostgreSQL 15+ (tested on PostgreSQL 17)
- Composer 2
- No Node.js/npm needed to run the app

### Standard setup

```bash
# 1. Install PHP packages
composer install

# 2. Create the environment file and application key
cp .env.example .env
php artisan key:generate

# 3. Create a PostgreSQL database named hobort_demo
createdb -h 127.0.0.1 -U postgres hobort_demo

# 4. Edit .env if your database details are different
#    DB_CONNECTION=pgsql
#    DB_HOST=127.0.0.1
#    DB_PORT=5432
#    DB_DATABASE=hobort_demo
#    DB_USERNAME=postgres
#    DB_PASSWORD=

# 5. Build the schema and sample data
php artisan migrate:fresh --seed

# 6. Start the local server
php artisan serve
```

Open <http://localhost:8000>.

To reset the demo at any time:

```bash
php artisan migrate:fresh --seed
```

This deletes the local demo tables and rebuilds the sample data. It also overwrites the sample parcel photos and signatures under `storage/app/private`.

### Running in this workspace

The default system PHP on this machine does not load the PostgreSQL extensions, so a small wrapper was used here:

```bash
# PostgreSQL 17 is running on 127.0.0.1:55432 with data in /tmp/hobort-pg/data
# Start it if it is not running:
/usr/lib/postgresql/17/bin/pg_ctl -D /tmp/hobort-pg/data \
  -l /tmp/hobort-pg/server.log \
  -o "-p 55432 -k /tmp/hobort-pg/socket -h 127.0.0.1" start

# Migrate and seed
/tmp/php-demo artisan migrate:fresh --seed

# Start the local server (document root must be public/)
cd public
/tmp/php-demo -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

Run tests in this workspace with `/tmp/php-demo vendor/bin/phpunit`. The wrapper loads `pgsql`, `pdo_pgsql`, `gd`, `dom`, and related extensions from `/tmp/php-ext`.

The `.env` in this workspace points to `127.0.0.1:55432` / `hobort_demo`; `.env.testing` points to `127.0.0.1:55432` / `hobort_test`.

---

## 3. What the app does

### For visitors (no sign-in)

- **Home page:** service summary, next sea sailing countdown with booking cut-off, sample tracking links.
- **Services page:** air freight, sea freight, consolidation, door-to-door, shopping help, oversized items.
- **Quote calculator:** enter weight, size, quantity, and route. Shows the full calculation in GHS.
- **Public tracking:** enter a tracking number or scan the QR code. Shows the seven-step progress strip and the public timeline. No private photos, signatures, contact details, or payment data.
- **Support chat:** rule-based assistant. Send a tracking number to get its latest public status. Type `person` (or `human`, `agent`, `staff`) to ask for a staff member.
- **Sign in / create account / forgot password.** The password reset link is shown on screen because email is simulated.

### For customers (`/app`)

- **Overview:** active parcels, unpaid balance, unread alerts, waiting pre-alerts, consolidation requests, next sailing countdown.
- **My parcels:** list and detail pages with QR code, progress strip, timeline, arrival photos, quoted amount, payment state, proof of delivery, and combined-parcel links.
- **Pre-alerts:** add an expected parcel (shop, order number, description, quantity, expected arrival date, optional carrier tracking). Cancel a pre-alert while it is still waiting.
- **Combine parcels (consolidation):** choose at least two unpaid parcels held at the US warehouse on the same route. Preview separate cost, combined cost, and estimated saving before confirming. Then track request status.
- **Payments (test mode):** pay an unpaid balance by mobile money or card; get a receipt clearly marked **TEST / DEMO**; view payment history.
- **Alerts:** in-app inbox, mark one/all as read, and choose channels for each alert type (status changes, delays, unpaid balance, pickup reminders, support replies).
- **Profile:** update name, email, phone; change password.
- **Support chat:** send messages, see staff replies, and get an in-app alert when staff reply (polling every 5 seconds).

### For staff (`/staff`)

- **Staff desk:** overview of pre-alerts, warehouse parcels, active/delayed parcels, consolidation requests, and chats.
- **Receive a parcel:** match an expected pre-alert or create a parcel without one. Enter weight/size, upload an arrival photo (JPEG/PNG/WebP/GIF, max 5 MB). The app:
  - makes a unique tracking number `HB-######`,
  - calculates the quoted amount from the active rate,
  - saves a re-encoded private arrival photo,
  - marks a matched pre-alert as received,
  - adds the first timeline event and customer alert.
- **Parcel desk:** move status forward one step at a time (`received → packed → departed → arrived → customs → out_for_delivery → delivered`); add/clear a delay with a reason; send unpaid/pickup reminders; generate a demo delivery code; verify a customer's code; capture a drawn or typed signature. **Delivered requires proof** — the status button stops at “out for delivery”.
- **Consolidation queue:** review requests with separate/combined/saving figures; approve to pack them into one new combined parcel (children become `consolidated` with zero balance); cancel with an optional note.
- **Messages:** see waiting/assigned chats, reply (adds an in-app support alert for signed-in customers), or close a chat.

### For admin (`/admin`)

- **Overview:** counts, test revenue, outstanding balance, newest parcels, recent audit log.
- **Staff:** create staff accounts, edit details, activate/deactivate, reset password.
- **Routes & sailings:** create/edit air and sea routes; add/edit departure dates, vessels, booking cut-offs, and statuses.
- **Rates:** create/edit/toggle air (per kg) and sea (per CBM) rates with minimum charge, size divisor, effective dates. A new active rate effective today switches off other current rates on the same route. Future-dated rates do not switch off the current rate early. Old parcels keep their quoted amount.
- **Reports:** parcels by status, volume and quoted value by route, alert delivery log by channel, latest alert attempts, test revenue, outstanding balances, active delays, consolidation count and savings. Download a parcels CSV.

---

## 4. Domain rules

### Parcel statuses

1. Received at US warehouse
2. Packed
3. Departed US
4. Arrived in Ghana
5. At customs
6. Out for delivery
7. Delivered

`delayed` is a separate flag with a reason. Setting or clearing it adds a timeline event and an alert; it never changes the main status.

### Quote formulas

All amounts are in **GHS**. There is no live FX conversion; rates are entered by the admin. A quote uses the newest active rate for the route where `effective_from <= today` and `effective_to` is empty or not before today.

**Air (per kg):**
- Box volume = L × W × H ÷ 1,000,000 (CBM)
- Size-based weight = L × W × H ÷ divisor (default 6000)
- Chargeable weight per parcel = greater of real weight and size-based weight
- Total chargeable = chargeable per parcel × quantity
- Subtotal = total chargeable × unit price
- Estimate = greater of subtotal and minimum charge

**Sea (per CBM):**
- Volume per parcel = L × W × H ÷ 1,000,000 (CBM)
- Weight-based volume = real weight ÷ 1000
- Chargeable volume per parcel = greater of volume and weight-based volume
- Total chargeable = chargeable per parcel × quantity
- Subtotal = total chargeable × unit price
- Estimate = greater of subtotal and minimum charge

Each quote stores its inputs, rate, chargeable quantity, amount, and a reference like `Q-...`, valid for 7 days.

### Consolidation

Eligible parcels must:
- belong to the customer,
- be unpaid,
- have status `received` or `packed`,
- not already be in a consolidation or be a child parcel,
- be on the same route.

At least two parcels are required. Separate cost = sum of quoted amounts. Combined cost uses total weight and total volume with the same rate formula. Saving = separate cost − combined cost (never below zero).

When staff approve:
- a new combined master parcel is created (`is_consolidated = true`, `status = packed`, balance = combined cost),
- child parcels keep their own tracking numbers, get `parent_parcel_id`, `status = packed`, `payment_status = consolidated`, `balance_due = 0`,
- children keep their timeline with a packed/note event pointing to the master,
- the consolidation becomes `packed` with the master parcel link.

Child parcels cannot be paid or advanced. Pay and update the combined parcel.

### Payments (test mode only)

- Methods: mobile money (network + test phone) or card (test name, 16 digits, MM/YY expiry, 3–4 digit CVC).
- Card fields are validated for format only. They are never stored, never logged, and excluded from flashed old input.
- A successful payment creates a `payments` row with `is_test = true`, provider `demo`, a `TEST-...` reference, and a `receipts` row. The parcel becomes `paid` with `balance_due = 0`.
- Receipts show **TEST / DEMO** and “no real money moved” notes. No real provider is called.

### Alerts

Alert types: `status`, `delay`, `unpaid`, `pickup`, `support_reply`.
Channels: `in_app`, `sms`, `whatsapp`, `email`.

- Customer preferences default to all channels on for every alert type.
- Each alert creates a `notifications` row (shown in-app only when `in_app` is on) and one `notification_deliveries` row per chosen channel.
- `in_app` → stored as `delivered` (it appears in the alert list).
- `sms`, `whatsapp`, `email` → stored as `simulated` with a `SIM-...` reference. Nothing is sent.
- Missing phone number for SMS/WhatsApp → `skipped`.
- All channels off for an alert type → no alert and no delivery rows.
- A bell counter in the main navigation shows unread in-app alerts for signed-in customers.

### Proof of delivery

The parcel must be `out_for_delivery`, not a merged child, and have no proof yet.

- **One-time code:** six digits, stored only as a hash in `parcels.delivery_otp_hash`, expires after 30 minutes, used once. The customer requests it from their parcel page; staff can generate a demo code. The plain code is shown only once in the session flash (and never stored). Staff enter the code and recipient name. Wrong/expired/used codes are rejected. Rate limited.
- **Signature:** staff capture a drawn signature on a `<canvas>` (saved as a private re-encoded JPEG) or type the recipient's full name as a fallback. If a drawing is present, the typed fallback is cleared.
- Either method creates a `proofs_of_delivery` row, adds the `delivered` event, updates status/delivered timestamp, clears any delay, and records the customer status alert.

### Tracking numbers and QR codes

- Every parcel gets a unique `HB-######` tracking number.
- QR codes are generated with `bacon/bacon-qr-code` as inline SVG and link to `/track/{trackingNumber}`.
- Public tracking shows only public timeline events (`is_public = true`). It does not expose photos, signatures, recipient name, contact details, or payments.

### Support chat

- Public visitors get a guest token stored in the session; signed-in customers get a conversation linked to their account.
- While status is `bot`, each message goes to `ChatBotService`:
  - detects `HB-######` and returns the parcel's status, delay, and last public update,
  - answers generic tracking words with a hint to send a tracking number,
  - hands off to staff (`status = waiting`) when the message contains `human`, `agent`, `person`, `staff`, `someone`, `representative`, `operator`, or `talk to`.
- Staff reply → message is added, conversation becomes `assigned`, and signed-in customers get a `support_reply` in-app alert.
- Staff close → status `closed`. The customer's next message starts a new conversation.
- The public chat page polls `/support/messages` every 5 seconds and sends with `fetch`. Without JavaScript, the form still posts and reloads.
- No AI is used. No external chat service is used.

---

## 5. Sample data in the demo

Seeded by `Database\Seeders\DemoSeeder`.

### Routes, rates, and departures

| Route | Mode | Rate | Minimum | Size divisor | Transit |
|---|---|---|---|---|---|
| US Warehouse to Accra (Air) | air | GHS 120.00 / kg | GHS 180.00 | 6000 | 5 days |
| US Warehouse to Accra (Sea) | sea | GHS 950.00 / CBM | GHS 350.00 | 6000 (unused for sea) | 28 days |

Departures are created relative to the seed date: sea in 12 days (booking cut-off in 8 days), sea in 30 days, air in 3 days. Vessel names are marked `(demo)`.

### Parcels

| Tracking | Customer | Route | Description | Status | Payment | Notes |
|---|---|---|---|---|---|---|
| HB-100001 | Ama | Sea | Two pairs of sneakers and a backpack | Received | Unpaid GHS 350.00 | Free for consolidation |
| HB-100002 | Ama | Air | Makeup set and phone case | Packed | Unpaid GHS 180.00 | Different route from 001/003 |
| HB-100003 | Ama | Sea | Three pairs of jeans and a jacket | Received | Unpaid GHS 350.00 | Free for consolidation |
| HB-100004 | Kofi | Air | Birthday gift: headphones and a watch | Out for delivery | Unpaid GHS 240.00 | Can test one-time code |
| HB-100005 | Kofi | Sea | Box of shoes and clothes | At customs, **delayed** | Paid GHS 350.00 (mobile money test) | Delay reason: customs needs invoice |
| HB-100006 | Ama | Air | Laptop stand and cables | Delivered | Paid GHS 300.00 (card test) | Sample signature proof |
| HB-100007 | Kofi | Sea | Household items: pots and pans | Received | Unpaid GHS 350.00 | Free (single sea parcel) |
| HB-100008 | Kofi | Sea | Box of books | Received | Unpaid GHS 350.00 | In seeded pending consolidation |
| HB-100009 | Kofi | Sea | Kitchen blender and mixer | Received | Unpaid GHS 350.00 | In seeded pending consolidation |

All seeded parcels have illustrative sample arrival photos copied from the local stock images in `public/images` into private storage. HB-100006 has a generated demo signature image; both are marked as samples. The photos are illustrative demo assets, not real customers or real parcels.

### Suggested walkthrough

1. Open home, see next sea sailing countdown, and try the quote calculator.
2. Track `HB-100001`, `HB-100004`, `HB-100005`, and `HB-100006` without signing in.
3. Sign in as **Ama**. Open “Combine parcels”, choose HB-100001 + HB-100003, see separate GHS 700, combined GHS 350, saving GHS 350; confirm. Optionally open HB-100001 and pay in test mode (use test card `4242 4242 4242 4242`, expiry `12/30`, CVC `123`).
4. In another browser session, sign in as **staff**. Open “Consolidations”, approve Ama's request, and view the new combined parcel. Receive a new parcel for Ama using the waiting eBay pre-alert and upload any small image.
5. Sign in as **Kofi**. Open HB-100004 and make a demo delivery code; note the six digits. As staff, open HB-100004, enter the code and recipient name, and see it marked delivered with proof. Or use the signature drawing/typed fallback.
6. As **Kofi**, use Support chat: ask “HB-100005”, then type “person”. As staff, open Messages, reply, and close the chat. As Kofi, watch the reply and alert appear.
7. As **admin**, add a rate or a sailing date, deactivate a staff account, and download the parcels CSV from Reports.
8. Use **Forgot password** with a demo email to see the simulated reset link on screen.

### Seeded pre-alerts, alerts, chat

- Matched pre-alerts for received parcels; two still expected (Ama: eBay `EB-7781`; Kofi: Etsy `ETY-9001`).
- Alert history for seeded parcels. The newest four in-app alerts per customer are unread; older ones are read.
- One waiting chat from Kofi about HB-100005 in the staff inbox.
- Seeded consolidation request for Kofi (HB-100008 + HB-100009) waiting for staff review.

---

## 6. What is simulated (and what is not)

| Area | In this demo | In a real app you would need |
|---|---|---|
| SMS | Recorded as `simulated`; no network call | SMS gateway, sender ID, delivery receipts, opt-in rules |
| WhatsApp | Recorded as `simulated`; no network call | WhatsApp Business API and templates |
| Email | Recorded as `simulated`; no mail sent | SMTP/API provider, verified domain, bounce handling |
| Password reset | Link shown on the page (`demo_reset_link` flash) | Real email delivery and token expiry handling outside demo |
| Mobile money | Format check only; payment marked paid/test | Provider integration, webhooks, reconciliation, refunds |
| Card | Format check only; card data never stored | PCI-compliant hosted fields/tokenization; never handle raw PAN in your app |
| Receipts | Marked TEST / DEMO; not tax documents | Real ledger, receipt numbering policy, accounting export |
| Delivery code | Shown once in flash on screen | Send by SMS/WhatsApp or voice; resend flow; audit |
| Arrival photos / signatures | Illustrative sample photos from `public/images`, generated signature, or uploaded/resized demo files | Object storage, malware scanning, retention policy |
| Chat | Rule-based bot + staff reply on page | Live chat service or websockets, notifications, transcripts |
| Sailing countdown | Computed in browser from sample dates | Operations system for real schedules and cut-offs |
| Currency | Fixed GHS sample rates; no live FX | Rate source/contract, rounding rules, tax/duty |
| Maps/addresses | No map, no address book | Address validation, zones, delivery routing |
| Audit log | Basic actions stored in `audit_logs` | Full audit policy, retention, alerting |

**Security notes**

- Roles are enforced on the server with the `role` middleware (`customer`, `staff`, `admin`). Customers can only access their own parcels, receipts, payment pages, and private files.
- Inactive accounts cannot sign in and are signed out by the role middleware.
- CSRF tokens protect all POST/PUT forms; Laravel verifies them automatically.
- Named rate limiters: login (8/min per email+IP), register (5/min per IP), forgot password (5/min per IP), tracking (30/min per IP), quote (20/min per IP), chat (30/min per IP+user), payment (10/min), delivery code create/verify (10/min).
- Passwords are hashed with Laravel's `hashed` cast; no plaintext passwords or OTP codes are stored.
- Validation runs server-side on every form; error summaries are shown and key fields use `aria-invalid`.
- Eloquent/query builder bound parameters protect against SQL injection.
- Private images live on the private `local` disk outside `public/` and are served through authenticated routes with ownership checks.
- Card number, CVC, and expiry are excluded from flashed input.
- Secrets belong in `.env` only. `.env.example` has blank keys and demo provider placeholders.
- Public tracking exposes only `is_public` events and basic parcel data.

**Not production-ready.** This is a demo: it has no real providers, no email verification, no 2FA, no full audit/retention policy, no backups, no antivirus scanning, no legal/privacy pages, no real address book, and no load/performance testing. Add those before real use.

---

## 7. Testing

```bash
# In this workspace
/tmp/php-demo vendor/bin/phpunit

# On a normal PHP install
vendor/bin/phpunit
# or
php artisan test
```

Latest run in this workspace: **18 tests passed, 294 assertions** (about 6 seconds).

Covered by `tests/Feature/HobortFlowTest.php`:

- public pages and public tracking (private data hidden), unknown tracking redirect
- quote calculation for air and sea, minimum charge, validation
- registration, sign in/out, inactive account rejection, wrong password
- customer ownership checks on parcels, receipts, and payment pages; role separation
- staff receiving with photo upload and pre-alert matching, alert/delivery log creation
- status progression, delay set/clear, reminders, validation
- test-mode mobile money and card payments, receipts, invalid card handling, no card data in old input, double-pay prevention
- consolidation preview, eligibility errors, request creation, staff approval and child/master updates
- proof of delivery by one-time code (hash, wrong code rejection, single use) and by typed signature; delivered blocked without proof
- support bot tracking answer, handoff, staff reply, customer alert, closing and rejecting replies on closed chats; guest chat via JSON and normal form post
- pre-alert create/cancel/ownership and matched pre-alert protection
- alert channel preferences, delivery log filtering, read/read-all
- admin rate creation/activation rules, schedule validation, staff create/deactivate, reports, CSV export
- password reset link flow and one-time token
- private photo/signature access control

Also checked: `blade` templates compile (`view:cache`), routes load, public pages render in headless Chromium at mobile and desktop widths, and `public/js/app.js` passes `node --check`.

The tests use a separate PostgreSQL database (`hobort_test` in this workspace) configured in `.env.testing`. `phpunit.xml` was changed to use `.env.testing` instead of SQLite.

---

## 8. Project structure

```
app/
  Http/
    Controllers/
      AuthController.php, PublicController.php,
      QuoteController.php, ChatController.php,
      SecureFileController.php
      Customer/  Dashboard, Parcel, Payment, PreAlert,
                 Consolidation, Alert, Profile
      Staff/     Dashboard, Receive, Parcel,
                 Consolidation, Message
      Admin/     Dashboard, Staff, Route, Rate, Reports
    Middleware/EnsureRole.php
  Models/
    User, ShippingRoute, SailingSchedule, Rate, Quote, PreAlert,
    Parcel, Consolidation, ConsolidationItem, TrackingEvent,
    ParcelPhoto, ProofOfDelivery, Payment, Receipt, UserNotification,
    NotificationPreference, NotificationDelivery, Conversation,
    Message, AuditLog
  Services/
    QuoteService, AlertService, PhotoService, ParcelService,
    ConsolidationService, DeliveryService, ChatBotService, QrService
  Support/Format.php
bootstrap/app.php          role middleware alias, dontFlash list
config/hobort.php          company, services, alert types, channels
database/
  migrations/              users/cache/jobs + domain tables
  seeders/DemoSeeder.php   all sample data
  factories/UserFactory.php
public/
  css/app.css              mobile-first styles, light and dark themes
  js/app.js                theme, countdowns, payment panels, signature, chat
resources/views/
  layouts/app.blade.php
  partials/                subnav, errors, pagination, next-sailing,
                           timeline, status-steps
  auth/ public/ customer/ staff/ admin/
routes/web.php
tests/Feature/HobortFlowTest.php
```

### Key database tables

`users`, `routes`, `sailing_schedules`, `rates`, `quotes`, `pre_alerts`, `parcels`, `consolidations`, `consolidation_items`, `tracking_events`, `parcel_photos`, `proofs_of_delivery`, `payments`, `receipts`, `notifications`, `notification_preferences`, `notification_deliveries`, `conversations`, `messages`, `audit_logs`. Standard Laravel tables: `password_reset_tokens`, `sessions`, `cache`, `jobs`.

### Environment variables

Important values:

- `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`
- `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`
- `DEMO_MODE=true`
- Placeholder provider keys: `PAYMENT_*`, `SMS_*`, `WHATSAPP_*` (unused by the demo; keep real secrets in `.env` only)

---

## 9. UI and accessibility

- Mobile-first, responsive layout that fills the screen on phones, tablets, laptops, and wide monitors (checked from 320 px to 1920 px wide with no horizontal scroll).
- Professional modern storefront style: deep-navy glass hero and header, calm navy/slate/steel-blue/teal palette, solid buttons, restrained shadows, photo service cards, a quiet information strip under the header, bento tracking/sailing section, photo gallery, CTA banner, and dark footer. Headings use Inter Tight and body text uses Manrope. All photos are local illustrative sample images in `public/images`.
- Working mobile hamburger menu below 860 px: opens and closes the navigation, updates `aria-expanded`, closes on Escape, on link click, and when resized to desktop.
- Plain-language labels and large primary buttons (minimum ~46 px touch target).
- High-contrast palette; CSS custom properties with light mode as the default and a manual dark-mode toggle stored in `localStorage`.
- Skip link to main content; semantic headings, landmarks (`header`, `nav`, `main`, `footer`), lists, tables with scopes, and form labels.
- Visible focus outlines (`:focus-visible`), `aria-current` on navigation, `aria-invalid` on errored fields, live regions for flash messages and chat.
- Countdowns have readable server-rendered dates and a text fallback if the time passes or JavaScript is off.
- Forms work without JavaScript (payment panels show both methods; chat posts and reloads; signature has a typed fallback). JavaScript adds the theme switch, hamburger menu, live countdowns, panel toggling, drawing pad, and chat polling.
- Motion is limited to small hover lifts; `prefers-reduced-motion` turns these off, and print styles hide navigation and controls for receipts.
- No external fonts, images, trackers, or CDNs; Inter Tight and Manrope are bundled locally in `public/fonts` (about 69 KB total), and the app works on slow connections with small local assets.

---

## 10. Known limitations and next steps

- Add real provider adapters for SMS, WhatsApp, email, mobile money, and cards (card data must use hosted/tokenized fields).
- Replace polling in support chat with websockets or server-sent events for instant updates.
- Add a real customer address book and delivery-zone logic.
- Add richer ops features: parcel labels as PDF, batch receiving, shelving/bin locations, staff workload views, refunds/voids.
- Add stronger audit review, admin MFA, account email verification, and session management screens.
- Add retention policies and private file storage on object storage with signed URLs.
- Add localization (English/Twi) if needed.
- Add browser-based end-to-end tests. This demo was checked with feature tests, PHP syntax checks, route checks, and a couple of headless screenshots; interactive JavaScript (countdown already seen working in the screenshot, signature drawing, chat polling) was not exercised in a real browser session.
- Rebrand: Hobort Shipping is used only as the demo subject. Replace names, logo placeholder, and copy before any public use.

---

## 11. License and credits

- Application code in this repository: demo project, no warranty.
- Laravel framework: MIT License.
- QR codes: `bacon/bacon-qr-code` (MIT).
- “Hobort Shipping” is referenced only to describe the concept being demonstrated; this project is unofficial and unaffiliated.
