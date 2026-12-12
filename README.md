# TaskFlow

A personal task-management application built with **Laravel 13** (PHP 8.4),
featuring a server-rendered Blade/Tailwind web UI **and** a stateless
Sanctum-secured REST API — both backed by the same models, validation rules,
and authorization policy.

![Laravel](https://img.shields.io/badge/Laravel-13-red) ![PHP](https://img.shields.io/badge/PHP-8.4-blue) ![Tests](https://img.shields.io/badge/Tests-82%20passing-brightgreen)

## Screenshots

| Dashboard | Create task | Sign in |
|---|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Create task](docs/screenshots/task-create.png) | ![Sign in](docs/screenshots/login.png) |

*Genuine captures of the running application (headless Chrome against a
seeded demo account).*

## Features

- **Authentication** — register / login / logout with Laravel primitives:
  bcrypt password hashing (`hashed` cast), `Password::defaults()` rules,
  session regeneration on login, invalidation on logout, and per-email+IP
  login throttling (5 attempts/minute, case-insensitive).
- **Per-user task ownership** — every task belongs to a user. Web queries are
  scoped via the `tasks()` relationship; single-task access is guarded by
  `TaskPolicy`. Forged `user_id` values are ignored everywhere; legacy
  unassigned tasks (`user_id = null`) remain inaccessible to everyone.
- **Dashboard** — global statistics (one aggregate query over all of *your*
  tasks), search, status filter, sorting with semantic priority/status
  ordering and nulls-last due dates, and pagination (10/25/50 per page).
- **REST API** — full task CRUD with Sanctum bearer tokens, JSON error
  conventions, and the same ownership guarantees as the web UI.
- **Token lifecycle** — API tokens expire 7 days after *creation* and
  expired rows are pruned daily by the scheduler.
- **Tests** — 82 feature tests (339 assertions) covering web CRUD, dashboard,
  authentication, ownership isolation, API CRUD/auth, and security hardening
  (rate limiting, CSRF, expiry, revocation, injection-resistant sorting).

## Technology stack

| Layer | Choice |
|---|---|
| Backend | Laravel 13 (`^13.17`), PHP 8.4 |
| API auth | Laravel Sanctum `^4.5` (personal access tokens) |
| Frontend | Blade + Tailwind CSS 4 (via Vite 8) |
| Database | SQLite (local file; tests use in-memory SQLite via `phpunit.xml`) |
| Testing | PHPUnit 12, Laravel feature tests |

## Architecture overview

```
Browser ──session cookie──▶ routes/web.php ──▶ TaskController ──┐
                                                                  ├─▶ User::tasks() (scoped queries)
API client ──bearer token─▶ routes/api.php ──▶ Api\TaskController┘        │
        (Sanctum guard)              │  Form Requests (validation)        ▼
                                     └─▶ TaskPolicy (authorize) ──▶ Task belongsTo User
```

- **Relationships:** `User hasMany Task`, `Task belongsTo User`
  (`tasks.user_id` is a nullable FK with `nullOnDelete`; it is deliberately
  *not* fillable — ownership always comes from the authenticated user).
- **Web vs API:** `routes/web.php` serves HTML with session auth and
  redirects (`auth` middleware). `routes/api.php` serves JSON with stateless
  Sanctum bearer tokens (`auth:sanctum`); Sanctum's session-guard fallback is
  disabled (`'guard' => []`) so a web session can never authenticate an API
  request.
- **Shared rules:** one `TaskPolicy` authorizes both surfaces; web and API
  use identical validation rules and enum values
  (`status: pending|in_progress|completed`, `priority: low|medium|high`).

## Quick start

Requirements: PHP 8.4, Composer, Node.js/npm, SQLite (bundled with PHP).

```bash
git clone https://github.com/Zakariaa-Adli/ArtisanTasks.git
cd ArtisanTasks

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate          # creates users, tasks, personal_access_tokens, …

npm install
npm run build

php artisan serve            # http://localhost:8000
```

Register at `/register`, then manage your tasks at `/tasks`.

> **Migrations note:** the schema is built by six migrations — the Laravel
> defaults (`users`, `cache`, `jobs`), `create_tasks_table`,
> `add_user_id_to_tasks_table`, and Sanctum's
> `create_personal_access_tokens_table`. Run `php artisan migrate` on a fresh
> database; never point it at a database you still need data from without a
> backup.

## Configuration

All required settings live in `.env` (copied from `.env.example`); the
defaults there work out of the box for local development:

- `DB_CONNECTION=sqlite` — no database server to install.
- `SESSION_DRIVER=database`, `CACHE_STORE=database` — backed by the same
  SQLite file.
- `SANCTUM_EXPIRATION_MINUTES` — optional; defaults to `10080` (7 days)
  when unset. See [Token expiration](#token-expiration--cleanup).

## Running the tests

```bash
php artisan test
```

Tests run against an isolated in-memory SQLite database (`phpunit.xml` sets
`DB_DATABASE=:memory:`), so they never touch your local data. Current suite:
**82 tests passed, 339 assertions**, including:

- auth registration/login/logout + throttling,
- web task CRUD, dashboard statistics, search/filter/sort/pagination,
- cross-user isolation on every web and API surface,
- API authentication, token expiry/revocation, pruning,
- security hardening (CSRF protection, hashed passwords, forged `user_id`,
  injection-resistant sort parameters).

## REST API

TaskFlow exposes a stateless JSON API secured with
[Laravel Sanctum](https://laravel.com/docs/sanctum) personal access tokens.
The API is completely separate from the web (Blade) session authentication:
web users keep logging in with sessions, API clients must send a bearer
token on every request.

### Getting a token

Create an account in the web app first (`/register`), then exchange your
credentials for a token:

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email": "you@example.com", "password": "your-password"}'
```

Response:

```json
{
  "access_token": "1|aBcDeF...plaintext-token-shown-once...",
  "token_type": "Bearer",
  "user": { "id": 1, "name": "Your Name", "email": "you@example.com" }
}
```

The plaintext token is shown **only once** — only its hash is stored.
Keep it secret and send it in the `Authorization` header:

```bash
curl http://localhost:8000/api/tasks \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

To revoke the current token: `POST /api/logout` (with the bearer header).
Revoking only affects the token used for that request — other tokens
(e.g. on a second device) keep working.

#### Token expiration & cleanup

Tokens expire **7 days after they are created** (`created_at` +
`SANCTUM_EXPIRATION_MINUTES`, default 10080 minutes). This is a fixed
lifetime, *not* a sliding inactivity window: using a token does not extend
it, and tokens issued before the expiry policy existed expire 7 days after
their creation too. This bounds the damage if a token ever leaks — it stops
working on its own instead of being valid forever. The trade-off is that
API clients must log in again after 7 days. Expired tokens return
`401 Unauthorized`.

Expired token rows are pruned daily by Laravel's scheduler
(`routes/console.php` schedules `sanctum:prune-expired`, which by default
retains tokens that expired within the last 24 hours):

```bash
php artisan sanctum:prune-expired   # manual run, anytime
php artisan schedule:list           # verify the daily schedule
```

### Endpoints

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/login` | Get a token (rate-limited: 5 failures/minute per email+IP) |
| POST | `/api/logout` | Revoke current token |
| GET | `/api/tasks` | List your tasks (`search`, `status`, `sort`, `direction`, `per_page`) |
| POST | `/api/tasks` | Create a task (201) |
| GET | `/api/tasks/{id}` | Show one of your tasks |
| PUT / PATCH | `/api/tasks/{id}` | Update (PUT = full, PATCH = partial) |
| DELETE | `/api/tasks/{id}` | Delete (204, no body) |

Example create request:

```bash
curl -X POST http://localhost:8000/api/tasks \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"title": "Ship API", "status": "pending", "priority": "high", "due_date": "2026-12-20"}'
```

Response (201):

```json
{
  "data": {
    "id": 12,
    "title": "Ship API",
    "description": null,
    "status": "pending",
    "priority": "high",
    "due_date": "2026-12-20",
    "created_at": "2026-12-12T18:40:00+00:00",
    "updated_at": "2026-12-12T18:40:00+00:00"
  }
}
```

### Status codes

| Code | Meaning |
|---|---|
| 200 | Success (list, show, update, login, logout) |
| 201 | Task created |
| 204 | Task deleted (no response body) |
| 401 | Missing, invalid, revoked, or expired token |
| 403 | Task belongs to another user |
| 404 | Task does not exist |
| 422 | Validation failed (see `errors` object) |
| 429 | Too many login attempts |

All task endpoints only ever return **your own** tasks. A forged
`user_id` in a request body is ignored — ownership always comes from the
token.

## Authentication & security overview

- **Web:** session auth with bcrypt passwords, `Password::defaults()`,
  session regeneration on login and invalidation on logout, CSRF tokens on
  every form, generic "invalid credentials" errors (never reveals whether an
  account exists), and login throttling keyed by lower-cased email + IP.
- **API:** Sanctum bearer tokens (hashed at rest, shown once, never logged),
  7-day expiry from creation, per-token revocation on logout, login
  throttling, and JSON-only error responses.
- **Authorization:** `TaskPolicy` + relationship-scoped queries on both
  surfaces; `user_id` is not mass-assignable; sort columns/directions use
  strict whitelists (invalid values safely fall back — never interpolated
  into SQL); pagination sizes are restricted to 10/25/50.
- **Dependencies:** `composer audit` reports no known advisories at the time
  of writing.

## Project structure

```
app/Http/Controllers/        Web TaskController, Auth/*, Api/{Auth,Task}Controller
app/Http/Requests/           StoreTaskRequest, UpdateTaskRequest (API validation)
app/Http/Resources/          TaskResource, UserResource (JSON shape — no secrets)
app/Models/                  User (hasMany tasks, HasApiTokens), Task (belongsTo user)
app/Policies/                TaskPolicy
database/migrations/         users, tasks (+user_id FK), personal_access_tokens, …
docs/screenshots/            Genuine UI captures used above
routes/web.php  routes/api.php  routes/auth.php  routes/console.php (scheduler)
tests/Feature/               Auth, Task CRUD/dashboard, ownership, API, security
```

## Known limitations

- **Local-only by default:** SQLite + `php artisan serve`. Deploying
  publicly requires HTTPS (`SESSION_SECURE_COOKIE=true`) and a scheduler
  cron entry (`php artisan schedule:run` every minute) for token pruning.
- **No email verification or password reset flow** — out of scope for this
  portfolio project.
- **API tokens have no scopes/abilities** — every token can do everything
  its owner can (fine for a single-user personal API).
- **No global API rate limit** beyond login throttling on the API surface.

## License

No `LICENSE` file is currently included in this repository. The application
code is provided for portfolio/educational presentation; third-party
components remain under their respective licenses.



