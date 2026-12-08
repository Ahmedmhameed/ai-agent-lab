Status: Approved (approved by the project owner)

# Subscription plans feature — Workspace Subscription Management API

## Summary

A subscription plan has a name, an optional description, one price in USD cents, and a billing interval in months. The REST API lets staff, authenticated with Sanctum API tokens, create, show, list, update, deactivate, and reactivate plans. Plan records are never removed.

"Owner decision" below refers to the project owner's approved decisions for this spec.

## In scope and out of scope

**In scope**

- Storing subscription plans.
- Create, show one, list with pagination and an optional status filter, update, deactivate, and reactivate.
- Protecting all plan routes with `auth:sanctum`.

**Out of scope**

- Hard delete, or any other removal of plan records.
- A fixed, preloaded set of plans.
- More than one price per plan, other currencies, and a per-plan currency.
- Plan end dates, freezing settings, and usage limits.
- Subscriptions, payments, freezing, and automatic renewal. Decisions the subscriptions spec must apply are in BR-06, BR-08, BR-09, and BR-11.

## Requirements

### Common definitions

- **Plan routes:** `POST /api/plans`, `GET /api/plans`, `GET /api/plans/{plan}`, `PATCH /api/plans/{plan}`, `POST /api/plans/{plan}/deactivate`, and `POST /api/plans/{plan}/reactivate`. All require `auth:sanctum`. FR-01 to FR-09 apply to requests with a valid token.
- **Plan body:** Laravel API resource JSON, with the plan under `data`, containing `id`, `name`, `description`, `price` (integer cents), `currency` (always `"USD"`), `billing_interval_months`, `status`, `created_at`, and `updated_at`.
- **Validation error body:** Laravel's standard JSON, with `message` and `errors` keyed by field.
- **Not-found and unauthenticated bodies:** Laravel's standard JSON, with `message`.

### Field validation

| Field | Rule |
|---|---|
| `name` | Required. 1 to 120 characters. Unique among all plans, active and inactive, ignoring case. Stored with the letter case sent. |
| `description` | Optional. May be null. Maximum 1000 characters. |
| `price` | Required. An integer number of cents from 1 to 10,000,000. Type rules: see below. |
| `billing_interval_months` | Required. An integer from 1 to 12. Type rules: see below. |
| `status` | `active` or `inactive`. Set only by the system: `active` on create, then changed only by deactivate and reactivate. The caller must not send it: a `status` field on create or update, with any value, is a validation error. |
| `currency` | Not stored on a plan. It comes from configuration. The caller must not send it: a `currency` field on create or update, with any value, is a validation error. |

In a JSON body, `price` and `billing_interval_months` must be JSON integers: a string such as `"500"` or a float such as `500.0` returns `422`. In a form-encoded or `multipart/form-data` body, digit strings are accepted.

Text input follows the members conventions (BR-14): ASCII spaces are trimmed from the start and end of `name` and `description`; `name` and `description` reject control characters, including tabs and line breaks, and invalid UTF-8; and a `description` made only of spaces is stored as null.

Case-insensitive name uniqueness, the `name` length, the `price` and `billing_interval_months` ranges, and the allowed `status` values are also enforced by PostgreSQL constraints (`AGENTS.md` §7).

### Functional requirements

| ID | Route and input | Status and body | Stored-state change |
|---|---|---|---|
| FR-01 Create | `POST /api/plans` with valid `name`, `price`, `billing_interval_months`, optional `description`, and no `status` or `currency` field | `201`, plan body for the created plan | One plan row is added, with `status` `active` and an omitted `description` stored as null. |
| FR-02 Create, invalid | `POST /api/plans` with input that breaks a field rule, including any `status` or `currency` field | `422`, validation error body | None |
| FR-03 List | `GET /api/plans`, with optional `page` and optional `status` (`active` or `inactive`) | `200`, Laravel paginated resource collection: `data` (each item with the plan body fields), `links`, `meta`. All plans, or only those with the requested status, ordered by `id` ascending, 15 per page. The caller cannot change the page size. A `status` filter with any other value returns `422`, validation error body. | None |
| FR-04 Show | `GET /api/plans/{plan}` for an existing plan, active or inactive | `200`, plan body | None |
| FR-05 Update | `PATCH /api/plans/{plan}` for an existing plan, active or inactive, with valid fields and no `status` or `currency` field | `200`, plan body with the resulting values | The supplied `name`, `description`, `price`, and `billing_interval_months` are stored. Omitted fields keep their values. A null `description` clears it. `status` never changes. A plan's own name does not count as a duplicate. Existing subscriptions are not changed (BR-08). |
| FR-06 Update, invalid | `PATCH /api/plans/{plan}` for an existing plan with input that breaks a field rule, including any `status` or `currency` field | `422`, validation error body | None |
| FR-07 Deactivate | `POST /api/plans/{plan}/deactivate` for an existing plan, active or inactive | `200`, plan body with `status` `inactive` | An active plan becomes `inactive`. An inactive plan is unchanged. The row and its subscriptions are kept. |
| FR-08 Reactivate | `POST /api/plans/{plan}/reactivate` for an existing plan, active or inactive | `200`, plan body with `status` `active` | An inactive plan becomes `active`. An active plan is unchanged. |
| FR-09 Not found | `GET` or `PATCH /api/plans/{plan}`, or `POST /api/plans/{plan}/deactivate` or `/reactivate`, for an unknown plan | `404`, not-found body | None |
| FR-10 Unauthenticated | Any plan route without a valid token | `401`, unauthenticated body | None |

## Business rules

| ID | Rule | Source |
|---|---|---|
| BR-01 | Subscription plans are a core feature of the REST API. | `PROJECT_CONTEXT.md`, "Core features" |
| BR-02 | Subscriptions must not renew while previous debts remain unpaid. No plan setting may override this. | `PROJECT_CONTEXT.md`, "Business rule" |
| BR-03 | A plan name is unique, ignoring case, across all plans including inactive ones. | Owner decision |
| BR-04 | Each plan has exactly one price, an integer from 1 to 10,000,000 cents. Zero is not allowed. | Owner decision |
| BR-05 | The currency is USD for all plans. It is set in configuration, not per plan. Amounts are returned as integer cents with `"currency": "USD"`. | Owner decision |
| BR-06 | A plan has no end date. A subscription keeps its original billing day. In a month shorter than that day, billing uses the last day of that month, and the next month returns to the original day: a subscription billed on the 31st bills on 28 February and then on 31 March. This is a decision for the subscriptions spec to apply. | Owner decision |
| BR-07 | A plan controls only its price and billing interval. It does not control freezing or usage limits. | Owner decision |
| BR-08 | Changing a plan's price or billing interval affects only new subscriptions. Existing subscriptions keep the price and interval they started with. | Owner decision |
| BR-09 | The subscriptions spec must record the price and billing interval on each subscription when it is created. | Owner decision |
| BR-10 | Plan records are never removed. Deactivating marks a plan inactive and keeps the record. Reactivating restores it. | Owner decision |
| BR-11 | Existing subscriptions of a deactivated plan continue and renew at their original price, subject to BR-02. | Owner decision |
| BR-12 | The API is for staff only, using Sanctum API tokens, the same as members. | Owner decision |
| BR-13 | Any user with a valid token has full access to plans. | Owner decision |
| BR-14 | Status codes, response bodies, input handling, and validation follow the members conventions. [Members](members-spec.md) BR-10 to BR-15 and BR-18 apply, as set out below. | Owner decision |

### Members rules applied to plans

| Members rule | Meaning for plans |
|---|---|
| BR-10, BR-11 (control characters, invalid UTF-8) | `name` and `description` reject both with `422`, on create and update. |
| BR-12 (undecodable and non-object JSON bodies) | Applies to plan routes. Invalid UTF-8 is keyed by the field it appears in, for `name`, `description`, `status`, and `currency`. Any other invalid UTF-8 case is keyed by body. |
| BR-13 (content types) | Applies to plan routes unchanged. |
| BR-14 (email checks) | No effect, as a plan has no email field. |
| BR-15 (malformed body for an unknown record) | A malformed body sent for an unknown plan returns `404`. |
| BR-18 (spaces-only optional value) | A `description` made only of spaces is stored as null. On update, this clears the stored description. |

## Project constraints

These come from `AGENTS.md`.

- Monetary amounts are represented and calculated exactly, never with floating point (§6).
- Documented data invariants are enforced with PostgreSQL constraints (§7).
- Related writes use transactions, and concurrent state changes are protected by locking, with rules rechecked under the lock (§7).
- API inputs are validated and the documented access rules are enforced (§9).

## Related documents

- [Members spec](members-spec.md) (approved).
- [Subscription freezing](subscription-freezing.md) (draft, not approved). Plans do not control freezing (BR-07).

## Acceptance criteria

| ID | Criterion | Covers |
|---|---|---|
| AC-01 | A valid create returns `201` with the plan body, including `"currency": "USD"`, and adds exactly one `active` row. It succeeds with and without `description`. | FR-01, BR-05 |
| AC-02 | Create returns `422` and adds no row when `name`, `price`, or `billing_interval_months` is missing, `name` is longer than 120 characters, `description` is longer than 1000, `price` is below 1, above 10,000,000, or fractional, or `billing_interval_months` is below 1, above 12, or fractional. The boundary values are accepted. | FR-02, BR-04 |
| AC-03 | Creating or updating a plan with another plan's name, in any letter case, returns `422` and changes nothing, including when that other plan is inactive. | FR-02, FR-06, BR-03 |
| AC-04 | Sending a `status` or `currency` field on create or update returns `422` with an error for that field and changes nothing. | FR-02, FR-06 |
| AC-05 | The list returns `200` with `data`, `links`, and `meta`, orders by `id`, and holds 15 plans per page even if the caller asks for another size. Without a filter it includes inactive plans; `status=active` and `status=inactive` return only those; any other value returns `422`. | FR-03 |
| AC-06 | Showing an existing plan returns `200` with its stored values, with `price` as an integer and `currency` `"USD"`. | FR-04, BR-05 |
| AC-07 | A valid partial update returns `200`, changes only the supplied fields and `updated_at`, and accepts the plan's own current name. An invalid update returns `422` and leaves the row unchanged. | FR-05, FR-06 |
| AC-08 | Deactivate returns `200` with `status` `inactive` and keeps the row. Reactivate returns `200` with `status` `active`. Repeating either returns `200` and changes nothing. | FR-07, FR-08, BR-10 |
| AC-09 | Show, update, deactivate, and reactivate return `404` for an unknown plan and change nothing. | FR-09 |
| AC-10 | Each plan route returns `401` with no token or an invalid token and changes nothing. With a valid token of any `users` record it is allowed. | FR-10, BR-12, BR-13 |
| AC-11 | No route removes a plan record. | BR-10 |
| AC-12 | Text and body input is handled as in "Members rules applied to plans", and a rejected request changes nothing. | BR-14 |
| AC-13 | In a JSON body, `"500"` or `500.0` for `price`, and `"1"` or `1.0` for `billing_interval_months`, return `422` and change nothing. In a form-encoded body, digit strings are accepted. | FR-01, FR-02, FR-05, FR-06 |

BR-02, BR-06, BR-08, BR-09, and BR-11 can be tested only once subscriptions, billing, and renewal exist.
