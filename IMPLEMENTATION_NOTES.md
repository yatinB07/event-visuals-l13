# Implementation Notes — Event Visuals

Short record of decisions made while implementing the [Coding Test](CODING_TEST.md) requirements.

## Overview

The app adds two distinct event-browsing pages (**Visual 1** — card grid, **Visual 2** — month-grouped timeline), end-to-end image support, human-readable locations, timezone-aware dates, filtering, attendee registration, and confirmation/reminder emails. Business logic follows a **clean architecture** layout under `app/Domain`, `app/Application`, and `app/Infrastructure`, with thin HTTP controllers.

## Architecture

**Dependency rule:** outer layers depend inward; Domain depends on nothing.

| Layer | Role |
|-------|------|
| **Domain** | Enums, readonly value objects, repository contracts, `DuplicateAttendeeException` |
| **Application** | Readonly DTOs, Actions (`ListEvents`, `RegisterAttendee`, `SendReminders`), `EventListingQuery` |
| **Infrastructure** | Eloquent repositories, mail, queued jobs, `NearestCityLocationResolver`, `PayloadEventPresenter` |
| **Presentation** | Controllers, Form Requests, `EventCardResource` — validate and delegate only |

Controllers never query the database directly or dispatch mail; they inject Actions and return Inertia/JSON responses.

## Key decisions

### 1. Performance at scale (1.25M events)

The seeded dataset is large (~2.5 GB SQLite at full size). Listing queries must stay cheap:

- **`location_label` and `timezone` are persisted** on `events` and backfilled via `php artisan events:backfill-metadata`. Filters and cards read columns — no JSON parsing or geocoding on list endpoints.
- **`created_time`** (unix timestamp) is the event start time and is indexed with `status` for filtered pagination.
- **Images** live in `event_images`; repositories eager-load a bounded set per event.
- **Pagination** (50 per page) with infinite scroll on the frontend avoids loading the full dataset.

Override seed size for local dev: `SEED_ROWS=500 php artisan db:seed`.

### 2. Addresses (lat/lng → human-readable)

No external geocoding API. **`NearestCityLocationResolver`** picks the nearest anchor city from `config/event_locations.php` (same city list the seeder jitters around). Labels are stored once at backfill/seed time.

Trade-off: locations are approximate (“San Francisco”, not a street address). Good enough for filtering and display at scale without API cost or latency.

### 3. Date & time

- **Storage:** event start = `created_time` (unix ts); timezone = IANA string from the nearest city anchor.
- **API:** `EventCardResource` exposes `starts_at` as a unix timestamp plus `timezone`.
- **UI:** `formatEventTime.ts` uses `Intl.DateTimeFormat` with the event’s timezone so global events show sensible local wall-clock times (e.g. “Sat, Jun 15, 2024, 7:00 PM PDT”).

### 4. Images

- **`event_images` table** with `path` + `sort_order`.
- **Six local placeholder JPEGs** in `storage/app/public/events/placeholders/`.
- **Two images per event**, assigned deterministically from `crc32(event_id)` so backfill is idempotent and requires no per-row randomness.
- Served via the public storage symlink (`/storage/events/placeholders/…`).

### 5. Two distinct visual layouts

| Page | Route | Layout |
|------|-------|--------|
| Visual 1 | `/events-visual-1` | Responsive card grid, image carousel, staggered fade-in |
| Visual 2 | `/events-visual-2` | Vertical timeline grouped by month, thumbnail + dot markers |

Shared pieces: `EventFilters`, `EventImageCarousel`, `RegisterInterestForm`, `useEventListing` composable (infinite scroll against `/events/visual-data`).

Animations are limited to skeleton loaders, card entrance, and hover transitions — enough to feel polished without distracting from content.

### 6. Filtering

`EventFilters` supports **status**, **city (location_label)**, and **date range (from/to)**. Filters are applied server-side in `EventListingQuery` and passed as query params to the JSON endpoints. This keeps filtering consistent across Visual 1, Visual 2, and the original `/events` listing.

### 7. Attendees & email

- **Registration:** `POST /events/{event}/attendees` → `RegisterEventAttendeeAction` → `event_attendees` row.
- **Duplicate emails** per event raise `DuplicateAttendeeException` → 422 validation-style error.
- **Confirmation:** `SendAttendeeConfirmationJob` (queued) sends `AttendeeRegisteredMail` and sets `confirmation_sent_at`.
- **Reminders:** hourly `events:send-reminders` command runs `SendEventRemindersAction` for **3-day** and **24-hour** windows (±1 hour tolerance). Jobs are idempotent via `reminder_3d_sent_at` / `reminder_24h_sent_at` columns.

**Queue:** jobs use the database queue driver by default. Run `php artisan queue:listen` alongside the app for emails to send. With `MAIL_MAILER=log`, sent mail is written to `storage/logs/laravel.log`.

Attendee data is stored for reminders; there is **no public UI listing all attendees** — only a registration form on the visual pages.

## Local verification

```bash
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate
SEED_ROWS=500 php artisan db:seed
php artisan storage:link
php artisan events:backfill-metadata
php artisan serve          # or: composer run dev
php artisan queue:listen   # for attendee/reminder emails
```

Open:

- http://localhost:8000/events-visual-1
- http://localhost:8000/events-visual-2

Run tests: `php artisan test` (114 tests).

## Out of scope / known gaps

- **Interactive map** or external tile providers
- **Public attendee list view** (data exists; only registration UI built)
- **Image upload UI** (placeholders only)
- **Auth-gated registration** (open to all visitors)
- **`/events/{id}` show page** — still a debug JSON dump; visual pages are the primary browsing experience
- **Stale starter stubs** in `app/Mail/` — live mailables are under `app/Infrastructure/Events/Mail/`

## Test coverage

Unit tests cover domain value objects, `EventListingQuery`, resolver, and presenter. Feature tests cover listing filters, visual pages, attendee registration, reminder command, and backfill. Job behaviour is asserted via `Queue::fake()` at the command/action level.

Coverage gate (`composer test:coverage --min=95`) requires a PCOV or Xdebug driver in the PHP environment.
