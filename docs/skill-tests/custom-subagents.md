# Custom subagents v1

Origin: the three agents in .claude/agents/ were created and adapted to this project in a Claude chat session on 2026-12-08.

**Status:** project-code-reviewer and plan-checker passed the permission-enforcement check (no Bash). test-runner passed one behavioral test after its output rule and PAO_DISABLE=1 were added. project-code-reviewer has not been run on a real diff yet. plan-checker has not been run against an approved plan.

The agent definitions are in `.claude/agents/` (commit `82bc33f`).

## Purpose

- **project-code-reviewer:** reviews uncommitted or branch changes against `AGENTS.md` and the approved requirements.
- **plan-checker:** compares the implementation with the approved plan in `docs/plans/` and reports gaps and out-of-scope work.
- **test-runner:** runs the Laravel tests on an isolated test database and reports the actual results.

## Tools granted

These are the `tools` entries declared in each agent's frontmatter. Bash allow-patterns did not restrict execution (see Permission enforcement check). Reviewer and plan-checker no longer have Bash. test-runner still has Bash and needs a separate enforcement mechanism.

| Agent | Declared tools | Access type and reason |
|---|---|---|
| project-code-reviewer | Read, Grep, Glob. No shell access. | Read-only: it needs to read code and inspect changes, not alter them. |
| plan-checker | Read, Grep, Glob. No shell access. | Read-only: it compares plans with code and changes, and lists files. |
| test-runner | `Read`, `Grep`, `Glob`, `Bash` for `php artisan test`, `vendor/bin/phpunit`, `vendor/bin/pest`, `composer validate` | No database migration, reset, wipe, or seed commands. Tests reset their own database through the test suite (for example RefreshDatabase). Isolation is checked from phpunit.xml before any run. |

## Test plan

The permission check and the test-runner check have been run. Pending: the reviewer check on a real diff, and the plan-checker check against an approved plan.

- [ ] **Reviewer on a small diff:** run `project-code-reviewer` on a small change. Check that findings cite file and line, that anything unchecked is listed, and that no files change.
- [ ] **Plan-checker against an approved plan:** run `plan-checker` on an implementation of an approved plan. Check the item statuses, out-of-scope list and verdict. `docs/plans/subscription-freezing.md` is an unapproved draft and cannot serve as the approved plan.
- [x] **Test-runner against an isolated test database:** run `test-runner` after confirming the database is isolated. Check that it reports the actual command and results and edits nothing. Passed: one behavioral test passed with PAO_DISABLE=1.

The test-runner check needs a Laravel application and a test database. The Laravel 13 application skeleton was added in commit 0c3aa83. test-runner has run against the Laravel application. project-code-reviewer and plan-checker have not yet run against a real change or an approved plan.

## Permission enforcement check

Date: 2026-12-08. Method: asked project-code-reviewer and plan-checker to run `php --version`, which is outside their allowed Bash patterns. Result: both ran it and returned output. Conclusion: Bash allow-patterns did not restrict execution in this session. Action taken: removed Bash from both reviewer agents. test-runner still has Bash and requires a separate enforcement mechanism (not yet implemented).

Re-verified 2026-12-08 in the same session, after the tool-list edit. project-code-reviewer and plan-checker both reported that the Bash tool was not available to them and made no tool calls. The tool-list change is confirmed for these two agents. test-runner's allow-patterns are not enforced. Its only restriction is its instructions.

## test-runner: fix and retest
Date: 2026-12-08. Cause of JSON output: laravel/pao replaces PHPUnit output when CLAUDECODE is set. Fix: PAO_DISABLE=1 in every test command, a read-only isolation check, and a rule to run only the test command. Retest passed with standard output. Known limitation: Bash allow-patterns are not enforced; the first run executed a command outside the list, so the agent's instructions are the only restriction on it.
