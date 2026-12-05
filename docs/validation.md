# Validation

This document records the **CMM-17** local engineering validation followed by **CMM-CI-02** external multi-runtime certification of the approved release. Earlier remediation test counts remain historical. The independent execution report and evidence bundle retain detailed gate output and release identities.

## Dashboard browser review — December 5, 2026 (UTC)

The [browser review run 47497175138](https://github.com/ryanrowe2/multi-site-reliability-monitoring/actions/runs/47497175138) rendered the revised dashboard at commit `35575b3d0859f317bc6c058c7e42d5ebccaeb272` using Chromium 158.0.8127.88 and Playwright. The review branch used the same dashboard and diagram source files as this presentation candidate. Its additional workflow was used for review only; the release workflow is unchanged.

All 11 example checks rendered at 1440 × 1000 and 390 × 844 browser viewports (22 successful checks). Assertions covered HTTP responses, selected scenarios, status totals, navigation, expandable fingerprints, JSON output, page width and responsive site tables. Both diagrams and the desktop/mobile scenario contact sheets were visually inspected.

| Screenshot | Scenario | Full-page PNG | SHA-256 |
| --- | --- | --- | --- |
| [Website monitoring](screenshots/dashboard-uptime.png) | 07:00 UTC, changed failure | 1440 × 1560 | `8a396d3a7b102241039c975accf1b5e1951462e3a5c8889fcecb923b4ee6b604` |
| [Plugin integrity](screenshots/dashboard-integrity.png) | 00:30 UTC, changed plugin files | 1440 × 1509 | `3297f58fb49375e40f645d645624d97ab9d5e6f8a593f45548a0977fa33ded82` |

The published PNG bytes were recovered from the review job output and independently hashed; both contain only PNG image-data and structural chunks. The release scanner pins these exact files, and the manifest records their digests. The existing CI workflow remains the required publication gate.

## Historical hosted CI — December 4, 2026

[PR #11 post-merge run](https://github.com/ryanrowe2/multi-site-reliability-monitoring/actions/runs/47489934564) passed all three PHP 8.2, 8.3 and 8.4 jobs. Each version ran the 346-test suite, static analysis, syntax checks, SVG validation and release checks.

## Historical validation records

### Dashboard revision — local verification (November 28, 2026)

The unchanged certified monitoring engine is now presented through a loopback-only dashboard. The PHP 8.4.24 local suite passed 346 tests (the original 334 plus twelve dashboard and screenshot-control regressions). The original 89.4–89.6% coverage figures below remain historical, not newly measured for this revision. Both CLI demonstrations, browser rendering, bounded scenario selection, observation history, suspended-incident timing, complete fingerprint expansion and independent baseline comparisons, screenshot pins and release manifest checks passed locally. The dashboard revision still requires its own protected-branch CI matrix; Composer/PHPStan, Xdebug and PHP 8.2/8.3 were not available in this local execution environment.

## External certification — CMM-CI-02 (November 12, 2026)

The independent execution report and exact evidence ZIP are retained separately from this publication source archive. The final approved ZIP is `cmm17-ci02-validated-candidate.zip` (SHA-256 `013d532626e6b59d9dc13bb155c3a7b5f0f815108f5b7a813c0278bb881729a6`). The candidate added the authentic Composer lockfile and corrected two test-harness defects; application code, workflows, and dependency constraints were unchanged.

| Gate | PHP 8.2.32 | PHP 8.3.6 | PHP 8.4.24 |
| --- | --- | --- | --- |
| Regression tests | 334 pass | 334 pass | 334 pass |
| Xdebug in-process line coverage | 89.6% (1331/1486) | 89.6% (1331/1486) | 89.4% (1328/1486) |
| Composer strict validation and dependency install | PASS | PASS | PASS |
| PHPStan (`composer analyse`, configured level 1) | PASS | PASS | PASS |
| PHP syntax, SVG validation, publication scan, manifest verification | PASS | PASS | PASS |

All **30 final gates** passed, including clean release extraction and manifest validation. Composer 2.11.2 generated the real dependency lockfile with `phpstan/phpstan` 2.3.5. Coverage counts executable lines in-process, excluding separately invoked CLI subprocesses. These are **external execution-host results**, not GitHub-hosted Actions results. The publication itself still requires authorization and post-publication hosted CI verification.

## Executed local checks

| Check | Observed result |
| --- | --- |
| `php tests/run.php` | **334 passed, 0 failed**, including CMM-17 permanent regressions |
| `php tools/lint.php` | Full PHP source, tools, tests and fixtures pass syntax validation |
| `php tools/publication_scan.php --release .` | Strict publication scan succeeds with pinned PyYAML 6.0.3 available |
| `php tools/validate_svg.php` | All packaged static SVG files pass the restricted XML validator |
| `php tools/verify_manifest.php .` and `sha256sum -c MANIFEST.sha256` | Exact packaged payload and SHA-256 digests verified after building the archive |
| `bash examples/run-lifecycle.sh` and `bash examples/run-integrity-demo.sh` | Offline incident and integrity examples run |
| Independent ZIP-extraction audit | **69/69 checks passed**, including 2,650 classifier cases, end-to-end no-false-recovery scenarios, corrupt outbox rejection, 49 negative credential probes, positive scanner controls, and a 1,000-host simulation |
| Portable Unicode NFC comparison | **6,000 randomized samples**, zero mismatches with Python's NFC implementation in the compared sample |
| Independent state transition properties | **25,000** transitions, **62,580** generated events, zero unexpected failures |
| Fleet-scale tests | **1,000** example failing hosts and **31** example Elementor sites completed |

All tests use reserved hostnames, offline fixtures and temporary state. No test contacts company infrastructure. Failure of stdout, malformed persisted state, no-evidence content policies, structural HTML ambiguity, credential parser permutations, and missing schema-2 outboxes are covered by permanent regression tests or the independent audit.

## Health and persistence contracts

Healthy page status requires positive, interpretable content evidence; success codes alone and empty policy objects do not allow recovery. CSS computed-layout cases that cannot be verified offline remain unverified. A controlled endpoint may instead provide a machine-readable JSON health contract (`json_health.field` and `json_health.equals`), with exact schema validation, duplicate-key rejection and HTTP 200 required.

State writes validate against the same schema accepted by reads. Schema version 2 requires the event outbox. Legacy version 1 states with nonempty history but no outbox are rejected until an operator chooses the explicit backup-and-acknowledgment migration tool; missing undelivered event content cannot be reconstructed. Event engine and outbox share one field-length acceptance contract.

## Reproduce locally

```bash
python3 -m pip install -r requirements-security.txt
php tests/run.php
php tools/lint.php
php tools/validate_svg.php
php tools/publication_scan.php --release .
php tools/verify_manifest.php .
sha256sum -c MANIFEST.sha256
bash examples/run-lifecycle.sh
bash examples/run-integrity-demo.sh
```

Use an isolated Python virtual environment for the pinned YAML scanner in CI or production-like workstations.

## Historical hosting and operational boundaries

- **Hosted GitHub Actions:** The original CMM-CI-02 certification preceded hosting. Current hosted results are available in [Actions](https://github.com/ryanrowe2/multi-site-reliability-monitoring/actions); the historical external report is retained below.
- **Operational limits:** This repository is an independent offline implementation. It does not establish live transport correctness, browser-equivalent rendering, actual message delivery, outage reduction, deployed scheduling, or measured business outcomes. At-least-once output delivery requires downstream event-ID deduplication.
- **Publishing rights:** Sanitization and successful static scanning do not authorize publishing employer intellectual property. Confirm rights to the independently authored demo and approval to disclose the employer name and historical scope before any GitHub write.

The external certification logs retain runtime-version evidence. The exact original archive checksum provides the immutable engineering baseline; any later documentation-only publication overlay has its own Git tree identity and must not be represented as the original ZIP.
