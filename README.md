<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## REST API

TaskFlow also exposes a stateless JSON API secured with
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

#### Token expiration & cleanup (Batch 9)

Tokens expire after **7 days** (`SANCTUM_EXPIRATION_MINUTES`, default
10080). This bounds the damage if a token ever leaks: it stops working
on its own instead of being valid forever. The trade-off is that API
clients must log in again after 7 days. Expired tokens return
`401 Unauthorized`.

Expired token rows are pruned daily by Laravel's scheduler:

```bash
php artisan sanctum:prune-expired   # manual run, anytime
```

> Note: tokens issued before the Batch 9 expiry policy existed have no
> stored expiry; they begin expiring 7 days after their creation /
> last use, so existing API clients may need to log in once more.

### Endpoints

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/login` | Get a token (rate-limited) |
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
| 401 | Missing or invalid token |
| 403 | Task belongs to another user |
| 404 | Task does not exist |
| 422 | Validation failed (see `errors` object) |
| 429 | Too many login attempts |

All task endpoints only ever return **your own** tasks. A forged
`user_id` in a request body is ignored — ownership always comes from the
token. Run the API tests with:

```bash
php artisan test
```

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
