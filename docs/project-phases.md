# HostShield — Project Phases & Task List

This document breaks the build described in `project-description.md` into numbered, referenceable phases.
Each task lists the **automated Pest feature tests** that serve as its acceptance criteria.

**Status legend:** ✅ Done · 🟡 Partial · ⬜ Not started

## Decisions carried from the grilling session

These resolved design decisions drive the tasks below:

- **Codes are a pre-generated pool.** Each code row has a public `slug` (in the QR → `/g/{slug}`) and a separate secret `activation_code` (in packaging). You mint batches via Artisan before boxes ship.
- **Registration requires an activation code** (creates account + first property + binds the code). Extra boxes are claimed in-dashboard.
- **Billing:** one Cashier subscription per host, `quantity = paid properties` (total − 1 free) at $2.99 each. Paid properties are **pay-to-activate**; payment failure → dunning grace, then suspend.
- **On downgrade/lapse:** host picks which single property stays free (default oldest); the rest suspend but keep data.
- **Releasing a property** unbinds its code (regenerates `activation_code`, clears `property_id`/`activated_at`), soft-deletes content, decrements quantity — box can be re-activated.
- **Guest page** is plain Blade via controller, full-page cached per slug+locale; Alpine for interactivity; scans recorded via async JS beacon to counter columns.
- **Translations:** English is the source of truth in `property_translations`/`poi_translations`. Saving English queues Claude to fill the other 6 locales; re-save only overwrites untouched locales and flags hand-edited ones `source_stale`. Runtime Google Translate fallback for missing rows.
- **AI writing assistant:** per-field (generate / improve / tone / shorten-expand) on the English source.
- **Maps/POI:** geocoded property center; POIs via Google Places Autocomplete with category + translatable note; guest sees a static map thumb that lazy-loads the interactive map.
- **Photos:** `spatie/laravel-medialibrary` with web + thumbnail conversions on an S3-compatible disk.
- **AI cost control:** per-account monthly quotas (tier-scaled); over cap disables the assistant and falls translation back to Google.
- Languages: `en` (source), `es`, `de`, `fr`, `it`, `ru`, `uk`.

---

## Already provided by the Livewire starter kit (baseline)

These exist and their tests pass — **do not rebuild**, only extend where noted:

- ✅ User model + Fortify auth: registration, login, logout, password reset, email verification, 2FA, passkeys.
  Tests: `tests/Feature/Auth/*`, `tests/Feature/Settings/*`, `tests/Feature/DashboardTest.php`.
- ✅ Settings pages (profile, security, appearance) as Livewire components under `routes/settings.php`.
- 🟡 `/dashboard` route exists but renders an empty stub view (`Route::view('dashboard', 'dashboard')`).
- 🟡 Registration (`app/Actions/Fortify/CreateNewUser.php`) exists but does **not** handle activation codes yet (extended in Phase 2).

---

# Phase 1 — Database Structure (models, migrations, factories, seeders)

**Goal:** stand up the full schema and Eloquent layer. No feature behavior yet — just structure, relationships, factories, and seeders, all green under migration + a model/relationship test.

**Conventions enforced (per project technical details):**
- No native DB `enum` columns. For rarely-changing sets use a `string` column with a `// possible values: ...` comment (PHP Enum expected later). For sets likely to grow, use a lookup table + FK.
- Do not create tables that collide with Laravel defaults (`users`, `jobs`, `cache`, `sessions`, `password_reset_tokens`, `migrations`).
- File uploads use `spatie/laravel-medialibrary` and its `media` table.
- New domain models created with `php artisan make:model -mf` (migration + factory); add seeders where useful.

### Phase 1.0 — Environment & package setup ✅
- Switch the app DB connection to **MySQL** for local/production (`config/database.php`, `.env`); keep tests on the in-memory SQLite connection (`phpunit.xml`).
- Install `laravel/cashier` (Stripe) and publish/run its migrations (adds `customer_columns` to `users`, plus `subscriptions` + `subscription_items` tables). Add the `Billable` trait to `User`.
- Install `spatie/laravel-medialibrary` and publish/run its migration (`media` table).
- **Tests:** `tests/Feature/SetupTest.php`
  - migrations run cleanly: `php artisan migrate:fresh` exits 0 (asserted via `artisan('migrate:fresh')->assertOk()` style, or a schema test asserting expected tables exist).
  - `Schema::hasTable('media')`, `Schema::hasTable('subscriptions')`, `Schema::hasColumn('users','stripe_id')` all true.

### Phase 1.1 — `codes` table + Code model ✅
- Migration `codes`: `id`, `slug` (string, unique, public — used in `/g/{slug}`), `activation_code` (string, unique, secret), `property_id` (nullable FK → `properties`, nullOnDelete), `activated_at` (nullable timestamp), `timestamps`.
- Model `Code`: `belongsTo(Property)`; helper scopes `unclaimed()` (whereNull `property_id`) and `claimed()`. Casts `activated_at` → datetime.
- Factory: random unique `slug` + `activation_code`; states `unclaimed()` (default) and `claimed()` (attaches a property).
- **Tests:** `tests/Feature/Database/CodeModelTest.php`
  - a code can be created unclaimed (`property_id` null, `activated_at` null).
  - `slug` and `activation_code` are unique (second insert with same value throws).
  - `Code::unclaimed()` / `claimed()` scopes return the right rows.
  - `code->property` relationship resolves when claimed.

### Phase 1.2 — `properties` table + Property model ✅
- Migration `properties`: `id`, `user_id` (FK → users, cascadeOnDelete), `name` (string), `address` (string nullable), `latitude` (decimal 10,7 nullable), `longitude` (decimal 10,7 nullable), `wifi_ssid` (string nullable), `wifi_password` (string nullable), `checkin_time` (string nullable), `checkout_time` (string nullable), `emergency_contact` (string nullable), `status` (string, default `active`, `// possible values: active, suspended`), `on_free_tier` (boolean, default true), `total_scans` (unsignedBigInteger, default 0), `last_scanned_at` (nullable timestamp), `timestamps`, `softDeletes`.
  - Translatable long-text (house_rules, check-in instructions, local tips, description) live in `property_translations`, **not** here.
- Model `Property`: `belongsTo(User)`; `hasOne(Code)`; `hasMany(PropertyTranslation)`; `hasMany(PointOfInterest)`; `InteractsWithMedia` (Spatie). Casts `last_scanned_at` → datetime, `on_free_tier` → bool. Scope `active()`. Accessor for `slug` via its code.
- Factory: belongs to a `User` factory; sensible fake address/coords/wifi/times; state `suspended()`.
- **Tests:** `tests/Feature/Database/PropertyModelTest.php`
  - a property belongs to a user and exposes `translations`, `pointsOfInterest`, `code` relationships.
  - soft delete works (`property->delete()` keeps the row, `trashed()` true).
  - defaults: new property `status === 'active'`, `on_free_tier === true`, `total_scans === 0`.

### Phase 1.3 — `property_translations` table + model ✅
- Migration `property_translations`: `id`, `property_id` (FK → properties, cascadeOnDelete), `locale` (string, `// possible values: en, es, de, fr, it, ru, uk`), `house_rules` (text nullable), `checkin_instructions` (text nullable), `local_tips` (text nullable), `description` (text nullable), `manually_edited_at` (nullable timestamp), `source_stale` (boolean, default false), `timestamps`. Unique index `(property_id, locale)`.
- Model `PropertyTranslation`: `belongsTo(Property)`; casts `manually_edited_at` → datetime, `source_stale` → bool. Scope `forLocale($locale)`.
- Factory: belongs to property; default `locale = 'en'`; states for each non-English locale.
- **Tests:** `tests/Feature/Database/PropertyTranslationModelTest.php`
  - `(property_id, locale)` is unique (duplicate locale for same property throws).
  - defaults: `source_stale === false`, `manually_edited_at === null`.
  - relationship back to property resolves.

### Phase 1.4 — `points_of_interest` table + model ✅
- Migration `points_of_interest`: `id`, `property_id` (FK → properties, cascadeOnDelete), `category` (string, `// possible values: restaurant, transport, shop, pharmacy, other`), `name` (string), `address` (string nullable), `latitude` (decimal 10,7 nullable), `longitude` (decimal 10,7 nullable), `sort_order` (unsignedInteger, default 0), `timestamps`.
- Model `PointOfInterest`: `belongsTo(Property)`; `hasMany(PoiTranslation)`. Default ordering by `sort_order`.
- Factory: belongs to property; random `category` from the allowed set; fake name/coords.
- **Tests:** `tests/Feature/Database/PointOfInterestModelTest.php`
  - POI belongs to a property and has `translations`.
  - ordering scope returns POIs by `sort_order` ascending.

### Phase 1.5 — `poi_translations` table + model ✅
- Migration `poi_translations`: `id`, `point_of_interest_id` (FK → points_of_interest, cascadeOnDelete), `locale` (string), `note` (text nullable), `manually_edited_at` (nullable timestamp), `source_stale` (boolean, default false), `timestamps`. Unique `(point_of_interest_id, locale)`.
- Model `PoiTranslation`: `belongsTo(PointOfInterest)`.
- Factory: belongs to a POI; default `locale = 'en'`.
- **Tests:** `tests/Feature/Database/PoiTranslationModelTest.php`
  - unique `(point_of_interest_id, locale)` enforced.
  - relationship to POI resolves.

### Phase 1.6 — `ai_usage_counters` table + model ✅
- Migration `ai_usage_counters`: `id`, `user_id` (FK → users, cascadeOnDelete), `period` (string, `YYYY-MM`), `assist_count` (unsignedInteger default 0), `translation_count` (unsignedInteger default 0), `timestamps`. Unique `(user_id, period)`.
- Model `AiUsageCounter`: `belongsTo(User)`; helper `forCurrentPeriod(User)` (firstOrCreate for `now()->format('Y-m')`).
- Factory + state for "near limit".
- **Tests:** `tests/Feature/Database/AiUsageCounterModelTest.php`
  - `forCurrentPeriod` creates a row for the current `YYYY-MM` and returns the same row on second call (no duplicate).
  - unique `(user_id, period)` enforced.

### Phase 1.7 — User relationships + seeders ✅
- Extend `User` model with `hasMany(Property)`, `hasMany(AiUsageCounter)` and the `Billable` trait (from 1.0).
- `DatabaseSeeder`: create a demo host with 1 active free property (with an `en` translation, a couple of POIs, and seeded scan count) plus a small pool of unclaimed `codes`, for local/dev and guest-page demos.
- **Tests:** `tests/Feature/Database/UserRelationshipsTest.php`
  - `user->properties` returns the user's properties only.
  - running the seeder produces ≥1 user, ≥1 active property with an `en` translation, and ≥1 unclaimed code (assert counts after `seed()`).

---

# Phase 2 — Activation Codes & Registration

**Goal:** mint codes, and bind a code to a new account + first property at registration.

### Phase 2.1 — Code minting Artisan command ⬜
- `php artisan make:command MintActivationCodes` → signature `hostshield:mint-codes {count} {--export=}`.
- Generates `count` unique `codes` rows (unguessable `slug` + `activation_code`). With `--export=path.csv`, writes a CSV of `slug,activation_code` for the print run.
- **Tests:** `tests/Feature/Codes/MintCodesCommandTest.php`
  - `artisan('hostshield:mint-codes', ['count' => 50])` creates exactly 50 unclaimed code rows with unique slugs/codes.
  - with `--export`, a CSV file is written containing 50 data rows + header.
  - re-running never produces duplicate slugs/activation codes.

### Phase 2.2 — Registration with activation code ⬜
- Extend Fortify registration (`CreateNewUser` + the registration Livewire form/view) to require a valid, **unclaimed** `activation_code`. On success: create user, create first `Property` (`on_free_tier = true`), bind the code (`property_id`, `activated_at = now()`).
- Validation: reject missing, unknown, or already-claimed activation codes with a field error.
- **Tests:** `tests/Feature/Auth/RegistrationTest.php` (extend existing)
  - registering with a valid unclaimed code creates the user, one property, and marks the code claimed (`activated_at` set, `property_id` linked).
  - registering with an unknown code fails validation, no user created.
  - registering with an already-claimed code fails validation.
  - the first property is created `on_free_tier = true` and `status = active`.

### Phase 2.3 — Email verification gate ⬜ (confirm baseline behavior)
- Keep Fortify email verification; ensure the dashboard + property editing live behind `verified` middleware. (Baseline `verified` middleware already on dashboard.)
- **Tests:** `tests/Feature/Auth/EmailVerificationTest.php` (extend)
  - an unverified host is redirected from the dashboard to the verification notice.

---

# Phase 3 — Single-Property Host Dashboard (English content)

**Goal:** a host can view and edit their property's core content. Built as **Laravel Controllers + Blade** (dynamic save interactions may use Livewire only where reactive behavior is genuinely needed — e.g. photo reordering, repeatable POI rows).

### Phase 3.1 — Property dashboard index ⬜
- Replace the stub `/dashboard` with a controller listing the host's properties (name, guest URL `/g/{slug}`, status, total scans, last scan date) and a CTA to add a property (Phase 5).
- **Tests:** `tests/Feature/Dashboard/PropertyIndexTest.php`
  - authed host sees only their own properties.
  - each property shows its guest URL, scan total, and last scan date.
  - a guest (unauthenticated) is redirected to login.

### Phase 3.2 — Edit property core fields (English) ⬜
- Edit form: `name`, `address`, `wifi_ssid`, `wifi_password`, `checkin_time`, `checkout_time`, `emergency_contact`, and the English translatable fields (`house_rules`, `checkin_instructions`, `local_tips`, `description`) persisted to the `en` `property_translations` row.
- Authorization: a host may only edit their own property (Policy).
- **Tests:** `tests/Feature/Dashboard/PropertyEditTest.php`
  - host can update core fields; values persist.
  - English content saves to the `(property, en)` translation row.
  - host A cannot view/update host B's property (403).
  - validation errors for required fields (e.g. `name`).

### Phase 3.3 — Photo management (Media Library) ⬜
- Upload, reorder, and delete photos via Spatie Media Library (collection `photos`), with web + thumbnail conversions; capped count (e.g. 10).
- Reordering likely a small Livewire component (reactive drag/order).
- **Tests:** `tests/Feature/Dashboard/PropertyPhotosTest.php` (use `Storage::fake` / `UploadedFile::fake`)
  - host uploads an image → it is stored in the `photos` collection on the property.
  - uploading beyond the cap is rejected.
  - host can delete a photo; it is removed from the collection.
  - host cannot attach photos to another host's property (403).

---

# Phase 4 — Guest QR Page (English MVP)

**Goal:** end-to-end value — a scanned QR shows a fast, public, mobile page. English only at this phase; languages added in Phase 7.

### Phase 4.1 — Guest page controller + route ⬜
- `Route::get('/g/{slug}', GuestPageController)` resolves the code by slug → property. Renders plain Blade: house rules, wifi (tap-to-copy via Alpine), check-in/out times, photos, emergency contact. (Map/POI added in Phase 5; languages in Phase 7.)
- States: unclaimed code (`property_id` null) → "This property is not yet set up. Please contact your host." Suspended property → same not-available message. Unknown slug → 404.
- Full-page response caching keyed by slug (+ locale later); no auth, no Livewire.
- **Tests:** `tests/Feature/Guest/GuestPageTest.php`
  - a valid active property's slug renders 200 with its house rules, wifi SSID, and times.
  - an unclaimed code's slug renders the "not yet set up" message (not the content).
  - a suspended property renders the not-available message.
  - an unknown slug returns 404.
  - the page does not require authentication.

### Phase 4.2 — Scan counter beacon ⬜
- `Route::post('/g/{slug}/scan', ...)` — uncached, rate-limited endpoint that increments `total_scans` and sets `last_scanned_at` (atomic increment / queued). Guest page fires it async on load (Alpine/fetch).
- **Tests:** `tests/Feature/Guest/ScanBeaconTest.php`
  - posting to the beacon increments `total_scans` by 1 and updates `last_scanned_at`.
  - the endpoint is rate-limited (rapid repeats are throttled — assert 429 after threshold).
  - posting to an unclaimed/unknown slug does not error and records nothing.

### Phase 4.3 — Cache invalidation on save ⬜
- Saving a property (Phase 3.2 / 3.3) busts its guest-page cache (all locales).
- **Tests:** `tests/Feature/Guest/GuestPageCacheTest.php`
  - editing house rules then re-requesting the guest page reflects the new content (no stale cache).

---

# Phase 5 — Maps & Points of Interest

### Phase 5.1 — Property location (geocoded center) ⬜
- Host sets the property address via Google Places Autocomplete; store `latitude`/`longitude` on the property.
- **Tests:** `tests/Feature/Maps/PropertyLocationTest.php`
  - saving an address with coordinates persists `latitude`/`longitude`.
  - (geocoding service mocked) invalid/empty address leaves coords null and shows a hint.

### Phase 5.2 — POI management (dashboard) ⬜
- CRUD for POIs: `category` (restaurant/transport/shop/pharmacy/other), `name`, coords (via Places Autocomplete), English `note` (to the `en` `poi_translations` row), and `sort_order`. Repeatable rows likely a Livewire component.
- **Tests:** `tests/Feature/Maps/PoiManagementTest.php`
  - host adds a POI with category + note; it persists with an `en` translation.
  - POIs return ordered by `sort_order`; reordering updates it.
  - host can delete a POI (cascades its translations).
  - host cannot manage POIs on another host's property (403).

### Phase 5.3 — POI + map on guest page ⬜
- Guest page shows a static map thumbnail that lazy-loads the interactive Google Map with categorized pins, plus a categorized POI list with notes.
- **Tests:** `tests/Feature/Guest/GuestMapTest.php`
  - guest page renders the property's POIs grouped by category with their notes.
  - the interactive map markup/markers data includes each POI's coordinates.

---

# Phase 6 — AI Writing Assistant (Claude)

### Phase 6.1 — Claude integration service + quota ⬜
- Service wrapping the Anthropic Claude API for the assistant actions (generate-from-notes, improve/grammar, change tone, shorten/expand) on the English source. Per-account monthly quota via `ai_usage_counters` (`assist_count`); free vs paid caps. Over cap → assistant disabled with upsell message.
- Mock the Anthropic client in tests.
- **Tests:** `tests/Feature/Ai/WritingAssistantTest.php`
  - an "improve" request returns the (mocked) rewritten text and increments `assist_count` for the current period.
  - hitting the free-tier monthly cap blocks further assist calls (returns the upsell/limit response, no increment beyond cap).
  - a paid host has a higher cap than a free host.
  - assist actions only operate on the requesting host's own property (403 otherwise).

### Phase 6.2 — Assistant UI controls ⬜
- Per-field "AI" control in the edit form (Livewire for the reactive request/insert flow); inserts the draft into the field for host review before saving.
- **Tests:** `tests/Feature/Ai/AssistantUiTest.php` (Livewire component test)
  - invoking an assist action on a field updates the component's draft state with the mocked output without auto-saving.

---

# Phase 7 — Multilanguage / Translations

### Phase 7.1 — Pre-translation pipeline (queued Claude job) ⬜
- On saving English content (property fields + POI notes), dispatch a queued job translating into `es, de, fr, it, ru, uk` and upserting `property_translations` / `poi_translations`. Counts against `translation_count` quota. On re-save: only overwrite locales **not** manually edited; set `source_stale = true` on hand-edited locales whose source changed.
- **Tests:** `tests/Feature/Translation/PreTranslationJobTest.php` (mock Claude, `Queue::fake` then run job)
  - saving English queues the translation job.
  - running the job creates the 6 non-English translation rows for the property and its POI notes.
  - re-saving English re-translates untouched locales but **does not** overwrite a locale with `manually_edited_at` set — that row is instead flagged `source_stale = true`.
  - translation runs increment `translation_count`.

### Phase 7.2 — Per-locale manual editing (SEO) ⬜
- Dashboard UI to edit any locale's content; saving sets `manually_edited_at` and clears `source_stale`.
- **Tests:** `tests/Feature/Translation/ManualLocaleEditTest.php`
  - editing the Spanish copy sets `manually_edited_at` and clears `source_stale`.
  - a stale locale surfaces a "source changed — re-translate?" affordance, and re-translating clears the flag.

### Phase 7.3 — Guest language switch + Google fallback ⬜
- Guest page defaults to English; language selector serves the stored locale row instantly (`/g/{slug}/{lang}` or param), cached per locale. Missing/empty locale row → runtime Google Translate (cached), then English as last resort.
- **Tests:** `tests/Feature/Guest/GuestLanguageTest.php`
  - selecting Spanish renders the stored `es` content.
  - a locale with no stored row falls back to (mocked) Google Translate output.
  - if Google fallback fails, the English source is shown.
  - each locale URL is cached independently (editing `es` busts only what's needed).

---

# Phase 8 — Multiple Properties & Stripe Subscriptions

### Phase 8.1 — Add property by activation code (dashboard) ⬜
- In-dashboard "Add property" flow: host enters an unclaimed `activation_code`; binds a new property to their account. The **first** added beyond the free one triggers the billing path (Phase 8.2).
- **Tests:** `tests/Feature/Properties/AddPropertyTest.php`
  - host adds a 2nd property with a valid unclaimed code → property created, code bound.
  - invalid/claimed code rejected.
  - adding a property the host doesn't have billing coverage for is gated until payment (see 8.2).

### Phase 8.2 — Quantity-based subscription (pay-to-activate) ⬜
- Cashier subscription with `quantity = paid properties` ($2.99 each). Claiming a paid property requires a successful payment / card on file before it goes live; quantity increments. Removing a paid property decrements (prorated).
- **Tests:** `tests/Feature/Billing/SubscriptionQuantityTest.php` (Cashier with Stripe test mode / mocked)
  - first property requires no subscription (free).
  - claiming a 2nd property without a payment method blocks activation (property not live).
  - after successful payment, subscription quantity = 1 and the property is live.
  - claiming a 3rd → quantity = 2.
  - removing a paid property decrements quantity.

### Phase 8.3 — Dunning grace & suspension ⬜
- Handle Stripe webhooks: failed renewal → grace (guest page stays live); subscription canceled/lapsed → suspend over-coverage properties.
- **Tests:** `tests/Feature/Billing/DunningTest.php` (fake webhook payloads)
  - a `payment_failed` webhook during grace leaves paid guest pages live.
  - a `subscription_deleted`/lapse webhook suspends properties beyond free coverage (`status = suspended`); their guest pages show not-available.

### Phase 8.4 — Downgrade free-slot selection ⬜
- On dropping below paid coverage, prompt the host to choose which single property keeps the free slot; passive lapse defaults to the oldest-activated property. `on_free_tier` updated; others suspended (data kept).
- **Tests:** `tests/Feature/Billing/DowngradeTest.php`
  - host explicitly keeps property B free → B `on_free_tier = true`/active, others suspended.
  - passive lapse with no choice → oldest property stays free, newer ones suspended.
  - suspended properties retain their content/translations (rows still present).

---

# Phase 9 — Property Lifecycle: Release & Code Reuse

### Phase 9.1 — Release / delete a property ⬜
- Host releases a property: soft-delete content (≈30-day retention), unbind its code (`property_id` → null, `activated_at` → null, **regenerate** `activation_code`), decrement subscription quantity if it was paid.
- **Tests:** `tests/Feature/Properties/ReleasePropertyTest.php`
  - releasing soft-deletes the property and decrements paid quantity.
  - the code becomes unclaimed (`property_id` null, `activated_at` null) with a **new** `activation_code` (changed from before).
  - the slug stays the same (printed on the box) and the freed box can be re-activated by a new account (re-registration with the new activation code succeeds).
  - a host cannot release another host's property (403).

---

# Phase 10 — Performance, Hardening & Polish

### Phase 10.1 — Guest page performance budget ⬜
- Ensure cached guest pages stay lightweight: lazy images (`srcset`), deferred map, minimal JS, response cache warm.
- **Tests:** `tests/Feature/Guest/GuestPerformanceTest.php`
  - guest page response contains lazy-loaded image markup and does **not** include the Livewire runtime.
  - a cached response is served without hitting heavy queries (assert query count under a threshold on a warm cache).

### Phase 10.2 — Security & slug hardening ⬜
- Slugs are random/unguessable; rate-limit guest + beacon endpoints; ensure wifi/address only exposed for active, claimed properties.
- **Tests:** `tests/Feature/Guest/GuestSecurityTest.php`
  - minted slugs are non-sequential / unguessable (format assertion).
  - suspended/unclaimed properties never expose wifi password or address.

### Phase 10.3 — Smoke tests across pages ⬜
- Pest browser/smoke pass over key host + guest pages for JS errors and 200s.
- **Tests:** `tests/Feature/SmokeTest.php`
  - dashboard, property edit, and a guest page load without server errors for the seeded demo data.

---

## Suggested implementation order

1 → 2 → 3 → 4 (first end-to-end demo: register with code → edit → live guest page) → 5 → 6 → 7 → 8 → 9 → 10.

Phases 6 (AI) and 7 (translations) depend on Phase 3 content fields. Phases 8–9 (billing/lifecycle) depend on Phase 2 codes + Phase 3 properties. Phase 10 is cross-cutting and runs last.
