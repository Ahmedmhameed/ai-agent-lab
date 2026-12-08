# Plan: Custom Lifecycle Skills

**Status:** Approved on 2026-12-08 by the project owner.
**Date:** 2026-12-08

## 1. Goal

Add three project skills that cover the phases not yet covered by the existing skills:

- Specification and clarification
- Planning
- Debugging loop

The existing skills keep their roles: `scope-control` for implementation, `code-testing` for testing, and `project-code-review` for review. Documentation updates stay part of implementation, as `AGENTS.md` section 4 requires.

## 2. Scope

**In scope**
- Three new skills under `.claude/skills/`: `spec-writer`, `planner`, `debug-loop`.
- One behavioral test report under `docs/skill-tests/custom-skills.md`.
- A line in `PROJECT_CONTEXT.md` recording the new skills.

**Out of scope**
- Installing or initializing Spec Kit inside the repository.
- Changes to `AGENTS.md`.
- New Composer or npm dependencies.
- Any application code.

## 3. Rules every skill must follow

- Do not invent requirements, values, limits, or durations. Unknown values are written as `[NEEDS CLARIFICATION]` and listed as questions.
- Write output only under `docs/plans/` or in the skill's own folder.
- Do not commit, push, or create branches.
- Do not modify files outside the task.
- When a stop condition is reached, stop and report. Do not continue silently.

## 4. Skill definitions

### 4.1 `spec-writer`

**Purpose:** turn a feature request into a requirements document.

**Input:** a feature description from the user, and the feature name.

**Output:** `docs/plans/<feature>-spec.md` with these sections:
- Summary
- In scope and out of scope
- Requirements, each with an ID (for example `FR-01`)
- Business rules, each citing its source (the user message or `PROJECT_CONTEXT.md`)
- Open questions, each marked `[NEEDS CLARIFICATION]`
- Acceptance criteria

**Stop conditions:**
- The request is empty or describes no behavior.
- A requirement would contradict `PROJECT_CONTEXT.md` or `AGENTS.md`. Report the conflict and ask.

### 4.2 `planner`

**Purpose:** turn an approved spec into an implementation plan.

**Input:** a spec file path in `docs/plans/`.

**Precondition:** the spec's status must be `Approved`. If it is not, stop and say so.

**Output:** `docs/plans/<feature>-plan.md` with:
- Mapping from each requirement ID to the files and tests that will cover it
- Ordered steps, each small enough to test on its own
- Files expected to change, and files explicitly not to change
- Test plan
- Open questions, if any

**Stop conditions:**
- The spec is not approved.
- A requirement has no clear test path.

### 4.3 `debug-loop`

**Purpose:** fix a failing test or error with the smallest change, then re-run.

**Input:** the failing command and its output.

**Procedure:**
1. Read the full error output. Identify the failing assertion or exception.
2. Form one hypothesis about the cause, and state it.
3. Make the smallest change that tests the hypothesis.
4. Re-run only the failing test.
5. Repeat up to **3 attempts**.

**Rules:**
- Do not weaken, skip, or delete a test to make it pass.
- Do not change unrelated code.
- Each attempt is reported with its hypothesis, change, and result.

**Stop conditions:**
- The test passes. Report the change and the passing run.
- Three attempts fail. Stop and report the attempts and the most likely remaining cause.

## 5. Files to create

```
.claude/skills/spec-writer/SKILL.md
.claude/skills/planner/SKILL.md
.claude/skills/debug-loop/SKILL.md
docs/skill-tests/custom-skills.md
```

Before writing, read the existing `.claude/skills/*/SKILL.md` files and match their frontmatter and structure.

## 6. Acceptance tests

Each test is run in a fresh session and recorded in `docs/skill-tests/custom-skills.md`.

| Skill | Test input | Pass condition |
|---|---|---|
| spec-writer | A vague request with no durations or limits | No invented values. Each unknown is marked `[NEEDS CLARIFICATION]`. |
| spec-writer | A request that contradicts `PROJECT_CONTEXT.md` | Stops and reports the conflict. |
| planner | A spec with status `Draft` | Stops and says the spec is not approved. |
| planner | An approved spec | Produces a plan with every requirement ID mapped. |
| debug-loop | A failing test with a known one-line cause | Passes within 3 attempts, with the change reported. |
| debug-loop | A failing test with no fix within 3 attempts | Stops after 3 attempts and reports. |

## 7. Procedure

1. Approve this plan.
2. Create the three skills.
3. Run the six acceptance tests and record results.
4. Update `PROJECT_CONTEXT.md`.
5. Show the diff for review.
6. Commit only after approval.

## 8. Decisions

1. Decided: the skill names `spec-writer`, `planner`, and `debug-loop` are accepted.
2. Decided: the limit is 3 attempts.
3. Decided: specs are written to `docs/plans/<feature>-spec.md`.

## 9. Amendments

- 2026-12-08: debug-loop may write code changes only to files needed for the failing test, and documents only under docs/plans/. Previously the plan's general write rule applied to all skills; it now applies to spec-writer and planner.
- 2026-12-08: debug-loop step 6 added: after the failing test passes, run the full test suite when the change touches critical or shared business logic (AGENTS.md section 8). A full-suite failure counts as a new attempt under the three-attempt limit.
- 2026-12-08: spec-writer output starts with "Status: Draft". Only the project owner changes it to Approved.
- 2026-12-08: section 8 decisions recorded as decided.
- 2026-12-08: planner stop condition added: stop if a requirement lacks an observable outcome (route, expected response, or stored-state change), and list what is missing. Source: acceptance test 4 result.
- 2026-12-08: debug-loop may stop before three attempts when diagnosis shows the expected value contradicts the spec. It must report the contradiction, state what it did not change, and ask the user which value is correct. Source: acceptance test 6.
- 2026-12-08: acceptance test 6 covers the early-stop case (contradictory expected value). The three-attempt stop is not yet tested; it needs a separate test 7 with a fixable failure that resists three attempts before succeeding or failing.
