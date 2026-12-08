Status: Approved (approved by the project owner)

# Members feature — implementation plan

Source: `docs/plans/members-spec.md` (Approved). This plan is approved by the project owner.

Already done and not repeated here: `laravel/sanctum` is installed, `routes/api.php` is registered in `bootstrap/app.php`, the `personal_access_tokens` migration is published (not run), and the installer's `GET /api/user` route is removed.

## Requirement mapping

Test files are in `tests/Feature/Members/`.

| ID | Files | Tests |
|---|---|---|
| FR-01 | `routes/api.php`, `MemberController@store`, `StoreMemberRequest`, `Member`, `MemberResource`, members migration | `CreateMemberTest`: AC-01, AC-04 |
| FR-02 | `StoreMemberRequest`, `MemberController@store`, members migration | `CreateMemberTest`: AC-02, AC-03, AC-05; `MemberConstraintsTest` |
| FR-03 | `MemberController@index`, `MemberResource` | `ListMembersTest`: AC-06 |
| FR-04 | `MemberController@show`, `MemberResource` | `ShowMemberTest`: AC-07 |
| FR-05 | `MemberController@update`, `UpdateMemberRequest` | `UpdateMemberTest`: AC-04, AC-08 |
| FR-06 | `UpdateMemberRequest`, `MemberController@update` | `UpdateMemberTest`: AC-03, AC-05, AC-09 |
| FR-07 | `DeactivateMemberController` | `DeactivateMemberTest`: AC-10 |
| FR-08 | `routes/api.php` | `MemberNotFoundTest`: AC-11 |
| FR-09 | `routes/api.php`, `bootstrap/app.php`, `User` | `MemberAuthTest`: AC-12, AC-14 |

| Business rule | Coverage |
|---|---|
| BR-01, BR-02 | Members migration. No link to `users`, no workspace table. |
| BR-03 | No delete route. `MemberRoutesTest`: AC-13 |
| BR-04, BR-09 | `auth:sanctum` with no further role check. `MemberAuthTest` |
| BR-05, BR-06 | `CreateMemberTest`, `UpdateMemberTest`, `DeactivateMemberTest` |
| BR-07 | Deactivation writes only to the member row. Preservation of subscriptions and debts is not testable until they exist. |
| BR-08 | Not implemented here. The subscriptions spec must enforce it. |
| BR-10 | `app/Rules/SafeText.php`, `StoreMemberRequest`, `bootstrap/app.php`. `ControlCharactersTest` |
| BR-11 | `app/Rules/SafeText.php`, `StoreMemberRequest`, `RejectUndecodableJson`. `InvalidUtf8Test` |
| BR-12 | `app/Http/Middleware/RejectUndecodableJson.php`, `routes/api.php`. `MalformedJsonTest`, `RequestBodyTest` |
| BR-13 | `RejectUndecodableJson` first rejects a `multipart/form-data` type that mentions JSON, ending the media type at the first `;`, `,` or space for this check only. It then checks `isJson()`, then compares the media type, case-insensitively, with `application/x-www-form-urlencoded` and `multipart/form-data` only. `RequestBodyTest`, `MalformedJsonTest` |
| BR-14 | `StoreMemberRequest` email rule, with `max:254` before it. `CreateMemberTest`: the 254-character case and the `email:rfc`-only address |
| BR-15 | Route binding runs before `RejectUndecodableJson`. `MalformedJsonTest` |
| BR-16 | `MemberController@update`. `UpdateMemberLockTest`, `UpdateMemberTest` |
| BR-17 | Members migration. `MemberConstraintsTest` |
| BR-18 | `StoreMemberRequest` trimming, inherited by `UpdateMemberRequest`. `UpdateMemberTest` |

## Ordered steps

Each step ends with its tests passing on `workspace_subscriptions_test`.

1. **Members table, model, and factory.** Columns: `id`, `name` (`varchar(120)`), `email` (`varchar(254)`), `phone` (`varchar(30)`, nullable), `status`, timestamps. Add a unique index on `lower(email)` and a check constraint limiting `status` to `active` and `inactive`. Only `name`, `email`, and `phone` are fillable. The factory creates active members and has an inactive state. Test: `MemberConstraintsTest`. Add check constraints for `email = lower(email)` and a `name` length of 1 to 120 characters (BR-17).
2. **Token authentication.** Add `Laravel\Sanctum\HasApiTokens` to `User`. In `bootstrap/app.php`, stop unauthenticated `api/*` requests from being redirected to a `login` route. The project has none, so a request without `Accept: application/json` would otherwise fail with `500` instead of `401`.
3. **Create.** Add `POST /api/members` under `auth:sanctum`, with `StoreMemberRequest` and `MemberResource`.
   - Lowercase `email` before validation.
   - Use the `missing` rule for `status`. `prohibited` would accept an empty or null value, which the spec rejects.
   - Set `status` to `active` in the controller.
   - Write inside a transaction, and turn a unique violation on `email` into a `422`, so two concurrent creates cannot produce a `500`.
   - Tests: `CreateMemberTest`, and the create case of `MemberAuthTest`.
4. **Show.** Add `GET /api/members/{member}`. Limit `{member}` to 1 to 18 digits, so a non-numeric or oversized value gives `404` rather than a PostgreSQL error. Tests: `ShowMemberTest`.
5. **List.** Add `GET /api/members`, ordered by `id`, with the page size passed explicitly as 15. Tests: `ListMembersTest`.
6. **Update.** Add `PATCH /api/members/{member}` only, with no `PUT`. Rules apply to supplied fields, the member's own email is ignored by the unique rule, and `status`, lowercasing, and unique violations are handled as in step 3. Tests: `UpdateMemberTest`. In one transaction, lock the member row with `lockForUpdate`, apply the supplied fields, save, refresh, and return the refreshed row (BR-16).
7. **Deactivate.** Add `POST /api/members/{member}/deactivate`. Setting `inactive` on an inactive member writes nothing, so `updated_at` stays the same. Tests: `DeactivateMemberTest`, `DeactivateMemberLockTest`. The row is locked in a transaction before it is written.
8. **Whole-feature checks and documentation.** Complete `MemberNotFoundTest`, `MemberAuthTest`, and `MemberRoutesTest`. Update `PROJECT_CONTEXT.md`. Run the full suite.

## Files

**Expected to change**

- `routes/api.php`
- `bootstrap/app.php`
- `app/Models/User.php`
- `PROJECT_CONTEXT.md`

**Expected to be added**

- `database/migrations/<timestamp>_create_members_table.php`
- `database/factories/MemberFactory.php`
- `app/Models/Member.php`
- `app/Http/Controllers/MemberController.php`
- `app/Http/Controllers/DeactivateMemberController.php`
- `app/Http/Requests/StoreMemberRequest.php`
- `app/Http/Requests/UpdateMemberRequest.php`
- `app/Http/Resources/MemberResource.php`
- `app/Rules/SafeText.php`
- `app/Http/Middleware/RejectUndecodableJson.php`
- The test files in `tests/Feature/Members/`, including `ControlCharactersTest.php`, `InvalidUtf8Test.php`, `MalformedJsonTest.php`, `RequestBodyTest.php`, `UpdateMemberLockTest.php`, and `DeactivateMemberLockTest.php`

**Not to change**

- `composer.json`, `composer.lock` (no further dependencies)
- `config/sanctum.php`
- Existing migrations, including `personal_access_tokens`
- `phpunit.xml`, `tests/TestCase.php`, and existing tests
- `.env`, `.env.example`
- `docs/plans/members-spec.md`, `docs/plans/subscription-freezing.md`

The spec is listed under "Not to change" for implementation work. BR-10 to BR-18 were added to it, including the later changes to BR-12 and BR-13, at the owner's request, and this note and that entry are recorded at the owner's request too.

## Test plan

Run with `APP_ENV=testing php artisan test`. Tests use `RefreshDatabase`, which migrates the test database only. Running migrations on the development database needs separate approval. `UpdateMemberLockTest` and `DeactivateMemberLockTest` are the exceptions: they use `DatabaseMigrations`, because a second connection can only see and lock a committed row, as their code comments say.

| Test file | What it checks |
|---|---|
| `MemberConstraintsTest` | Direct inserts: emails differing only in case, an uppercase email, a duplicate lowercase email (`members_email_lower_unique`), an empty name, and any other `status` are rejected. |
| `CreateMemberTest` | `201` and body, with and without `phone`; lowercased email; boundaries (name 1, 120, 121; email 254, 255; phone 30, 31); missing and invalid values; duplicate email in another case, including an inactive member's; `status` sent as `active`, `inactive`, empty, and null; a duplicate inserted between validation and write returns `422`; a 255-character email with short labels fails the length rule; an address that only `email:rfc` accepts is created. |
| `ShowMemberTest` | Active and inactive members, all body fields. |
| `ListMembersTest` | `data`, `links`, `meta`; inactive included; order by `id`; 16 members give pages of 15 and 1; `per_page` has no effect. |
| `UpdateMemberTest` | Partial update; own email in another case; clearing `phone` with null; lowercasing; the same invalid and `status` cases as create, with the row unchanged; active and inactive members; the response matches the row after an overlapping deactivation; a supplied value is saved after a concurrent change; a phone of only spaces clears the stored phone (BR-18). |
| `DeactivateMemberTest` | Active becomes inactive; repeating returns `200` with the same `updated_at`, using a frozen and advanced clock. |
| `MemberNotFoundTest` | Show, update, and deactivate return `404` for an unused id and a non-numeric id. |
| `MemberAuthTest` | All five routes: `401` with no token and with an invalid bearer token, with and without `Accept: application/json`, and no data change; success with a real token created for a `users` record. |
| `MemberRoutesTest` | No `DELETE` route exists under `api/members`. |
| `ControlCharactersTest` | Create and update reject control characters, including tab and newline at either end; ASCII spaces are trimmed on create and update. |
| `InvalidUtf8Test` | Create and update reject invalid UTF-8 in `name`, `email`, and `phone`, in JSON and form bodies; invalid bytes only in `status` give an error for `status` only. |
| `MalformedJsonTest` | Create and update return `422` and store nothing for invalid UTF-8, a raw control byte, a lone surrogate escape, a syntax error, a whitespace-only body, a scalar or null body, and a non-empty array; update rejects `text/plain`, `multipart/mixed`, `multipart/related`, an empty `Content-Type`, a request with no `Content-Type` header, and a malformed `+json` body; deactivate, list, and show reject a malformed body; the header `application/x-www-form-urlencoded; x=/json` is checked as JSON; an unknown member gives `404`; update rejects a key that starts with `\u0000` (BR-12); create and update reject a `multipart/form-data` type that mentions JSON, including the comma form `multipart/form-data, application/json; boundary=x` and the space form `multipart/form-data boundary=x; y=/json`, each with a non-empty body, and on create with an empty body too (BR-13). |
| `RequestBodyTest` | Empty JSON body on create and update; `[]` on update changes nothing; multipart body on update; mixed-case form and multipart types on update; form data, including a JSON-looking string, on create and update; `Application/JSON` in mixed case applies a valid body and rejects a malformed one. |
| `UpdateMemberLockTest` | The member row is locked while it is updated. |
| `DeactivateMemberLockTest` | The member row is locked while it is deactivated. |

Other feature tests may authenticate with `Sanctum::actingAs`. `MemberAuthTest` must use real tokens.

## Open questions

Neither blocks implementation or testing.

- [NEEDS CLARIFICATION] How will staff obtain tokens outside tests? The spec defines no way to issue or revoke them, so this plan adds none.
- [NEEDS CLARIFICATION] Should tokens expire? The published `config/sanctum.php` is left unchanged.
