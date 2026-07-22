# Task Management API

A small RESTful API for managing personal tasks, built with Laravel 11 and Sanctum token
authentication. Each user registers, logs in to get an API token, and from there can only
see and manage their own tasks. Tasks support filtering, pagination, and soft deletes.

## Tech stack

- PHP 8.2+
- Laravel 11
- Laravel Sanctum (token auth)
- MySQL (InnoDB)
- PHPUnit for the test suite

## Requirements

- PHP >= 8.2
- Composer
- MySQL 5.7+ / 8+ (this was developed on MySQL served through WAMP)

## Setup

```bash
# 1. Install dependencies
composer install

# 2. Copy the env file and generate an app key
cp .env.example .env
php artisan key:generate

# 3. Create a database named `task_management` in MySQL, then update the DB_
#    values in .env if your credentials differ from the defaults below.

# 4. Run the migrations and seed a demo user with 15 tasks
php artisan migrate --seed

# 5. Serve it
php artisan serve
```

The API is then reachable at `http://127.0.0.1:8000/api`.

The seeder creates one user you can log in with straight away:

| Field    | Value                 |
|----------|-----------------------|
| email    | `pranav@example.com`  |
| password | `password123`         |

### A note on the database engine

Some local MySQL setups (WAMP/XAMPP) default to the MyISAM storage engine. MyISAM caps
index keys at 1000 bytes, which breaks a `utf8mb4` `varchar(255)` unique index, and it also
ignores foreign keys entirely. Because of that the `mysql` connection in
`config/database.php` pins the engine explicitly with `'engine' => env('DB_ENGINE', 'InnoDB')`.
If you ever need to override it, set `DB_ENGINE` in your `.env`.

## Example .env

```env
APP_NAME="Task Management"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=task_management
DB_USERNAME=root
DB_PASSWORD=
DB_ENGINE=InnoDB

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

## Running the tests

```bash
php artisan test
```

The suite runs against an in-memory SQLite database (configured in `phpunit.xml`), so it
never touches your MySQL data. It covers authentication, task CRUD, ownership rules,
filtering, the login rate limiter, and the soft-delete flow.

## API endpoints

All responses use the same JSON envelope: `message`, `data`, and `errors`. List endpoints
also include `meta` and `links` for pagination.

### Auth

| Method | Endpoint         | Auth | Description                          |
|--------|------------------|------|--------------------------------------|
| POST   | `/api/register`  | No   | Register and receive a token         |
| POST   | `/api/login`     | No   | Log in and receive a token (throttled: 5 attempts/min per email) |
| POST   | `/api/logout`    | Yes  | Revoke the current token             |

### Tasks (all require `Authorization: Bearer <token>`)

| Method | Endpoint                     | Description                               |
|--------|------------------------------|-------------------------------------------|
| GET    | `/api/tasks`                 | List your tasks (paginated, 10 per page)  |
| POST   | `/api/tasks`                 | Create a task                             |
| GET    | `/api/tasks/{id}`            | View a single task                        |
| PUT    | `/api/tasks/{id}`            | Update a task                             |
| DELETE | `/api/tasks/{id}`            | Soft-delete a task                        |
| GET    | `/api/tasks/trashed`         | List your soft-deleted tasks              |
| PATCH  | `/api/tasks/{id}/restore`    | Restore a soft-deleted task               |
| DELETE | `/api/tasks/{id}/force`      | Permanently delete a task                 |

### Filtering the task list

```
GET /api/tasks?status=pending
GET /api/tasks?from=2026-06-01&to=2026-06-30
GET /api/tasks?from=2026-08-01
```

`status`, `from`, and `to` can be combined and each is applied independently, so a single
`from` (or single `to`) still narrows the results. Filtering is implemented as a local query
scope, `scopeFilter`, on the `Task` model.

### Example: create a task

Request:

```http
POST /api/tasks
Authorization: Bearer <token>
Content-Type: application/json

{
  "title": "Finish the assessment",
  "description": "Wrap up the API and write the README",
  "status": "in_progress",
  "due_date": "2026-08-01"
}
```

Response (`201`):

```json
{
  "message": "Task created successfully.",
  "data": {
    "id": 16,
    "title": "Finish the assessment",
    "description": "Wrap up the API and write the README",
    "status": "in_progress",
    "due_date": "2026-08-01",
    "created_at": "2026-07-22T10:00:00+00:00",
    "updated_at": "2026-07-22T10:00:00+00:00"
  },
  "errors": null
}
```

---

## Part 4 — Short Answer Questions

### 1. What is the difference between `hasMany` and `belongsTo` in Eloquent?

`hasMany` goes on the "one" side and `belongsTo` on the "many" side, which is the table that
holds the foreign key. Here a `User` hasMany tasks and a `Task` belongsTo a user, so `user_id`
is on the `tasks` table. So I can use `$user->tasks` and `$task->user`.

### 2. How does Laravel's service container work? When would you bind an interface to a concrete class?

The container builds your classes and injects their dependencies automatically, so type-hinting
something like `Request` in a controller just works. For normal classes you don't have to
configure anything. I'd bind an interface to a concrete class when my code depends on an
interface (like a `PaymentGatewayInterface`) so I can swap the implementation or fake it in
tests by changing one line in a service provider.

### 3. Explain what the N+1 query problem is and how you would detect and fix it in Laravel.

N+1 is when you load a list with one query, then fire one more query per item to get a
relationship — 10 tasks plus their users becomes 11 queries instead of 2. I detect it with
Laravel Debugbar/Telescope or by using `preventLazyLoading()` in dev. The fix is eager loading
with `with()`, e.g. `Task::with('user')->get()`.

### 4. When would you use a Job (queue) over running code synchronously in a controller?

I use a Job when the work isn't needed for the response and would slow it down, like sending
emails, generating PDFs, or calling a slow external API. Queuing it lets the controller return
right away while a worker handles it in the background, and you get retries if it fails. If the
work is quick and the response depends on it, I keep it in the controller.

### 5. How would you prevent a race condition when two users update the same resource at the same time?

An update reads a row then writes it, so two requests reading at once means one overwrites the
other. The simplest fix is a transaction with `lockForUpdate()`, which locks the row so the
second request waits. Another way is optimistic locking: the client sends the `updated_at` it
last saw and the update only runs if it still matches, otherwise I return `409 Conflict`.
