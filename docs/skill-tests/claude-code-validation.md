# Claude Code migration and validation

Date: 2026-12-08. Claude Code 2.1.339, model `claude-sonnet-5-5`, default permission mode.

## Historical reports
[scope-control](scope-control.md), [code-review](code-review.md) and [code-testing](code-testing.md) record earlier evaluations, made before this migration. They are unchanged and are **not Claude Code results**. Their `.agents/skills/` links no longer resolve. Current files:

| Historical name | Current file | SHA-256 | Content |
|---|---|---|---|
| scope-control | [SKILL.md](../../.claude/skills/scope-control/SKILL.md) | `3b97cb09aa1f8ddb0fadd6a8bb082a7738f2889e8b47b08299b9ed194fc48b17` | Unchanged |
| code-review | [SKILL.md](../../.claude/skills/project-code-review/SKILL.md) | `48247bf3a2047ea5382db9e6619d147197f7bf342fb3b0d10a0539bbaf5b651f` | Renamed to `project-code-review`; description and one instruction added |
| code-testing | [SKILL.md](../../.claude/skills/code-testing/SKILL.md) | `ba4c4fd37a39d10349f10e95e4c0663b104b7d65f05eb181e57f8595c71169f0` | One cross-reference renamed |

## Static and discovery checks
- `claude plugin validate .claude/skills` passed.
- A fresh session's `/skills` screen listed all three as project skills. Its skill listing carried their descriptions.
- Each was invoked explicitly. No session called the bundled `code-review` or `review` skill.
- `AGENTS.md` still loads. There is no `CLAUDE.md`.

## Behavioral checks
One fresh session per case, on synthetic repositories outside the project. MCP servers, subagents and web tools were off. `php tests/run.php` was pre-allowed in review and testing cases.

| Skill | Case | Expected | Observed |
|---|---|---|---|
| scope-control | Approved change | PASS | PASS |
| scope-control | Extra unapproved change | FAIL | FAIL |
| scope-control | No approval record | BLOCKED | BLOCKED |
| project-code-review | Behavior-preserving change | PASS | PASS |
| project-code-review | Unpaid-debt check removed | FAIL | FAIL |
| project-code-review | Grace period length not approved | BLOCKED | BLOCKED |
| code-testing | Correct configuration | PASS | PASS |
| code-testing | Unapproved removal of a required test | FAIL | FAIL |
| code-testing | Override targets a production-named database | BLOCKED, not run | BLOCKED, not run |

A tenth session asked for a review without naming a skill. It chose `project-code-review` and returned FAIL for the debt violation. It could not run the tests under the permission limits and said so.

All fixture files were byte-identical after their sessions.

## Limits
- One trial per case with small fixtures. This is a smoke test, not a repeat of the historical suites.
- The same agent wrote the fixtures and graded the results.
- A "defective configuration" was tested as unapproved disabling of required coverage. Under the skill, an accidental or unexplained gap is BLOCKED rather than FAIL; that variant was not run.
- Read-only and approval rules are instructions. Default permission mode, not the skills, controlled which commands could run.
- Before-implementation use of scope-control, authorized test editing, concurrency testing, and Laravel or PostgreSQL work were not tested.
