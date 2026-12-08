---
name: planner
description: Turn an approved spec in docs/plans/ into an implementation plan that maps each requirement to files and tests. Use when an approved spec needs an ordered, testable plan before implementation.
---

# Planner

Turn an approved spec into an implementation plan. Follow applicable repository instructions in `AGENTS.md` and read `PROJECT_CONTEXT.md` before writing.

## Inputs

- A spec file path in `docs/plans/`.

## Precondition

The spec's status must be `Approved`. If it is not, stop and say so.

## Output

Write `docs/plans/<feature>-plan.md` with the following.

- **Requirement mapping** — Each requirement ID mapped to the files and tests that will cover it.
- **Ordered steps** — Each small enough to test on its own.
- **Files** — Files expected to change, and files explicitly not to change.
- **Test plan**
- **Open questions** — If any.

## Rules

- Do not invent requirements, values, limits, or durations. Unknown values are written as `[NEEDS CLARIFICATION]` and listed as questions.
- Write output only under `docs/plans/` or in the skill's own folder.
- Do not commit, push, or create branches.
- Do not modify files outside the task.
- When a stop condition is reached, stop and report. Do not continue silently.

## Stop conditions

- The spec is not approved.
- A requirement has no clear test path.
- A requirement lacks an observable outcome: no route, no expected response, and no stored-state change. Stop and list each missing item.
