# AI Assisted Task Management System

A Laravel task management application with role-based access, task CRUD, dashboard analytics, REST APIs, and AI-assisted task descriptions and summaries. The application uses a layered architecture with controllers, services, repository contracts, Eloquent repositories, Form Requests, policies, API Resources, Blade views, and Tailwind CSS.

## Features

- Task list dashboard with searchable and filterable task cards.
- Create, edit, view, update status, and delete task workflows.
- AI-generated task descriptions when the description field is left blank.
- AI-generated task summaries and inferred AI priority for saved tasks.
- Dashboard analytics with live task counts, dynamic progress rings, and monthly completion charts.
- Monthly chart values available on hover and keyboard focus.
- Admin user management view with task counts.
- Role-based task visibility for admin and regular users.
- Styled authentication screens for login and registration.
- REST API endpoints with authenticated access and resource responses.

## Stack

- Laravel 13 and PHP 8.3
- MySQL for local and deployed environments
- Blade and Tailwind CSS
- Laravel Breeze authentication
- Vite for frontend assets
- OpenAI Chat Completions support
- Native Gemini `generateContent` support
- Deterministic local AI fallback when no provider key can produce a response

Vite requires Node `20.19+` or `22.12+` for this dependency set.

## Architecture

Task data access is isolated behind a repository contract:

- `app/Repositories/Contracts/TaskRepositoryInterface.php`
- `app/Repositories/Eloquent/TaskRepository.php`

Business flow lives in services:

- `app/Services/TaskService.php`
- `app/Services/AIService.php`
- `app/Services/UserService.php`
- `app/Services/AuthService.php`

Controllers coordinate HTTP concerns only. `TaskService` owns create/update transactions, decides when AI should run, and persists generated AI fields through the repository.

On task creation, the service generates a description when none is provided, saves the task, generates the AI summary, and stores the AI priority. On task update, it compares submitted values with the existing task; if nothing changed, it skips the database update and does not call any AI provider. When meaningful task fields change, the description and summary are regenerated.

## AI Workflow

`AIService` supports three provider paths:

1. Gemini first when `GEMINI_API_KEY` is configured.
2. OpenAI when `OPENAI_API_KEY` is configured and Gemini is not available or fails.
3. Local deterministic fallback when no provider key can produce a response.

The description prompt asks for a user-facing task description based on the task title, status, priority, and due date. It asks the model to explain the task, expected outcome, and next action without inventing APIs, teams, technologies, stakeholders, or project details.

The summary prompt asks for JSON with:

```json
{
  "ai_summary": "Two concise task-focused sentences.",
  "ai_priority": "low|medium|high"
}
```

Provider configuration:

```env
OPENAI_API_KEY=
OPENAI_MODEL=gpt-4o-mini
GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.5-flash
```

After changing provider keys, clear cached configuration:

```bash
php artisan config:clear
```

## Validation

Task create and edit requests require:

- title
- priority
- status
- assigned user
- due date on or after today

Description is optional. If it is blank, AI generates a task description. If a user manually edits the description, the application preserves that value and regenerates the summary from it.

Registration uses simple email format validation with Laravel's `email` rule. Passwords require at least 12 characters with uppercase, lowercase, number, symbol, confirmation, and Laravel's `uncompromised()` password check.

## Roles

- `admin`: can view, create, update, and delete tasks across users, and can access the users page.
- `user`: can only view and update tasks assigned to them.

Access rules are enforced through `app/Policies/TaskPolicy.php`.

## User Experience

- Create and edit screens share the same workspace layout as the task list.
- Create/update redirects back to the task list with a status message.
- The sidebar shows user navigation, live task counts, progress rings, and monthly completion charts.
- Pagination controls are styled for the dark dashboard UI.
- Login and registration screens use the same visual direction as the main app.

## API Endpoints

- `GET /api/tasks`
- `POST /api/tasks`
- `PATCH /api/tasks/{id}/status`
- `GET /api/tasks/{id}/ai-summary`

All endpoints require authentication and return `TaskResource` payloads.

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

The test suite covers task creation with AI fallback, task visibility policies, API status updates, authentication, registration, and AI provider behavior. The AI service tests verify OpenAI bearer-token usage, Gemini-first provider selection, and prompt guardrails that keep generated content task-focused.
