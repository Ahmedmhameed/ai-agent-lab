# AGENTS.md

## 1. Project overview

Workspace Subscription Management is a small academic REST API project covering members, subscription plans, subscriptions, payments, freezing, and automatic renewal.

Keep temporary project progress, including the current phase and next steps, in `PROJECT_CONTEXT.md`.

## 2. Technology stack

- PHP 8.4
- Laravel 13
- PostgreSQL

## 3. Source of truth

- Use `PROJECT_CONTEXT.md` and approved requirements to determine expected behavior.
- Treat draft plans as proposals pending explicit approval.
- Preserve the documented rule that subscriptions must not renew while previous debts remain unpaid.
- Ask for clarification when business requirements are ambiguous. Do not invent requirements.
- Report conflicting documentation and ask for clarification before implementing affected behavior.

## 4. Development workflow

- Read the relevant project documentation before implementation.
- Plan complex changes before implementing them.
- Save approved implementation plans under `docs/plans/` before coding.
- Update affected documentation as part of implementation.
- Review the diff and run checks relevant to the approved change.

## 5. Scope control

- Implement only explicitly approved tasks.
- Do not modify unrelated files or perform unrequested refactoring.
- Report unrelated issues without fixing them.
- Do not add or update dependencies without approval.

## 6. Coding standards

- Follow Laravel conventions and the project's existing style.
- Use clear names and keep changes simple. Do not introduce unnecessary abstractions.
- Represent and calculate monetary amounts exactly, using integer minor units or exact decimal arithmetic. Avoid floating-point arithmetic for money.

## 7. Database integrity

- Enforce documented data invariants with appropriate PostgreSQL constraints.
- Use transactions for related writes that must succeed or fail together.
- Protect financial operations and concurrent state transitions with appropriate transactions and locking. Recheck the state and business rules under the lock before writing.

## 8. Testing requirements

- Run relevant tests for changed behavior using an isolated test database when database access is needed.
- Run the full test suite when changing critical or shared business logic.
- Never run tests against production databases.
- Never remove or weaken tests to hide failures.
- Never claim unexecuted tests have passed.

## 9. Security requirements

- Validate API inputs and enforce the documented access rules.
- Never expose secrets in code, logs, fixtures, or reports.

## 10. Git rules

- Do not commit, push, merge, or delete branches without explicit approval.

## 11. Definition of done

- Confirm the change satisfies the approved requirements and stays within scope.
- Report modified files, executed checks, results, and remaining risks. Identify checks that were skipped or blocked.
