# Workspace Subscription Management

- **Project type** — REST API
- **Technology stack** — PHP 8.4, Laravel 13, PostgreSQL
- **Core features** — Members, subscription plans, subscriptions, payments, freezing, and automatic renewal
- **Development tool** — Claude Code is the primary tool. OpenCode is kept as a fallback when Claude Code usage limits are reached. AGENTS.md is the shared rules file, and CLAUDE.md directs Claude Code to it. Project skills are in `.claude/skills/`: `scope-control`, `project-code-review`, `code-testing`, `planner`, `spec-writer`, `debug-loop`, `deploying-to-cloud`, `infer-conventions`, `laravel-best-practices`, `tailwindcss-development`, and `testing-best-practices`.
- **Current phase** — Custom Subagents: project-code-reviewer and plan-checker have no Bash. test-runner runs tests with PAO_DISABLE=1. project-code-reviewer was run on commit a75a20a and returned APPROVE WITH NOTES. See docs/skill-tests/custom-subagents.md. plan-checker has been run against the approved [members plan](docs/plans/members-plan.md) on 2026-12-08 and returned ALIGNED WITH GAPS.
- **Business rule** — Subscriptions must not renew while previous debts remain unpaid.
- **Completed** — Scope-control v1.0 is accepted for project use. See the [release and behavioral test report](docs/skill-tests/scope-control.md).
- **Completed** — Code-review v1.0 is accepted for project use and [documented](docs/skill-tests/code-review.md). Final behavioral verification passed 15/15 cases and 35/35 combined scored trials.
- **Completed** — Code-testing v1.0 is accepted for educational project use and [documented](docs/skill-tests/code-testing.md). Final evaluation passed 15/15 regression cases and 26/26 combined scored trials.
- **Historical evidence** — The three results above predate the Claude Code migration and are not Claude Code results.
- **Completed** — The skills were migrated and smoke-tested in Claude Code on 2026-12-08. See the [validation report](docs/skill-tests/claude-code-validation.md).
- **Completed** — Custom Subagents v1 created: project-code-reviewer, plan-checker, test-runner in .claude/agents/. Permission check passed for project-code-reviewer and plan-checker. test-runner passed one behavioral test. plan-checker has been run against the approved members plan and returned ALIGNED WITH GAPS.
- **Members feature** — Implemented on 2026-12-08 from the approved [spec](docs/plans/members-spec.md) and [plan](docs/plans/members-plan.md): create, list, show, update, and deactivate under `auth:sanctum`. The `personal_access_tokens` and `members` migrations have not been run on the development database.
- **Open for members** — How staff obtain tokens and whether tokens expire are undecided.
- **Plans feature** — Implemented on 2026-12-08 from the approved [spec](docs/plans/plans-spec.md) and [plan](docs/plans/plans-plan.md): create, list, show, update, deactivate, and reactivate under `auth:sanctum`. The `plans` migration has not been run on the development database.
- **Subscriptions documents** — The subscriptions [spec](docs/plans/subscriptions-spec.md) and [plan](docs/plans/subscriptions-plan.md) are approved. The spec blocks new subscriptions for inactive members and applies plans spec BR-06 (billing day), BR-08, BR-09 (record price and interval on each subscription), and BR-11 (deactivated plans keep renewing, subject to the debt rule).
- **Subscriptions feature** — Implemented on 2026-12-08 from the approved [spec](docs/plans/subscriptions-spec.md) and [plan](docs/plans/subscriptions-plan.md): create, list, show, freeze, resume, cancel, record payment, and list a member's debts under `auth:sanctum`, plus the `subscriptions:bill` command, scheduled daily at 00:05 `Asia/Gaza`. The `subscriptions`, `debts`, `payments`, and `payment_allocations` migrations have not been run on the development database.
- **Open for subscriptions** — The billing job runs only if the server calls the Laravel scheduler, which is not set up.
- **Learning milestone** — The Custom Skills learning phase is complete.
- **Decision** — Laravel Boost is installed with Agent Skills and MCP. AI Guidelines are not written to AGENTS.md or CLAUDE.md, which keep the project rules as the only source. Duplicate skills in .claude/skills/ and .agents/skills/ are kept intentionally. Both folders are required and must stay identical, so they must be updated together.

## Test database setup

- Create the role and databases as the `postgres` superuser. Replace the placeholder, and never commit a real password:

  ```sql
  CREATE ROLE subscriptions_app LOGIN PASSWORD '<PASSWORD>';
  CREATE DATABASE workspace_subscriptions OWNER subscriptions_app;
  CREATE DATABASE workspace_subscriptions_test OWNER subscriptions_app;
  ```

- Put `DB_PASSWORD` in the local `.env`, which is git-ignored. Never put it in `phpunit.xml` or `.env.example`.
- Run tests with: `APP_ENV=testing php artisan test`
- The guard in tests/TestCase.php refuses to run if the configured database is not workspace_subscriptions_test. Its refusal path is not yet tested.
