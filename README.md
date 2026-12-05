# Multi-Site Reliability Monitoring

Fleetwatch is a PHP monitoring application for tracking website failures, managing incidents and verifying WordPress plugin integrity.

I built this independent reference based on my infrastructure support work with California Machinery Movers, including a 128-domain inventory and Elementor compatibility issues across 31 installations. The public demo uses fictional websites and plugin files. It makes no live network requests and sends no alerts.

[Dashboard](#interactive-dashboard) · [Quick start](#quick-start) · [Architecture](#system-architecture) · [Sample output](examples/sample-output/)

![Fleetwatch showing a TLS failure, site history and incident details](docs/screenshots/dashboard-uptime.png)

## Product demonstration

### Interactive dashboard

Run the dashboard from the repository root with PHP 8.2 or later and Bash:

```bash
php -S 127.0.0.1:8000 -t examples/dashboard examples/dashboard/index.php
```

Open `http://127.0.0.1:8000` and choose a step in the timeline. The dashboard runs the PHP CLI against local examples.

**Uptime monitoring:** Follow a website from its first HTTP failure through reminders, a TLS error, an unverified redirect and recovery. Inspect its status, error history and incident duration.

**WordPress integrity:** Compare Elementor Core and Pro directory fingerprints across sites. See which site differs from its configured baseline and when the original files are restored. Expand a fingerprint to view the full SHA-256 hash.

Incident durations reflect the demo timeline, not measured downtime. An unverified result does not establish recovery.

### WordPress integrity

![Fleetwatch comparing Elementor Core and Pro fingerprints against the approved example baseline](docs/screenshots/dashboard-integrity.png)

## Core functionality

| Component | Functionality |
| --- | --- |
| [Website monitoring](src/Monitoring/Classifier.php) | Classify connection, TLS, HTTP and redirect failures. |
| [Content verification](src/Monitoring/HtmlFaultDetector.php) | Identify application errors in page content. |
| [Incident tracking](src/IncidentState/StateEngine.php) | Track new failures, changes, reminders and recoveries. |
| [Event reporting](src/IncidentState/EventOutbox.php) | Store pending events and retry failed output. |
| [State storage](src/IncidentState/StateStore.php) | Preserve incident history between runs. |
| [Plugin integrity](src/Integrity/IntegrityScanner.php) | Compare WordPress plugin fingerprints and update locks. |
| [Dashboard](examples/dashboard/index.php) | Inspect website status, history and plugin changes. |

## Technology stack

| Layer | Technologies |
| --- | --- |
| Backend | PHP 8.2+, CLI |
| Frontend | Server-rendered HTML, responsive CSS |
| Storage | JSON, file locking, atomic writes |
| Integrity | SHA-256 |
| Testing | PHP regression suite, PHPStan, Composer, Xdebug, PyYAML |
| CI | GitHub Actions, PHP 8.2 / 8.3 / 8.4 |

## System architecture

![Fleetwatch monitoring architecture](diagrams/architecture.svg)

The classifier evaluates website responses while the integrity scanner checks local plugin files. Both pass their findings to the incident engine, which compares them with the previous run and saves changes along with pending events. The CLI writes event batches to JSON and acknowledges successful output. Failed output can be retried.

![Fleetwatch incident lifecycle](diagrams/incident-lifecycle.svg)

See the [architecture](docs/architecture.md) and [incident lifecycle](docs/incident-lifecycle.md) for implementation details.

## Quick start

PHP 8.2+ and Bash are sufficient to run the dashboard and CLI. No Composer installation, database, WordPress installation or external connection is required.

```bash
bash examples/run-lifecycle.sh
bash examples/run-integrity-demo.sh
```

View the [uptime example](examples/sample-output/incident-lifecycle.txt) or [integrity example](examples/sample-output/integrity-lifecycle.txt) without installing anything.

Run a single HTTP failure or plugin scan:

```bash
php bin/monitor.php uptime \
  --config config/demo.json \
  --responses examples/responses/failure.json \
  --state var/demo-uptime-state.json \
  --at 2026-01-01T00:00:00Z

php bin/monitor.php integrity \
  --config config/demo.json \
  --state var/demo-integrity-state.json \
  --at 2026-01-01T00:00:00Z
```

To replay pending output, run `php bin/monitor.php flush --mode uptime --state var/demo-uptime-state.json`. Event IDs remain stable across retries but differ between independent runs.

Exit codes: **0** completed, **1** input, runtime or output failure, **2** existing backlog drained without evaluating new input. Rerun the check after exit 2.

<details>
<summary>Legacy state migration</summary>

Use a copy of the old example state. Historical undelivered events cannot be reconstructed. Keep the automatic backup.

```bash
php tools/migrate_legacy_state.php --state /path/to/legacy-copy.json --acknowledge-unrecoverable-historical-alerts
```

Never apply this tool to employer infrastructure without authorization and a recovery plan.
</details>

## Engineering design

**Website health:** A successful HTTP response can still contain a WordPress error page. The classifier checks transport, status, redirects and bounded page content. Ambiguous responses remain unverified until there is positive evidence of health.

**Incident tracking:** A new or changed failure produces an event. Repeated failures stay quiet until a reminder is due. Removing a website retires its incident rather than marking it recovered. Long periods without verified results generate separate alerts.

**Reporting and storage:** File locking and atomic writes keep incident state and pending events together. The CLI claims up to 128 events at a time. Failed output remains pending, and consumers can use stable event IDs to deduplicate retries. This provides at-least-once handoff to stdout, not external alert delivery.

**Plugin integrity:** The scanner compares Core and Pro directories with configured SHA-256 baselines, checks plugin metadata and the update-lock file, and rejects unsafe filesystem entries. One invalid site does not stop the remaining checks.

Read more about [HTTPS diagnostics](docs/https-diagnostics.md), [WordPress integrity](docs/wordpress-integrity.md) and [deployment](docs/deployment-and-operations.md).

## Testing

The regression suite covers response classification, incident transitions, event replay, file locking, plugin integrity, dashboard history and publication safety.

```bash
python3 -m pip install -r requirements-security.txt
php tests/run.php
php tools/lint.php
php tools/validate_svg.php
php tools/publication_scan.php --release .
php tools/verify_manifest.php .
sha256sum -c MANIFEST.sha256
```

For the additional Composer and PHPStan checks:

```bash
composer validate --strict
composer install
composer analyse
```

The original certification recorded 334 passing tests on PHP 8.2, 8.3 and 8.4, with 89.4–89.6% in-process source coverage (excluding CLI subprocesses). The November 28 dashboard revision passed 346 tests on PHP 8.4.24. See [validation records](docs/validation.md) and [current CI](https://github.com/ryanrowe2/multi-site-reliability-monitoring/actions).

The release scanner permits only the two reviewed, hash-pinned dashboard screenshots. The manifest covers every tracked payload file except itself. Run strict release checks on a clean extraction before installing generated dependencies or creating state.

## Project background

While supporting California Machinery Movers, I investigated website failures, addressed Elementor compatibility issues across 31 installations and developed a PHP CLI monitor for a 128-domain inventory. Comparing each check with the previous result made it possible to report meaningful changes instead of repeatedly reporting the same failure.

Fleetwatch recreates those engineering concepts independently. No original employer code, inventory, credentials, logs, proprietary plugins or private records are included.

- [Technical case study](docs/technical-case-study.md)
- [Provenance and limitations](docs/provenance-and-limitations.md)
- [Security and release checks](docs/security-and-release.md)
- [Attribution](ATTRIBUTION.md) and [MIT license](LICENSE)

The MIT license applies only to the newly authored public material, not employer or third-party proprietary work.

<details>
<summary>Historical engineering and audit records</summary>

- [Engineering audit and remediations](docs/audit-and-remediation.md)
- [Consolidated remediation history](docs/remediation-history.md)
- [Version 15 audit remediation (Version 16)](docs/v15-comprehensive-remediation.md)
- [Version 14 audit remediation (Version 15)](docs/v14-independent-audit-remediation.md)
- [CMM-17 architectural remediation and re-audit](docs/cmm17-architectural-remediation.md)
- [Validation and reproducibility](docs/validation.md)

</details>
