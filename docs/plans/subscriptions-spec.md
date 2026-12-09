Status: Approved (approved by the project owner)

# Subscriptions feature — Workspace Subscription Management API

## Summary

A subscription links a member to a subscription plan from a start date, and records the plan's price and billing interval when it is created. It is `active`, `frozen`, or `cancelled`. Each billed period creates a debt, staff record payments against debts, and a daily billing run renews active subscriptions. Subscriptions must not renew while previous debts remain unpaid. By the owner's decision, any unpaid debt of a member blocks renewal of every subscription of that member.

"Owner decision" below refers to the project owner's approved decisions for this spec.

**Stated consequence:** a subscription that is blocked stays `active` and is not billed for the periods it missed.

## In scope and out of scope

**In scope**

- Creating, listing, showing, freezing, resuming, and cancelling subscriptions.
- Debts, payments, and listing a member's debts.
- The daily billing run.
- Protecting all routes below with `auth:sanctum`.

**Out of scope**

- Future start dates.
- Changing a subscription's plan.
- Reactivating a cancelled subscription.
- Editing or deleting debts or payments.
- Billing skipped or frozen periods retroactively.
- Time limits on a freeze, extending an expiry date, and restoring paid time.
- Everything proposed in the [freezing draft](subscription-freezing.md). None of it is adopted.
- Member login and self-service, currencies other than USD, and more than one workspace.

## Requirements

### Common definitions

- **Routes:** the eight routes in FR-01, FR-04, FR-05, FR-06, FR-07, FR-08, FR-09, and FR-11. All require `auth:sanctum`.
- **Subscription body:** Laravel API resource JSON, with the subscription under `data`, containing `id`, `member_id`, `plan_id`, `start_date`, `price` (integer cents), `currency` (always `"USD"`), `billing_interval_months`, `status`, `created_at`, and `updated_at`.
- **Debt body:** `id`, `member_id`, `subscription_id`, `amount` (integer cents), `currency`, `amount_owed` (integer cents still owed, 0 when paid), `due_date`, `period_start`, `period_end`, `status` (`unpaid` or `paid`), `created_at`, and `updated_at`. `due_date` equals `period_start`, the first day of the period. `period_end` is excluded from the period.
- **Payment body:** Laravel API resource JSON, with the payment under `data`, containing `id`, `subscription_id`, `amount` (integer cents), `currency`, `created_at`, and `updated_at`.
- **Paginated collection:** `data`, `links`, `meta`, ordered by `id` ascending, 15 per page. The caller cannot change the page size.
- **Validation error body:** Laravel's standard JSON, with `message` and `errors` keyed by field.
- **Not-found, unauthenticated, and conflict bodies:** Laravel's standard JSON, with `message`.
- **Today** and all billing dates are calendar dates in the `Asia/Gaza` time zone.
- **Billing date:** the start date, and then every billing interval after it, on the day of month of the start date. In a month shorter than that day, it is the last day of that month, and later billing dates return to the original day.

### Field validation

| Field | Route | Rule |
|---|---|---|
| `member_id` | Create | Required. An existing, active member. |
| `plan_id` | Create | Required. An existing, active plan. |
| `start_date` | Create | Required. A date in `YYYY-MM-DD` format that is today or earlier. A date before year 0001 is rejected, because PostgreSQL has no year 0. |
| `amount` | Payment | Required. An integer number of cents, at least 1, and no greater than the total unpaid amount of all of the member's debts. |
| `status`, `price`, `currency`, `billing_interval_months` | Create | Set only by the system. Sending any of them, with any value, is a validation error. |

In a JSON body, `member_id`, `plan_id`, and `amount` must be JSON integers: a string or a float returns `422`. In a form-encoded or `multipart/form-data` body, digit strings are accepted.

### Functional requirements

| ID | Route and input | Status and body | Stored-state change |
|---|---|---|---|
| FR-01 Create | `POST /api/subscriptions` with valid `member_id`, `plan_id`, `start_date`, for a member with no `active` or `frozen` subscription | `201`, subscription body | In one transaction, one `active` subscription is added with the plan's current price and billing interval, and one `unpaid` debt for its first period, with the subscription's price as its amount. This also applies when the member has unpaid debts. |
| FR-02 Create, invalid | `POST /api/subscriptions` with input that breaks a field rule, including an inactive member, an inactive plan, an unknown `member_id` or `plan_id`, or a future `start_date` | `422`, validation error body, keyed by the field | None |
| FR-03 Create, conflict | `POST /api/subscriptions` with otherwise valid input, for a member that already has an `active` or `frozen` subscription | `409`, conflict body | None |
| FR-04 List | `GET /api/subscriptions`, with optional `page` | `200`, paginated collection of subscription bodies, in all states | None |
| FR-05 Show | `GET /api/subscriptions/{subscription}` | `200`, subscription body | None |
| FR-06 Freeze | `POST /api/subscriptions/{subscription}/freeze` for an `active` subscription, with or without unpaid debts | `200`, subscription body with `status` `frozen` | `status` becomes `frozen`, until staff resume or cancel it. No debt changes. Other states: FR-20. |
| FR-07 Resume | `POST /api/subscriptions/{subscription}/resume` for a `frozen` subscription, at any time, with or without unpaid debts | `200`, subscription body with `status` `active` | `status` becomes `active`. The start date and billing day are unchanged. No debt is created by the request, the frozen period is not billed, and no time is extended or restored. Other states: FR-20. |
| FR-08 Cancel | `POST /api/subscriptions/{subscription}/cancel` for an `active` or `frozen` subscription | `200`, subscription body with `status` `cancelled` | `status` becomes `cancelled`, permanently. The subscription and its debts and payments are kept. |
| FR-09 Record payment | `POST /api/subscriptions/{subscription}/payments` with a valid `amount`, for a subscription in any state | `201`, payment body | In one transaction, one payment is added and applied to all of the member's unpaid debts, across the member's subscriptions, oldest first: the earliest `due_date`, then the lowest `id`. This includes debts of cancelled subscriptions, and the payment can be recorded through a cancelled subscription. A fully covered debt becomes `paid`. A partly covered debt stays `unpaid` with the rest still owed. No subscription status changes. |
| FR-10 Payment, invalid | `POST /api/subscriptions/{subscription}/payments` with an invalid `amount`, including more than the total unpaid amount | `422`, validation error body, keyed by `amount` | None |
| FR-11 Member debts | `GET /api/members/{member}/debts`, with optional `page`, for an existing member, active or inactive | `200`, paginated collection of the member's debt bodies, `paid` and `unpaid`, across all of the member's subscriptions | None |
| FR-20 Invalid action | `POST /api/subscriptions/{subscription}/freeze` on a `frozen` or `cancelled` subscription, or `POST /api/subscriptions/{subscription}/resume` on an `active` or `cancelled` one | `409`, body containing only `message` | None |
| FR-21 Repeated cancel | `POST /api/subscriptions/{subscription}/cancel` for a `cancelled` subscription | `200`, subscription body with `status` `cancelled` | None |
| FR-12 Not found | `GET /api/subscriptions/{subscription}`, `POST /api/subscriptions/{subscription}/freeze`, `POST /api/subscriptions/{subscription}/resume`, `POST /api/subscriptions/{subscription}/cancel`, `POST /api/subscriptions/{subscription}/payments`, or `GET /api/members/{member}/debts`, for an unknown subscription or member | `404`, not-found body | None |
| FR-13 Unauthenticated | `POST /api/subscriptions`, `GET /api/subscriptions`, `GET /api/subscriptions/{subscription}`, `POST /api/subscriptions/{subscription}/freeze`, `POST /api/subscriptions/{subscription}/resume`, `POST /api/subscriptions/{subscription}/cancel`, `POST /api/subscriptions/{subscription}/payments`, or `GET /api/members/{member}/debts`, without a valid token | `401`, unauthenticated body | None |

### Daily billing run

This is a scheduled job, not a route. A debt is created by the billing run on the first day of its period, and never before its period begins. The one exception to "by the run" is the first period's debt, which is created with the subscription (FR-01).

| ID | Schedule | Response | Condition | Stored-state change |
|---|---|---|---|---|
| FR-14 Schedule | Daily at 00:05 `Asia/Gaza` | returns no response | The one daily billing job runs | Only the debts that FR-15 to FR-19 describe are added. |
| FR-15 Renewal | Daily at 00:05 `Asia/Gaza` | returns no response | A period of an `active` subscription starts today and its member has no unpaid debt | One `unpaid` debt is added for that period, with the subscription's recorded price as its amount. |
| FR-16 Blocked | Daily at 00:05 `Asia/Gaza` | returns no response | The member has any unpaid debt, on any subscription | None |
| FR-17 Not billable | Daily at 00:05 `Asia/Gaza` | returns no response | The subscription is `frozen` or `cancelled` | None |
| FR-18 After a block or resume | Daily at 00:05 `Asia/Gaza` | returns no response | A block was lifted, a subscription was resumed, or the start date was in the past | The next debt is for the next period to start, added by the run on its first day. No skipped or partly elapsed period is billed. A block or freeze in effect at any time from the 00:05 run on a period's first day until the period ends excludes that period, if it is not already billed. This does not apply to the first period, which is billed at creation (FR-01). |
| FR-19 Missed runs and repeats | Daily at 00:05 `Asia/Gaza` | returns no response | The run on a period's first day was missed or failed, or the job runs again | The next run adds the debt for a missed period, even though the period has begun, if neither a block nor a freeze excludes it. When two or more periods were missed, only the latest one is billed. A block or freeze in effect at any time from the 00:05 run on a period's first day until the period ends excludes that period, if it is not already billed. This does not apply to the first period, which is billed at creation (FR-01). A period is billed at most once per subscription. Each failure is logged. |

### Input handling

The [members](members-spec.md) rules apply to these routes, in the same way as for [plans](plans-spec.md).

| Members rule | Meaning here |
|---|---|
| BR-10, BR-11 (control characters, invalid UTF-8) | Input fields reject both with `422`. |
| BR-12 (undecodable and non-object JSON bodies) | Applies. Invalid UTF-8 is keyed by the field it appears in, for the fields in "Field validation", and by `body` otherwise. An empty body is accepted. |
| BR-13 (content types) | Applies unchanged. |
| BR-14 (email checks) | No effect, as there is no email field. |
| BR-15 (malformed body for an unknown record) | A malformed body sent for an unknown subscription or member returns `404`. |
| BR-18 (spaces-only optional value) | No effect, as there is no optional text field. |

## Business rules

| ID | Rule | Source |
|---|---|---|
| BR-01 | Subscriptions must not renew while previous debts remain unpaid. No plan setting may override this. | `AGENTS.md` §3; `PROJECT_CONTEXT.md`, "Business rule"; plans BR-02 |
| BR-02 | A debt is previous and unpaid if it was created before the renewal and is unpaid. | Owner decision |
| BR-03 | The debt rule applies across all of a member's subscriptions: any unpaid debt of the member blocks renewal of every subscription of that member. | Owner decision |
| BR-04 | A member with unpaid debts can get a new subscription. Its renewal is blocked until the debts are paid. | Owner decision |
| BR-05 | A subscription records the plan's price and billing interval when it is created, and keeps them. | Owner decision; plans BR-08, BR-09 |
| BR-06 | The billing day is the day of the start date and does not change, including after a freeze. A shorter month bills on its last day: a subscription billed on the 31st bills on 28 February and then on 31 March. | Owner decision; plans BR-06 |
| BR-07 | The first period's debt is created when the subscription is created. | Owner decision |
| BR-08 | Money is integer cents in USD. | Owner decision; plans BR-05 |
| BR-09 | A subscription cannot be created for an inactive member or on an inactive plan. | Owner decision; members BR-08 |
| BR-10 | A member has at most one `active` or `frozen` subscription at a time. | Owner decision |
| BR-11 | The states are `active`, `frozen`, and `cancelled`. A cancelled subscription cannot be reactivated. | Owner decision |
| BR-12 | A debt records the member, the subscription, an amount in cents, a due date, a status (`unpaid` or `paid`), and the period it covers. | Owner decision |
| BR-13 | Staff record payments. A payment is applied to the member's unpaid debts oldest first: the earliest `due_date`, then the lowest `id`. Partial payments are allowed. A payment cannot exceed the total unpaid amount. Debts of a cancelled subscription can be paid. | Owner decision |
| BR-14 | Debts and payments cannot be edited or deleted by a caller. Their only change is a debt becoming paid through payments. | Owner decision |
| BR-15 | A frozen subscription is not billed or renewed. Payments can still be recorded against existing debts. A freeze has no time limit. | Owner decision |
| BR-16 | Existing subscriptions of a deactivated plan continue and renew at their recorded price, subject to the debt rule. | Plans BR-11 |
| BR-17 | Deactivating a member keeps its subscriptions and debts, and blocks only new subscriptions. | Members BR-07, BR-08 |
| BR-18 | Only staff, with a Sanctum token, may use these routes, including freeze and resume, the same as for members and plans. | Owner decision; members BR-04, BR-09; plans BR-12, BR-13 |
| BR-19 | A debt is created by the billing run on the first day of its period. After a block or a missed run, the debt for a period is created by the next run on or after that day, never before the period begins. A block or freeze in effect at any time from the 00:05 run on a period's first day until the period ends excludes that period, if it is not already billed. This does not apply to the first period, which is billed at creation (FR-01). When two or more periods were missed, only the latest one is billed. | Owner decision |

## Stated consequences

- A subscription that is blocked stays `active` and is not billed for the periods it missed.

## Project constraints

These come from `AGENTS.md`.

- Monetary amounts are represented and calculated exactly, never with floating point (§6).
- PostgreSQL constraints enforce the documented invariants, including one `active` or `frozen` subscription per member and one debt per subscription period (§7).
- Related writes use transactions. Creation, payments, state changes, and renewal are protected by locking, with rules rechecked under the lock (§7).
- API inputs are validated and the documented access rules are enforced (§9).

## Related documents

- [Members spec](members-spec.md) (approved).
- [Plans spec](plans-spec.md) (approved).
- [Subscription freezing](subscription-freezing.md) (draft, not approved, not adopted).

## Acceptance criteria

| ID | Criterion | Covers |
|---|---|---|
| AC-01 | A valid create returns `201`, adds one `active` subscription with the plan's current price and interval, and one `unpaid` debt for the first period. It succeeds with a start date of today or in the past, and when the member has unpaid debts. | FR-01, BR-04, BR-05, BR-07 |
| AC-02 | Create returns `422` and writes nothing for a missing field, an inactive or unknown member or plan, a future start date, or a system-set field. | FR-02, BR-09 |
| AC-03 | Create returns `409` and writes nothing when the member has an `active` or `frozen` subscription. It succeeds when the member's only subscriptions are `cancelled`. Two concurrent creates for one member add only one subscription. | FR-03, BR-10 |
| AC-04 | List returns all states, paginated 15 per page and ordered by `id`. Show returns the stored values. | FR-04, FR-05 |
| AC-05 | Freezing an `active` subscription, with or without debts, and resuming a `frozen` one return `200`, change the status, and create or change no debt. The billing day is unchanged after resume. | FR-06, FR-07, BR-06, BR-15 |
| AC-06 | Cancelling an `active` or `frozen` subscription returns `200` with `status` `cancelled` and keeps the subscription, debts, and payments. Cancelling again returns `200` and changes nothing. No route makes it `active` or `frozen` again. | FR-08, FR-21, BR-11 |
| AC-07 | A payment pays the member's unpaid debts in order of `due_date`, then `id`, across subscriptions. A partial payment leaves the debt `unpaid`, and `amount_owed` shows the rest. A payment of 1 cent is accepted, including through a cancelled subscription. | FR-09, BR-13 |
| AC-08 | A payment below 1, or above the member's total unpaid amount, including when nothing is unpaid, returns `422` and writes nothing. Concurrent payments never apply more than is owed. | FR-10, BR-13 |
| AC-09 | A payment can be recorded while a subscription is `frozen`, and it stays `frozen`. | FR-09, BR-15 |
| AC-10 | The member debts route returns only that member's debts, from all their subscriptions, each with `amount_owed`, `period_start`, `period_end`, and a `due_date` equal to `period_start`. | FR-11 |
| AC-11 | Unknown records return `404`, and missing or invalid tokens return `401`. Neither changes anything. | FR-12, FR-13, BR-18 |
| AC-12 | The billing job is scheduled daily at 00:05 `Asia/Gaza`. | FR-14 |
| AC-13 | A due, `active` subscription whose member has no unpaid debt gets exactly one new debt at its recorded price, even after the plan changes or is deactivated, or the member is deactivated. | FR-15, BR-05, BR-16, BR-17 |
| AC-14 | No debt is created while the member has any unpaid or partly paid debt, including one from another, cancelled subscription. | FR-16, BR-01, BR-02, BR-03 |
| AC-15 | The job creates no debt for a `frozen` or `cancelled` subscription. | FR-17, BR-15 |
| AC-16 | After a block, a resume, or a past start date, the next run creates nothing for a partly elapsed period. The run on the next billing date creates one debt, and none exists before that date. A block or freeze in effect at any time from the 00:05 run on a period's first day until the period ends excludes that period, if it is not already billed. This does not apply to the first period, which is billed at creation (FR-01). | FR-18, BR-19 |
| AC-17 | Running the job twice, or concurrently, bills no period twice. When the run on a billing date is missed, the next run creates that debt. A missed run does not cause a blocked or frozen period to be billed. A failure is logged. After two or more missed periods, only the latest is billed, and later runs do not bill the earlier ones. | FR-19, BR-19 |
| AC-18 | A subscription starting on 31 January that bills monthly has billing dates of 28 February, or 29 in a leap year, and then 31 March. | BR-06 |
| AC-19 | Input is handled as in "Input handling" and "Field validation", including a `start_date` not in `YYYY-MM-DD` format, and a rejected request changes nothing. | FR-02, FR-10 |
| AC-20 | Freezing a `frozen` or `cancelled` subscription, or resuming an `active` or `cancelled` one, returns `409` with only `message` and changes nothing. | FR-20 |
