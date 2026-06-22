# Event Visuals

A modern event browsing and management application built with **Laravel 13**, **Inertia v3**, and **Vue 3**. Event Visuals provides a polished public interface for discovering events with multiple viewing modes, advanced filtering, attendee registration, and reminder emails — backed by a robust admin dashboard for event management.

## Tech Stack

- **Backend:** Laravel 13 (PHP 8.4) with clean Domain/Application/Infrastructure architecture
- **Frontend:** Inertia v3, Vue 3, TypeScript
- **Styling:** Tailwind CSS v4, shadcn-vue components
- **Database:** SQLite (single-file, no external service required)
- **Testing:** Pest (unit/feature tests), Playwright (E2E browser tests)
- **Authentication:** Laravel Fortify with role-based access control
- **Maps:** Leaflet with OpenStreetMap tiles
- **Analytics:** Chart.js with cached query results
- **Email:** Laravel Notifications with queued delivery

## Features

### Public Interface

- **Unified `/events` page** with three distinct viewing modes:
  - **Grid View** — responsive card layout with image carousels and hover animations
  - **Timeline View** — vertical timeline grouped by month with thumbnail previews
  - **Map View** — interactive Leaflet map with clustered markers and popup cards
- **Advanced Filtering** — search by keyword, location, event type, and date range (server-side + client-side search)
- **Event Details** — individual event page with full description, images, venue, and date/time formatting
- **Calendar Export** — `.ics` file download compatible with Google Calendar, Apple Calendar, and Outlook
- **Register Interest** — slide-over form to register attendance with automatic confirmation emails
- **Timezone-Aware Display** — event times shown in local timezone per event, not user locale
- **Real-Time Availability Indicators** — available/filling fast/sold out derived from actual attendee counts

### Admin Dashboard

- **Events Management** — full CRUD with status control (published/draft/sold_out/cancelled)
- **Image Gallery** — upload multiple images per event (2–8), reorder via drag-and-drop
- **Attendee List** — view all registrations with streamed CSV export
- **Analytics Dashboard** — cached summary metrics (total events, attendees, registrations over time) with Chart.js
- **Role-Based Access** — hand-rolled middleware ensures only admins can access `/admin`

### Email & Reminders

- **Registration Confirmation** — queued Laravel Notification sent upon interest registration
- **Event Reminders** — hourly scheduled command sends:
  - **3-Day Reminder** — 72 hours before event (±1 hour tolerance)
  - **24-Hour Reminder** — 24 hours before event (±1 hour tolerance)
- **Idempotent Delivery** — reminder timestamps prevent duplicate sends
- **Pluggable Channels** — notifications use Laravel's multi-channel system (mail, SMS, webhook-ready)

## Screenshots

**Public — unified events page (Grid / Timeline / Map):**

![Grid view](docs/screenshots/events-grid.png)
![Timeline view](docs/screenshots/events-timeline.png)
![Map view](docs/screenshots/events-map.png)

**Public — event detail (gallery, capacity, location mini-map, calendar export):**

![Event detail](docs/screenshots/event-detail.png)

**Admin — analytics dashboard & events management:**

![Admin dashboard](docs/screenshots/admin-dashboard.png)
![Admin events](docs/screenshots/admin-events.png)

## Getting Started

Choose the setup method that works for your environment.

### Option A: Docker (Recommended)

The repository includes a `Dockerfile` and `docker-compose.yml` that bundles PHP 8.4, Composer, Node 22, and SQLite in a single container. No external services needed.

**First-time setup:**

```bash
# Start the container
docker compose up -d --build

# Install PHP dependencies
docker compose exec app composer install

# Copy environment file and generate app key
docker compose exec app cp -n .env.example .env
docker compose exec app php artisan key:generate

# Set up database
docker compose exec app php artisan migrate

# Seed the database. SEED_ROWS controls event volume (default 1,250,000).
# RECOMMENDED for local/demo: SEED_ROWS=500 (≈500 events + ~15k attendees, seconds to seed).
docker compose exec app bash -lc 'SEED_ROWS=500 php artisan db:seed'

# Link storage and backfill location labels/timezones
docker compose exec app php artisan storage:link
docker compose exec app php artisan events:backfill-metadata

# Install and build frontend assets
docker compose exec app npm ci
docker compose exec app npm run build
```

**Running the app:**

Open three terminals (or use `tmux`/`screen`) inside the container:

```bash
# Terminal 1: Start the Laravel development server
docker compose exec app php artisan serve --host=0.0.0.0
# App available at http://localhost:8000

# Terminal 2: Process queued jobs (registration confirmations, reminders)
docker compose exec app php artisan queue:listen

# Terminal 3 (optional): Watch frontend assets for changes
docker compose exec app npm run dev
# Vite HMR server at http://localhost:5173
```

**Admin login:**
- Email: `admin@example.com`
- Password: `password`
- URL: `http://localhost:8000/admin`

(Override via `.env`: `ADMIN_EMAIL` and `ADMIN_PASSWORD`)

### Option B: Native (No Docker)

Requires PHP 8.4, Composer, Node 22, and SQLite installed locally.

```bash
# Install PHP dependencies
composer install

# Set up environment
cp .env.example .env
php artisan key:generate

# Database setup
php artisan migrate
php artisan db:seed  # Adjust SEED_ROWS in .env for smaller datasets
php artisan storage:link
php artisan events:backfill-metadata

# Frontend
npm install
npm run build
```

**Running the app:**

```bash
# Terminal 1: Laravel server
php artisan serve

# Terminal 2: Queue worker
php artisan queue:listen

# Terminal 3 (optional): Frontend dev mode
composer run dev  # Runs vite + queue + pail concurrently
```

**Admin login:** same as Docker setup above.

## Configuration

All behavior is controlled via environment variables in `.env`, with sensible defaults in `config/events.php`:

| Variable | Default | Purpose |
|----------|---------|---------|
| `SEED_ROWS` | `1250000` | Total events to seed (change to 500 for local dev) |
| `EVENTS_PER_PAGE` | `50` | Pagination size for listing endpoints |
| `EVENT_PLACEHOLDER_COUNT` | `6` | Number of placeholder images to cycle through |
| `EVENT_PLACEHOLDER_EXT` | `svg` | File extension for placeholders |
| `EVENT_IMAGE_DISK` | `public` | Laravel disk for image storage |
| `EVENT_IMAGE_MAX_KB` | `4096` | Max file size per upload |
| `EVENT_IMAGE_MAX_PER_EVENT` | `8` | Max images per event |
| `EVENT_REMINDER_TOLERANCE_HOURS` | `1` | Tolerance window for reminder scheduling |
| `EVENT_REMINDER_3D_HOURS` | `72` | Center of 3-day reminder window (hours before) |
| `EVENT_REMINDER_24H_HOURS` | `24` | Center of 24-hour reminder window (hours before) |
| `EVENT_FILLING_FAST_THRESHOLD` | `0.8` | Fraction (0–1) at which availability shows "filling fast" |
| `EVENT_MAP_MAX_MARKERS` | `500` | Maximum markers returned by the map API |
| `EVENT_ICS_PRODID` | `-//Event Visuals//EN` | iCalendar PRODID |
| `EVENT_ICS_ORGANIZER_NAME` | `Event Visuals` | iCalendar organizer name |
| `EVENT_ICS_ORGANIZER_EMAIL` | `hello@example.com` | iCalendar organizer email |
| `EVENT_MAP_TILE_URL` | OpenStreetMap | Leaflet tile server URL |
| `EVENT_MAP_ATTRIBUTION` | OSM attribution | Tile attribution text |
| `EVENTS_ANALYTICS_TTL` | `300` | Cache TTL for dashboard analytics (seconds) |
| `CACHE_STORE` | `database` | Cache driver (set to `redis` for production) |
| `QUEUE_CONNECTION` | `database` | Queue driver (set to `redis` for production) |
| `MAIL_MAILER` | `log` | Mail driver (set to `smtp` or `ses` for production) |
| `ADMIN_EMAIL` | `admin@example.com` | Seeded admin account email |
| `ADMIN_PASSWORD` | `password` | Seeded admin account password |

### Performance at Scale

The application is designed for ~1.25M events with ~15k attendees. Key optimizations:

- **Indexed columns:** `status+created_time`, `latitude`, `longitude`, `type`, `location_label`, `attendees.event_id`, `attendees.created_at`
- **Denormalized fields:** `location_label` and `timezone` stored on events table (backfilled once at seed time)
- **Pagination:** 50 events per page with infinite scroll (no full-dataset load)
- **Map capping:** max 500 markers per viewport fetch
- **Cached analytics:** query result cached for 5 minutes, invalidated on writes by model observers
- **Streamed CSV export:** attendee lists shipped as streamed responses, not fully buffered in memory
- **Redis-ready:** `CACHE_STORE=redis` and `QUEUE_CONNECTION=redis` for production deployments

## Testing

### Latest run (all green)

```
Pest (unit + feature) :  268 passed (802 assertions)   ~36s
Playwright (E2E)      :   12 passed                     ~60s
PHPStan (level 7)     :  [OK] No errors
Laravel Pint          :  PASS — 168 files, 0 style issues
```

> Reproduce with `php artisan test` (or `docker compose exec app php artisan test`) and
> `npm run test:e2e` (app must be running). Commands below.

### Unit & Feature Tests (Pest)

268 Pest tests (unit + feature) covering domain value objects, queries, presenters, business logic, and the public + admin API endpoints.

```bash
# Run all tests
php artisan test

# With coverage report (requires Xdebug or PCOV)
php artisan test --coverage --min=95

# Run specific test file
php artisan test tests/Feature/EventListingTest.php

# Inside Docker
docker compose exec app php artisan test
```

### Browser E2E Tests (Playwright)

12 regression-critical browser tests verifying:
1. Public grid view renders event cards
2. Timeline and map view switching
3. Location and type filtering
4. Register interest via slide-over
5. Event detail page and calendar export
6. Admin authentication and dashboard
7. Map popup interactions

```bash
# Inside Docker, first ensure the server is running (Terminal 1)
docker compose exec app npm run test:e2e

# Locally (app must be running on http://localhost:8000)
npm run test:e2e

# Generate HTML report
# (Playwright outputs to ./playwright-report/index.html)
```

## Project Structure

```
laravel-events/
├── app/
│   ├── Domain/                 # Enums, value objects, contracts (no framework)
│   ├── Application/            # DTOs, Actions, Queries (business logic)
│   ├── Infrastructure/         # Repositories, mail, storage (framework glue)
│   ├── Http/
│   │   ├── Controllers/        # Thin controllers delegating to Actions
│   │   └── Resources/          # JSON transformation (EventCardResource, etc.)
│   └── Console/                # Artisan commands (reminders, backfill)
├── database/
│   ├── migrations/             # Database schema
│   ├── seeders/                # EventSeeder, EventAttendeeSeeder, AdminUserSeeder
│   └── factories/              # Model factories for tests
├── resources/
│   ├── js/
│   │   ├── pages/              # Inertia pages (Events/Index, Events/Show, Admin/*, Home, …)
│   │   ├── components/         # Vue components (events/*, ui/*, AppSidebar, …)
│   │   ├── layouts/            # PublicLayout, AppLayout, AuthLayout
│   │   └── composables/        # useEventListing, useAppearance
│   └── views/mail/             # Email templates (attendee-registered, event-reminder)
├── config/
│   ├── events.php              # All event-related settings
│   └── event_locations.php     # City anchors for nearest-city resolution
├── storage/
│   └── app/public/events/      # Placeholder images
├── routes/
│   ├── web.php                 # Public + admin routes
│   └── console.php             # Scheduled commands
├── tests/
│   ├── Feature/                # API and command tests
│   ├── Unit/                   # Value object and query tests
│   └── Browser/                # Playwright E2E tests
├── playwright.config.ts        # E2E configuration
├── docker-compose.yml          # Dev container
├── Dockerfile                  # PHP 8.4 + Node 22 image
├── composer.json               # PHP dependencies
└── package.json                # Node dependencies
```

## Architecture

The application follows **clean architecture** principles with a strict dependency rule: outer layers depend inward; Domain depends on nothing.

| Layer | Responsibility | Examples |
|-------|-----------------|----------|
| **Domain** | Pure business logic, enums, value objects, contracts | `EventStatus`, `SeatAvailability`, `EventRepositoryInterface`, `AttendeeNotifier` |
| **Application** | DTOs, Actions, Queries, orchestration | `ListEventsAction`, `RegisterEventAttendeeAction`, `EventListingQuery` |
| **Infrastructure** | Framework implementation, repositories, mail, storage | `EloquentEventRepository`, `LaravelAttendeeNotifier`, `PublicDiskImageStorage` |
| **Presentation** | Controllers, Form Requests, Resources | `EventController`, `StoreEventAttendeeRequest`, `EventCardResource` |

**Ports & Adapters:** Repositories, notifiers, and storage are defined as Domain contracts and implemented in the Infrastructure layer, allowing for easy testing and swapping.

## Key Design Decisions

- **Unified events page over two separate pages.** The brief suggested two pages; this ships one `/events` page with a Grid / Timeline / Map switcher. Grid and Timeline are the two distinct layout styles the brief asks for; Map is an extra. Rationale: shared filter state, no duplicated logic, and a more modern browsing UX (all three views always respect the same filters).
- **Availability is derived, not flagged.** "Sold out" / "Filling fast" are computed from real attendee counts vs capacity (`SeatAvailability` value object, configurable threshold), so the badge can never contradict the registration count. Workflow status (draft/published/cancelled) is a back-office concern; only published + sold-out events are ever public.
- **Locations from coordinates, no external API.** Events carry lat/lng only; a nearest-city resolver maps them to a human-readable `location_label` persisted on the row — no per-request geocoding cost or API key.
- **Timezone-correct everywhere.** Event start is stored as a UTC timestamp + IANA timezone, displayed per-event via `Intl`, and the `.ics` export emits UTC.
- **Pluggable, idempotent email.** Confirmation + 3-day/24-hour reminders are queued Laravel Notifications behind a Domain `AttendeeNotifier` port; "sent" is marked delivery-atomically via a `NotificationSent` listener, so a failed send is retried rather than silently lost.
- **Built for scale (~1.25M events).** Denormalized location/timezone columns, targeted indexes, pagination + infinite scroll, capped map markers, streamed CSV export, and cached analytics. Cache and queue are Redis-ready via env.
- **Clean architecture + ports/adapters,** validated by 268 Pest tests + 12 Playwright E2E tests.

## Deployment

For production deployments:

1. **Database:** Switch to MySQL/PostgreSQL by updating `DB_*` env vars and running `php artisan migrate`.
2. **Cache:** Set `CACHE_STORE=redis` and configure `REDIS_*` for analytics caching and session management.
3. **Queue:** Set `QUEUE_CONNECTION=redis` (or use AWS SQS, etc.) for email dispatch.
4. **Mail:** Configure `MAIL_MAILER` (e.g., `smtp`, `postmark`, `ses`) and set `MAIL_FROM_ADDRESS`.
5. **File Storage:** Use an external disk (S3, GCS) by setting `FILESYSTEM_DISK=s3` and configuring cloud credentials.
6. **Scheduler:** Ensure `php artisan schedule:work` runs continuously for the hourly reminder command.
7. **Assets:** Run `npm run build` during deployment; Vite outputs to `public/build/`.

## Known Limitations & Next Steps

- **Admin datetime picker** uses browser timezone; may shift if browser locale differs from server. Pending: explicit timezone selector or UTC input.
- **Admin event search** scans `payload->name` as JSON LIKE; not full-text indexed. For production: add MySQL full-text index or Elasticsearch.
- **Map bounding-box filter** uses two B-tree indexes (latitude, longitude). For production with large geographic datasets: consider MySQL SPATIAL indexes or PostGIS GiST.
- **Analytics cold-cache recompute** could block under heavy concurrent writes. Pending: implement a single-flight lock or background job.
### What I'd focus on next (with more time)

- **Search at scale:** move keyword search to a full-text index (MySQL FULLTEXT / Meilisearch) with true server-side autocomplete, instead of the current `payload->name` LIKE + loaded-rows suggestions.
- **Geospatial:** a `POINT` column + spatial index (MySQL SPATIAL / PostGIS) for the map bounding-box queries.
- **Analytics:** single-flight lock or a scheduled pre-warm for the analytics cache to avoid cold-cache recompute under load.
- **Coverage gate:** bake a PCOV/Xdebug driver into the image so `php artisan test --coverage --min=95` runs in CI (the base image ships none).
- **Admin polish:** explicit timezone selector on the event form, and a few more E2E tests around admin write flows + mobile.

## License

MIT

