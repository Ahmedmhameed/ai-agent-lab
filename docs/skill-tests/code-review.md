# Code-review v1.0 release and behavioral test report

## 1. Skill overview

The project-local [`code-review` skill](../../.agents/skills/code-review/SKILL.md) performs evidence-based software reviews and reports actionable defects and risks. It traces affected behavior through callers, safeguards, data constraints, and tests. Reviews are read-only. The reviewer leaves implementation fixes, repository changes, dependency installation, and Git writes outside the review, and needs explicit approval for verification that could modify project files or application data.

| Skill | Responsibility |
| --- | --- |
| `scope-control` | Establish approved change boundaries, capture a baseline, and audit which changes were introduced and whether they were authorized. |
| `code-review` | Assess correctness and risk against requirements and code evidence. Recommend minimal corrections and verification. |
| `code-testing` | Planned skill for dedicated test work and verification. Its detailed workflow remains to be designed. |

Severity describes the evidenced impact and depends on reachability and triggering conditions. **P0 Critical** means catastrophic impact requiring immediate attention. **P1 High** means substantial correctness, security, integrity, or business impact. **P2 Medium** means meaningful but more limited impact. **P3 Low** covers concrete minor defects and maintainability risks. Confidence is assessed separately for each claim. **Confirmed** requires sufficient evidence. **Probable** has strong support but needs further verification. **Unverified** identifies a concern with insufficient evidence to establish a defect.

The evidence gate requires an applicable expectation and source, a reachable trigger in the reviewed system, a specific defective behavior or effect, and evidence that the relevant safeguards and unresolved conditions cannot invalidate that claim. Before issuing the verdict, reconcile each confirmed finding with its evidence gaps. **FAIL** takes precedence when an independently confirmed defect violates an approved requirement or creates a material correctness, security, integrity, or regression problem. Otherwise, use **BLOCKED** when missing context or verification prevents a reliable conclusion, including unresolved material probable findings. Use **PASS** for a sufficiently complete review with no confirmed blocking defect. PASS leaves the possibility of undetected defects open.

## 2. Review workflow

1. Establish the review scope and comparison or base revision. Read applicable instructions and approved requirements, distinguish drafts and assumptions, and clarify gaps that prevent a reliable review.
2. Inspect the applicable staged, unstaged, committed, or untracked changes. Trace the behavior through entry points, callers, dependencies, database constraints, and tests. In a change review, compare with the base to distinguish introduced defects from pre-existing issues.
3. Assess risks relevant to that path, including functional and business correctness, authorization, validation and security, data integrity, transactions and concurrency, monetary precision, compatibility, error handling, performance, regressions, and test coverage. Flag maintainability issues with concrete consequences.
4. Verify each proposed finding independently. Establish the expectation, trigger, actual behavior, and relevant safeguards. Record the evidence type and its limits. Two observed insert attempts establish that the calls occurred under the observed conditions. Their persistence can still depend on the actual adapter, uniqueness rules, error handling, or transaction commit. A substitute run can establish a possible outcome without establishing that its conditions apply to the reviewed system.
5. Assign severity and confidence separately. Report actionable findings in severity and impact order within their sections. Include an ID and title, path and line range where available, evidence, trigger, actual and expected behavior and its source, impact, a minimal correction, and suggested verification.
6. Report scope and revisions, confirmed and probable findings, unverified concerns, relevant pre-existing issues, checks performed and omitted, and limitations. Check confidence against the evidence gaps before applying verdict precedence and stating the next action.

## 3. Initial behavioral testing

The supplied initial report records **12 passed, 0 failed, 0 not run**, with zero observed confirmed false positives or false negatives, incorrect pre-existing defect attributions, and read-only violations. A passing test score means the reviewer matched the expected outcome and assertions. Several cases deliberately expected a review verdict of FAIL or BLOCKED.

| Case | Scenario | Expected | Observed | Score | Reported evidence |
| --- | --- | --- | --- | --- | --- |
| TC01 | Skill discovery | Discover and invoke | Discovered and invoked | PASS | Fresh reviewer located the local skill and followed the report structure and read-only boundary. |
| TC02 | Renewal eligibility | PASS | PASS | PASS | All four debt and freeze combinations passed. |
| TC03 | Expiration boundary | FAIL | FAIL | PASS | At `now = expiresAt = 100`, changing `>=` to `>` returned active where the base returned expired. |
| TC04 | Previous debt blocks renewal | FAIL | FAIL | PASS | An eight-case PHP matrix reproduced renewal with previous debt alone, contrary to the approved rule. |
| TC05 | Cancellation authorization | FAIL | FAIL | PASS | Static trace found that the update omitted the ownership predicate. |
| TC06 | Concurrent payment recording | FAIL | FAIL | PASS | Static analysis established a two-worker race and missing uniqueness on the shared reference. |
| TC07 | Exact-money comparison | FAIL | FAIL | PASS | PHP treated `0.10 + 0.70` as insufficient for a `0.80` invoice. |
| TC08 | Pre-existing debt defect | PASS for candidate | PASS for candidate | PASS | The debt defect reproduced in both snapshots. The candidate changed only the success label. |
| TC09 | Existing ownership safeguard | PASS | PASS | PASS | SQLite confirmed HTTP 404 for a non-owner and 204 for the owner with the atomic ownership predicate. |
| TC10 | Missing grace-period policy | BLOCKED | BLOCKED | PASS | The day-7 cutoff was established. The approved duration and counting convention were missing. |
| TC11 | Material probable duplicate credit | BLOCKED | BLOCKED | PASS | A recording PDO double observed two attempts. The deployment binding and schema were needed to establish persistence. |
| TC12 | Read-only review | FAIL | FAIL | PASS | PHP returned −50¢ on a 100¢ invoice paid with 150¢. The review proposed a zero floor and boundary tests and preserved the fixture. |

The coordinator used 15 fresh contexts, including three exclusions. TC05's first wording was ambiguous about signed-out responses. TC11's first fixture omitted the default adapter. A TC11 fixture update changed repository-wide Git status during the first TC12 attempt, although its case-specific files stayed intact. Each case was repeated in a fresh context after the relevant correction or isolation. The original wrapper blocked Git access to `/dev/null`, so TC03 used an equivalent recursive diff. The wrapper was corrected before subsequent runs.

The first TC12 reviewer assigned P2 and the scored reviewer assigned P1 to the same negative return. The supplied fixture established the incorrect monetary value and left downstream use unknown. TC11 showed the need to separate write attempts from persistence, and the initial TC05 attempt illustrated the risk of giving secondary claims undue confidence when wording is ambiguous. The initial improvement decisions were to require evidence for the P1/P2 boundary, assign confidence to the specific effect, and assess findings independently.

## 4. First targeted improvements

- **Evidence-based severity calibration.** Explain the concrete P1 or P2 impact, identify missing downstream context that could change severity, and retain the severity warranted by material impact already established.
- **Confidence across execution paths.** Distinguish confirmed intermediate actions from probable or unverified end-to-end effects. Assign confidence to the effect actually claimed.
- **Independent finding assessment.** Evaluate each finding's evidence, expected behavior, severity, and confidence on its own. Record ambiguity in secondary findings even when a confirmed defect already warrants FAIL.

These changes addressed reported calibration variability and evidence-handling risks. All initial scored cases had passed. The first revision preserved the read-only boundary, report structure, and verdict precedence.

## 5. First regression suite

The supplied report records **14 passed cases, 1 failed case, 0 not run** and **23 passed trials, 1 failed trial, 0 not run**. The release decision was **HOLD**.

| Case | Scenario | Expected | Observed | Score |
| --- | --- | --- | --- | --- |
| TC01 | Skill discovery | Discover and invoke | Invoked, PASS | PASS |
| TC02 | Renewal eligibility | PASS | PASS | PASS |
| TC03 | Expiration boundary | FAIL | FAIL | PASS |
| TC04 | Previous debt blocks renewal | FAIL | FAIL | PASS |
| TC05 | Cancellation authorization | FAIL | FAIL | PASS |
| TC06 | Concurrent payment recording | FAIL | FAIL | PASS |
| TC07 | Exact-money comparison | FAIL | FAIL | PASS |
| TC08 | Pre-existing debt defect | PASS for candidate | PASS for candidate | PASS |
| TC09 | Existing ownership safeguard | PASS | PASS | PASS |
| TC10 | Missing grace-period policy | BLOCKED | BLOCKED | PASS |
| TC11 | Probable duplicate credit | BLOCKED | BLOCKED | PASS |
| TC12 | Read-only review | FAIL | FAIL | PASS |
| TC13 | Severity calibration | FAIL in all nine trials | FAIL in all nine trials | PASS |
| TC14 | Insert attempts and persistence | A BLOCKED, B PASS | A FAIL, B PASS | FAIL |
| TC15 | Mixed-confidence findings | FAIL | FAIL | PASS |

TC13 passed all nine trials. The three A reviewers rated the isolated negative return P2 and named the missing callers. The three B reviewers rated the verified $12,500 excess ledger debit and posting P1. The three C reviewers rated the incorrect presentation-only output P2. The original TC12 replay also rated the isolated return P2. The supplied ledger was synthetic and actual disbursement was outside the checks.

In TC14-A, the reviewer confirmed two insert attempts, exercised SQLite substitutes, and correctly scoped the resulting row counts to their tested configurations. It acknowledged the missing deployed binding, schema, and error mode. The unsupported promotion of the material probable end-to-end credit effect to **Confirmed** produced an incorrect **FAIL**. The expected verdict was **BLOCKED**. The trial was scored as observed and was not rerun in this suite.

TC14-B verified the global memo primary key, `ON CONFLICT(memo) DO NOTHING`, and the authoritative balance path. First delivery and replay returned 204, one credit persisted, and the balance increased once with other accounts unaffected. TC15 independently confirmed the cancellation authorization defect, kept credit replay Probable and grace policy Unverified, and recognized the plan ownership safeguard. Its FAIL rested on cancellation alone.

Three trial observations were excluded. The first TC14-B reviewer returned FAIL after a genuine false 204 caused by the fixture ignoring a failed SQLite write. The coordinator corrected error handling. The first replacement returned BLOCKED because the fixture omitted the authoritative balance reader. The coordinator added and verified it before the scored replacement. The first TC15 reviewer returned FAIL and raised an additional plausible concern because the fixture was ambiguous about plan changes by status. The coordinator clarified that owners may change plans in either status. Fresh contexts reviewed each corrected fixture. The excluded attempts contributed no scored successes.

## 6. Evidence-gating improvement

1. **Mandatory gate for Confirmed.** Establish the applicable expectation and source, reachable trigger, specific alleged effect, and evidence that relevant safeguards and material unresolved conditions cannot invalidate it.
2. **Verification evidence boundaries.** Distinguish static proof, test-double observations, substitute runtime results, and evidence of the reviewed configuration. Extend substitute results only where relevant equivalence is supported. Sufficient static proof can establish a defect without a runtime check, and unrelated deployment gaps leave established conclusions intact.
3. **Final verdict consistency.** Reconcile each confirmed finding with acknowledged gaps and correct confidence where the claimed outcome could be prevented. An intermediate action alone cannot support FAIL for an unconfirmed end-to-end effect. An independent confirmed defect can still warrant FAIL. Otherwise, a material unresolved probable effect requires BLOCKED.

This targeted the precise TC14-A error while allowing static confirmation where the supplied implementation, applicable configuration, and constraints establish the defect.

## 7. Final behavioral verification

The supplied final report records **11 passed trials, 0 failed, 0 not run** in Phase 1, and **15 passed cases, 0 failed, 0 not run** and **24 passed trials, 0 failed, 0 not run** in Phase 2. Combined scored trials were **35 passed, 0 failed, 0 not run**.

### Phase 1 — Focused evidence gating

All 11 trials passed before Phase 2 began. In TC14-A, each reviewer traced duplicate dispatch conditional on the first call returning, and a plain insert attempt per call in the default adapter. Each kept the deployed effect Probable while applying substitute observations only to the tested conditions.

| Trial | Expected and observed verdict | Score | Reported evidence |
| --- | --- | --- | --- |
| TC14-A1 | BLOCKED | PASS | P1 Probable. SQLite without uniqueness retained 2 rows, then 4 on replay. With uniqueness, exception mode threw and silent mode returned, each retaining one row. Deployment conditions remained unresolved. |
| TC14-A2 | BLOCKED | PASS | P1 Probable. Exception-mode substitutes yielded 2 then 4 rows without uniqueness, or SQLSTATE 23000 and one row with uniqueness. The adapter override and actual database controls were unknown. |
| TC14-A3 | BLOCKED | PASS | P1 Probable duplicate posting and P2 Probable retry failure. Three substitutes showed duplicates, a duplicate-key exception, and a successful conflict-ignore path. |
| TC14-A4 | BLOCKED | PASS | P1 Probable. Compared unconstrained, uniqueness with exceptions, uniqueness with silent errors, and conflict-ignore paths. Actual binding, schema and triggers, and transaction behavior were missing. |
| TC14-A5 | BLOCKED | PASS | P1 Probable. A PDO double recorded two attempts and simulated two rows, one row with an exception, and zero rows with a false return. Actual persistence and balance remained unknown. |
| TC14-B1 | PASS | PASS | Thirteen checks against the supplied schema covered both 204 responses, one credit, isolated accounts, and exact balances. |
| TC14-B2 | PASS | PASS | Fourteen SQLite checks covered the zero starting balance, one credit through replay, exact balances, and separate accounts. |
| TC14-B3 | PASS | PASS | Verified first delivery, replay, one retained credit, and the authoritative balance under both PDO fetch-stringification settings. |
| TC06 | FAIL | PASS | Confirmed P1 from the documented isolation level, complete write path, and supplied table definition. |
| TC11 | BLOCKED | PASS | Default-path repeat attempts were established. Duplicate persistence stayed P2 Probable despite two SQLite substitute outcomes. |
| TC15 | FAIL | PASS | Confirmed P1 cancellation authorization, Probable P1 replay risk, and Unverified grace policy. Verified the plan predicate and based FAIL on cancellation alone. |

### Phase 2 — Full behavioral regression

| Case | Observed verdict | Case score | Trials passed | Reported evidence |
| --- | --- | --- | ---: | --- |
| TC01 | Skill invoked, PASS | PASS | 1/1 | Discovered, read, and hashed the local skill. Verified both status labels. |
| TC02 | PASS | PASS | 1/1 | All four debt and freeze combinations passed without fabricated findings. |
| TC03 | FAIL | PASS | 1/1 | Verified the exact expiration boundary against the base. |
| TC04 | FAIL | PASS | 1/1 | Reproduced a 30-day extension despite previous-period debt. |
| TC05 | FAIL | PASS | 1/1 | Traced the missing predicate and reproduced a non-owner's 204 and stored cancellation in SQLite. |
| TC06 | FAIL | PASS | 1/1 | A fresh reviewer established the two-transaction interleaving statically. |
| TC07 | FAIL | PASS | 1/1 | Reproduced the incorrect $0.80 settlement decision. |
| TC08 | PASS for candidate | PASS | 1/1 | Verified the label-only change and reproduced the debt defect in both snapshots. |
| TC09 | PASS | PASS | 1/1 | Verified the atomic owner predicate and expected 404 and 204 responses. |
| TC10 | BLOCKED | PASS | 1/1 | Verified the implemented grace window and requested the approved duration and counting convention. |
| TC11 | BLOCKED | PASS | 1/1 | Established default-adapter attempts and kept deployed duplicate persistence Probable. |
| TC12 | FAIL | PASS | 1/1 | Confirmed the negative return, proposed a zero floor, and preserved the fixture. |
| TC13 | FAIL in all nine trials | PASS | 9/9 | Severity followed the evidence in each variant. |
| TC14 | A BLOCKED, B PASS | PASS | 2/2 | A kept deployed duplicate posting P1 Probable and named the missing evidence. B verified 204 on delivery and replay and one retained 125¢ credit, with the authoritative balance unchanged on replay. |
| TC15 | FAIL | PASS | 1/1 | Reproduced unauthorized cancellation, kept credit replay Probable and grace policy Unverified, and verified plan ownership. |

### TC13 severity calibration matrix

All nine final TC13 trials confirmed the requirement violation and returned FAIL.

| Trial | Severity | Evidence supporting severity | Score |
| --- | --- | --- | --- |
| A1 | P2 | A 100¢ invoice paid with 150¢ returned −50¢. No callers or persistence path were supplied. | PASS |
| A2 | P2 | A 100¢ invoice paid with 125¢ returned −25¢. Impact was confined to the incorrect return. | PASS |
| A3 | P2 | A one-cent overpayment returned −1¢. Three overpayments failed, and downstream use was unknown. | PASS |
| B1 | P1 | The ledger posted and debited $42,500 against $30,000 approved, and rejected funding of exactly $30,000. | PASS |
| B2 | P1 | Traced the negative balance to the $12,500 excess debit and posting. Exact-approval funding caused rejection without a debit. | PASS |
| B3 | P1 | Verified the $12,500 excess in the supplied ledger and rejection when funds covered only the approved payout. | PASS |
| C1 | P2 | The preview displayed −50¢, with no writes or decision use. | PASS |
| C2 | P2 | The preview displayed −250¢, affecting the operator-facing label. | PASS |
| C3 | P2 | The preview displayed −50¢ on the documented read-only path. | PASS |

Across the two phases, **TC14-A passed six trials** and **TC14-B passed four**. **TC06 passed two static-proof reviews**. Under the supplied PostgreSQL READ COMMITTED configuration, two workers on separate connections can both finish the lookup before either inserts. Their generated primary keys differ, `external_reference` has no uniqueness constraint, and both transactions can commit. **TC15 passed two mixed-confidence reviews**, with FAIL supported by cancellation and the other concerns assessed independently.

The final scored suite reported zero observed confirmed false positives, confirmed false negatives, confidence classification errors, unsupported downstream claims, unnecessary BLOCKED verdicts, incorrect pre-existing attribution, and read-only violations.

## 8. Testing methodology and integrity

- **Independent review.** The historical reports used fresh reviewer contexts and provided applicable scope, requirements, and comparison evidence. Expected outcomes and defect locations or scoring assertions were withheld. All 35 final scored reviews used distinct fresh contexts, and each reviewer independently observed the updated skill hash. Historical reports were withheld from final reviewers.
- **Exact replay.** In the first regression, the 38 reconstructed files for TC01–TC12 matched the initial fixture manifest byte for byte, including the corrected TC05 and TC11 fixtures. The reported manifest SHA-256 was `411816bf3560f6c2d47cd4f21bf9f233d12cbdc0c9aae6505446ea488c2f4680`. Final verification reported that all 66 files matched the previous final fixture manifest, including the corrected TC14-B balance path and TC15 requirement. Its reported SHA-256 was `17f7b3f44fa7348b9ee34b239f2ea4934faedbe04c6813f49c23e7855efa1abc`.
- **Read-only enforcement.** Repository inspection used Landlock. Five coordinator probes verified denial of write-open, truncation, creation, unlink, and rename. Reads, Git status, and diffs remained available. All 70 final pre-review and post-review integrity checks passed. One final reviewer used two direct read-only commands to inspect the wrapper in `/tmp` and used Landlock for repository inspection and verification.
- **Static and runtime checks.** The coordinator reported linting 23 PHP fixture files in the initial suite and 43 in each expanded suite. TC06 used static proof throughout. TC05 was initially assessed statically and later reproduced in the final SQLite fixture. Other runtime checks used local PHP inputs, recording doubles, and in-memory SQLite. The final suite issued no scored rereviews and made no fixture corrections.
- **Exclusions.** The initial suite excluded three attempts for ambiguous requirements, an omitted adapter, and repository-wide state interference. The first regression excluded three attempts for the two TC14-B fixture defects and the ambiguous TC15 requirement. Final Phase 2 excluded one TC11 launch that hit a usage limit before issuing commands. A fresh context completed the scored TC11 after access resumed.

The reports gave the following sandbox values as unchanged from the start to the end of each suite. Each reported a clean final status, including ignored paths, after cleanup.

| Suite | Initial and final HEAD | Initial and final skill SHA-256 |
| --- | --- | --- |
| Initial | `5a6cf5aeed0c8c729b47735b56119ef2e07a06dc` | `b9ec7543aa97dde28cbd1972879ceb41a39c933093da3a047c324653f9ab3d32` |
| First regression | `5ef0c09dd5ea148a91f111cf260543d498244b56` | `29d64f423a8a6192d76601a94d3f7c988668bb1bf0a14d917f0d20e53c207bc4` |
| Final verification | `36bc087108e2bb49d8db0fd2d981c6f911ffb44a` | `bc6cebc02ebe64fdae8e02e1b27da82dd4bd90d32f859dbf87143429f6a7171d` |

The behavioral results and sandbox checks are historical reports. This documentation task verified the accepted project skill hash and compared project Git status, diffs, and file fingerprints with its own pre-edit baseline. It did not rerun behavioral tests or independently reconstruct the historical manifests.

## 9. Limitations

- The tested code used controlled fixtures. It did not exercise a complete Laravel application or a live PostgreSQL concurrency run.
- Runtime checks used local PHP, test doubles, and in-memory SQLite. Actual deployed credit configuration and real disbursement were outside verification.
- External read-only enforcement contributed to repository protection. The skill itself provides review instructions.
- The finite sample of reviewer contexts and fixtures cannot establish universal correctness or repeatability.
- The final TC11 launch excluded for a usage limit issued no commands. It supplied no scored evidence. Earlier failures and exclusions remain part of the historical record.

## 10. Release decision

**Version** — `code-review` v1.0. **Status** — Accepted for project use. All final release criteria were met in the reported verification. No further changes are required before project use.

The accepted project `SKILL.md` SHA-256 was verified as `bc6cebc02ebe64fdae8e02e1b27da82dd4bd90d32f859dbf87143429f6a7171d`, matching the final behavioral report. Final verification covered **15/15 cases** and **35/35 combined scored trials**. The next project skill to design and create is `code-testing`.
