# HomeBudget

[![tests](https://github.com/iomidev/HomeBudget3/actions/workflows/tests.yml/badge.svg)](https://github.com/iomidev/HomeBudget3/actions/workflows/tests.yml)
[![deploy](https://github.com/iomidev/HomeBudget3/actions/workflows/deploy.yml/badge.svg)](https://github.com/iomidev/HomeBudget3/actions/workflows/deploy.yml)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)

A shared household budgeting app. Members of a household (for example two partners) record income and spending, move money to each other, plan a monthly budget per category and see at a glance how actual spending compares with the plan.

It is built with **Laravel 13**, **Inertia.js v3** and **Vue 3 + TypeScript**, and follows a strict, test-driven architecture: thin controllers, Form Requests, Policies, single-purpose Actions and dedicated query classes for reports. More than 400 Pest tests cover every route, action, policy and report.

---

## Table of contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Architecture](#architecture)
- [Data model](#data-model)
- [Key design decisions](#key-design-decisions)
- [Project structure](#project-structure)
- [Getting started](#getting-started)
- [Testing and code quality](#testing-and-code-quality)
- [CI/CD](#cicd)
- [Possible next steps](#possible-next-steps)

---

## Features

### Households and members

- Every user belongs to a **household**; all budget data is shared by its members and isolated from every other household.
- The household **owner** adds members (name and email). New members receive a _"Set your password"_ email, so the owner never handles passwords.
- The owner can rename the household, remove members and delete the household (password confirmation required).
- Public registration is turned off. A system administrator creates households with an Artisan command:

    ```bash
    ./vendor/bin/sail artisan household:create "Anna Müller" anna@example.com --household="Müller family"
    ```

### Roles

| Role       | Can do                                                                                             |
| ---------- | -------------------------------------------------------------------------------------------------- |
| **Admin**  | Everything, for every household (`Gate::before`), except deleting a category that is still in use  |
| **Owner**  | Manage the household and its members, delete the household, plus everything a member can do        |
| **Member** | Manage the household's categories, transactions, transfers and budgets, and their own appointments |

### Categories

- Income and expense categories with **one level of subcategories** (e.g. _Food › Groceries_).
- Validation rules: at most two levels, a subcategory has the same type as its parent, names are unique among siblings.
- Categories in use are **archived** instead of deleted, so history stays intact. Every new household starts with _Salary_, _Rent_ and _Supermarket_.

### Transactions

- Amount, date, category, description and the member whose money it is (`user_id`), plus who entered it (`created_by`).
- The user always types a **positive amount**; the category type decides the sign. A _refund_ flag reverses it (e.g. money back on an expense).
- List filtered by month, member and category (a main category includes its subcategories), paginated.
- Transactions can be **flagged**: members cannot delete a flagged transaction until the flag is removed.

### Transfers between members

- Records money one member gives another (_"Ben → Anna, 200 €"_), filtered by month and member.
- Stored separately from transactions, so transfers **never count as income or spending**.

### Appointments

- Every member keeps their **own appointments** (doctor, school meeting, car service, …) with date, start and end time or _All day_, location and notes.
- Everyone in the household sees all appointments, labelled with their member, filtered by month and member; only the member who owns an appointment can edit or delete it.
- An **email reminder** goes to the appointment's member about 24 hours before it starts (all-day appointments: from midnight the day before), once per appointment; moving the appointment sends it again for the new time.

### Budgets and reports

- **Monthly budget grid**: one row per expense category, edited inline (saves on blur or Enter), with _Copy from last month_.
- **Budget vs actual**: budgeted, spent and remaining per category with colour-coded progress bars and a month switcher. Subcategory spending rolls up into its main category, and totals never count money twice.
- **Dashboard**: this month's income, spending and net result, per member, plus overall budget status, the categories that are over budget and the household's appointments of the next 7 days.

### Authentication and account security

Provided by Laravel Fortify: login, email verification, password reset, password confirmation, **two-factor authentication (TOTP + recovery codes)** and **passkeys (WebAuthn)**.

---

## Tech stack

| Layer                     | Technology                                                                         |
| ------------------------- | ---------------------------------------------------------------------------------- |
| Backend                   | PHP 8.5, Laravel 13, Laravel Fortify (headless auth, 2FA, passkeys)                |
| Frontend                  | Inertia.js v3, Vue 3 (Composition API, `<script setup>`), TypeScript               |
| UI                        | Tailwind CSS v4, shadcn-vue / Reka UI components, Lucide icons                     |
| Routing (front ↔ back)    | Laravel Wayfinder: type-safe route and controller helpers generated for TypeScript |
| Database                  | MySQL 8.4 (CHECK constraints for money and date rules)                             |
| Local environment         | Laravel Sail (Docker): app, MySQL, Redis, Mailpit                                  |
| Build tooling             | Vite+ (`vp`): bundling, linting and formatting                                     |
| Testing                   | Pest 5 (feature and unit tests)                                                    |
| Static analysis and style | Larastan (PHPStan), Laravel Pint, `vue-tsc`                                        |
| CI/CD                     | GitHub Actions: tests on every push, then automatic SSH deployment of `main`       |

---

## Architecture

Every write follows the same path:

```
Route → Form Request → thin Controller → Action → Model
          │                                 │
          ├─ validation (scoped to the        └─ the only place that writes;
          │  user's household)                   multi-step writes run in
          └─ authorization via Policy            DB::transaction()
```

- **Form Requests** (`app/Http/Requests/<Feature>/`) hold all validation and authorize through Policies. Every `exists` rule is scoped to the user's household, so IDs from another household are rejected. Each one hands the action a typed, documented array (`@return array{...}`) instead of raw `validated()` data.
- **Controllers** receive the Form Request, call **one** Action and return an Inertia page or a redirect with a flash message. They contain no business logic.
- **Actions** (`app/Actions/<Feature>/<Verb><Noun>.php`, e.g. `CreateTransaction`) are `final` classes with a single `handle()` method and typed parameters. They never see the HTTP request, so they are reused from controllers, Artisan commands and other actions alike.
- **Policies** exist for every model and enforce household isolation (`HouseholdPolicy`, `CategoryPolicy`, `TransactionPolicy`, `TransferPolicy`, `BudgetPolicy`, `AppointmentPolicy`).
- **Query classes** (`app/Queries/`) hold the reports. `BudgetVsActual` and `MonthlyIncomeAndSpending` use a fixed number of aggregate queries, regardless of how many categories or transactions exist.
- **Models** contain only relationships, casts and scopes. A shared `BelongsToHousehold` trait adds the `household()` relation and an explicit `forHousehold()` scope. There is deliberately no global scope.

---

## Data model

```mermaid
erDiagram
    users ||--o{ household_user : "member of"
    households ||--o{ household_user : has
    users ||--o{ households : "owns (user_id)"
    households ||--o{ categories : has
    categories ||--o{ categories : "subcategories (parent_id)"
    households ||--o{ transactions : has
    categories ||--o{ transactions : classifies
    users ||--o{ transactions : "whose money (user_id)"
    households ||--o{ transfers : has
    users ||--o{ transfers : "sends (from_user_id)"
    users ||--o{ transfers : "receives (to_user_id)"
    households ||--o{ budgets : has
    categories ||--o{ budgets : "monthly budget"
    households ||--o{ appointments : has
    users ||--o{ appointments : "own (user_id)"

    users { bigint id string name string email string role }
    households { bigint id bigint user_id string name char currency }
    categories { bigint id bigint household_id bigint parent_id string name string type timestamp archived_at }
    transactions { bigint id bigint household_id bigint user_id bigint category_id date date bigint amount string description timestamp flagged_at bigint created_by }
    transfers { bigint id bigint household_id bigint from_user_id bigint to_user_id bigint amount date date string description bigint created_by }
    budgets { bigint id bigint household_id bigint category_id date month bigint amount }
    appointments { bigint id bigint household_id bigint user_id string title datetime starts_at datetime ends_at boolean all_day string location text notes timestamp reminder_sent_at }
```

---

## Key design decisions

| Decision                                                         | Why                                                                                                                                                                                                                               |
| ---------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Money is stored as integers in cents** (`bigInteger`)          | No floating-point rounding errors. Amounts are converted only in the UI (`resources/js/lib/money.ts`).                                                                                                                            |
| **One signed amount per transaction** (negative = money out)     | Sums and reports are a single `SUM()`. The sign is derived in one place (`CategoryType::signedAmount()`), so the UI only ever asks for a positive number.                                                                         |
| **Rules enforced twice: application and database**               | Validation gives friendly messages; MySQL `CHECK` constraints (`amount <> 0`, `amount > 0`, `DAYOFMONTH(month) = 1`), unique indexes and restrictive foreign keys guarantee consistency even for code paths that skip validation. |
| **Household isolation on every layer**                           | Explicit `forHousehold()` scopes in queries, household-scoped `exists` rules in Form Requests, and Policies on every model. Each route has a test proving another household gets 403.                                             |
| **Archive instead of delete**                                    | Categories used by transactions keep their history and reports stay correct. Deletion is refused by the policy, backed by `restrictOnDelete` foreign keys.                                                                        |
| **Transfers in their own table**                                 | Money moved between members is neither income nor spending. Keeping it separate means reports cannot include it by accident.                                                                                                      |
| **No double counting in budget totals**                          | A subcategory budget under a budgeted main category is part of that budget. Only top-level budgets, or subcategory budgets whose parent has none, are added up.                                                                   |
| **Accounts are created for people, never with a known password** | Added members and new owners get a random password and a _"Set your password"_ link (`SendSetPasswordLink`).                                                                                                                      |
| **N+1-free authorization on lists**                              | Policies use preloaded data (`withExists('transactions')`, loaded children) when present, so showing _can delete_ on every row costs no extra queries.                                                                            |

---

## Project structure

```
app/
├── Actions/           # Business operations, one class per use case
│   ├── Budget/        #   SetBudget, CopyBudgetsFromPreviousMonth
│   ├── Category/      #   Create/Update/Delete/Archive/UnarchiveCategory, SeedDefaultCategories
│   ├── Household/     #   CreateHouseholdWithOwner, CreateHouseholdMember, DeleteHousehold, …
│   ├── Transaction/   #   Create/Update/DeleteTransaction, Flag/UnflagTransaction
│   ├── Transfer/      #   Create/Update/DeleteTransfer, EnsureValidTransfer
│   └── User/          #   DeleteUserAccount, SendSetPasswordLink
├── Concerns/          # Reusable validation rule sets (categories, transactions, transfers, …)
├── Console/Commands/  # household:create
├── Enums/             # UserRole, CategoryType
├── Http/
│   ├── Controllers/   # Thin controllers
│   └── Requests/      # Form Requests per feature
├── Models/            # Eloquent models + BelongsToHousehold trait
├── Policies/          # One policy per model
└── Queries/           # BudgetVsActual, MonthlyIncomeAndSpending
resources/js/
├── pages/             # Inertia pages (budgets, categories, transactions, transfers, settings, auth)
├── components/        # App components + shadcn-vue UI primitives
├── lib/money.ts       # Formatting and parsing of money amounts
└── types/             # Shared TypeScript types
tests/
├── Feature/           # Routes, actions, policies, queries, models, console, database constraints
└── Unit/              # Pure logic (e.g. CategoryType sign rules)
```

---

## Getting started

### Requirements

- Docker (with Docker Compose)
- PHP, Composer, Node and MySQL all run inside Laravel Sail. Only the very first `composer install` needs either a local PHP 8.5 or a one-off Composer container.

### Installation

```bash
git clone https://github.com/iomidev/HomeBudget3.git
cd HomeBudget3

# Install PHP dependencies: with PHP 8.5 and Composer installed locally …
composer install
# … or without local PHP, by running Composer in a container, see
# https://laravel.com/docs/sail#installing-composer-dependencies-for-existing-projects

cp .env.example .env

./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

| Service                              | URL                   |
| ------------------------------------ | --------------------- |
| Application                          | http://localhost      |
| Mailpit (catches all outgoing email) | http://localhost:8025 |

### Signing in

- **Demo user** (from the seeder): `test@example.com` / `password`
- **A new household with its owner:**

    ```bash
    ./vendor/bin/sail artisan household:create "Anna Müller" anna@example.com
    ```

    The _"Set your password"_ email appears in Mailpit.

---

## Testing and code quality

All commands run inside the Sail containers. Tests use a separate MySQL database (`testing`), so they run against the same engine and constraints as production.

| Task                                   | Command                                    |
| -------------------------------------- | ------------------------------------------ |
| Run the test suite                     | `./vendor/bin/sail artisan test --compact` |
| Full PHP gate: Pint + Larastan + tests | `./vendor/bin/sail composer test`          |
| Static analysis (PHPStan / Larastan)   | `./vendor/bin/sail composer types:check`   |
| Format PHP                             | `./vendor/bin/sail bin pint --dirty`       |
| Vue/TypeScript type check              | `./vendor/bin/sail npm run types:check`    |
| Lint and format check (JS/Vue)         | `./vendor/bin/sail npm run check`          |
| Everything CI runs                     | `./vendor/bin/sail composer ci:check`      |

**Test coverage at a glance** (420+ Pest tests):

- **Every route:** happy path, validation errors, and a test that a user from **another household** gets 403 or a validation error.
- **Every Action:** a test that calls `handle()` directly.
- **Every Policy:** owner, member, other household, user without a household, and global admin.
- **Reports:** exact numbers for roll-up, refunds, overspending, no double counting, and that transfers are excluded.
- **Database constraints:** `CHECK` rules, unique indexes and cascade or restrict behaviour, tested against MySQL.

---

## CI/CD

GitHub Actions (`.github/workflows/`):

1. **`tests.yml`** runs on every push to `main` and on every pull request. It starts MySQL and runs `composer setup` and `composer ci:check`: lint, format, TypeScript check, Pint, Larastan and the full Pest suite.
2. **`deploy.yml`** runs only after the tests succeed on `main`, or manually. It:
    - builds a production release (Composer without dev dependencies, Vite build);
    - enables maintenance mode and uploads the code over SSH with `rsync`;
    - runs migrations and `artisan optimize`, reloads PHP-FPM and restarts the queue workers;
    - always brings the site back up, even if a step fails.

    Deployments never run in parallel.

### Server requirements

Appointment reminders are sent by the scheduled `appointments:send-reminders` command (every 15 minutes) and the emails are queued, so the production server needs both of these, outside the deploy workflow:

- a cron entry for the Laravel scheduler: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
- a permanently running queue worker (e.g. Supervisor or systemd running `php artisan queue:work`), which the deploy restarts after each release

---

## Possible next steps

- Admin web interface for creating households (the logic already exists as an Action).
- Recurring transactions (rent, salary) and CSV import of bank statements.
- Charts of spending trends over several months.
- Multiple households per user (the membership table already supports it; a household switcher is the missing piece).
- Multi-currency support (a `currency` column already exists on households).
