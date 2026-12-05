# Fleetwatch — Multi-Site Reliability Monitoring

Fleetwatch is an offline PHP application for tracking website failures, managing incidents and checking WordPress plugin integrity.

I built it around a monitor I developed while supporting a 128-domain inventory at California Machinery Movers and resolving Elementor compatibility issues across 31 installations.

[Dashboard](#interactive-dashboard) · [Quick start](#quick-start) · [Architecture](#system-architecture) · [Sample output](examples/sample-output/)

![Fleetwatch website monitoring dashboard](docs/screenshots/dashboard-uptime.png)

## Interactive dashboard

Run the dashboard from the repository root:

```bash
php -S 127.0.0.1:8000 -t examples/dashboard examples/dashboard/index.php
```

Open `http://127.0.0.1:8000`. Choose a check to follow the history of the two sample sites.

In **Uptime monitor**, follow an HTTP 500 error through a reminder, a TLS failure and recovery. In **Plugin integrity**, compare Elementor Core and Pro directory hashes, then expand a hash to see its full SHA-256 value.

![Fleetwatch WordPress plugin integrity dashboard](docs/screenshots/dashboard-integrity.png)

## Core functionality

| Component | Functionality |
| --- | --- |
| [Website monitoring](src/Monitoring/Classifier.php) | Diagnose connection, TLS, HTTP and redirect failures. |
| [Page content](src/Monitoring/HtmlFaultDetector.php) | Detect WordPress and PHP error messages. |
| [Incident tracking](src/IncidentState/StateEngine.php) | Report new failures, changes, reminders and recoveries. |
| [Event reporting](src/IncidentState/EventOutbox.php) | Queue events and retry failed output. |
| [State storage](src/IncidentState/StateStore.php) | Store incident state between checks. |
| [Plugin integrity](src/Integrity/IntegrityScanner.php) | Compare plugin hashes, versions and update locks. |
| [Dashboard](examples/dashboard/index.php) | Browse website status, incident history and plugin changes. |

## Technology stack

PHP 8.2+ · HTML · CSS · JSON · SHA-256 · PHP regression suite · PHPStan · GitHub Actions

## System architecture

![Fleetwatch monitoring architecture](diagrams/architecture.svg)

The incident engine compares each result with the previous check. When an incident changes, it saves the new state and queues an event.

![Fleetwatch incident lifecycle](diagrams/incident-lifecycle.svg)

[Architecture and data flow](docs/architecture.md) · [Incident lifecycle](docs/incident-lifecycle.md)

## Quick start

Requirements: PHP 8.2+ and Bash.

```bash
bash examples/run-lifecycle.sh
bash examples/run-integrity-demo.sh
```

Run a single check:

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

View the [uptime output](examples/sample-output/incident-lifecycle.txt) and [integrity output](examples/sample-output/integrity-lifecycle.txt).

## Engineering design

A website can return HTTP 200 while displaying a critical WordPress error. The classifier checks page content alongside the HTTP response.

The incident engine suppresses repeated reports until a reminder is due. Events are written to a persistent queue so a failed write can be retried. The state file is updated under a lock using atomic replacement.

The integrity scanner checks each plugin directory against its configured fingerprint and compares files across sites.

[HTTPS diagnostics](docs/https-diagnostics.md) · [WordPress integrity](docs/wordpress-integrity.md) · [Deployment and operations](docs/deployment-and-operations.md)

## Testing

346 regression tests run on PHP 8.2, 8.3 and 8.4.

```bash
python3 -m pip install -r requirements-security.txt
php tests/run.php
php tools/lint.php
php tools/validate_svg.php
```

See [CI runs](https://github.com/ryanrowe2/multi-site-reliability-monitoring/actions) and [validation records](docs/validation.md) for test results, static analysis and release checks.

## Project background

The [technical case study](docs/technical-case-study.md) describes the original monitoring problem and the engineering decisions behind Fleetwatch. The public implementation uses sample data.

[Provenance and limitations](docs/provenance-and-limitations.md) · [Security and release checks](docs/security-and-release.md) · [Attribution](ATTRIBUTION.md) · [MIT license](LICENSE)

<details>
<summary>Historical engineering and audit records</summary>

- [Engineering audit and remediations](docs/audit-and-remediation.md)
- [Consolidated remediation history](docs/remediation-history.md)
- [Version 15 audit remediation (Version 16)](docs/v15-comprehensive-remediation.md)
- [Version 14 audit remediation (Version 15)](docs/v14-independent-audit-remediation.md)
- [CMM-17 architectural remediation and re-audit](docs/cmm17-architectural-remediation.md)
- [Validation and reproducibility](docs/validation.md)

</details>
