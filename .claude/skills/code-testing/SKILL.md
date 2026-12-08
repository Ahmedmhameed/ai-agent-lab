---
name: code-testing
description: Plan, implement authorized tests, and execute software tests with evidence-based results. Use for test plans, targeted and regression runs, failure diagnosis, and verification of fixes or required behavior.
---

# Code Testing

Use this skill for test planning, authorized test changes, execution, and verification. Scope-control audits approved change boundaries and preserves existing work. Project-code-review assesses defects through read-only review.

## Establish context

- Identify the approved task, testing scope, acceptance criteria, repository instructions, and whether authorization covers planning, execution, or test edits. Inspect relevant existing tests, framework and runner commands, and environment and dependency requirements.
- Use approved requirements and established behavior as evidence. Treat educational drafts and unapproved plans as context. Ask for clarification if a missing requirement prevents reliable testing.

## Verify isolation before execution

- Before running tests that can write data, verify the configuration the runner and application will actually use. Verify isolation of every applicable database, cache, queue and worker, storage location, and external service, including setup, teardown, and resets. A test-like name or configuration filename alone is insufficient.
- For Laravel, check effective environment and connection settings, cached configuration, PHPUnit or Pest settings and overrides, and the targets and effects of database reset mechanisms.
- Keep credentials and sensitive configuration out of commands or output that expose them. Never access or modify real application or production data, or run destructive commands against an unverified target. If required isolation cannot be established, stop the affected execution and report **BLOCKED** unless an independent confirmed issue warrants **FAIL** under the rules below.
- Obtain applicable authorization before changing environment files or system configuration, installing dependencies, or starting external services.

## Plan and implement tests

- Derive cases from approved requirements, existing behavior, and risks introduced by the task. Choose unit, feature, integration, concurrency, or regression tests as appropriate. Define the expected outcome and its source before execution.
- Cover applicable success paths, invalid inputs, boundaries, authentication and authorization, invalid transitions, data integrity, financial precision, rollback, idempotency, concurrent operations, and affected existing behavior. Prefer distinct cases and assertions tied to the required behavior.
- Create or modify tests only when authorized. Use the existing framework and conventions, deterministic fixtures, and explicit inputs. Assert observable behavior and invariants. For APIs, check relevant response contracts, persisted state, and required absence of side effects. For money, use exact monetary representations and assert the actual monetary decision or state change.
- For concurrency, use independent execution contexts or database connections as appropriate. Establish real overlap with deterministic synchronization where possible, then verify final state and invariants. Sequential calls cannot verify concurrent behavior.
- Label results from test doubles as simulated. Apply SQLite observations to PostgreSQL-specific behavior only when the relevant semantics are demonstrably equivalent.

## Preserve test integrity

Preserve unrelated tests and user changes. Never make tests pass by silently deleting tests, weakening assertions, changing expectations without an approved requirement, skipping or disabling required coverage, suppressing meaningful errors, or changing fixtures to avoid the trigger. If a test is incorrect, establish the test defect and justify the expected behavior from applicable evidence before seeking or using authorization to edit it. Keep production code within its separately approved scope and report only actual results.

Missing, skipped, undiscovered, or incomplete required coverage is a verification gap and by itself establishes no integrity violation. Confirm a test-integrity violation only with evidence of an applicable integrity rule and a concrete breach, such as unauthorized weakening, disabling, suppression, concealment, fabricated results, or another demonstrated prohibited action. An openly reported pre-existing skip warrants **BLOCKED** if it prevents required verification and no independent confirmed violation warrants **FAIL**. A demonstrated breach can warrant **FAIL** even when the runner exits successfully. Evidence of the breach can suffice without proof of malicious intent or a historical diff.

## Execute and investigate

- Run the smallest sufficient initial test set. Run broader regression tests when required by repository instructions, affected shared logic, critical business behavior, or regression risk. Verify that required tests were discovered and executed. A successful exit alone is insufficient if required coverage was skipped or missing.
- Record exact commands, relevant effective environment and database engine, exit codes, passed, failed, skipped, incomplete, and not-run results where available, plus relevant error evidence and limitations. Redact secrets. Distinguish static inspection from execution and leave unexecuted checks explicitly unverified.
- For flaky behavior, rerun only to test a specific hypothesis or measure variability. Record the number of attempts and every relevant outcome.
- Classify failures as application defects, test defects, environment failures, fixture failures, requirement ambiguity, or unresolved failures. Record the trigger, actual outcome, expected outcome and source, and supporting evidence. Distinguish established causes from suspected ones. A test failure alone cannot establish an application defect, and an environment or fixture failure leaves application correctness unresolved. Recommend the smallest appropriate correction or follow-up check. Implement application fixes only with separate authorization.
- Before confirming an application behavior violation, establish the applicable approved requirement, triggering conditions and preconditions, actual observed behavior, and evidence linking that behavior to the reviewed application. Distinguish direct application execution from replayed captures, recorded outputs, mocks, test doubles, and substitute environments. A mismatch in a replay or simulation is evidence about its tested conditions. Attribute it to the application only when the evidence supports that link. If missing provenance, preconditions, or other material evidence could invalidate attribution, leave the violation unresolved and use **BLOCKED** when required verification remains incomplete and no independent confirmed violation warrants **FAIL**. A precise implementation cause is unnecessary when the requirement, valid conditions, and application behavior are established. Assess each flaky or intermittent outcome on its own evidence.

## Report and conclude

Report testing scope, requirements and acceptance criteria, effective environment and isolation evidence, plan and coverage, test files created or modified, commands and execution results, failure analysis, regression verification, skipped or incomplete or not-run tests, evidence and limitations, final verdict, and recommended next action.

Before deciding the verdict, reconcile each proposed confirmed violation with its evidence gaps. Distinguish incomplete verification from demonstrated application or test-integrity violations. Use **FAIL** only when at least one violation is independently established, even if other checks are skipped, incomplete, or unresolved. Otherwise, use **BLOCKED** for material unresolved verification gaps.

Keep raw execution outcomes separate from the verification verdict. Apply this precedence.

1. **FAIL** when evidence establishes a violation of required application behavior or a test-integrity violation.
2. **BLOCKED** when missing requirements, an unsafe or unavailable environment, incomplete required execution, or unresolved failures prevent reliable verification and no independent confirmed issue warrants **FAIL**.
3. **PASS** when required verification is sufficiently complete, required tests executed successfully, and no confirmed blocking issue or material unresolved verification gap remains. Passing tests do not establish that the software is defect-free.
