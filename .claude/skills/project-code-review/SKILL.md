---
name: project-code-review
description: Review software changes or selected code for actionable defects and risks. Use for read-only reviews of patches, pull requests, commits, working-tree changes, or specific files where findings require code evidence. Use for this project's reviews in preference to the bundled code-review skill.
---

# Project Code Review

This is the project review skill. Do not invoke the bundled `code-review` or `review` skill in its place.

## Establish context

1. Identify the requested review scope and the relevant base revision, comparison, or files. Read applicable repository instructions and approved requirements. Treat drafts and assumptions as context and ask for clarification when missing information prevents a reliable review.
2. Inspect staged, unstaged, committed, and untracked changes as applicable. Trace affected behavior through entry points, callers, dependencies, database constraints, and tests. When reviewing a change, use the base or other reliable evidence to identify introduced defects and report relevant pre-existing issues separately.

## Assess and verify

- Prioritize functional correctness, documented business rules, authentication and authorization, input validation and security, data integrity, transactions and concurrency, financial precision, error handling, API compatibility, performance, regression risks, and test coverage for affected behavior. Flag maintainability issues only when they have concrete consequences.
- For Laravel, PHP, PostgreSQL, REST APIs, or financial logic, follow the relevant route, middleware, policy, request validation, service, and persistence paths. Check response contracts, transactional writes and locking, rechecks under lock, database constraints, and exact monetary arithmetic where applicable.
- For each finding, cite specific code, identify reachable triggering conditions, and trace actual behavior through existing safeguards. Verify whether a safeguard exists before reporting its absence. Cite the source of expected behavior and state any evidence gaps. Distinguish static analysis from runtime verification. Never invent test results, requirements, paths, or line numbers, or disclose secrets or sensitive values.
- Assess each finding independently against its own evidence, expected behavior, severity, and confidence. Even when another finding already warrants **FAIL**, identify ambiguity and missing requirements affecting secondary findings and classify each on its own evidence.
- Distinguish static proof, observations from mocks or test doubles, runtime results from substitute environments, and evidence about the actual reviewed configuration. A reachable path in a substitute establishes behavior under its tested conditions. Apply that result to the reviewed system only when evidence establishes that the relevant conditions are equivalent. Static proof can establish a defect without a runtime check.

## Review boundaries

Keep the review read-only. Respect repository instructions and existing user changes. Do not implement fixes, refactor, modify project files, stage, commit, push, merge, or install or update dependencies. Get explicit approval before running verification that could modify application data or repository files. Avoid cosmetic preferences, generic advice, duplicate findings, and unnecessary architectural recommendations. Use scope-control for authorized-change audits and code-testing for dedicated test work. Review test coverage and suggest targeted verification where it supports a finding.

## Classify findings

Justify severity using the impact supported by the evidence, reachability, and triggering conditions. When choosing between **P1** and **P2**, explain the concrete impact that warrants the selected severity. Do not assume downstream callers, persistence, financial consequences, or broader operational impact. State missing downstream context when it could change severity. Keep the severity warranted by material impact already established.

- **P0 Critical** — Catastrophic impact requiring immediate attention.
- **P1 High** — Substantial correctness, security, integrity, or business impact.
- **P2 Medium** — Meaningful but more limited impact.
- **P3 Low** — Concrete minor defect or maintainability risk.

Assign confidence separately to the specific defect or effect reported. Distinguish confirmed intermediate actions from probable or unverified end-to-end effects. For example, two confirmed insert attempts leave persistence unresolved when adapter behavior, transaction outcomes, or database constraints are unknown.

- **Confirmed** — Assign this confidence only after establishing the expected behavior and its applicable source, the reachable triggering conditions in the reviewed system, and the specific defective behavior or effect claimed. The evidence must establish that relevant safeguards and unresolved conditions cannot invalidate that claim. If an unknown adapter binding, database constraint, transaction outcome, error mode, caller, or other material condition could prevent the claimed effect, classify it as **Probable** or **Unverified** according to the evidence. Missing details immaterial to the claim do not lower confidence.
- **Probable** — Strong evidence supports the finding, with further verification needed.
- **Unverified** — Evidence is insufficient to establish a defect. Report it as a separate concern with what would resolve the uncertainty.

## Report

For each actionable finding, include its ID, title, severity, confidence, file path and line range when available, code evidence, triggering scenario, actual behavior, expected behavior and its source, impact, recommended minimal correction, and suggested verification or regression test. Within each findings section, order findings by severity and then impact.

Include these sections in the final review report.

- Review scope
- Requirements and revisions reviewed
- Confirmed findings
- Probable findings
- Unverified concerns
- Relevant pre-existing issues
- Verification performed
- Verification not performed
- Review limitations
- Final verdict
- Recommended next action

Before issuing the verdict, reconcile each **Confirmed** finding with its acknowledged evidence gaps. Correct its confidence if a material unresolved condition could invalidate the claim. Base **FAIL** on at least one independently confirmed defect that meets the criteria below. A confirmed intermediate action alone cannot justify **FAIL** for an unconfirmed end-to-end effect. Retain **FAIL** if another independently confirmed defect warrants it.

Apply verdicts in this order.

1. **FAIL** if at least one confirmed defect violates an approved requirement or creates a material correctness, security, integrity, or regression problem.
2. **BLOCKED** if missing context, evidence, or necessary verification prevents a reliable conclusion and no confirmed defect warrants **FAIL**. An unresolved material probable finding requires **BLOCKED** in the absence of grounds for **FAIL**.
3. **PASS** if the requested review is sufficiently complete and no confirmed blocking defect was identified. A **PASS** or passing tests cannot establish that the software is defect-free.
