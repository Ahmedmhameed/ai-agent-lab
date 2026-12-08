# Subscription freezing for Workspace Subscription Management

Educational draft — not approved for implementation.

## Review changes

| Finding | How the plan addresses it |
|---|---|
| P01 — Single workspace | Staff authorization applies to one workspace. Cross-workspace assumptions and tests were removed. |
| P02 — Member access | Access means subscription eligibility to use the workspace. The subscription’s effective state determines that eligibility. |
| P03 — Payments while frozen | Payments can be recorded during a freeze, including payments toward previous debts. Automatic renewal is blocked while frozen. |
| P04 — Renewal timing | The freeze and debt checks are defined here. Renewal timing and the effect of payments recorded during a freeze remain open for the payment and renewal specification. |
| P05 — Concurrency tests | Independent workers use committed, isolated PostgreSQL test data. A coordinator verifies that both operations are waiting on locks before releasing them. |

## 1. Objective

Allow authorized staff to freeze an active subscription and resume it later. Resuming restores exactly the unused duration at the moment of freezing, measured to the second.

## 2. Scope

Add staff-only freeze and resume actions to the planned Laravel REST API. Store the freeze on the existing subscription record in PostgreSQL. Use the effective subscription state to determine eligibility to use the workspace and define how the future payment and automatic renewal workflows handle frozen subscriptions.

## 3. Business rules

- Only authorized staff may freeze or resume a subscription.
- A subscription can be frozen only while active and strictly before its expiration timestamp. It is expired at that timestamp.
- A frozen subscription stays frozen until staff resume it, even if its original expiration passes. There is no maximum freeze duration or limit on how many times an eligible subscription can be frozen.
- A frozen subscription is ineligible to use the workspace and cannot automatically renew.
- Payments may be recorded during a freeze, including payments toward previous debts. Recording a payment leaves the freeze in place.
- Unpaid previous debts block renewal. They do not block freeze or resume.
- Resuming restores the unused duration captured at freeze. The elapsed time while frozen does not consume that duration.

## 4. Assumptions

- The system serves one workspace. The freeze and resume endpoints use the project’s staff authorization mechanism once it is available.
- PHP 8.4, Laravel 13, and PostgreSQL are the planned stack. The Laravel application has yet to be initialized.
- Subscription timestamps use UTC and one-second precision. After acquiring the subscription row lock, each action captures the current time once at that precision and uses it for both validation and timestamp calculation.

## 5. Proposed database changes

Add one nullable frozen_at column to subscriptions, with a default of NULL. Use PostgreSQL timestamptz(0) for frozen_at and expires_at. Add a check constraint requiring frozen_at < expires_at whenever frozen_at is set.

On freeze, set frozen_at and leave expires_at in place. On resume, calculate the unused duration as expires_at - frozen_at, set expires_at to the resume time plus that duration, and clear frozen_at in the same transaction.

## 6. Subscription state transitions

Derive effective state by checking frozen_at first. A subscription with frozen_at set is frozen. Otherwise, it is active before expires_at and expired at or after expires_at.

| Effective state | Freeze | Resume | Eligible to use the workspace |
|---|---|---|---|
| Active | Set frozen_at and transition to frozen | 409 Conflict | Yes |
| Frozen | 409 Conflict | Restore unused duration, clear frozen_at, and transition to active | No |
| Expired | 409 Conflict | 409 Conflict | No |

## 7. API endpoints

- POST /api/subscriptions/{subscription}/freeze
- POST /api/subscriptions/{subscription}/resume

Both endpoints require staff authorization and accept an empty request body. On success, return 200 OK with id, status, expires_at, and frozen_at. Serialize timestamps in UTC. While frozen, expires_at shows the original expiration used to calculate unused time. After resume, expires_at shows the recalculated expiration and frozen_at is null.

| Response | Condition |
|---|---|
| 401 Unauthorized | The caller is unauthenticated. |
| 403 Forbidden | The caller lacks staff permission. |
| 404 Not Found | An authorized caller requests an unknown subscription. |
| 409 Conflict | The transition is invalid. Return the code invalid_subscription_transition and a message identifying the action and current state. |

## 8. Implementation steps

1. Once the Laravel baseline exists, add the migration, database constraint, and timestamp casts. Define effective state on the subscription model and use it for API responses and workspace eligibility.
2. Add the two staff-only routes. For each action, start a transaction, lock the subscription row with SELECT ... FOR UPDATE, capture the current time, validate the transition, and save the result. Return success after commit.
3. Require the future payment workflow to accept records for frozen subscriptions, including debt payments, and preserve the freeze. The payment and renewal specification will define allocation and any effects on renewal or subscription dates.
4. Require the future automatic renewal workflow to acquire the same subscription row lock and recheck frozen_at and unpaid debt before applying renewal. Skip a subscription if either condition blocks renewal, even if a worker selected it earlier. Coordinate payment-driven debt updates with the renewal check so it uses a consistent view of the debt.

## 9. Edge cases and risks

- A freeze request exactly at expiration returns 409. A successful freeze one second before expiration preserves one second.
- Resume restores the captured duration even if the freeze outlasted the original expiration. Across repeated cycles, only time spent active consumes the remaining duration.
- Concurrent actions validate against the state they read after acquiring the lock. Two simultaneous freeze requests produce one success and one conflict. A retry after a lost success response can also return a conflict.
- Renewal candidates can become stale between selection and processing. The renewal worker must recheck the freeze and debt conditions under the row lock before applying renewal.

## 10. Automated testing strategy

- Use Laravel feature tests with a controlled UTC clock. Verify successful freeze and resume, every invalid state and action combination, HTTP status codes and bodies, persisted timestamps, and the PostgreSQL check constraint.
- Cover expiration equality, one second remaining, resume after the original expiration, repeated freeze cycles, and eligibility before, during, and after a freeze. Verify that unpaid debt does not prevent freeze or resume.
- Verify responses for unauthenticated callers, callers without staff permission, and unknown subscriptions.
- Use an isolated PostgreSQL test database for concurrency tests. Create a unique committed fixture per test so independent connections can see it. Have a coordinator acquire the subscription row lock, then start two independent workers issuing freeze requests. Use a bounded wait on PostgreSQL lock metadata to confirm that both worker sessions are blocked before releasing the lock. Assert one 200, one 409, and one persisted freeze. Repeat for concurrent resume requests and assert that the expiration is extended exactly once. Use no fixed sleep durations. Clean up committed fixtures after both workers exit.
- When payment and renewal are available, test that a debt payment can be recorded while frozen, that recording the payment preserves the freeze, that renewal skips frozen subscriptions even when debt is paid, and that unpaid debt still blocks renewal after resume. Test a stale renewal candidate by freezing the subscription after selection and before the worker rechecks it.

## 11. Acceptance criteria

- Authorized staff can freeze an active subscription and resume a frozen subscription. All other state and action combinations return 409 without changing the record.
- Resume restores exactly the unused seconds captured at freeze, including after the original expiration has passed.
- Subscription eligibility to use the workspace follows effective state. A frozen subscription is ineligible until resumed.
- The future payment integration can record payments during a freeze, including debt payments. The future renewal integration skips frozen subscriptions and blocks renewal while previous debt remains unpaid.
- Automated boundary and transition tests pass. PostgreSQL concurrency tests demonstrate genuine overlap and verify that each transition is applied only once.

## 12. Out-of-scope features

Multi-tenancy, member accounts, physical access controls, check-ins, a separate access management subsystem, scheduled freezing or resumption, freeze quotas, freeze history, notifications, member self-service, and implementation of the payment and automatic renewal workflows.

## Remaining unresolved business decisions

- Renewal timing after resume. When should automatic renewal next be evaluated? Should an attempt missed during the freeze be skipped or reconsidered?
- Treatment of payments received during a freeze. How should payments be allocated, and what effect, if any, should they have on a later renewal or on subscription dates? Payments toward existing debts are allowed, and staff must still resume the subscription manually.

The future payment and renewal specification will resolve these decisions. The freezing feature can be implemented and tested against the agreed rules independently.
