# Task Manager API (Laravel)

![CI](https://github.com/PetreCostin/laravel-task-manager-api/actions/workflows/ci.yml/badge.svg)

A REST API for managing projects and tasks. It uses **Laravel 12** with **Sanctum** token authentication, policies, form requests, API resources and enums. Every endpoint is covered by feature tests.

## Features

- Register, log in and log out with Sanctum personal access tokens
- Projects: CRUD, task counts, and a stats endpoint (counts per status, overdue tasks, completion rate)
- Tasks nested under projects, with **scoped route binding**, so a task can't be reached through another project's URL
- Filter by `status`, `priority`, `overdue` and `search`. Sort by `due_date`, `created_at`, `title` or `priority` (by importance, not alphabetically). Paginated
- Authorization through `ProjectPolicy`. Other users' projects return **404, not 403**, so their IDs can't be discovered
- `completed_at` is set and cleared automatically when a task's status changes (model event)
- Rate limiting: 10/min on auth routes, 120/min on the API
- API routes always answer with JSON, including errors and `401` without an `Accept` header

## Tech stack

PHP 8.2+ · Laravel 12 · Sanctum · Eloquent · PHP enums · PHPUnit · Laravel Pint · SQLite/MySQL/PostgreSQL

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

The API runs at `http://localhost:8000/api`.

## API

| Method | Path | Description |
| --- | --- | --- |
| POST | `/api/register` | `name`, `email`, `password`, `password_confirmation` → user + token |
| POST | `/api/login` | `email`, `password` → user + token |
| GET | `/api/user` | Current user |
| POST | `/api/logout` | Revoke the current token |
| GET / POST | `/api/projects` | List (paginated) / create |
| GET / PATCH / DELETE | `/api/projects/{id}` | Read / update / delete |
| GET | `/api/projects/{id}/stats` | Task statistics |
| GET / POST | `/api/projects/{id}/tasks` | List with filters / create |
| GET / PATCH / DELETE | `/api/projects/{id}/tasks/{taskId}` | Read / update / delete |

Example:

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/login -H "Content-Type: application/json" \
  -d '{"email":"ana@example.com","password":"secret123"}' | jq -r .token)

curl "localhost:8000/api/projects/1/tasks?status=todo&sort=-priority&per_page=10" \
  -H "Authorization: Bearer $TOKEN"
```

## Code tour

```
app/
  Enums/                    TaskStatus, TaskPriority (with sort weight)
  Models/                   User, Project, Task (overdue scope, completed_at hook)
  Policies/ProjectPolicy    ownership checks → 404 for other users
  Http/
    Controllers/Api/        AuthController, ProjectController, TaskController
    Requests/               validation rules
    Resources/              JSON response shapes
routes/api.php              routes, throttling, scoped bindings
tests/Feature/              22 tests: auth, projects, tasks
```

## Testing

```bash
php artisan test
./vendor/bin/pint --test   # code style
```

## License

MIT
