# Workspace Subscription Management

- **Project type** — REST API
- **Technology stack** — PHP 8.4, Laravel 13, PostgreSQL
- **Core features** — Members, subscription plans, subscriptions, payments, freezing, and automatic renewal
- **Development tool** — Claude Code is the sole target. Project skills are in `.claude/skills/`: `scope-control`, `project-code-review` (formerly `code-review`), and `code-testing`.
- **Current phase** — Custom Subagents: created, pending behavioral testing.
- **Business rule** — Subscriptions must not renew while previous debts remain unpaid.
- **Completed** — Scope-control v1.0 is accepted for project use. See the [release and behavioral test report](docs/skill-tests/scope-control.md).
- **Completed** — Code-review v1.0 is accepted for project use and [documented](docs/skill-tests/code-review.md). Final behavioral verification passed 15/15 cases and 35/35 combined scored trials.
- **Completed** — Code-testing v1.0 is accepted for educational project use and [documented](docs/skill-tests/code-testing.md). Final evaluation passed 15/15 regression cases and 26/26 combined scored trials.
- **Historical evidence** — The three results above predate the Claude Code migration and are not Claude Code results.
- **Completed** — The skills were migrated and smoke-tested in Claude Code on 2026-12-08. See the [validation report](docs/skill-tests/claude-code-validation.md).
- **Completed** — Custom Subagents v1 created: project-code-reviewer, plan-checker, test-runner in .claude/agents/. Not yet behaviorally tested.
- **Learning milestone** — The Custom Skills learning phase is complete.
- **Next learning phase** — Custom Subagents.
