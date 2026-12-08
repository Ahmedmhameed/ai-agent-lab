# Custom subagents v1

Origin: the three agents in .claude/agents/ were created and adapted to this project in a Claude chat session on 2026-12-08. Status: created, not yet behaviorally tested.

**Status:** Created, not yet tested.

The agent definitions are in `.claude/agents/` (commit `82bc33f`).

## Purpose

- **project-code-reviewer:** reviews uncommitted or branch changes against `AGENTS.md` and the approved requirements.
- **plan-checker:** compares the implementation with the approved plan in `docs/plans/` and reports gaps and out-of-scope work.
- **test-runner:** runs the Laravel tests on an isolated test database and reports the actual results.

## Tools granted

These are the `tools` entries declared in each agent's frontmatter. Whether Claude Code enforces the command patterns inside `Bash(...)` for a subagent has not been verified.

| Agent | Declared tools | Access type and reason |
|---|---|---|
| project-code-reviewer | `Read`, `Grep`, `Glob`, `Bash` for `git diff`, `git status`, `git log`, `git show` | Read-only: it needs to read code and inspect changes, not alter them. |
| plan-checker | The reviewer's tools, plus `Bash(ls:*)` | Read-only: it compares plans with code and changes, and lists files. |
| test-runner | `Read`, `Grep`, `Glob`, `Bash` for `php artisan test`, `vendor/bin/phpunit`, `vendor/bin/pest`, `composer validate` | No database migration, reset, wipe, or seed commands. Tests reset their own database through the test suite (for example RefreshDatabase). Isolation is checked from phpunit.xml before any run. |

## Test plan

None of these checks has been run.

- [ ] **Reviewer on a small diff:** run `project-code-reviewer` on a small change. Check that findings cite file and line, that anything unchecked is listed, and that no files change.
- [ ] **Plan-checker against an approved plan:** run `plan-checker` on an implementation of an approved plan. Check the item statuses, out-of-scope list and verdict. `docs/plans/subscription-freezing.md` is an unapproved draft and cannot serve as the approved plan.
- [ ] **Test-runner against an isolated test database:** run `test-runner` after confirming the database is isolated. Check that it reports the actual command and results and edits nothing.

The test-runner check needs a Laravel application and a test database. The Laravel 13 application skeleton was added in commit 0c3aa83. The subagents have not yet been tested against it.
