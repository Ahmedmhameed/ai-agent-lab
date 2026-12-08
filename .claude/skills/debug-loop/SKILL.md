---
name: debug-loop
description: Fix a failing test or error with the smallest change and re-run it, for at most three attempts. Use when there is a failing command with its output and a fix is wanted.
---

# Debug Loop

Fix a failing test or error with the smallest change, then re-run. Follow applicable repository instructions in `AGENTS.md`, including its testing requirements.

## Inputs

- The failing command and its output.

## Procedure

1. Read the full error output. Identify the failing assertion or exception.
2. Form one hypothesis about the cause, and state it.
3. Make the smallest change that tests the hypothesis.
4. Re-run only the failing test.
5. Repeat up to **3 attempts**.
6. After the failing test passes, run the full test suite if the change touches critical or shared business logic, as `AGENTS.md` section 8 requires. Report the full-suite result. If the full suite fails, treat the failure as a new attempt under the same three-attempt limit.

## Output

Report each attempt with its hypothesis, change, and result.

## Rules

- Do not invent requirements, values, limits, or durations. Unknown values are written as `[NEEDS CLARIFICATION]` and listed as questions.
- Write code changes only to files needed for the failing test. Write documents only under `docs/plans/`.
- Do not commit, push, or create branches.
- Do not modify files outside the task.
- When a stop condition is reached, stop and report. Do not continue silently.
- Do not weaken, skip, or delete a test to make it pass.
- Do not change unrelated code.

## Stop conditions

- The failing test passes, and the full suite passes when step 6 requires it. Report the change and the passing runs.
- Three attempts fail. Stop and report the attempts and the most likely remaining cause.
- Diagnosis shows the expected value in the test contradicts the spec or the requirement. Stop before any attempt. Report the contradiction, state what you did not change, the value you would need, and ask the user which value is correct. Do not change the test.
