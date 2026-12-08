Status: Approved (approved by the project owner)

# Subscription plans feature — implementation plan

Source: `docs/plans/plans-spec.md` (Approved).

Already in place from the members feature and reused here: Sanctum with `HasApiTokens` on `User`, the `401` handling in `bootstrap/app.php`, `app/Rules/SafeText.php`, and `app/Http/Middleware/RejectUndecodableJson.php`.

## Requirement mapping

Test files are in `tests/Feature/Plans/`.

| ID | Files | Tests |
|---|---|---|
| FR-01 | `routes/api.php`, `PlanController@store`, `StorePlanRequest`, `Plan`, `PlanResource`, `config/billing.php`, plans migration | `CreatePlanTest`: AC-01, AC-13 |
| FR-02 | `StorePlanRequest`, `PlanController@store`, plans migration | `CreatePlanTest`: AC-02, AC-03, AC-04, AC-13; `PlanConstraintsTest` |
| FR-03 | `PlanController@index`, `ListPlansRequest`, `PlanResource` | `ListPlansTest`: AC-05 |
| FR-04 | `PlanController@show`, `PlanResource` | `ShowPlanTest`: AC-06 |
| FR-05 | `PlanController@update`, `UpdatePlanRequest` | `UpdatePlanTest`: AC-07, AC-13; `UpdatePlanLockTest` |
| FR-06 | `UpdatePlanRequest`, `PlanController@update` | `UpdatePlanTest`: AC-03, AC-04, AC-07, AC-13 |
| FR-07 | `DeactivatePlanController` | `DeactivatePlanTest`: AC-08; `DeactivatePlanLockTest` |
| FR-08 | `ReactivatePlanController` | `ReactivatePlanTest`: AC-08; `ReactivatePlanLockTest` |
| FR-09 | `routes/api.php` | `PlanNotFoundTest`: AC-09 |
| FR-10 | `routes/api.php` | `PlanAuthTest`: AC-10 |

| Business rule | Coverage |
|---|---|
| BR-01 | The whole feature. |
| BR-02 | No plan field or setting affects renewal. Testable only once renewal exists. |
| BR-03 | `StorePlanRequest` and a unique index on `lower(name)`. `CreatePlanTest`, `UpdatePlanTest`, `PlanConstraintsTest` |
| BR-04 | `StorePlanRequest` and a check constraint. `CreatePlanTest`, `PlanConstraintsTest` |
| BR-05 | `config/billing.php`, `PlanResource`, `missing` rule for `currency`. `CreatePlanTest`, `ShowPlanTest` |
| BR-06 | Not implemented here. The subscriptions spec must apply it. |
| BR-07 | The table has no freezing or usage-limit column. |
| BR-08, BR-09, BR-11 | Not implemented here. The subscriptions spec must apply them. |
| BR-10 | No delete route. `PlanRoutesTest`: AC-11 |
| BR-12, BR-13 | `auth:sanctum` with no further role check. `PlanAuthTest` |
| BR-14 | `SafeText`, `StorePlanRequest`, `RejectUndecodableJson`, `bootstrap/app.php`. `PlanInputTest`: AC-12 |

## Ordered steps

Each step ends with its tests passing on `workspace_subscriptions_test`.

1. **Plans table, model, factory, and currency setting.**
   - Columns: `id`, `name` (`varchar(120)`), `description` (`varchar(1000)`, nullable), `price` (`integer`, cents), `billing_interval_months` (`smallint`), `status`, timestamps.
   - Add a unique index `plans_name_lower_unique` on `lower(name)`, and check constraints for a `name` length of 1 to 120, `price` from 1 to 10,000,000, `billing_interval_months` from 1 to 12, and `status` in `active` and `inactive`.
   - `name`, `description`, `price`, and `billing_interval_months` are fillable. `price` and `billing_interval_months` are cast to integers. The factory creates active plans and has an inactive state.
   - `config/billing.php` sets `currency` to `USD`, with no environment override.
   - Test: `PlanConstraintsTest`.
2. **Body checks for plan fields.** `RejectUndecodableJson` has the member field names written into it. Let each route group pass the fields that may be named in an invalid UTF-8 error: `name`, `email`, `phone`, `status` for members (unchanged behaviour), and `name`, `description`, `status`, `currency` for plans (owner decision: invalid UTF-8 in `currency` is keyed by `currency`). Member behaviour and the existing member tests stay unchanged; if one fails, stop and report. In `bootstrap/app.php`, turn trimming off for `api/plans` and `api/plans/*` as well. Test: the existing member tests pass unchanged.
3. **Create.** Add `POST /api/plans` under `auth:sanctum` and the body check, with `StorePlanRequest` and `PlanResource`.
   - Trim ASCII spaces from `name` and `description`; an empty result becomes null.
   - For a request that is not JSON, turn a string made only of digits in `price` or `billing_interval_months` into an integer. Then require `integer:strict` for both, so a JSON string or float, and a form value such as `+5`, `5.0`, or `" 5"`, are rejected.
   - Use `bail` and `SafeText` before the name uniqueness query, which compares `lower(name)` with `lower(?)`.
   - Use the `missing` rule for `status` and `currency`.
   - Set `status` to `active` in the controller.
   - Write inside a transaction, and turn a unique violation on the name into a `422` on `name`.
   - Tests: `CreatePlanTest`, and the create cases of `PlanInputTest` and `PlanAuthTest`.
4. **Show.** Add `GET /api/plans/{plan}`, with `{plan}` limited to 1 to 18 digits. Test: `ShowPlanTest`.
5. **List.** Add `GET /api/plans`, ordered by `id`, 15 per page. `ListPlansRequest` validates the `status` query parameter only, accepting `active` or `inactive`; an empty value is invalid. The pagination links keep the filter. Test: `ListPlansTest`.
6. **Update.** Add `PATCH /api/plans/{plan}` only, with no `PUT`. Apply the create rules to supplied fields and ignore the plan's own name in the uniqueness check. In one transaction, lock the row with `lockForUpdate`, apply the fields, save, refresh, and return the row. Tests: `UpdatePlanTest`, `UpdatePlanLockTest`.
7. **Deactivate and reactivate.** Add `POST /api/plans/{plan}/deactivate` and `/reactivate`. Each locks the row in a transaction and sets the status. When the status does not change, nothing is written, so `updated_at` stays the same. Tests: `DeactivatePlanTest`, `ReactivatePlanTest`, and their lock tests.
8. **Whole-feature checks and documentation.** Complete `PlanNotFoundTest`, `PlanAuthTest`, `PlanInputTest`, and `PlanRoutesTest`. Update `PROJECT_CONTEXT.md`. Run the full suite.

## Files

**Expected to change**

- `routes/api.php`
- `bootstrap/app.php`
- `app/Http/Middleware/RejectUndecodableJson.php`
- `PROJECT_CONTEXT.md`

**Expected to be added**

- `database/migrations/<timestamp>_create_plans_table.php`
- `database/factories/PlanFactory.php`
- `config/billing.php`
- `app/Models/Plan.php`
- `app/Http/Controllers/PlanController.php`
- `app/Http/Controllers/DeactivatePlanController.php`
- `app/Http/Controllers/ReactivatePlanController.php`
- `app/Http/Requests/StorePlanRequest.php`
- `app/Http/Requests/UpdatePlanRequest.php`
- `app/Http/Requests/ListPlansRequest.php`
- `app/Http/Resources/PlanResource.php`
- The test files in `tests/Feature/Plans/`

**Not to change**

- `composer.json`, `composer.lock`
- Existing migrations
- Member models, controllers, requests, resources, and `SafeText`
- `phpunit.xml`, `tests/TestCase.php`, and existing tests
- `.env`, `.env.example`
- The specs in `docs/plans/`
  - Note: plans-spec.md was amended with the owner's approval to key invalid UTF-8 in currency by currency.

## Test plan

Run with `APP_ENV=testing php artisan test`. Tests use `RefreshDatabase`, which migrates the test database only. The lock tests use `DatabaseMigrations`, as the member lock tests do. Running migrations on the development database needs separate approval.

JSON type cases must send a raw request body: `postJson` encodes the PHP float `500.0` as `500`, so it would not test the float rule.

| Test file | What it checks |
|---|---|
| `PlanConstraintsTest` | Direct inserts are rejected for names differing only in case, an empty name, `price` 0 and 10,000,001, `billing_interval_months` 0 and 13, and any other `status`. |
| `CreatePlanTest` | `201` and body with `currency`, with and without `description`; missing fields; boundaries (name 1, 120, 121; description 1000, 1001; price 0, 1, 10,000,000, 10,000,001; interval 0, 1, 12, 13); duplicate name in another case, including an inactive plan's and a non-ASCII letter; `status` and `currency` sent with a value, empty, and null; JSON string and float numbers rejected; form and multipart digit strings accepted; `+5`, `5.0`, spaced, and negative form values rejected; a duplicate inserted between validation and write returns `422`. |
| `ListPlansTest` | `data`, `links`, `meta`; order by `id`; 16 plans give pages of 15 and 1; `per_page` has no effect; both filters; links keep the filter; other, empty, and array filter values return `422`. |
| `ShowPlanTest` | Active and inactive plans, all body fields, integer types. |
| `UpdatePlanTest` | Partial update of each field; own name in another case; clearing `description` with null and with spaces; the invalid, `status`, `currency`, and number type cases with the row unchanged; inactive plans can be updated. |
| `DeactivatePlanTest` | Active becomes inactive; repeating returns `200` with the same `updated_at`. |
| `ReactivatePlanTest` | Inactive becomes active; repeating returns `200` with the same `updated_at`. |
| `UpdatePlanLockTest`, `DeactivatePlanLockTest`, `ReactivatePlanLockTest` | The row is locked while it is written. |
| `PlanNotFoundTest` | Show, update, deactivate, and reactivate return `404` for an unused and a non-numeric id, including with a malformed body. |
| `PlanAuthTest` | All six routes: `401` with no token and an invalid token, with no data change; success with a real token. |
| `PlanRoutesTest` | No `DELETE` route exists under `api/plans`. |
| `PlanInputTest` | Control characters (including tabs and line breaks) and invalid UTF-8 in `name` and `description`; error keys for invalid UTF-8 in `name`, `description`, `status`, `currency`, and otherwise `body`; undecodable and non-object JSON; unsupported content types; space trimming. |

## Open questions

None. Owner decision: invalid UTF-8 in `currency` is keyed by `currency`, not `body`. This adds `currency` to the fields listed in the BR-12 row of the spec.

## Risks

- Case-insensitive uniqueness of non-ASCII letters relies on PostgreSQL `lower()`, which depends on the database locale. The non-ASCII case in `CreatePlanTest` will show whether it holds.
