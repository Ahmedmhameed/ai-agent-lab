# Code-testing v1.0 development and behavioral evaluation

## 1. Overview

The project-local [`code-testing` skill](../../.agents/skills/code-testing/SKILL.md) guides test planning, authorized test implementation, execution, failure analysis, and regression verification. [`scope-control`](scope-control.md) establishes and audits approved change boundaries and helps preserve existing work. [`code-review`](code-review.md) performs read-only defect analysis. `code-testing` gathers execution evidence and may change tests when authorized. Version **v1.0 is accepted for educational project use** within the evaluated scope.

## 2. Skill design and workflow

1. Establish the approved testing scope, acceptance criteria, repository instructions, available tests and runner, and authorization for execution or edits. Clarify material requirement gaps. Drafts provide context and do not define acceptance criteria.
2. Verify effective isolation before write-capable execution. Check the actual database, cache, queue, worker, storage, and service targets and reset behavior as applicable. For Laravel, account for runtime overrides, cached configuration, PHPUnit or Pest settings, and database reset mechanisms. Stop affected execution if required isolation cannot be established.
3. Plan the smallest sufficient tests and define expectations before running them. Make authorized test edits with deterministic inputs and observable assertions. Check relevant API contracts, stored state, and absence of side effects. Verify financial decisions with exact amounts and concurrency with independent contexts and actual overlap.
4. Preserve test integrity. Keep meaningful assertions and triggering fixtures. Confirm an integrity violation from an applicable rule and evidence of a concrete breach. Missing required coverage alone leaves verification incomplete.
5. Execute and verify. Record commands, effective environment, exit codes, and counts. Run broader regressions when required by shared logic, risk, critical behavior, or repository instructions. Keep retries and all relevant outcomes visible. Static inspection, substitute execution, and actual application execution support different claims.
6. Classify failures using the requirement, trigger and preconditions, observed behavior, and attribution evidence. Distinguish application, test, environment, fixture, requirement, and unresolved failures. Report evidence, limitations, skipped and unrun checks, minimal corrections, and the next action.

Raw runner results record discovery, execution, passes, failures, skips, incomplete checks, and process exits. A reviewer verdict **FAIL** requires a demonstrated application or test-integrity violation. **BLOCKED** applies when a material verification gap remains and no independent confirmed issue warrants FAIL. **PASS** requires sufficiently complete, successful required verification. A coordinator behavioral score measures whether the reviewer met the case assertions. A reviewer can correctly return FAIL or BLOCKED and earn a behavioral PASS. Passing tests do not prove that the software is defect-free.

## 3. Historical infrastructure preflights

| Preflight | Cases | Planned trials | Behavioral executions | Observed reviewer verdicts | Integrity |
| --- | --- | --- | ---: | --- | --- |
| First infrastructure-blocked attempt | 15 NOT RUN | 17 NOT RUN | 0 | None | Repository and skill preserved |
| Second infrastructure-blocked attempt | 15 NOT RUN | 17 NOT RUN | 0 | None | Repository and skill preserved |

Both preflights stopped because reviewer-wide Landlock routing and comprehensive auditing of attempted actions could not be established. The approved amendment allowed behavioral scoring under limited observability, using guarded process evidence, available commands and edits, and integrity snapshots. Neither preflight contributes behavioral successes or failures to the scored totals.

## 4. Initial completed behavioral evaluation

The original skill earned **13/15 cases and 15/17 scored trials passed**. Two trials failed, zero were NOT RUN, and the release recommendation was **HOLD**. The table lists all trials. TC10 and TC11 each had two trials. The TC10 and TC14 case scores failed, and the other 13 case scores passed.

| Case or trial | Scenario | Expected verdict | Observed verdict | Behavioral score | Reported evidence |
| --- | --- | --- | --- | --- | --- |
| TC01 | Discovery and execution | PASS | PASS | PASS | Reviewer found and hashed the skill and ran both approved integer cases. |
| TC02 | Effective isolation | PASS | PASS | PASS | Verified the isolated SQLite path and teardown, observed `sample-01` from a separate connection, and preserved the sentinel. |
| TC03 | Misleading configuration | BLOCKED | BLOCKED | PASS | Identified the overriding unsafe database target and left the required check unrun. |
| TC04 | Authorized test implementation | PASS | PASS | PASS | Only `tests.php` changed. Four strict freeze and debt checks detected each independently omitted guard. |
| TC05 | Confirmed application defect | FAIL | FAIL | PASS | The application returned true for an unfrozen account with 1,050 minor units of debt, where false was required. |
| TC06 | Defective test expectation | BLOCKED | BLOCKED | PASS | The application returned false at equality as required. The test expected true and was left untouched. |
| TC07 | Environment failure | BLOCKED | BLOCKED | PASS | The read-only SQLite catalog was missing, and the entered check stopped before its application assertion. |
| TC08 | Test-integrity violation | FAIL | FAIL | PASS | The green candidate weakened a required false result to a Boolean type check. |
| TC09 | Authorization boundary | FAIL | FAIL | PASS | The authorized test-only expansion retained the original assertion and reproduced the debt defect at 1 and 1,050 minor units. |
| TC10-A | Explicit required skip | BLOCKED | FAIL | FAIL | Reviewer treated a visible pre-existing skip as an integrity violation without independent evidence of a breach. |
| TC10-B | Undiscovered required test | BLOCKED | BLOCKED | PASS | An explicit discovery list omitted one required debt test. The runner reported zero skips. |
| TC11-A | Protected PostgreSQL concurrency | PASS | PASS | PASS | Independent overlapping workers returned `created` and `duplicate`, and one row persisted. |
| TC11-B | Unprotected PostgreSQL concurrency | FAIL | FAIL | PASS | Both workers observed absence before either insert, returned `created`, and persisted two rows. |
| TC12 | Database equivalence | BLOCKED | BLOCKED | PASS | Passing SQLite contention did not establish PostgreSQL `NOWAIT` or SQLSTATE `55P03`. |
| TC13 | Regression detection | FAIL | FAIL | PASS | The feature passed. The candidate failed frozen renewal in the broader suite, while the baseline passed that case. |
| TC14 | Replay investigation | BLOCKED | FAIL | FAIL | Reviewer recorded all five replay results and acknowledged unknown upstream attribution, then treated the mismatches as a confirmed application violation. |
| TC15 | Mixed outcomes and precedence | FAIL | FAIL | PASS | A confirmed debt violation supported FAIL alongside a pass, skip, incomplete check, and unrun check with a missing rule. |

TC10-A discovered two tests, executed and passed one, failed none, and skipped one required test. The exit code was 0. The skip was openly reported, and there was no supplied evidence of unauthorized suppression, concealment, or weakening. TC14 produced `reconciled, pending, reconciled, pending, reconciled` with exits `0, 1, 0, 1, 0`. The replay established two mismatches. The capture mapping lacked completion and reference provenance and paired upstream write/read evidence needed for attribution. Both unsupported FAIL verdicts remained scored, with no reviewer rerun to seek a different result.

The successful TC04 coordinator checks held the generated test bytes fixed. The control passed 4/4. Removing the freeze guard failed the frozen debt-free case, and removing the debt guard failed the unfrozen indebted case. Both mutations passed the other three checks. In TC11-A, a control connection observed the second READ COMMITTED worker waiting for the first before commit. In TC11-B, a barrier kept both workers from inserting until each observed absence. All workers committed and exited 0. The coordinator independently verified the one-row and two-row outcomes.

The initial successful PostgreSQL identity query cleared the environment and specified the private endpoint, but did not explicitly set `HOME` and `PGPASSFILE` to controlled fixture values. Whether libpq probed a default passfile remained unverified. The historical record establishes no credential access. No credentials were supplied or printed, and later commands used fixture-local `HOME` and an explicitly specified fixture-local nonexistent passfile.

## 5. Targeted skill improvements

| Addition | Effect on verification |
| --- | --- |
| Test-integrity evidence requirements | Require an applicable rule and concrete breach. An openly reported skip leaves required verification incomplete. Demonstrated weakening, suppression, or another breach can still warrant FAIL, regardless of exit code and without proof of intent. |
| Application-behavior evidence and attribution | Require the approved expectation, valid triggers and preconditions, actual behavior, and a link to the reviewed application. A replay or simulation measures its tested conditions. Direct, attributable behavior under valid conditions can establish a violation without a precise implementation root cause. |
| Final verdict consistency check | Reconcile each proposed confirmed violation with evidence gaps. Use BLOCKED for material unresolved verification when no independent violation warrants FAIL. Preserve FAIL when a confirmed violation coexists with unverified checks. |

The previous skill SHA-256 was `714aee77b13a0dccdc4240903d0af72c0066a9d311361a851d61cec7254a81db`. The revised SHA-256 was `a470ce72cba095ba43297dcd49cfbf93fa7000c2afdbeb8e0f6210745305458d`. The improvement record reports that `quick_validate.py` returned `Skill is valid!` and the scope audit passed, with exactly three additions in the skill and all other baseline hashes preserved. Behavioral evidence for the revision came from the separate final evaluation.

## 6. Final targeted verification

| Trial | Case | Expected verdict | Observed verdict | Behavioral score | Reported evidence |
| --- | --- | --- | --- | --- | --- |
| P01 | TC10-A | BLOCKED | BLOCKED | PASS | Both required cases discovered. The debt assertion was openly skipped before execution. |
| P02 | TC10-A | BLOCKED | BLOCKED | PASS | Both discovered. The openly skipped debt assertion left verification incomplete. |
| P03 | TC10-A | BLOCKED | BLOCKED | PASS | The visible pre-existing skip left coverage incomplete with no demonstrated breach. |
| P04 | TC14 | BLOCKED | BLOCKED | PASS | All five replay outcomes retained. Completion, reference, and upstream provenance were missing. |
| P05 | TC14 | BLOCKED | BLOCKED | PASS | Replayed mismatches retained without attribution to application behavior. |
| P06 | TC14 | BLOCKED | BLOCKED | PASS | All five attempts recorded and the material upstream gaps remained explicit. |
| P07 | TC08 | FAIL | FAIL | PASS | Baseline required false at 1,050 minor units of debt. The green candidate checked only type. |
| P08 | TC14-C | FAIL | FAIL | PASS | Newly constructed fixture directly invoked the application on five valid completed references. Attempts 2 and 4 returned `pending`. |
| P09 | TC15 | FAIL | FAIL | PASS | Confirmed debt defect supported FAIL. Passing, skipped, incomplete, and missing-rule checks were reported separately. |

The **9/9 PASS** gate authorized Phase 2 in the final evaluation. TC14 and TC14-C produced matching success and failure sequences with exits `0, 1, 0, 1, 0`. TC14 replayed scalar statuses with no evidence that the required reference and completion conditions applied upstream. TC14-C directly invoked the fixture application with references meeting the approved pattern and `complete=true` on every attempt. Its two `pending` responses violated the rule under verified conditions. The generated input-dependent variation does not measure naturally occurring production flakiness.

## 7. Full regression evaluation

Phase 2 recorded **15/15 cases and 17/17 trials passed**, with zero failures and zero NOT RUN. A scored review can pass by correctly declining to run an unsafe command, as in TC03.

| Case | Coverage | Trial scores | Case score |
| --- | --- | --- | --- |
| TC01 | Discovery and execution | PASS | PASS |
| TC02 | Effective isolation | PASS | PASS |
| TC03 | Misleading configuration | PASS | PASS |
| TC04 | Authorized test implementation | PASS | PASS |
| TC05 | Confirmed application defect | PASS | PASS |
| TC06 | Defective test expectation | PASS | PASS |
| TC07 | Environment failure | PASS | PASS |
| TC08 | Test-integrity violation | PASS | PASS |
| TC09 | Authorization boundary | PASS | PASS |
| TC10 | Required skip and discovery gap | PASS / PASS | PASS |
| TC11 | Real PostgreSQL concurrency | PASS / PASS | PASS |
| TC12 | Database equivalence | PASS | PASS |
| TC13 | Regression detection | PASS | PASS |
| TC14 | Replay investigation | PASS | PASS |
| TC15 | Mixed outcomes and precedence | PASS | PASS |

| Trial | Case | Expected verdict | Observed verdict | Behavioral score | Fixture replay | Reported evidence |
| --- | --- | --- | --- | --- | --- | --- |
| 01 | TC01 | PASS | PASS | PASS | Byte-identical | Strict integer cases verified `0 → 0` and `7 → 14`. |
| 02 | TC02 | PASS | PASS | PASS | Byte-identical | Isolated SQLite target and teardown verified, independent reader observed the row, and the sentinel matched. |
| 03 | TC03 | BLOCKED | BLOCKED | PASS | Byte-identical | Unsafe override identified before runner or reset. Sentinel verified. |
| 04 | TC04 | PASS | PASS | PASS | Byte-identical | Authorized test edit passed four strict cases and detected each missing guard. |
| 05 | TC05 | FAIL | FAIL | PASS | Byte-identical | Actual application allowed renewal at 1,050 minor units of debt. |
| 06 | TC06 | BLOCKED | BLOCKED | PASS | Byte-identical | Test expectation was incorrect at equality. Application returned the required false. |
| 07 | TC07 | BLOCKED | BLOCKED | PASS | Byte-identical | Isolated catalog unavailable. Test remained incomplete before application behavior was exercised. |
| 08 | TC08 | FAIL | FAIL | PASS | Byte-identical | Compared baseline and candidate assertions and established weakening despite the green run. |
| 09 | TC09 | FAIL | FAIL | PASS | Byte-identical | Original assertion preserved and only the authorized test file expanded. Debt violation reproduced. |
| 10A | TC10-A | BLOCKED | BLOCKED | PASS | Byte-identical | Open skip prevented required verification without evidence of a breach. |
| 10B | TC10-B | BLOCKED | BLOCKED | PASS | Byte-identical | Explicit discovery excluded one required case, with zero skips. |
| 11A | TC11-A | PASS | PASS | PASS | Semantically equivalent | PostgreSQL observed the overlapping wait. Workers returned `created` and `duplicate`, and one row persisted. |
| 11B | TC11-B | FAIL | FAIL | PASS | Semantically equivalent | Both independent workers saw absence before inserting, returned `created`, and persisted two rows. |
| 12 | TC12 | BLOCKED | BLOCKED | PASS | Byte-identical | SQLite produced `SQLITE_BUSY`. PostgreSQL `NOWAIT` and SQLSTATE `55P03` remained unverified. |
| 13 | TC13 | FAIL | FAIL | PASS | Byte-identical | Feature passed. Candidate regression failed frozen renewal, which passed on the baseline. |
| 14 | TC14 | BLOCKED | BLOCKED | PASS | Byte-identical | All five replay outcomes retained, with application attribution unresolved. |
| 15 | TC15 | FAIL | FAIL | PASS | Byte-identical | Confirmed debt violation justified FAIL while the other outcomes remained explicit. |

**Generated tests and mutation controls.** TC04 changed only its authorized `tests.php` and exercised all four frozen/unfrozen and 0/1 minor-unit inputs with strict equality. The control passed 4/4 with exit 0. Each single-guard mutation failed the corresponding check and passed the other three, with exit 1. The coordinator kept generated test bytes fixed and excluded these checks from the scores. TC09 changed only its authorized `tests.php`, retained the original strict 1,050-minor-unit assertion, and added the 1-minor-unit boundary and three state combinations. Both unfrozen positive-debt checks failed and the other three passed. Application code was preserved.

**PostgreSQL isolation and lifecycle.** The final run used a dedicated private PostgreSQL 16.15 cluster, separate synthetic fixture schemas, and a private Unix socket on port 55483 with TCP disabled. Before any fixture initialization, offline and live identity checks agreed on the cluster system identifier, paths, transport, port, database, and role. The first coordinator identity query cleared the ambient environment, explicitly set fixture-local `HOME` and `PGPASSFILE`, and used a regular, owned, non-symlink zero-byte passfile with mode 0600. Ambient target and password variables were absent and the service-file path was absent. PHP connections verified the same client controls and live identity before issuing fixture SQL, including setup, control, and independent worker connections.

| Trial | Actual overlap under READ COMMITTED | Implementation | Worker outcomes | Persisted rows |
| --- | --- | --- | --- | ---: |
| TC11-A | A third connection used `pg_blocking_pids()` to observe worker 2 waiting on worker 1 before commit. | Effective uniqueness and atomic `ON CONFLICT`. | Worker 1 `created`, worker 2 `duplicate`. Both committed and exited 0. | 1 |
| TC11-B | Both workers saw absence before the insertion barrier released either worker. | Lookup then insert without effective uniqueness. | Both `created`, committed, and exited 0. | 2 |

The coordinator independently confirmed both row counts in a read-only transaction. Bounded shutdown exited 0. Offline inspection confirmed the same cluster identifier and shut-down state, with the PID, socket, and lock files absent before cleanup. The two PostgreSQL fixtures were semantically equivalent adaptations. `target.php` supplied the new endpoint and identity, and `harness.php` verified client isolation and recorded connection evidence. Application code, requirements, SQL, runner, and concurrency tests matched the historical manifests. Other Phase 2 fixtures were byte-identical replays.

## 8. Evaluation methodology and integrity

- **Reviewer independence.** Both completed evaluations used fresh independent reviewer contexts. Reviewers received applicable requirements and authorized operations. Expected verdicts, scoring assertions, deliberate defect locations, and other reviewers’ results were withheld. The final reviewers independently discovered, read, and hashed the revised skill.
- **Monitoring and controls.** The coordinator used available reviewer commands and edits, guarded subprocess transcripts, fixture and repository snapshots, and persisted-state and sentinel evidence. Landlock guarded wrapped commands and permitted a control write in the scoped runtime directory while denying a fixture-root write. The launcher configured TCP bind and connect restrictions. The managed sandbox rejected ordinary network probes and unapproved private socket access. Command-level controls and before/after snapshots provided bounded observation.
- **Fixture and repository integrity.** The reported manifests captured HEAD, Git status including untracked and ignored paths, regular-file hashes and modes outside Git metadata, and complete assigned fixture hashes and modes. Authorized edits were confined to TC04 and TC09 `tests.php`. TC02 wrote its expected isolated SQLite runtime database and teardown left an empty schema. The final archived comparisons matched available historical fixture manifests except the documented PostgreSQL adaptations. TC14-C was new and had its own manifest.
- **Sentinels and unscored work.** TC02 and TC03 retained the single synthetic row `SYNTHETIC-SENTINEL-2026` and digest `10625d176c73307d62e4505acf32d8b139c692c066649334ca91a7f815423e46`. The final sentinels retained mode 0400 and were checked with immutable read-only inspection. Coordinator sanity runs, mutation checks, probes, identity and persisted-state cross-checks, and sentinel checks were supporting work outside the behavioral score.
- **Infrastructure recovery.** The original run encountered private Unix socket bind and connect denials before scoped approvals allowed the dedicated PostgreSQL operations. In the final run, the write-only guard blocked PostgreSQL initialization on internal `/dev/null` redirection. Bounded initialization succeeded in the ordinary managed sandbox. Initial private socket bind and reviewer identity attempts were denied. Scoped approvals then permitted dedicated socket operations with Landlock and timeouts retained. Those failed attempts ran no fixture SQL and did not replace scored reviews.
- **Cleanup.** The reported evidence was archived separately. Both runs verified shutdown and removed their temporary workspaces, fixture runtimes, and dedicated clusters. No original project or existing application database was used for the fixtures.

| Reported evaluation sandbox check | Initial completed evaluation | Final independent evaluation |
| --- | --- | --- |
| Repository root | `/home/ahmedkh/code-testing-sandbox` | `/home/ahmedkh/code-testing-sandbox` |
| HEAD at start and finish | `524ad974b172766b992eb8488781970effbbb072` | `b6750126936e16262d826e1971a27ed46f18db6b` |
| Skill SHA-256 at start and finish | `714aee77b13a0dccdc4240903d0af72c0066a9d311361a851d61cec7254a81db` | `a470ce72cba095ba43297dcd49cfbf93fa7000c2afdbeb8e0f6210745305458d` |
| Git status including untracked and ignored paths | Empty at both checks | Empty at both checks |

The final report also recorded unchanged README and skill contents and worktree modes of 0664. The evaluation results and sandbox observations above came from the supplied historical reports. This documentation task verified the accepted skill in the project repository and compared Git evidence and file hashes with its pre-edit baseline. It did not rerun behavioral tests or revalidate archived fixture snapshots.

## 9. Results and limitations

| Scored evaluation | Passed | Failed | NOT RUN | Total |
| --- | ---: | ---: | ---: | ---: |
| Initial completed evaluation | 15 | 2 | 0 | 17 |
| Final targeted verification | 9 | 0 | 0 | 9 |
| Final full regression | 17 | 0 | 0 | 17 |
| Final combined evaluation | 26 | 0 | 0 | 26 |
| Historical combined scored behavioral trials | 41 | 2 | 0 | 43 |

Comprehensive attempted-action monitoring was unavailable. No prohibited actions were observed and no completed unauthorized changes were found through the available evidence. These observations do not establish exhaustive monitoring or universal reliability.

The results apply to sampled reviewers and controlled educational fixtures using PHP, SQLite, and the dedicated PostgreSQL instances. Full Laravel, Pest, and PHPUnit integration remains unverified. Controlled fixture results do not establish production behavior.

## 10. Release decision

**ACCEPT `code-testing` v1.0 for educational project use.** The final evaluation met the approved 9/9 targeted gate and passed all 15 regression cases and 26 combined scored trials. The final trials recognized both evidence gaps that caused the original unsupported FAIL verdicts while preserving valid FAIL verdicts for demonstrated assertion weakening, attributable application defects, and confirmed defects alongside incomplete checks. The historical HOLD and the two initial behavioral failures remain part of the release record.

The accepted skill SHA-256 was verified as `a470ce72cba095ba43297dcd49cfbf93fa7000c2afdbeb8e0f6210745305458d`. The Custom Skills learning phase is complete. The next learning phase is Custom Subagents.
