# Workspace Subscription Management

- **Project type** — REST API
- **Technology stack** — PHP 8.4, Laravel 13, PostgreSQL
- **Core features** — Members, subscription plans, subscriptions, payments, freezing, and automatic renewal
- **Development tool** — Claude Code is the primary tool. OpenCode is kept as a fallback when Claude Code usage limits are reached. AGENTS.md is the shared rules file, and CLAUDE.md directs Claude Code to it. Project skills are in `.claude/skills/`: `scope-control`, `project-code-review`, `code-testing`, `deploying-to-cloud`, `infer-conventions`, `laravel-best-practices`, `tailwindcss-development`, and `testing-best-practices`.
- **Current phase** — Custom Subagents: project-code-reviewer and plan-checker have no Bash. test-runner runs tests with PAO_DISABLE=1. Real-diff review of project-code-reviewer is still pending. plan-checker has not been run against an approved plan.
- **Business rule** — Subscriptions must not renew while previous debts remain unpaid.
- **Completed** — Scope-control v1.0 is accepted for project use. See the [release and behavioral test report](docs/skill-tests/scope-control.md).
- **Completed** — Code-review v1.0 is accepted for project use and [documented](docs/skill-tests/code-review.md). Final behavioral verification passed 15/15 cases and 35/35 combined scored trials.
- **Completed** — Code-testing v1.0 is accepted for educational project use and [documented](docs/skill-tests/code-testing.md). Final evaluation passed 15/15 regression cases and 26/26 combined scored trials.
- **Historical evidence** — The three results above predate the Claude Code migration and are not Claude Code results.
- **Completed** — The skills were migrated and smoke-tested in Claude Code on 2026-12-08. See the [validation report](docs/skill-tests/claude-code-validation.md).
- **Completed** — Custom Subagents v1 created: project-code-reviewer, plan-checker, test-runner in .claude/agents/. Permission check passed for project-code-reviewer and plan-checker. test-runner passed one behavioral test. Pending: project-code-reviewer on a real diff, and plan-checker against an approved plan.
- **Learning milestone** — The Custom Skills learning phase is complete.
