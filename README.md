<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# Workspace Subscription Management

A small academic REST API for one workspace. It manages members, subscription plans, subscriptions, payments, freezing, and automatic renewal. Staff use it with Sanctum API tokens. Members do not log in.

The approved requirements are in [docs/plans/](docs/plans/): the [members](docs/plans/members-spec.md), [plans](docs/plans/plans-spec.md), and [subscriptions](docs/plans/subscriptions-spec.md) specs, and the plan for each. Project rules are in [AGENTS.md](AGENTS.md), and current progress is in [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md).

## Requirements

- PHP: the project targets PHP 8.4. `composer.json` currently allows `^8.3` (its `require.php` value).
- Laravel 13
- PostgreSQL

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

`.env.example` already points at PostgreSQL on `127.0.0.1:5432`, with database `workspace_subscriptions` and user `subscriptions_app`. Create them as the `postgres` superuser, replacing the placeholder:

```sql
CREATE ROLE subscriptions_app LOGIN PASSWORD '<PASSWORD>';
CREATE DATABASE workspace_subscriptions OWNER subscriptions_app;
CREATE DATABASE workspace_subscriptions_test OWNER subscriptions_app;
```

Put the password in `DB_PASSWORD` in your local `.env`, which is git-ignored. Never commit it, and never put it in `phpunit.xml` or `.env.example`. Then create the tables:

```bash
php artisan migrate
```

## Authentication

Every route below is under `auth:sanctum`. Send a Sanctum token as `Authorization: Bearer <token>`. A missing or invalid token returns `401`.

The API is for staff only. In this phase every record in the `users` table is staff, and any user with a valid token has full access. How staff obtain tokens, and whether tokens expire, is not decided yet.

## API

Responses are JSON. A single record is returned under `data`. Lists are paginated with `data`, `links`, and `meta`, ordered by `id`, 15 per page. Use `page` to move between pages. The page size cannot be changed.

Common responses: `422` for input that breaks a rule (`message` and `errors` keyed by field), `404` for an unknown record, `401` without a valid token.

In a JSON body, `member_id`, `plan_id`, `amount`, `price`, and `billing_interval_months` must be JSON integers. A string or a float returns `422`. Form-encoded and `multipart/form-data` bodies accept digit strings. An empty body is accepted. Any other body that is neither JSON nor form data returns `422`.

The `{member}`, `{plan}`, and `{subscription}` parts of a path are record IDs.

### Members

A member is a person with a record separate from `users`. Members are never removed, and an inactive member cannot be reactivated.

| Method | Path | What it does |
|---|---|---|
| GET | `/api/members` | List members, active and inactive |
| POST | `/api/members` | Create a member from `name`, `email`, and optional `phone`. The member is `active`. |
| GET | `/api/members/{member}` | Show a member |
| PATCH | `/api/members/{member}` | Update `name`, `email`, or `phone` |
| POST | `/api/members/{member}/deactivate` | Make a member `inactive`. This keeps its subscriptions and debts and blocks only new subscriptions. |

`email` is unique among all members, ignoring case, and is stored lowercased. `status` is set by the system, so sending it returns `422`.

### Plans

A plan has a name, an optional description, one price in USD cents, and a billing interval in months. Plans are never removed.

| Method | Path | What it does |
|---|---|---|
| GET | `/api/plans` | List plans. The optional `status` filter takes `active` or `inactive`. |
| POST | `/api/plans` | Create a plan from `name`, `price`, `billing_interval_months`, and optional `description`. The plan is `active`. |
| GET | `/api/plans/{plan}` | Show a plan |
| PATCH | `/api/plans/{plan}` | Update a plan. Existing subscriptions keep the price and interval they started with. |
| POST | `/api/plans/{plan}/deactivate` | Make a plan `inactive` |
| POST | `/api/plans/{plan}/reactivate` | Make a plan `active` again |

`name` is unique among all plans, ignoring case. `price` is an integer from 1 to 10,000,000 cents, and `billing_interval_months` is an integer from 1 to 12. `status` and `currency` are set by the system, so sending either returns `422`.

### Subscriptions

A subscription links a member to a plan from a start date. It records the plan's price and billing interval when it is created and keeps them. It is `active`, `frozen`, or `cancelled`.

| Method | Path | What it does |
|---|---|---|
| GET | `/api/subscriptions` | List subscriptions in all states |
| POST | `/api/subscriptions` | Create a subscription from `member_id`, `plan_id`, and `start_date` (`YYYY-MM-DD`) |
| GET | `/api/subscriptions/{subscription}` | Show a subscription |
| POST | `/api/subscriptions/{subscription}/freeze` | Freeze an `active` subscription |
| POST | `/api/subscriptions/{subscription}/resume` | Resume a `frozen` subscription |
| POST | `/api/subscriptions/{subscription}/cancel` | Cancel a subscription permanently. Cancelling again returns `200` and changes nothing. |
| POST | `/api/subscriptions/{subscription}/payments` | Record a payment of `amount` cents |
| GET | `/api/members/{member}/debts` | List a member's debts, paid and unpaid, across all their subscriptions |

Creating a subscription:

- The member and the plan must both be active. The `start_date` must be today or earlier, in `Asia/Gaza`, and not before year 0001, because PostgreSQL has no year 0.
- The subscription is created `active`, together with one unpaid debt for its first period. This also applies when the member has unpaid debts.
- A member can have only one `active` or `frozen` subscription. Creating another returns `409`.
- `status`, `price`, `currency`, and `billing_interval_months` are set by the system, so sending any of them returns `422`.

Freezing, resuming, and cancelling:

- Freezing a subscription that is not `active`, or resuming one that is not `frozen`, returns `409`.
- A cancelled subscription cannot be reactivated.
- Freezing and resuming create or change no debt.

Payments:

- A payment is applied to all of the member's unpaid debts, across their subscriptions, oldest first: the earliest `due_date`, then the lowest `id`. Partial payments are allowed.
- `amount` is an integer number of cents, at least 1, and no greater than the member's total unpaid amount. Anything else returns `422`.
- A payment can be recorded through a subscription in any state, including `frozen` and `cancelled`. It changes no subscription status.
- The database records how much of each payment went to each debt. It rejects allocations above the payment's amount or the debt's amount, and an allocation to a debt that belongs to a different member than the payment's subscription.

A debt has `amount`, `amount_owed` (what is still owed, 0 when paid), `due_date`, `period_start`, `period_end`, and a `status` of `unpaid` or `paid`. The `due_date` is the first day of the period, and `period_end` is not part of the period.

## Billing rules

- **Debts block renewal.** A subscription must not renew while previous debts remain unpaid. Any unpaid debt of a member blocks renewal of every subscription of that member, and no plan setting can override this. A member with unpaid debts can still get a new subscription, but its renewal is blocked until the debts are paid.
- **Billing dates.** Billing dates are calendar dates in the `Asia/Gaza` time zone, counted from the start date. The billing day is the day of the start date and never changes, including after a freeze. A shorter month bills on its last day. A subscription that starts on 31 January and bills monthly is billed on 28 February (29 in a leap year) and then on 31 March.
- **When a debt is created.** The first period's debt is created with the subscription. After that, the billing run creates a debt on the first day of each period, at the price recorded on the subscription. A frozen or cancelled subscription is not billed.
- **Freeze and block exclusion.** A block or freeze in effect at any time from the 00:05 run on a period's first day until the period ends excludes that period, if it is not already billed. This does not apply to the first period, which is billed at creation.
- **Missed runs.** If the run on a period's first day was missed or failed, the next run adds that period's debt unless a block or freeze excludes it. If several periods were missed, only the latest is billed. A period is billed at most once per subscription.
- **Plans and members.** Changing a plan affects only new subscriptions. Subscriptions of a deactivated plan keep renewing at their recorded price, subject to the debt rule. Deactivating a member does not stop its existing subscriptions from renewing.
- **Money.** Money is stored and calculated as integer cents in USD, never as floating point.

## Billing command and schedule

```bash
php artisan subscriptions:bill
```

The command adds the debt of each active subscription whose period is due, following the billing rules above. Each subscription is billed in its own transaction. A failure is logged with the subscription ID and the run continues with the others, and the command then exits with a failure status.

It is scheduled in `routes/console.php` to run daily at 00:05 in the `Asia/Gaza` time zone. Both values come from `config/billing.php`.

```
$ php artisan schedule:list
 5 22 * * * php artisan subscriptions:bill .. Next Due: 12 hours from now
```

`schedule:list` shows times in the application time zone, which is `UTC`, so Gaza's 00:05 appears as 22:05 at the time of that output. `php artisan schedule:list --timezone=Asia/Gaza` shows `5 0 * * *`.

The schedule runs only if the server calls the Laravel scheduler (`php artisan schedule:run`). That is not set up in this project yet.

## Running tests

```bash
PAO_DISABLE=1 APP_ENV=testing php artisan test
```

The tests run on the isolated PostgreSQL database `workspace_subscriptions_test` (see [Setup](#setup)). `tests/TestCase.php` refuses to run if the configured database is any other name. Never run the tests against a production database. `PAO_DISABLE=1` keeps PHPUnit's normal output.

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

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
