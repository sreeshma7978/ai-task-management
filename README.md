# AI Assisted Task Management System

Production-style Laravel task management system for the senior machine test. It uses a repository contract, Eloquent repository implementation, service layer transactions, policies, Form Requests, API Resources, Blade, Tailwind CSS, and an AI summary service with OpenAI, native Gemini, and a local fallback when no provider key can produce a response.

## Stack

- Laravel 13, PHP 8.3
- MySQL for local/deployed environments
- Node 20.19+ or 22.12+ for the Vite asset build
- Blade + Tailwind CSS
- Laravel Breeze is installed as the auth starter dependency; the submitted screens keep a custom Blade UI to match the provided mockups.
- REST APIs with Form Requests and API Resources
- OpenAI chat completions when `OPENAI_API_KEY` is configured
- Native Gemini `generateContent` support when `GEMINI_API_KEY` is configured
- Local deterministic fallback only when no provider key can produce a response

## Architecture

The controller only coordinates HTTP concerns. Task data access is isolated behind:

- `app/Repositories/Contracts/TaskRepositoryInterface.php`
- `app/Repositories/Eloquent/TaskRepository.php`
- `app/Services/TaskService.php`
- `app/Services/AIService.php`

`TaskService` owns business flow and database transactions. It creates a task, asks `AIService` to generate a missing task description, then asks for AI summary fields and persists the AI output through the repository. On edit, it first checks whether submitted task data actually changed; if nothing changed, it returns the existing task without calling any AI provider or updating the database. If title, priority, status, due date, or assignee changes, the task description and AI summary are regenerated. Controllers do not call `Task::query()` or `Task::create()`.

## AI Prompt

`AIService::descriptionPrompt()` sends title, priority, status, and due date to the configured AI provider and expects JSON with a generated `description` when the form description is left blank. The prompt asks for a user-facing task description that explains the work related to the title, expected outcome, next action, status/priority context, and due date without inventing APIs, teams, technologies, or project details.

`AIService::prompt()` then sends this documented instruction for the saved task:

```text
Create a senior-level summary for a task management item after it has been created or updated.
Return JSON with keys "ai_summary" and "ai_priority".
Allowed ai_priority values: low, medium, high.
The summary must be 2 concise sentences.
Treat the input as a task assigned to someone.
Use only the provided title, description, status, priority, and due date.
```

It appends title, description, human priority, status, and due date. `AIService` uses native Gemini first when `GEMINI_API_KEY` is configured, then falls back to OpenAI when `OPENAI_API_KEY` is configured. This avoids slow OpenAI quota failures when Gemini is available. If no provider key can produce a response, it uses deterministic local fallbacks for description and summary so the machine test can still run. OpenAI requires a valid key with available API quota; Gemini can be configured with `GEMINI_API_KEY` and `GEMINI_MODEL` in `.env`.

Provider configuration:

```env
OPENAI_API_KEY=
OPENAI_MODEL=gpt-4o-mini
GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.5-flash
```

After changing provider keys, clear cached config:

```bash
php artisan config:clear
```

## Roles And Security

- `admin`: full task visibility, update, and delete access
- `user`: can only view and update assigned tasks

Access is enforced by `app/Policies/TaskPolicy.php`. Validation is handled by `TaskStoreRequest`, `TaskUpdateRequest`, and `TaskStatusRequest`.

Task create/edit validation requires:

- title
- priority
- status
- assigned user
- due date on or after today

Description is optional; leaving it blank lets AI generate it.

## Authentication

Laravel Breeze is installed and scaffolded with the Blade stack:

```bash
composer show laravel/breeze
php artisan breeze:install blade
```

Breeze provides the active auth routes and controllers in `routes/auth.php` and `app/Http/Controllers/Auth/*`. The login/register Blade files were restyled to preserve the supplied UI mockups while keeping Breeze's route/controller flow.

Auth-specific code:

- `app/Http/Requests/Auth/LoginRequest.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Http/Controllers/Auth/RegisteredUserController.php`
- `resources/views/auth/login.blade.php`
- `resources/views/auth/register.blade.php`

Signup password policy requires at least 12 characters, uppercase and lowercase letters, numbers, symbols, confirmation, and Laravel's `uncompromised()` password check.

Registration email validation uses Laravel's simple `email` rule rather than DNS validation, so valid addresses such as Gmail accounts are accepted reliably in local/dev environments.

## UI Fixes

- Dashboard progress rings use dynamic task counts instead of fixed arcs.
- Monthly completion bars show the count on hover/focus.
- Pagination Previous/Next controls are styled for the dark task-list UI.
- Login remember-me checkbox is sized correctly and aligned with its label.
- Create/edit pages align with the task-list workspace and sidebar.
- Task create/update redirects back to the task list after saving.

## API Endpoints

- `GET /api/tasks`
- `POST /api/tasks`
- `PATCH /api/tasks/{id}/status`
- `GET /api/tasks/{id}/ai-summary`

All endpoints return `TaskResource` payloads and use authenticated requests.

## Local Setup

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate --seed
npm run dev
php artisan serve
```

Seeded credentials:

- Admin: `admin@example.com` / `password`
- User: `test@example.com` / `password`

## Tests

```bash
php artisan test
```

The feature tests cover task creation with no-key AI fallback, policy isolation for assigned users, and the API status endpoint. The unit AI service tests verify OpenAI bearer-token usage, Gemini-first provider selection, and prompt guardrails that prevent invented project/API details.
