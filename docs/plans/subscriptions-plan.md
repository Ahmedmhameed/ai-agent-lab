Status: Approved (approved by the project owner)

# Subscriptions feature — implementation plan

Source: `docs/plans/subscriptions-spec.md` (Approved).

Already in place and reused here: Sanctum authentication, the `401` handling in `bootstrap/app.php`, `app/Http/Middleware/RejectUndecodableJson.php`, `app/Rules/SafeText.php`, and `config/billing.php`.

## Design decisions

- **`billable_from`.** A date column on `subscriptions`, not returned by the API. The billing run never bills a period that starts before it. This tells a missed run (billed late, FR-19) apart from a block or freeze (never billed, FR-18). It is set when the subscription is created, when it is resumed, and when a payment clears all of the member's debts.
- **00:05 cutoff.** `billable_from` is set to today if the `Asia/Gaza` time is before 00:05, and to tomorrow from 00:05:00 on. This is "after that day's run", whether or not that run has actually happened. One method on `Subscription` calculates it for all three writes.
- **Exclusion rule.** A block or freeze in effect at any time from the 00:05 run on a period's first day until the period ends excludes that period, if it is not already billed. This does not apply to the first period, which is billed at creation (FR-01).
- **Period selection.** The run considers only the latest period that has started. It adds a debt for it if that period starts on or after `billable_from` and has no debt. Earlier missed periods are therefore never billed, in that run or a later one.
- **Billing dates** are always calculated from `start_date` (period *n* starts *n* intervals after it, without month overflow), never from the previous billing date, so a short month does not move the billing day.
- **Today** is the date in `Asia/Gaza`, set as `timezone` in `config/billing.php`. The application timezone is not changed.
- **Lock order.** Every write (create, freeze, resume, cancel, payment, renewal) runs in a transaction that locks the member row first, then other rows, and rechecks the rules under the lock.
- **Payment allocations (owner decision).** `payment_allocations` records how much of each payment went to each debt. A debt still stores `amount_owed`. A PostgreSQL trigger keeps the allocations of a payment within its amount, and the allocations of a debt within its amount, so no allocation can exceed what the debt still owes. An allocation's debt must belong to the same member as the payment's subscription, and the database rejects it otherwise. The API does not return allocations.

## Requirement mapping

Test files are in `tests/Feature/Subscriptions/` unless a path is given.

| ID | Files | Tests |
|---|---|---|
| FR-01 | `SubscriptionController@store`, `StoreSubscriptionRequest`, `Subscription`, `Debt`, `SubscriptionResource`, migrations | `CreateSubscriptionTest`: AC-01 |
| FR-02 | `StoreSubscriptionRequest`, `SubscriptionController@store` | `CreateSubscriptionTest`: AC-02; `SubscriptionInputTest`: AC-19 |
| FR-03 | `SubscriptionController@store`, partial unique index | `CreateSubscriptionTest`: AC-03; `CreateSubscriptionLockTest` |
| FR-04 | `SubscriptionController@index` | `ListSubscriptionsTest`: AC-04 |
| FR-05 | `SubscriptionController@show` | `ShowSubscriptionTest`: AC-04 |
| FR-06 | `FreezeSubscriptionController` | `FreezeSubscriptionTest`: AC-05 |
| FR-07 | `ResumeSubscriptionController` | `ResumeSubscriptionTest`: AC-05 |
| FR-08 | `CancelSubscriptionController` | `CancelSubscriptionTest`: AC-06 |
| FR-09 | `PaymentController@store`, `StorePaymentRequest`, `Payment`, `PaymentAllocation`, `PaymentResource`, `payment_allocations` migration | `RecordPaymentTest`: AC-07, AC-09; `PaymentAllocationTest`; `PaymentAllocationConstraintsTest`; `PaymentLockTest` |
| FR-10 | `StorePaymentRequest`, `PaymentController@store` | `RecordPaymentTest`: AC-08 |
| FR-11 | `MemberDebtController@index`, `DebtResource` | `MemberDebtsTest`: AC-10 |
| FR-12 | `routes/api.php` | `SubscriptionNotFoundTest`: AC-11 |
| FR-13 | `routes/api.php` | `SubscriptionAuthTest`: AC-11 |
| FR-14 | `BillSubscriptions` command, `routes/console.php` | `BillingScheduleTest`: AC-12 |
| FR-15 | `BillSubscriptions`, `Subscription` | `BillingRunTest`: AC-13 |
| FR-16 | `BillSubscriptions` | `BillingRunTest`: AC-14 |
| FR-17 | `BillSubscriptions` | `BillingRunTest`: AC-15 |
| FR-18 | `BillSubscriptions`, `billable_from` writes in create, resume, and payment | `BillingResumeAndBlockTest`: AC-16 |
| FR-19 | `BillSubscriptions`, unique `(subscription_id, period_start)` | `BillingMissedRunTest`: AC-17; `BillingLockTest` |
| FR-20 | Freeze and resume controllers | `FreezeSubscriptionTest`, `ResumeSubscriptionTest`: AC-20 |
| FR-21 | `CancelSubscriptionController` | `CancelSubscriptionTest`: AC-06 |

| Business rule | Coverage |
|---|---|
| BR-01, BR-02, BR-03 | Unpaid-debt check by member, under the member lock. `BillingRunTest`: AC-14 |
| BR-04, BR-07 | `SubscriptionController@store`. `CreateSubscriptionTest` |
| BR-05, BR-16 | Price and interval columns on `subscriptions`. `BillingRunTest`: AC-13 |
| BR-06 | Billing date calculation. `tests/Unit/BillingDatesTest`: AC-18 |
| BR-08 | Integer columns and `integer:strict`. `SubscriptionConstraintsTest`, `SubscriptionInputTest` |
| BR-09, BR-10 | Request rules and partial unique index. `CreateSubscriptionTest`, `SubscriptionConstraintsTest` |
| BR-11 | Status check constraint, no reactivating route. `CancelSubscriptionTest`, `SubscriptionConstraintsTest` |
| BR-12 | `debts` migration. `SubscriptionConstraintsTest`, `MemberDebtsTest` |
| BR-13 | `PaymentController@store`. `RecordPaymentTest` |
| Payment allocations (owner decision) | `payment_allocations` migration, `PaymentAllocation`, `PaymentController@store`. `PaymentAllocationTest`, `PaymentAllocationConstraintsTest` |
| BR-14 | No update or delete routes for debts or payments. `SubscriptionRoutesTest` |
| BR-15 | Billing run skips `frozen`. `BillingRunTest`, `RecordPaymentTest` |
| BR-17 | No change to member routes. `BillingRunTest`: AC-13 |
| BR-18 | `auth:sanctum`. `SubscriptionAuthTest` |
| BR-19 | `BillSubscriptions`. `BillingResumeAndBlockTest`, `BillingMissedRunTest` |

## Ordered steps

Each step ends with its tests passing on `workspace_subscriptions_test`.

1. **Tables, models, factories.**
   - `subscriptions`: `id`, `member_id`, `plan_id`, `start_date`, `price`, `billing_interval_months`, `status`, `billable_from`, timestamps. Checks: `price` 1 to 10,000,000, interval 1 to 12, `status` in `active`, `frozen`, `cancelled`. Unique `(id, member_id)`. Partial unique index on `member_id` where `status` is not `cancelled`.
   - `debts`: `id`, `member_id`, `subscription_id`, `amount`, `amount_owed`, `due_date`, `period_start`, `period_end`, `status`, timestamps. Checks: `amount` at least 1, `amount_owed` from 0 to `amount`, `status` `paid` exactly when `amount_owed` is 0, `due_date` equals `period_start`, `period_end` after `period_start`. Unique `(subscription_id, period_start)`. Foreign key `(subscription_id, member_id)` to `subscriptions`.
   - `payments`: `id`, `subscription_id`, `amount` (`bigint`, at least 1), timestamps.
   - Foreign keys do not cascade deletes.
   - Test: `SubscriptionConstraintsTest`.
2. **Billing date and `billable_from` calculation** on `Subscription`, and `timezone` in `config/billing.php`. Test: `BillingDatesTest`, covering intervals 1 and above, days 29 to 31, leap years, the latest started period, and the 00:05 cutoff.
3. **Create.** Add the subscription route group with `auth:sanctum` and `RejectUndecodableJson` for `member_id`, `plan_id`, `start_date`, `amount`, `status`, `price`, `currency`, `billing_interval_months`. Turn trimming off for `api/subscriptions` and `api/subscriptions/*`.
   - Follow `StorePlanRequest` for space trimming, form digit strings, `integer:strict`, `SafeText`, `bail`, and `missing`.
   - `start_date`: `date_format:Y-m-d`, not after today in `Asia/Gaza`. A `start_date` before 0001-01-01 is rejected, because PostgreSQL has no year 0.
   - Lock the member and the plan, recheck both are active (`422`) and that no `active` or `frozen` subscription exists (`409`), then write the subscription and first debt together. Turn a unique violation on the member into `409`.
   - Return `409` bodies explicitly as `{"message": ...}`, so debug mode adds nothing.
   - Tests: `CreateSubscriptionTest`, `CreateSubscriptionLockTest`.
4. **Show and list.** Limit `{subscription}` to 1 to 18 digits. Tests: `ShowSubscriptionTest`, `ListSubscriptionsTest`.
5. **Freeze, resume, cancel.** Lock, check the state, write. Resume also sets `billable_from`. A repeated cancel writes nothing. Tests: `FreezeSubscriptionTest`, `ResumeSubscriptionTest`, `CancelSubscriptionTest`.
6. **Member debts.** `GET /api/members/{member}/debts` in the subscription route group. Test: `MemberDebtsTest`.
7. **Payment allocations table.** `payment_allocations`: `id`, `payment_id` (foreign key to `payments`), `debt_id` (foreign key to `debts`), `amount_cents` (`integer`, greater than 0), `created_at`. Add the `PaymentAllocation` model and the trigger. The trigger also rejects an allocation whose debt belongs to a different member from the payment's subscription. Test: `PaymentAllocationConstraintsTest`.
8. **Payments.** Lock the member, then their unpaid debts. Reject an amount above the total with `422` on `amount`. Write the payment, apply it by `due_date` then `id`, writing one allocation for each debt it pays, and set `billable_from` on the member's subscriptions if nothing is left unpaid. Tests: `RecordPaymentTest`, `PaymentAllocationTest`, `PaymentLockTest`.
9. **Billing run.** Command `subscriptions:bill`, scheduled daily at 00:05 `Asia/Gaza`. For each `active` subscription, in its own transaction: lock, recheck state and debts, and apply "Period selection" above. Log each failure with the subscription id and continue with the others. Tests: `BillingScheduleTest`, `BillingRunTest`.
10. **Blocks, resumes, missed runs, repeats.** Prove the `billable_from` and period selection rules against the run. Tests: `BillingResumeAndBlockTest`, `BillingMissedRunTest`, `BillingLockTest`.
11. **Whole-feature checks and documentation.** `SubscriptionAuthTest`, `SubscriptionNotFoundTest`, `SubscriptionInputTest`, `SubscriptionRoutesTest`. Update `PROJECT_CONTEXT.md`. Run the full suite.

## Files

**Expected to change**

- `routes/api.php`
- `routes/console.php`
- `bootstrap/app.php`
- `config/billing.php`
- `PROJECT_CONTEXT.md`

**Expected to be added**

- Four migrations: `subscriptions`, `debts`, `payments`, `payment_allocations`
- `app/Models/Subscription.php`, `Debt.php`, `Payment.php`, `PaymentAllocation.php`
- `database/factories/SubscriptionFactory.php`, `DebtFactory.php`
- `app/Http/Controllers/SubscriptionController.php`, `FreezeSubscriptionController.php`, `ResumeSubscriptionController.php`, `CancelSubscriptionController.php`, `PaymentController.php`, `MemberDebtController.php`
- `app/Http/Requests/StoreSubscriptionRequest.php`, `StorePaymentRequest.php`
- `app/Http/Resources/SubscriptionResource.php`, `DebtResource.php`, `PaymentResource.php`
- `app/Console/Commands/BillSubscriptions.php`
- The test files in `tests/Feature/Subscriptions/`, and `tests/Unit/BillingDatesTest.php`

**Not to change**

- `composer.json`, `composer.lock`
- Existing migrations
- Member and plan models, controllers, requests, and resources
- `RejectUndecodableJson`, `SafeText`
- `phpunit.xml`, `tests/TestCase.php`, and existing tests
- `.env`, `.env.example`
- The specs in `docs/plans/`

## Test plan

Run with `APP_ENV=testing php artisan test`. Lock tests use `DatabaseMigrations`, as the existing ones do; other database tests use `RefreshDatabase`. Running migrations on the development database needs separate approval.

Date tests freeze the clock, and include an instant where the UTC date and the `Asia/Gaza` date differ. JSON type cases send a raw request body.

| Test file | What it checks |
|---|---|
| `SubscriptionConstraintsTest` | Direct inserts that break each check, unique index, and foreign key are rejected. |
| `BillingDatesTest` | AC-18, the other short-month cases, the latest started period, and `billable_from` at 00:04:59 and 00:05:00. |
| `CreateSubscriptionTest` | AC-01 to AC-03, including past and today start dates and system-set fields. |
| `ShowSubscriptionTest`, `ListSubscriptionsTest` | AC-04: body fields and types, all states, 15 per page, order, page size ignored. |
| `FreezeSubscriptionTest`, `ResumeSubscriptionTest`, `CancelSubscriptionTest` | AC-05, AC-06, AC-20: every state and action pair, debts unchanged. |
| `RecordPaymentTest` | AC-07 to AC-09: ordering and tie by `id`, partial, exact, over, zero, negative, cancelled and frozen subscriptions, debts across subscriptions. |
| `PaymentAllocationConstraintsTest` | Direct inserts are rejected for an amount of 0 or less, an unknown payment or debt, allocations above the payment amount, and an allocation above the debt's remaining amount. A payment cannot be allocated to another member's debt. |
| `PaymentAllocationTest` | A payment creates allocations that match the debts it paid. Their sum equals the payment amount. No allocation exceeds what the debt still owed. A rejected payment creates none. |
| `MemberDebtsTest` | AC-10: fields, paid and unpaid, other members excluded, inactive member. |
| `SubscriptionAuthTest`, `SubscriptionNotFoundTest` | AC-11 on all eight routes. |
| `BillingScheduleTest` | AC-12: the scheduled expression and timezone. |
| `BillingRunTest` | AC-13 to AC-15. |
| `BillingResumeAndBlockTest` | AC-16: nothing before the next billing date, one debt on it. On a billing date, a resume or a clearing payment at 00:04:59 leaves the period billable, and at 00:05:00 does not, including when the run starts late. A past start date bills no elapsed period. |
| `BillingMissedRunTest` | AC-17: late billing, only the latest of several missed periods, none of the earlier ones on later runs, blocked and frozen periods not billed, repeat runs, a failure is logged and does not stop other subscriptions. |
| `CreateSubscriptionLockTest`, `PaymentLockTest`, `BillingLockTest` | The member row is locked while writing. |
| `SubscriptionInputTest` | AC-19: control characters, invalid UTF-8, malformed and non-object JSON, content types, JSON types, form digit strings, date format. |
| `SubscriptionRoutesTest` | No route updates or deletes a debt, payment, or subscription directly. |

## Open questions

None.

## Risks

- The scheduled job runs only if the server calls the Laravel scheduler. Setting that up is not part of this plan.
- If `Asia/Gaza` clock changes ever skip 00:05, that day's run may not fire. FR-19 would pick it up the next day.
- A resume or clearing payment after 00:05 on a billing date leaves that period unbilled even if the run was late and had not happened yet. This follows the cutoff above.
