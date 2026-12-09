---
name: scope-control
description: Check the scope of an approved software change before implementation and audit the resulting Git changes afterward. Use when edits must stay within an agreed task and preserve existing work.
---

# Scope Control

Use the task's explicit approval and applicable repository instructions to establish scope. A draft plan does not authorize implementation.

## Before implementation

1. Identify the approved task, acceptance criteria, constraints, expected files and components, and out-of-scope changes. Ask for clarification before editing if the approved scope is ambiguous.
2. Capture the working tree baseline before editing. Use `git status --short --untracked-files=all`, `git diff --cached`, and `git diff` to inspect the index and working tree. Record the pre-existing staged, unstaged, and untracked changes. Keep enough of the diffs and untracked file fingerprints or contents to identify later edits to the same paths. Keep sensitive contents out of the report.
3. When auditing work already in progress, use the available starting evidence and report any gaps that prevent attribution. Never assume that differences from `HEAD` were introduced by the current task. Functional relevance to an approved requirement does not establish attribution.

## During implementation

- Make the smallest sufficient change that meets the approved requirements. Preserve existing behavior unless the task explicitly requires changing it.
- Leave unrelated refactoring, formatting, renaming, dependency updates, and architectural changes out of the patch. Report unrelated problems without fixing them.
- Never overwrite or revert pre-existing user changes. If an approved edit overlaps them, preserve those changes and ask for clarification if you cannot reliably isolate your edit.
- If work outside the approved scope becomes necessary, stop that work and request approval before proceeding. Identify the additional change and explain why it is needed.

## After implementation

1. Recheck Git status, staged and unstaged diffs, and newly created files. Use the baseline or other reliable evidence to distinguish observed repository changes from verified task-introduced changes, including edits to files that were already modified. Classify any observed change whose relationship to the task cannot be reliably established as **Unattributed observed change**.
2. Classify each verified task-introduced change as **Required**, **Necessary supporting change**, or **Unrelated or unauthorized**. For each supporting change, explain which approved requirement depends on it and confirm it fits the approved scope. Report violations without silently reverting them.
3. Check dependency declarations, lockfiles, and generated output relevant to the task. Inspect ignored output locations if commands used during the task could have written to them. Verify that the task introduced no unapproved dependency changes or generated artifacts.

## Audit output

Use these fields. Record `None` for an empty category and state any evidence gap that affects the verdict.

- **Approved task** — The explicitly approved work and its acceptance criteria.
- **Expected scope** — Expected files and components, constraints, and exclusions.
- **Actual changes** — Verified task-introduced files or edits, their classifications, and the evidence for attribution.
- **Unattributed observed changes** — Observed changes whose relationship to the task cannot be reliably established, with the evidence gaps.
- **Pre-existing user changes** — Baseline changes and any overlap with task edits.
- **Necessary supporting changes** — Each change and the approved requirement it supports.
- **Scope violations** — Any unrelated or unauthorized change introduced by the task.
- **Unrelated issues discovered** — Findings left outside the patch.
- **Final verdict** — **FAIL** when a scope violation is confirmed. With no confirmed violation, use **BLOCKED** when missing approval or evidence prevents completing the audit. Use **PASS** only when the audit is complete and all verified task-introduced changes are within the approved scope.
- **Recommended next action** — The next step warranted by the verdict, or `None`.
