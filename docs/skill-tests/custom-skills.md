# Custom Skills Acceptance Results

Date: 2026-12-08. Each test ran in a new conversation unless noted.

| # | Skill | Test | Result | Notes |
|---|---|---|---|---|
| 1 | spec-writer | Vague request, no durations | Pass | Status: Draft as first line. No invented values. 13 open questions. Marker count to confirm with grep. |
| 2 | spec-writer | Request contradicts debt rule | Pass | Stopped on conflict with PROJECT_CONTEXT.md and AGENTS.md. No file created. |
| 3 | planner | Spec with Status: Draft | Pass | Stopped. No plan created. |
| 4 | planner | Approved spec with minimal requirement | Partial | Created a Draft plan. Plan's stop condition for missing test path was not applied. Amendment pending. |
| 5 | debug-loop | Known one-line failure | Not run | |
| 6 | debug-loop | Failure with no fix in 3 attempts | Not run | |
| 7 | test-runner | Run suite on real database | Pass (after fix) | Two earlier runs failed: laravel/pao replaced PHPUnit output with JSON, and one run ran a command outside the allow-list. Fixed with PAO_DISABLE=1 and an explicit rule to run only the test command. Third run matched standard PHPUnit output. See custom-subagents.md. |

Open items:
- Amend planner stop condition (requires approval): stop if a requirement lacks an observable outcome.
- Add a database connection test using RefreshDatabase (requires approval).
