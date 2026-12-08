Status: Approved (approved by the project owner)

# Members feature — Workspace Subscription Management API

## Summary

A member is an individual person with its own record in a `members` table, separate from `users`. The REST API lets staff, authenticated with Sanctum API tokens, create, show, list, update, and deactivate members. The system serves one workspace, and member records are never removed.

"Owner decision" below refers to the project owner's approved decisions for this spec.

## In scope and out of scope

**In scope**

- The `members` table.
- Create, show one, list with pagination, update, and deactivate.
- Protecting all member routes with `auth:sanctum`.

**Out of scope**

- Hard delete, or any other removal of member records.
- Reactivating an inactive member.
- A workspace table.
- Member login and self-service.
- Subscriptions, payments, freezing, and automatic renewal, including the debt rule, which belongs to the subscriptions spec.

## Requirements

### Common definitions

- **Member routes:** the five routes in FR-01, FR-03, FR-04, FR-05, and FR-07. All require `auth:sanctum`. FR-01 to FR-08 apply to requests with a valid token.
- **Member body:** Laravel API resource JSON, with the member under `data`, containing `id`, `name`, `email`, `phone`, `status`, `created_at`, and `updated_at`.
- **Validation error body:** Laravel's standard JSON, with `message` and `errors` keyed by field.
- **Not-found and unauthenticated bodies:** Laravel's standard JSON, with `message`.

### Field validation

| Field | Rule |
|---|---|
| `name` | Required. 1 to 120 characters. |
| `email` | Required. A valid email address. Maximum 254 characters. Unique among all members, active and inactive, ignoring case. Stored lowercased. |
| `phone` | Optional. May be null. Free text, maximum 30 characters. |
| `status` | `active` or `inactive`. Set only by the system: `active` on create, `inactive` on deactivate. The caller must not send it: a `status` field on create or update, with any value, is a validation error. |

Case-insensitive email uniqueness and the allowed `status` values are also enforced by PostgreSQL constraints (`AGENTS.md` §7).

### Functional requirements

| ID | Route and input | Status and body | Stored-state change |
|---|---|---|---|
| FR-01 Create | `POST /api/members` with valid `name`, `email`, and optional `phone`, and no `status` field | `201`, member body for the created member | One `members` row is added, with `email` lowercased, `status` `active`, and an omitted `phone` stored as null. |
| FR-02 Create, invalid | `POST /api/members` with input that breaks a field rule, including any `status` field | `422`, validation error body | None |
| FR-03 List | `GET /api/members`, with optional `page` | `200`, Laravel paginated resource collection: `data`, `links`, `meta`. All members, active and inactive, ordered by `id` ascending, 15 per page. The caller cannot change the page size. | None |
| FR-04 Show | `GET /api/members/{member}` for an existing member | `200`, member body | None |
| FR-05 Update | `PATCH /api/members/{member}` for an existing member with valid fields and no `status` field | `200`, member body with the resulting values | The supplied `name`, `email`, and `phone` are stored, with `email` lowercased. Omitted fields keep their values. `status` never changes. A member's own email does not count as a duplicate. |
| FR-06 Update, invalid | `PATCH /api/members/{member}` for an existing member with input that breaks a field rule, including any `status` field | `422`, validation error body | None |
| FR-07 Deactivate | `POST /api/members/{member}/deactivate` for an existing member, active or inactive | `200`, member body with `status` `inactive` | An active member becomes `inactive`. An inactive member is unchanged. The row, its subscriptions, and its debts are kept. |
| FR-08 Not found | `GET` or `PATCH /api/members/{member}`, or `POST /api/members/{member}/deactivate`, for an unknown member | `404`, not-found body | None |
| FR-09 Unauthenticated | Any member route without a valid token: `POST /api/members`, `GET /api/members`, `GET /api/members/{member}`, `PATCH /api/members/{member}`, `POST /api/members/{member}/deactivate` | `401`, unauthenticated body | None |

## Business rules

| ID | Rule | Source |
|---|---|---|
| BR-01 | A member is an individual person, recorded in `members`, separate from `users`. | Owner decision |
| BR-02 | The system serves one workspace. There is no workspace table. | Owner decision |
| BR-03 | Member records are never removed. There is no hard delete. | Owner decision |
| BR-04 | The API is for staff only, using Sanctum API tokens. Members do not log in. | Owner decision |
| BR-05 | A new member is always `active`. | Owner decision |
| BR-06 | An inactive member cannot be reactivated. | Owner decision |
| BR-07 | Deactivating a member keeps its subscriptions and debts. | Owner decision |
| BR-08 | Deactivation blocks creating new subscriptions for the member, and nothing else. The subscriptions spec must enforce this, as this feature has no subscription route. | Owner decision |
| BR-09 | In this phase, every record in the `users` table is staff. Any user with a valid Sanctum token has full access to members. | Owner decision |
| BR-10 | `name`, `email` and `phone` reject control characters with `422`. Control characters are ASCII `0x00` to `0x1F` and `0x7F`. This applies on create and update. | Owner decision |
| BR-11 | `name`, `email` and `phone` reject values that are not valid UTF-8 with `422`. This applies on create and update. | Owner decision |
| BR-12 | On member routes, a request body that cannot be decoded as JSON returns `422`, never `200`. This covers invalid UTF-8, a raw control byte inside a string, a lone surrogate escape, and syntax errors. "Empty" means a body of zero bytes only: an empty body is accepted, and a body made only of whitespace is undecodable and returns `422`. A JSON body that decodes to something other than an object (a number, string, boolean or null, or a non-empty array) returns `422`. An empty array `[]` counts as no input. A JSON object with a key that starts with `\u0000` cannot be decoded into a PHP object and returns `422`. The error is keyed by the field for invalid UTF-8 in `name`, `email`, `phone` or `status`, and by `body` otherwise. These rules apply to JSON bodies: a form-encoded or `multipart/form-data` body is not checked as JSON (BR-13). | Owner decision |
| BR-13 | The accepted form types are `application/x-www-form-urlencoded` and `multipart/form-data` only, and their bodies are not checked as JSON. A body is checked as JSON when the request's `Content-Type` contains `/json` or `+json`, even if it also names a form type. Any other non-empty non-JSON body, including `multipart/mixed`, `multipart/related`, `text/plain` and a missing `Content-Type`, returns `422`. Media type names are compared case-insensitively, as HTTP requires. A `multipart/form-data` Content-Type that also mentions JSON returns `422`, because PHP consumes such a body before it can be read. For this check the media type ends at the first `;`, `,` or space, as it does in PHP, so a header such as `multipart/form-data, application/json` is also covered. A multipart Content-Type that does not mention JSON is read as form data on a real server, even when the media type is followed by a comma or a space. Its fields are validated like any other form input. Known caller pitfall: `curl -d` sends form data by default, so a `PATCH` sent that way with a malformed JSON-looking string returns `200` and changes nothing. | Owner decision |
| BR-14 | An email is accepted if it passes either the `email:rfc` or the `email:filter_unicode` check. The RFC check alone wrongly rejects legal 63-character domain labels after the first one. | Owner decision |
| BR-15 | A malformed body sent for an unknown member returns `404`, because route binding runs first. | Owner decision |
| BR-16 | On update, `name`, `email` and `phone` are read and written under a row lock inside the update transaction, so a supplied value is never skipped by a concurrent update. | Owner decision |
| BR-17 | The database enforces `email = lower(email)` and a `name` length of 1 to 120 characters, in addition to the existing constraints. | Owner decision |
| BR-18 | A `phone` value made only of spaces is trimmed to empty and stored as null. On update, this clears the stored phone. | Owner decision |

## Implementation notes

- Only ASCII spaces (`0x20`) are trimmed from the start and end of `name`, `email` and `phone`. Tabs, newlines and any other control characters at the ends are not trimmed, so BR-10 rejects them. The trimming is done in the member request, and `bootstrap/app.php` turns the global trimming middleware off for member routes.

## Acceptance criteria

| ID | Criterion | Covers |
|---|---|---|
| AC-01 | A valid create returns `201` with the member body and adds exactly one `active` row. It succeeds with and without `phone`. | FR-01, BR-05 |
| AC-02 | Create returns `422` and adds no row when `name` is missing or longer than 120 characters, `email` is missing, invalid, or longer than 254 characters, or `phone` is longer than 30 characters. Names of 1 and 120 characters, and a 30-character phone, are accepted. | FR-02 |
| AC-03 | Creating or updating a member with another member's email, in any letter case, returns `422` and changes nothing, including when that other member is inactive. | FR-02, FR-06 |
| AC-04 | An email sent with capital letters on create or update is stored and returned lowercased. | FR-01, FR-05 |
| AC-05 | Sending a `status` field with any value on create returns `422` with an error for `status` and adds no row. Sending it on update returns `422` with an error for `status` and changes no field, for active and inactive members. | FR-02, FR-06, BR-06 |
| AC-06 | The list returns `200` with `data`, `links`, and `meta`, includes inactive members, orders by `id`, and holds 15 members per page even if the caller asks for another size. | FR-03 |
| AC-07 | Showing an existing member, active or inactive, returns `200` with its stored values, including `created_at` and `updated_at`. | FR-04 |
| AC-08 | A valid partial update returns `200`, changes only the supplied fields and `updated_at`, and accepts the member's own current email. | FR-05 |
| AC-09 | An invalid update returns `422` and leaves the row unchanged. | FR-06 |
| AC-10 | Deactivate returns `200` with `status` `inactive` and keeps the row. Repeating it returns `200` and changes nothing. | FR-07, BR-03 |
| AC-11 | Show, update, and deactivate return `404` for an unknown member and change nothing. | FR-08 |
| AC-12 | Each member route returns `401` with no token or an invalid token, and changes nothing. | FR-09, BR-04 |
| AC-13 | No route removes a member record. | BR-03 |
| AC-14 | A request to each member route with a valid token of any `users` record is allowed. | BR-09 |

Preservation of subscriptions and debts (BR-07) and blocking new subscriptions (BR-08) can be tested only once subscriptions exist.
