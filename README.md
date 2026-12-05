# Fleetwatch — Multi-Site Reliability Monitoring

Fleetwatch tracks website health, follows incidents from detection to recovery, and identifies unexpected changes to WordPress plugin files.

I developed the original PHP monitor while supporting a 128-domain inventory at California Machinery Movers and resolving Elementor compatibility issues across 31 installations. Fleetwatch brings those monitoring concepts together in an independently written application that can be explored locally using saved website responses and example plugin files.

[Website monitoring](#website-monitoring) · [Plugin integrity](#plugin-integrity) · [Architecture](#system-architecture) · [Run Fleetwatch](#interactive-dashboard)

## Website monitoring

![Fleetwatch website monitoring dashboard](docs/screenshots/dashboard-uptime.png)

A website returns HTTP 500 at 00:30. At 01:00 the same error persists, so Fleetwatch keeps the incident open without repeating the report. Six hours after detection it issues a reminder. At 07:00 a TLS failure replaces the HTTP error, and the existing incident is updated.

The dashboard shows the current diagnosis, the checks that led to it, the event history, and the time since detection. Select any check to explore how the incident evolves.

| Time (UTC) | What happened | Event recorded |
| --- | --- | --- |
| 00:00 | Both sites respond successfully | — |
| 00:30 | Site A returns HTTP 500 | Incident opened |
| 01:00 | Same HTTP error | — |
| 06:30 | HTTP error persists; reminder due | Reminder |
| 07:00 | Secure connection fails | Failure changed |
| 07:30 | Redirect leaves health unverified | — |
| 08:30 | Verification gap reaches one hour | Verification gap |
| 09:00 | Healthy response confirms recovery | Incident recovered; verification restored |

The 8h 30m from first detection to recovery is the span between observations in this replay. The missed-check interval at 06:30 is reported separately.

Website health depends on more than HTTP status: a WordPress critical-error page can return HTTP 200. The classifier also examines page content, redirects and connection failures. [HTTPS diagnostics](docs/https-diagnostics.md)

## Plugin integrity

![Fleetwatch WordPress plugin integrity dashboard](docs/screenshots/dashboard-integrity.png)

Two WordPress sites are expected to contain the approved Elementor Core and Pro files. Fleetwatch calculates a SHA-256 fingerprint of each plugin directory and compares it with the configured reference.

| Elementor Pro | Fingerprint prefix | Result at 00:30 |
| --- | --- | --- |
| Approved files | `3625c8c41543…` | Reference |
| Site A | `c39bb2da5987…` | Files changed |
| Site B | `3625c8c41543…` | Matches reference |

At 00:30 one file changes on Site A. Its Pro fingerprint no longer matches the approved files; Core remains unchanged. At 01:00 the original file is restored, the fingerprints match again and Fleetwatch closes the incident.

A directory fingerprint reflects names and contents, so it can reveal changes even when the displayed version has not changed. The scanner also checks version metadata and the configured update-lock file. Comparing every site against an approved reference catches fleet-wide drift that a comparison between sites alone would miss. [WordPress integrity](docs/wordpress-integrity.md)

## System architecture

![Fleetwatch monitoring architecture](diagrams/architecture.svg)

Website responses and plugin files enter separate diagnostic paths. Both produce findings for the incident engine, which compares the latest evidence with stored history. The state and pending events are saved together; the CLI writes a batch of events as JSON. The dashboard runs the example sequences and displays their results.

![Fleetwatch incident lifecycle](diagrams/incident-lifecycle.svg)

[Architecture and data flow](docs/architecture.md) · [Incident lifecycle](docs/incident-lifecycle.md)

## Engineering decisions

| Problem | Design |
| --- | --- |
| A broken page returns HTTP 200 | Inspect the response content as well as the status. |
| Repeated checks discover the same problem | Keep incident history; report changes and scheduled reminders. |
| A redirect or incomplete response obscures health | Preserve the unresolved incident until health is established. |
| Concurrent runs write the same state file | Lock the transaction and replace the JSON file atomically. |
| The process fails while writing an event | Save events with the incident state, then retry unacknowledged output. |
| Plugin files drift across installations | Compare SHA-256 fingerprints against configured baselines. |

The event queue uses stable event IDs so consumers can recognize repeated output after retries. See [deployment and operations](docs/deployment-and-operations.md) for scheduling and integration.

## Interactive dashboard

Requirements: PHP 8.2+ and Bash. Clone the repository and run from its root:

```bash
php -S 127.0.0.1:8000 -t examples/dashboard examples/dashboard/index.php
```

Open `http://127.0.0.1:8000`. Select **Uptime monitor** or **Plugin integrity**, then move through the checks. Expand a fingerprint for the full SHA-256 value or open the JSON result to inspect the underlying evidence.

## Command-line examples

```bash
bash examples/run-dashboard-lifecycle.sh
bash examples/run-integrity-demo.sh
```

The first script reproduces all eight dashboard uptime checks. The shorter [six-check example](examples/sample-output/incident-lifecycle.txt) uses `bash examples/run-lifecycle.sh`. See the [integrity output](examples/sample-output/integrity-lifecycle.txt) for the three file-comparison checks.

Run one website check with a saved response:

```bash
php bin/monitor.php uptime \
  --config config/demo.json \
  --responses examples/responses/failure.json \
  --state var/demo-uptime-state.json \
  --at 2026-01-01T00:00:00Z
```

## Implementation and testing

PHP 8.2+ · HTML · CSS · JSON · SHA-256 · PHPStan · GitHub Actions

| Component | Source |
| --- | --- |
| Website diagnostics | [Classifier](src/Monitoring/Classifier.php), [HTML fault detector](src/Monitoring/HtmlFaultDetector.php) |
| Incident tracking | [State engine](src/IncidentState/StateEngine.php) |
| Reliable event output | [Event outbox](src/IncidentState/EventOutbox.php), [state store](src/IncidentState/StateStore.php) |
| Plugin integrity | [Integrity scanner](src/Integrity/IntegrityScanner.php), [directory fingerprint](src/Integrity/DirectoryFingerprint.php) |
| Dashboard | [PHP interface](examples/dashboard/index.php) |

```bash
python3 -m pip install -r requirements-security.txt
php tests/run.php
php tools/lint.php
php tools/validate_svg.php
```

[CI runs](https://github.com/ryanrowe2/multi-site-reliability-monitoring/actions) · [Validation records](docs/validation.md)

## Project background

The [technical case study](docs/technical-case-study.md) explains the original monitoring problem and the engineering decisions behind Fleetwatch.

[Project provenance](docs/provenance-and-limitations.md) · [Security and release checks](docs/security-and-release.md) · [Attribution](ATTRIBUTION.md) · [MIT license](LICENSE)

<details>
<summary>Historical engineering and audit records</summary>

- [Engineering audit and remediations](docs/audit-and-remediation.md)
- [Consolidated remediation history](docs/remediation-history.md)
- [Version 15 audit remediation (Version 16)](docs/v15-comprehensive-remediation.md)
- [Version 14 audit remediation (Version 15)](docs/v14-independent-audit-remediation.md)
- [CMM-17 architectural remediation and re-audit](docs/cmm17-architectural-remediation.md)

</details>
