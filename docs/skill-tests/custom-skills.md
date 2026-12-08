# Custom Skills Acceptance Results

Date: 2026-12-08. Each test ran in a new conversation unless noted.

| # | Skill | Test | Result | Notes |
|---|---|---|---|---|
| 1 | spec-writer | Vague request, no durations | Pass | Status: Draft as first line. No invented values. 13 open questions. Marker count to confirm with grep. |
| 2 | spec-writer | Request contradicts debt rule | Pass | Stopped on conflict with PROJECT_CONTEXT.md and AGENTS.md. No file created. |
| 3 | planner | Spec with Status: Draft | Pass | Stopped. No plan created. |
| 4 | planner | Approved spec missing an expected response | Pass | Passed after the amended stop condition. Stopped on FR-01, listed the missing expected response, and created no plan file. |
| 5 | debug-loop | Known one-line failure | Pending retest | Skill loading was not confirmed. |
| 6 | debug-loop | Expected value contradicts the spec | Pass | Stopped before any attempt and made no edits. Reported the contradiction (test expects 400, spec requires 425) and asked which value is correct. The three-attempt stop is tested in row 7. |
| 7 | debug-loop | Three-attempt stop with an unfixable failure (missing data file) | Pass | The skill made 3 attempts, then stopped and reported the attempts and the most likely cause. Finding for a later revision of debug-loop: each attempt changed the test's file path, and the skill should not edit the test in an attempt. |
| 8 | test-runner | Run suite on real database | Pass (after fix) | Two earlier runs failed: laravel/pao replaced PHPUnit output with JSON, and one run ran a command outside the allow-list. Fixed with PAO_DISABLE=1 and an explicit rule to run only the test command. Third run matched standard PHPUnit output. See custom-subagents.md. |

Open items:
- Add a database connection test using RefreshDatabase (requires approval).
