---
name: spec-writer
description: Turn a feature request into a requirements document with identified requirements, sourced business rules, open questions, and acceptance criteria. Use when a feature needs to be specified or clarified before planning or implementation.
---

# Spec Writer

Turn a feature request into a requirements document. Follow applicable repository instructions in `AGENTS.md` and read `PROJECT_CONTEXT.md` before writing.

## Inputs

- A feature description from the user.
- The feature name.

## Output

Write `docs/plans/<feature>-spec.md`. The first line of the spec file is:

`Status: Draft`

Then include these sections.

- **Summary**
- **In scope and out of scope**
- **Requirements** — Each with an ID, for example `FR-01`.
- **Business rules** — Each citing its source, either the user message or `PROJECT_CONTEXT.md`.
- **Open questions** — Each marked `[NEEDS CLARIFICATION]`.
- **Acceptance criteria**

## Rules

- Do not invent requirements, values, limits, or durations. Unknown values are written as `[NEEDS CLARIFICATION]` and listed as questions.
- Write output only under `docs/plans/` or in the skill's own folder.
- Do not commit, push, or create branches.
- Do not modify files outside the task.
- Set Status to Draft. Only the project owner changes it to Approved.
- When a stop condition is reached, stop and report. Do not continue silently.

## Stop conditions

- The request is empty or describes no behavior.
- A requirement would contradict `PROJECT_CONTEXT.md` or `AGENTS.md`. Report the conflict and ask.
