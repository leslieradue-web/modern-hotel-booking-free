=== Modern Hotel Booking — Direct Booking Engine, Availability Calendar & Vacation Rental PMS ===
Contributors: leslierad
Donate link: https://modernhotelwp.com/
Tags: hotel booking, vacation rental, booking engine, bed and breakfast, accommodation
Requires at least: 6.6
Tested up to: 7.2
Stable tag: 3.0.7
Requires PHP: 8.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress hotel booking plugin with live calendar, WhatsApp, Revolut QR/IBAN, Stripe, PayPal (no WooCommerce), 16 languages, GDPR ready.

== Description ==

[✨ Live Preview](https://wordpress.org/plugins/modern-hotel-booking/?preview=1) | [🎬 Video Tour](https://www.youtube.com/watch?v=yaQdFey--68) | [Official Website](https://modernhotelwp.com/) | [Free Support Forum](https://wordpress.org/support/plugin/modern-hotel-booking/) | [WordPress 7.2 Ready](https://wordpress.org/)

Accept direct room reservations on your own WordPress site with native card checkout, instant WhatsApp inquiries, and European bank or Revolut transfers—without bloated e-commerce carts or mandatory monthly software subscriptions.

**Modern Hotel Booking** is a fast, self-hosted **WordPress hotel booking plugin, direct reservation engine, availability calendar, and property management system (PMS)** built by an active coastal property owner for independent bed and breakfasts, vacation rentals, boutique hotels, guesthouses, cottages, and serviced apartments.

* 💳 **Native Credit Cards, Revolut QR & IBAN (No WooCommerce)** — Free Revolut QR & IBAN bank transfers out of the box, plus native Stripe (cards, Apple Pay, Google Pay), PayPal, and Braintree in Starter without WooCommerce cart bloat.
* 💬 **Built-In WhatsApp Booking Button** — Let mobile guests tap `[mhbo_whatsapp]` to send room-specific inquiries in Free Core forever.
* 🌍 **16 Languages & GDPR / Complianz Ready** — Ships with 15 compiled translations, WPML/Polylang compatibility, local DB storage, self-hosted fonts, and Pro Complianz Auto-Sync.
* ⚡ **Vanilla JS Speed & Mobile Accessibility** — Zero-jQuery frontend with WCAG 2.2 AA touch targets (44×44px) for rapid mobile checkout.
* 🔒 **100% Self-Hosted Data Ownership** — All bookings, folios, and guest profiles stay inside your own WordPress MySQL database.

> ★★★★★ *"The plug-in does everything needed for my B&B."* — **@georger1970** (Verified WordPress.org Review)

---

### ✨ Test Drive the Live Preview (No Setup Required)

Experience the direct booking engine, room availability calendar, and guest checkout in real time before installing:

➜ **[Launch the WordPress.org Live Preview](https://wordpress.org/plugins/modern-hotel-booking/?preview=1)** — Instant interactive browser demo running on WordPress Playground with pre-seeded rooms and live date selection.

---

### 🎬 Official Plugin Tour & Setup Walkthrough (3 Mins)

Watch a complete tour of Modern Hotel Booking in action — from direct guest reservations, card checkout, and availability calendars to front-desk PMS management:

[youtube https://www.youtube.com/watch?v=yaQdFey--68]

*Prefer a hands-on test? You can also test drive the live demo in your browser with zero setup using the Live Preview link above.*

---

### Why Speed Equals More Direct Bookings

Over 65% of travelers search and book accommodation on mobile devices. Legacy hotel booking plugins dump thousands of calendar elements into page HTML, stalling mobile browsers and hurting Google PageSpeed scores.

Modern Hotel Booking uses **Front-Heavy Progressive Hydration**:

* Renders an immediate 4-month availability window in lightweight HTML for instant First Contentful Paint.
* Preloads future dates up to 2 years out in the background during idle browser moments (`requestIdleCallback`).
* With zero jQuery dependencies, the calendar responds instantly to taps, reducing mobile drop-off and increasing direct reservations.

---

### 🛎️ Universal Shortcodes & Blocks Reference

* 📅 **Accommodation Search** — `[mhbo_booking_form]` (Block: `Hotel: Booking Form`) — Full search for main reservations pages and homepages.
* 🗓️ **Direct Room Availability** — `[mhbo_room_calendar room_id="1"]` (Block: `Hotel: Room Calendar`) — Live availability on individual room or villa pages.
* 🛏️ **Room Showcase Grid** — `[mhbo_rooms]` (Block: `Hotel: Rooms Grid`) — Responsive catalog grid of rooms, suites, and vacation rentals.
* 💬 **WhatsApp Inquiries** — `[mhbo_whatsapp]` (Block: `Hotel: Chat on WhatsApp`) — Quick click-to-chat inquiry button with stay context.
* 💳 **Revolut Pay QR & Link** — `[mhbo_revolut_details]` (Block: `Hotel: Pay via Revolut`) — Direct payment link and QR code.
* 🏦 **Bank Wire Details** — `[mhbo_banking_details]` (Block: `Hotel: Bank Transfer Details`) — Bank wire instructions (IBAN/BIC) for confirmation pages.
* 🔑 **Guest Self-Service Portal** — `[mhbo_guest_portal]` (Block: `Hotel: Guest Portal`) — Hub for guests to view, print, or modify reservations.
* 🤖 **Optional AI Receptionist** — `[mhbo_ai_concierge]` (Block: `Hotel: AI Concierge`) — Optional sitewide drawer or contact page Q&A assistant.
* 🏢 **Company Profile** — `[mhbo_company_info]` (Block: `Hotel: Company Profile`) — Embed property address, phone, and contact details.
* 🪪 **Hotel Business Card** — `[mhbo_business_card]` (Block: `Hotel: Business Contact Card`) — Summary card for sidebars and about pages.
* 🏷️ **Payment Methods** — `[mhbo_payment_methods]` — Display accepted offline payment options.

---

### Feature Comparison: Free vs. Commercial Editions

Every core feature needed to accept direct bookings and run your property is **100% free on WordPress.org** — with unlimited rooms, no expiration timers, and no forced account signups.

**Included in the Free Edition (WordPress.org):**

* ✔ **Direct Booking Engine & Unlimited Rooms** — Manage unlimited room types and physical units on your own site with no booking fees.
* ✔ **Progressive Calendar** — Zero-jQuery availability calendar with split-triangle changeover dates and smooth slide-out checkout drawer.
* ✔ **WhatsApp, Revolut QR & IBAN Payments** — Built-in `[mhbo_whatsapp]` booking button, SEPA Bank Wire (IBAN/BIC), Revolut Pay QR, and Pay on Arrival.
* ✔ **16 Languages & Multilingual Ready** — 15 compiled translations plus native WPML, Polylang, qTranslate-XT, and Bogo compatibility.
* ✔ **GDPR Ready & Passive Complianz** — Local DB storage, self-hosted fonts, and passive Complianz & WP Consent API whitelisting.
* ✔ **Guest Self-Service Portal** — Passwordless lookup, stay countdown, USALI billing ledger, and printable travel vouchers.
* ✔ **Email Health Inspector** — Live 4-tile diagnostic grid checking SMTP mailer, sender domain, SPF, and DMARC records.
* ✔ **Front-Desk Manual PMS & Guest CRM** — 2-column reservation workstation, React DataViews guest CRM dossiers, and quick cashiering.
* ✔ **Optional AI Receptionist** — Built-in assistant with WordPress 7.2 abilities (30 req/hr) plus 10 Gutenberg blocks and 11 shortcodes.

**Added in Modern Hotel Booking Starter:**

* ➜ **Native Online Payments (No WooCommerce)** — Stripe Elements (Cards, Apple Pay, Google Pay, 3DS2), PayPal Smart Buttons, and Braintree Drop-in.
* ➜ **Dynamic Invoicing & Split Taxes** — PDF/HTML guest tax invoices, VAT inclusive vs Sales Tax exclusive, and split lodging/extras tax IDs.
* ➜ **Child Pricing & Turnover Buffers** — Age-tiered children pricing (ages 1 to 17) and same-day turnaround protection.
* ➜ **Expanded Optional AI Receptionist** — Doubled capacity (60 req/hr) and voice features.

**Added in Modern Hotel Booking Pro:**

* 🚀 **Automated 2-Way iCal Sync** — Bidirectional sync with Airbnb, VRBO, Expedia, Google Calendar and other popular online booking platforms.
* 🚀 **Smart Access & Stay Timing** — Opt-in lockbox/smart-lock PINs, early/late check-in turnaround buffers and pre-filled `revolut.me` links.
* 🚀 **Front-Desk Tablet Kiosk** — Fullscreen operational workstation with live interactive Gantt tape chart and 4-tier staff role controls.
* 🚀 **Deposits & Automated Balance Links** — Upfront partial deposit collection and automated scheduled balance payment links.
* 🚀 **Full GDPR & Complianz Auto-Sync** — Automated Complianz sync, translated consent checkboxes, and scheduled daily PII retention cleanup.
* 🚀 **Group Stays & Housekeeping** — Multi-room group bookings with split folios and daily housekeeping turnover manifests.
* 🚀 **Dynamic Yield Pricing & Analytics** — 5-tier seasonal pricing schedules, 400-day bulk override editor, STR analytics (ADR, RevPAR) and post-stay review emails.
* 🚀 **Multi-Site Agency Licensing** — Business Pro covers 5 client or property websites with full Pro automation.

---

### 🏨 Everything Included in the Free Edition

#### 1. 📅 Progressive Availability Calendar & Direct Booking Engine
* **Unlimited Room Types & Units** — Manage vacation rentals, bed and breakfast (B&B) rooms, guesthouse suites, and boutique hotel accommodations with an intuitive **property management system (PMS)** featuring automatic physical unit allocation and natural room-number sorting.
* **Double-Booking Prevention** — Database-level locking (`GET_LOCK`) prevents race conditions when visitors book the same dates simultaneously.
* **Slide-Out Booking Drawer** — Guests pick dates on the calendar, review instant stay summaries, and complete reservations inside a smooth slide-out drawer without leaving the page.
* **Showcase Grid (`[mhbo_rooms]`)** — Responsive room cards with amenity badges, guest capacity tags, photo galleries, and nightly rates.
* **Flexible Pricing & Stay Rules** — Configure custom per-room nightly rates, extra adult charges, global min/max stay lengths, advance booking horizons, and room maintenance status blocks.
* **Theme Styling & Dark Mode** — Midnight Navy and Champagne Gold palette, automatic block theme color inheritance, and WCAG AAA high-contrast dark mode.

#### 2. 💳 Direct & Offline Payment Gateways
* **Pay on Arrival** — Guests reserve online and settle their balance at your front desk with cash or card terminal.
* **Direct Bank Wire Transfer (IBAN / BIC / SWIFT)** — Clear instructions with 1-click copy buttons for IBAN and BIC/SWIFT at checkout and in emails.
* **Revolut Pay (Direct Link & QR Code)** — Accept instant payments via your `revolut.me` link or merchant QR code at checkout.
* **WhatsApp Click-to-Chat Reservations** — Guests submit room reservation requests directly to your property WhatsApp with pre-filled details.

#### 3. 🔑 Passwordless Guest Self-Service Portal (`[mhbo_guest_portal]`)
* **1-Click Magic Links & Verified Lookup** — Guests open their portal via an authenticated email link or by entering Booking ID and email.
* **Itemized Billing Ledger** — USALI accounting breakdown showing nightly rates, taxes, payments received, and remaining balance due.
* **Opt-In Self-Service Cancellations & Changes** — Disabled by default to protect your calendar; toggle on anytime for staff-approved requests or instant unpaid changes with cutoff rules.
* **1-Tap Printable Travel Voucher** — Ink-friendly confirmation voucher with property address, directions, and check-in times.
* **Digital Compendium** — Display Wi-Fi credentials, keybox codes, and house rules directly on the guest portal.

#### 4. 🛎️ Front-Desk Command Center & Manual Booking PMS
* **Executive Hotel Command Center** — High-level dashboard with Live Occupancy Pulse gauge, arrivals/departures counters, today's tasks, and quick actions.
* **Operational Bookings Calendar** — Visual month grid powered by FullCalendar with multi-room booking bars, occupancy indicators, and event hover popovers linking to Guest CRM profiles.
* **2-Column Manual Reservation Workstation** — A front-desk **hotel reservation system** to take phone and walk-in bookings easily: CRM Quick-Fill repeat guest auto-fill, inline Flatpickr calendar, live price recalculations, and one-tap payment shortcuts.
* **Verified Payment Ledger** — Log partial or full payments (Cash, Card Terminal, Bank Wire, Check) with strict transaction tracking.
* **Hospitality Staff Roles** — Dedicated Hotel Manager, Front Desk Staff, and Housekeeping Staff roles enforce clear operational access boundaries.

#### 5. 👥 Guest CRM Directory & Dossiers
* **React DataViews Guest Directory** — Search, filter, and sort guest profiles using native WordPress DataViews.
* **Slide-Out Guest Dossier** — Slide-out drawer showing Lifetime Spend, completed stays history, staff ratings, private management notes, and caution alerts.
* **Zero Overhead Switch** — Enable the Guest CRM or toggle it off anytime with a single click.

#### 6. ✉️ Email Delivery Health Inspector & 14 Notification Templates
* **Live Email & DNS Diagnostic Grid** — Checks active mailer transport (SMTP vs default PHP mail), sender domain alignment, and live SPF / DMARC DNS records to prevent spam folder delivery.
* **1-Click Test Email Probe** — Send a live test email directly from settings to verify inbox delivery before launching.
* **14 Transactional Email Templates** — Automated lifecycle notifications with dynamic merge tags, theme override support, admin BCC financial archiving, and multi-language support.

#### 7. 🤖 Optional 24/7 AI Guest Concierge & WordPress 7.2 Abilities
* **Virtual Front-Desk Assistant** — Chat assistant answering guest questions about live room availability, nightly rates, check-in policies, amenities, and recommendations.
* **Connect Your Own AI Key** — Use your own API key from Google Gemini (including free-tier keys), OpenAI, Anthropic, OpenRouter, or the native WordPress 7.0+ AI Connector.
* **10 WordPress 7.2 Hospitality Abilities** — Registers 10 schema-validated abilities (availability, rooms, pricing), exposes an MCP server, generates `llms.txt` manifests, and supports voice dictation.

#### 8. 🧩 Native Blocks, Shortcodes & Page Builders
* **10 Native Gutenberg Blocks** — Search "Hotel" in the Inserter for all 10 blocks listed above.
* **11 Shortcodes & Builders** — Plus 3 Elementor widgets and a classic sidebar widget.

---

### Built for Global Hospitality (16 Languages)

Includes **15 native translations** (`.mo`, `.l10n.php`, `.json`) for Czech, Danish, German, Greek, Spanish, French, Hungarian, Italian, Norwegian, Dutch, Polish, Portuguese (Brazil), Romanian, Russian, Swedish, plus English.

Works with **Polylang**, **WPML**, **qTranslate-XT**, and **Bogo**, plus an in-plugin editor under **Settings > Labels**.

---

### Data Sovereignty, Privacy & GDPR Ready

* All reservations, customer profiles, and financial transactions stay 100% on your self-hosted WordPress server.
* Zero external telemetry scripts or third-party tracking cookies.
* Full compatibility with WordPress Core **Export Personal Data** and **Erase Personal Data** tools.
* Native bridges for **Complianz** and the **WP Consent API** ensure browser storage is accessed only with visitor consent.

---

### 🎯 Who Is Modern Hotel Booking Built For?

* 🏡 **Bed and Breakfasts & Inns** — Manage room availability, offline checkout, and automated guest emails with 0% commissions.
* 🌲 **Vacation Rentals & Cabins** — Rent entire properties or private suites with custom rates, min-stay rules, and self-service guest vouchers.
* 🏨 **Boutique Hotels & Guesthouses** — Front-desk operations with physical room allocation, walk-in reservations, staff roles, and guest CRM.
* 🏢 **Serviced Apartments** — Manage extended stays up to 2 years in advance with min/max stay limits and itemized billing ledgers.
* 💻 **WordPress Agencies** — Fast, theme-native, GPL direct booking engine that adapts to any theme with clean shortcodes and blocks.

---

### Optional Commercial Upgrades (Starter & Pro)

Modern Hotel Booking Free is complete and never expires. For advanced operations, commercial editions add online credit cards (Stripe/PayPal), PDF invoices, child rates (Starter), and 2-way iCal OTA sync, front-desk tablet mode, and AI voice (Pro). Explore details at [Modern Hotel Booking](https://modernhotelwp.com/).

---

### External Services & Privacy Notice

Modern Hotel Booking is self-hosted. By default, **no guest booking data is sent to external servers unless you enable one of these optional integrations**:

1. **WhatsApp Click-to-Chat (Optional — Free, Starter, Pro)**: Opens a pre-filled summary in WhatsApp (`wa.me`) only when clicked by the guest. [WhatsApp Privacy](https://www.whatsapp.com/legal/privacy-policy).
2. **Revolut Pay (Optional — Free, Starter, Pro)**: Redirects guests to your configured Revolut payment link or QR code at checkout. [Revolut Privacy](https://www.revolut.com/legal/privacy/).
3. **AI Concierge (Optional — Free, Starter, Pro; Disabled by Default)**: Transmits guest inquiries only when configured by the admin (Google Gemini, OpenAI, Anthropic, OpenRouter, or ElevenLabs in Pro). [Gemini Privacy](https://policies.google.com/privacy) | [OpenAI Privacy](https://openai.com/policies/privacy-policy).
4. **Online Payments (Optional — Starter & Pro Only)**: Processes card payments via Stripe, PayPal, or Braintree directly tokenized by gateway libraries. [Stripe Privacy](https://stripe.com/privacy) | [PayPal Privacy](https://www.paypal.com/privacy).
5. **External iCal Feeds (Optional — Pro Only)**: Fetches external `.ics` calendar feeds configured by the admin to sync room availability.
6. **License Verification (Starter & Pro Only)**: Validates licenses and checks updates via [modernhotelwp.com](https://modernhotelwp.com/) in commercial releases only. [Privacy Policy](https://modernhotelwp.com/privacy-policy/).
7. **Smart Lock APIs (Pro Only; Opt-In)**: Seam, Nuki, TTLock, Igloohome or Tedee only when enabled.

---

### Third-Party Software & Typography Credits

The following open-source libraries and self-hosted fonts are bundled locally in the plugin:

* **Flatpickr v4.6.13** — MIT License — [Flatpickr Documentation](https://flatpickr.js.org)
* **FullCalendar v7.2.0** — MIT License — [FullCalendar Documentation](https://fullcalendar.io)
* **Chart.js v4.6.3** — MIT License — [Chart.js Documentation](https://www.chartjs.org)
* **Inter & Outfit Variable Fonts (`assets/fonts/`)** — SIL Open Font License 1.1 (`OFL-1.1`) — Bundled locally with zero external Google Fonts requests.

== Installation ==

### Quick Installation

1. Log into your WordPress admin dashboard and go to **Plugins > Add New**.
2. Search for **Modern Hotel Booking**.
3. Click **Install Now**, then click **Activate**.

---

### 🎥 10-Minute Video Setup Tutorial

Follow our step-by-step video guide to set up room categories, configure physical units, and take your first live booking in 10 minutes:

[youtube https://www.youtube.com/watch?v=8hBsdrsaH5Q]

*Looking for a quick feature overview instead? Check out the 3-minute [Official Video Tour](https://www.youtube.com/watch?v=yaQdFey--68) on the Description tab.*

---

### Complete Setup Guide (Go Live in 4 Simple Steps)

After activation, open the new **Hotel Booking** menu in your WordPress admin sidebar.

A built-in **Quick Start Guide** sits at the top of **Hotel Booking > Command Center** and **Hotel Booking > Settings > General** (see Screenshot 14). Want to test-drive first? Click **Load Sample Rooms** to add demo rooms in 1 click and clear them anytime with **Remove Sample Rooms**.

Its live **Setup Progress** bar tracks all 4 essentials:

* 📋 **Room Types** — Your room categories and nightly rates.
* 🛏️ **Rooms** — Your bookable rooms, suites or units.
* 🏢 **Property Details** — Your hotel name and contact details.
* 🚀 **Booking Page** — Confirms your public "Book Now" page is live and linked.

Follow these 4 quick steps to start taking direct bookings:

#### Step 1: Create Your Room Types

* Go to **Hotel Booking > Room Types**.
* Add each room category you rent (like *Standard Double*, *Deluxe Suite* or *Ocean Villa*) with its **Room Name**, **Nightly Base Rate**, **Adult Capacity**, photo and amenities.
* **Time-Saver:** Use **Quick-Create Physical Rooms (Optional)** right inside the form to generate numbered rooms (`101`, `102`, `103`) automatically in one save.

#### Step 2: Add Your Rooms

* Go to **Hotel Booking > Rooms** to review or add individual rooms (like *Room 101* or *Cabin A*) under their Room Type.
* Leave **Override Daily Rate** blank so each room inherits its Room Type's nightly rate automatically.

#### Step 3: Add Property Details & Timezone

* Open **Hotel Booking > Settings > Business Info** and save your property name, email, phone and address for guest confirmations.
* Open **Hotel Booking > Settings > General** to verify your **Hotel Operational Timezone**, **Check-in Time** (e.g. 14:00) and **Check-out Time** (e.g. 11:00).

#### Step 4: Publish Your Booking Page (1 Click)

* In **Hotel Booking > Settings > General**, click **Create Booking Page** inside the Quick Start Guide (or under **Booking Page & Checkout Flow**). This creates a "Book Now" page and links it automatically.
* Choose how guests check out under **Booking Page & Checkout Flow**:
    * **Slide-in Booking Drawer (Recommended)** — Checkout opens on the current screen with no page reload.
    * **Dedicated Booking Page** — Guests jump straight to your Main Booking Page with dates pre-filled.
* Prefer building pages manually? In the Block Editor, click **+** and search **"Hotel"** to insert **Hotel: Booking Form**, **Hotel: Rooms Grid**, **Hotel: Room Calendar** (with a live Room Selector dropdown) or **Hotel: Guest Portal** — or paste `[mhbo_booking_form]`, `[mhbo_rooms]`, `[mhbo_room_calendar room_id="1"]` or `[mhbo_guest_portal]` into any page builder.

#### Optional Extras (Set Up Anytime)

You can take your first booking right after Step 4. Whenever you're ready, explore these optional tools:

* **"Our Rooms" Photo Grid:** Click **+ Create "Our Rooms" Page** in the Quick Start Guide footer to publish a showcase gallery of all room types in 1 click.
* **Payments:** Free works out of the box with **Pay on Arrival**, **Bank Wire Transfer**, **Revolut Pay** and **WhatsApp Reservations**. In **Starter & Pro**, turn on **Stripe**, **PayPal** or **Braintree** under **Hotel Booking > Settings > Payments** *(online gateways start OFF until you enter your API keys)*.
* **Guest Self-Service Portal:** Click **Create Portal Page** under **Settings > General > Guest Self-Service Portal** so guests can view their itinerary, Wi-Fi info and change requests.
* **Email Check & Walk-in Bookings:** Click **Send Test Email** under **Settings > Emails** to verify delivery, or record phone/walk-in stays under **Bookings > Add New Booking**.
* **Hide When Done:** Click **Hide Guide** once you're set up (saved per user account) and reopen it anytime with **Show Setup Guide**.

== Frequently Asked Questions ==

= Can I accept real hotel bookings and payments in the Free version without Stripe? =

Yes. The Free edition on WordPress.org is a complete, working reservation system with no booking caps. Out of the box, you can accept reservations using **Pay on Arrival** (cash or card terminal at your front desk), **Direct Bank Wire Transfer (IBAN / BIC / SWIFT)**, **Revolut Pay** (payment link and QR code), and **WhatsApp Click-to-Chat** requests. You can also record front-desk payments manually in the verified folio ledger. Online card gateways (**Stripe, PayPal, and Braintree**) are only needed if you want automated online card processing in the **Starter** or **Pro** editions.

= What is the difference between the Free, Starter, and Pro editions? =

**Free Edition (WordPress.org):**

* Direct booking engine with unlimited room types and physical units
* Progressive availability calendar (0 KB jQuery) with slide-out checkout drawer
* Offline payments: Pay on Arrival, Bank Wire (IBAN/BIC), Revolut Pay, and WhatsApp
* Passwordless Guest Self-Service Portal (`[mhbo_guest_portal]`) and printable vouchers
* Guest CRM Directory with React DataViews and slide-out profile dossiers
* 2-column front-desk manual reservation workstation with repeat guest auto-fill
* Live Email Delivery Health Inspector (SMTP, SPF, DMARC) with 14 notification templates
* 10 native Gutenberg blocks, 11 universal shortcodes, and 3 Elementor widgets
* AI Concierge Core with 10 WordPress 7.2 abilities and MCP server

**Starter Edition (Commercial Entry):**

* All Free features plus online card processing: **Stripe Elements**, **PayPal Smart Buttons**, and **Braintree Drop-in**
* Dynamic PDF & HTML guest tax invoices with custom property headers
* Multi-mode tax engine (VAT inclusive vs Sales Tax exclusive, split accommodation/extras rates)
* Child occupancy pricing by age tiers (ages 1 to 17) and same-day turnover buffers
* Doubled AI Concierge capacity (60 req/hr) and voice features

**Pro Edition (Complete Enterprise Hospitality Suite):**

* All Starter features plus **Automated 2-Way iCal Calendar Sync** (RFC 5545 channel synchronization)
* Upfront deposit collection and automated scheduled balance payment links
* Opt-in key lockbox & smart lock self check-in PINs (Seam, Nuki, TTLock, Igloohome, Tedee), early/late check-in turnaround buffers, and pre-filled `revolut.me` links
* Fullscreen Front-Desk Tablet Kiosk workstation with live interactive Gantt tape chart
* Multi-room group reservations with sibling room linking and split folios
* Daily housekeeping turnover manifests with 1-tap room status toggles
* Dynamic yield pricing: seasonal rate schedules, visual calendar override editor, weekend multipliers
* Automated post-stay guest review requests and marketing emailer
* Hospitality revenue analytics: ADR, RevPAR, TRevPAR, and ALOS reporting
* AI Concierge Pro: 17 abilities, Google Hotel Center XML feeds, and neural voice synthesis

= Can I sync my availability calendar with external booking channels and calendar apps? =

Automated two-way iCal synchronization (importing and exporting `.ics` calendar feeds every 30 minutes with RFC 5545 conflict detection and automatic orphan cleanup) is available in **Modern Hotel Booking Pro**. In the Free and Starter editions, availability is managed directly on your WordPress site and through the front-desk manual reservation workstation.

= Will an interactive availability calendar slow down my WordPress website? =

No. Modern Hotel Booking is engineered with **0 KB of jQuery** and uses **Front-Heavy Progressive Calendar Hydration**. Rather than outputting thousands of calendar elements into your page HTML, the server renders an immediate 4-month window for quick initial page loads (reducing initial HTML size by ~70%), then quietly hydrates the remaining 2-year booking horizon in the background during idle browser moments.

= How do guests view, print, or cancel their reservation online? =

Add the `[mhbo_guest_portal]` shortcode to any page and set it as your portal page in **Hotel Booking > Settings > General**. Guests access their reservation using a secure 1-click magic link in their confirmation email or by entering their Booking ID and email. They can view their personalized greeting, stay countdown, itemized USALI billing ledger, Wi-Fi details, print an ink-friendly travel voucher, cancel an unpaid stay in one click, or submit a date modification request.

= Why aren't hotel booking confirmation emails landing in the guest's inbox? =

Shared WordPress hosting often uses default PHP `mail()` configurations that fail modern email authentication checks. Modern Hotel Booking includes a built-in **Email Delivery Health Inspector** under **Hotel Booking > Settings > Emails**. Its live diagnostic grid inspects your mail transport (SMTP vs standard mail), sender domain alignment, and live **SPF** and **DMARC** DNS records, paired with a **1-Click Test Email Probe** so you can confirm inbox delivery before your first guest arrives.

= How does the AI Concierge work, and do I have to pay for it? =

The AI Concierge is completely optional and can be turned on or off anytime. In the **Free** version, it connects directly using your own API key from **Google Gemini** (which offers a generous free API tier through Google AI Studio), **OpenAI**, **Anthropic**, **OpenRouter**, or the native **WordPress 7.0+ AI Connector**. It answers guest questions about availability, pricing, amenities, and house rules with interactive cards, with zero monthly middleware fees.

= Does this plugin work with block themes, Elementor, and multilingual plugins? =

Yes. Search "Hotel" in the WordPress Block Inserter to use any of the **10 native Gutenberg blocks**, or use the **3 native Elementor widgets** and **11 universal shortcodes** across block themes, classic themes, Bricks, Divi, and Beaver Builder. For multilingual properties, the plugin includes native compatibility with **Polylang, WPML, qTranslate-XT, and Bogo**, including WPML String Packages for room types, automatic hiding of conflicting inline language tabs when WPML is active, and automatic preservation of booking search parameters across WPML language switchers (for custom switchers or strict page caching, you can also list `check_in, check_out, guests, children, room_id, type_id, mhbo_auto_search, mhbo_auto_book, mhbo_nonce` under **WPML → Languages → Preserve URL arguments**).

= How does the plugin handle GDPR and guest data privacy? =

All booking and guest data is stored locally in your WordPress database. The plugin integrates natively with WordPress Core's **Export Personal Data** and **Erase Personal Data** tools, provides explicit GDPR checkout consent checkboxes, and bridges with the **WP Consent API** and **Complianz** to ensure local storage is only used after appropriate consent.

== Screenshots ==

1. **Interactive Availability Calendar & Slide-Out Booking Drawer (GIF)** — Front-end progressive Vanilla JS calendar (0 KB jQuery) with date selection, instant stay summary card, slide-out modal checkout drawer, Pay on Arrival selection, and immediate booking confirmation.
2. **2-Column Front-Desk Manual Reservation PMS Workstation (GIF)** — Front-desk reservation desk selecting a returning guest from the CRM Quick-Fill dropdown with auto-fill, real-time USALI folio recalculation, and 1-tap quick tender buttons.
3. **Passwordless Guest Self-Service Portal & Printable Travel Voucher (GIF)** — Instant verified lookup via Booking ID and email or 1-click magic link, showing stay countdown, itemized billing ledger, and ink-friendly printable travel voucher.
4. **Main Hotel Booking Calendar & FullCalendar Hover Popover (GIF)** — Month-grid operational calendar showing multi-room bookings, occupancy status, and an interactive event hover popover displaying stay details, folio totals, and a direct Guest CRM link.
5. **Guest CRM Directory & Slide-Out Profile Drawer (GIF)** — Powered by native WordPress React DataViews; clicking any guest opens their dossier with Lifetime Spend, stay history timeline, ratings, and staff notes.
6. **Email Delivery Health Inspector & DNS Diagnostic Probe (GIF)** — Live 4-tile diagnostic grid inspecting SMTP mailer transport, sender domain alignment, SPF DNS records, and DMARC policies with a 1-click test email probe.
7. **24/7 AI Hotel Concierge with WordPress 7.2 Abilities API (GIF)** — Floating glassmorphic chat widget answering visitor questions in real time using live availability tools and interactive room rate cards.
8. **Executive Hotel Command Center & Live Occupancy Pulse** — Unified operational dashboard with circular Occupancy Pulse gauge, front-desk KPI micro-grid, and quick operational command cards.
9. **Granular Hospitality Staff Roles & Permission Boundaries** — Built-in operational roles (Hotel Manager, Front Desk Staff, Housekeeping Staff) with a dedicated capability boundary overview.
10. **Accommodation Showcase & Responsive Room Rates Grid** — Responsive 3-column guest room showcase (`[mhbo_rooms]`) with amenity badges, guest capacity tags, photo galleries, and nightly rates.
11. **Commission-Free Direct & Offline Payment Gateways** — Turnkey payment configuration showing Direct Bank Wire Transfer settings (IBAN, BIC/SWIFT, Account Holder) alongside Revolut Pay QR and WhatsApp options.
12. **Native Gutenberg Blocks & Block Themes Integration** — WordPress Block Inserter searched for "Hotel", displaying all 10 native Modern Hotel Booking blocks ready to add to any page.
13. **Automated Transactional Email Templates Catalog & BCC Audit Trail** — 14 transactional email templates with automatic deduplicated admin BCC audit archiving and full HTML customization.
14. **4-Step Quick Start Guide & Live Setup Progress** — Guided onboarding banner at the top of Settings > General tracking Room Types, Rooms, Property Details and your 1-click Booking Page, with optional extras tucked cleanly underneath.

== Changelog ==

= 3.0.7 =
* **Fix**: Replaced the invalid `[hotel_booking]` shortcode reference in the Booking Page setting description with `[mhbo_booking_form]` and the `"Hotel: Booking Form"` block, and updated legacy `[modern_hotel_booking]` setup guidance.
* **Improved**: Overhauled the **Settings > General** Quick Start & Setup Guide banner, Live Setup Status meter (verifying actual shortcode/block detection on the selected Booking Page), Booking Flow first-time helpers (`Create Booking Page`, `Edit Page`, and `View Page` links), and 4-card Shortcode Setup Guide (adding `[mhbo_rooms]` and exact Block Editor search titles `"Hotel: Booking Form"` and `"Hotel: Room Calendar"`).
* **Blocks**: Added `"Hotel: Rooms Grid"` and `"Hotel: Guest Portal"` `apiVersion: 3` Gutenberg blocks (10 native blocks total) and live room-selector dropdowns on `"Hotel: Booking Form"` and `"Hotel: Room Calendar"`.
* **Updated**: Upgraded bundled FullCalendar scheduling engine to `v7.2.0` (`scopeClass`, `popoverClass`, Classic theme CSS tokens, and explicit day-cell bridge hooks) and bundled Chart.js analytics library to `v4.6.3` (prefixed `mhbo-chartjs` handle, integer count axes, and wrapped pie/doughnut legends).
* **Accessibility & Quality**: Completed WCAG 2.2 AA `aria-labelledby` coverage across all admin toggle switches, removed duplicate Pro Analytics asset enqueueing, moved inline balance-scheduler JS into `mhbo-admin-bookings.js`, applied Rector PHP 8.x modernization cleanups, and eliminated remaining ESLint i18n warnings.
* **i18n & Docs**: Achieved 100% translation coverage across all 15 bundled locales (0 missing, 0 Polyglots defects) and aligned block names and vendor versions across `readme.txt` and the User Guide.

= 3.0.6 =
* **New (Opt-In — Free, Starter & Pro)**: Added optional **Pay-on-Arrival Email Verification (6-Digit OTP)** under **Hotel Booking > Settings > General > Security** (disabled by default) to stop automated spam and fake calendar-blocking reservations before a pending public frontend booking is created.
* **Security & Rate Limiting**: Added a signed `HttpOnly; SameSite=Lax` browser verification cookie (`mhbo_bv_sid`), HMAC-SHA256 hashed OTP storage, 5-attempt lockout, 60-second resend cooldown, configurable browser/email/IP send caps, hidden anti-bot honeypot, atomic single-use proof claiming (TOCTOU protection), and an optional configurable pending-booking limit per browser/email (with `+alias` normalization).
* **WordPress 7.2 & UX**: Added schema-validated REST endpoints (`/mhbo/v1/booking/email-verification/send` and `/verify`) with `Cache-Control: no-store`, `X-Robots-Tag: noindex`, `Retry-After` headers on HTTP `429`, cached-page anonymous nonce tolerance with same-origin checks, accessible inline OTP verification with paste cleanup, 6-digit auto-submit, Dark Mode styling, and Privacy Policy Guide / Complianz cookie catalog parity. Backend staff, Tablet Mode, iCal/OTA sync, AI Concierge, authenticated API calls, and paid online checkouts remain unaffected.

= 3.0.5 =
* **Compatibility**: Verified full compatibility with WordPress 7.2 (Abilities API input/output schema validation, native inline SVG admin menu icon, and REST CORS method filtering) and PHP 8.6 (verified across PHP 8.2, 8.4, 8.5, and 8.6).
* **Abilities API & MCP**: Added top-level `default` input schemas across all zero/optional-argument read-only abilities, `integer|string` union typing for room/booking ID parameters, complete `output_schema` coverage across all 17 abilities, deterministic JSON `{}` serialization via `wp_prepare_json_value_for_client()` / `wp_prepare_json_schema_for_client()`, and scoped `rest_allowed_cors_methods` filtering on MCP routes.
* **Admin UI**: Registered a private WordPress 7.2 Icons API inline SVG (`mhbo-admin/hotel`, 1.5px stroke style with Forced-Colors support) for the top-level admin sidebar menu with automatic `svg-painter.js` base64 SVG fallback on WordPress 6.6–7.1.
* **Block & REST Hardening**: Added `blocks/ai-concierge/index.asset.php`, IIFE scope isolation, and `wp_set_script_translations()` for WordPress 7.2 no-concatenation block script loading, and cleanly excluded Pro-only `/bookings` REST routes from Free and Starter builds.
* **Fix**: Guarded Pro-only idempotency key pruning inside the daily maintenance cron hook (`mhbo_daily_maintenance`) to prevent errors in Free and Starter editions.

= 3.0.4 =
* **Performance**: Rebuilt the Guest CRM DataViews admin interface (`build/admin/dataviews.js`) on native WordPress Core components (`wp-element` and `wp-components`), eliminating bundled duplicate component/UI frameworks (~98% JS bundle reduction) and removing Webpack bundle-size warnings across WordPress 6.6–7.1.
* **Performance**: Code-split heavy Guest CRM dialogs (Guest Profile Dossier and VIP Coupons, Suggested Merges, and GDPR Erasure modals) into on-demand async chunks with error-boundary recovery and strict Free/Starter/Pro tier isolation.
* **Architecture**: Decomposed 4 monolithic admin, core, and frontend classes (`Email`, `Shortcode`, `Settings`, `Menu`) into 18 focused PSR-4 services/controllers, pruned 148 unused CSS selectors, and reduced redundant `!important` specificity rules across stylesheets.
* **Improved**: Removed duplicate `@wordpress/components` CSS from `style-dataviews.css` (~84% smaller stylesheet) and enabled native WordPress RTL stylesheet replacement (`rtl: replace`).
* **Financial**: Enforced historical booking tax snapshot immutability, per-booking variable tax rate locks (with quick apply/restore controls in the booking editor), multi-room group itinerary/invoice/CRM ledger reconciliation, and USALI revenue parity across WordPress Dashboard widgets, analytics reports, and the AI Concierge.
* **Security & Roles**: Hardened least-privilege hospitality RBAC boundaries (Administrator-only per-booking tax overrides; Manager-only manual price, discount, deposit, and folio refund controls; strict payment-processing permission enforcement; capability-gated Dashboard widgets) and strict Free/Starter/Pro tier feature gating.
* **Fix**: Synchronized the Guest CRM pagination footer summary and page counts with active DataViews column/VIP filters.

= 3.0.3 =
* **AI Concierge**: Added Gemini 4 (`Neon`, `Hydrogen`, `Carbon`, `Argon`), Claude 5.5, and GPT-6.1 presets, Extra High (`XHigh`) reasoning budget support, and multi-turn session history self-healing.
* **Security**: Hardened SSRF URL and IP validation on external HTTP requests and webhook endpoints.
* **Privacy**: Bundled self-hosted GDPR-compliant typography assets locally with zero external font requests.
* **Performance**: Added minified CSS (`cssnano`) and JavaScript (`terser`) asset delivery with dynamic `.min` resolution.
* **Updated**: Upgraded bundled FullCalendar scheduling engine to v7.1.5.
* **Compatibility**: Restored WordPress core `jquery` script registration while maintaining 100% Zero-jQuery architecture in Modern Hotel Booking.

== Upgrade Notice ==

= 3.0.7 =
Improves onboarding and booking page setup, adds Rooms Grid and Guest Portal blocks (10 total), fixes nested Guest Portal print itinerary layout, upgrades FullCalendar 7.2.0 and Chart.js 4.6.3 and completes WCAG 2.2 AA and 15-locale i18n parity.