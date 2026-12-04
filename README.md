# Multi-Site Reliability Monitoring

A full-stack PHP infrastructure monitoring reference that classifies website failures, tracks incident transitions, reliably stages reporting events, and detects WordPress plugin integrity drift using SHA-256 fingerprints.

An independent, synthetic portfolio application informed by operational troubleshooting experience. It runs entirely offline against fictional sites and fixtures.

**Professional context:** Informed by my work on a 128-domain inventory and Elementor compatibility issues across 31 installations. The public application uses fictional targets; see [project background and attribution](#project-background-and-attribution).

[Launch dashboard](#interactive-dashboard) · [CLI quick start](#quick-start) · [System architecture](#system-architecture) · [Sample output](examples/sample-output/)

![Website reliability dashboard showing an active TLS incident and event timeline](docs/screenshots/dashboard-uptime.png)

## Product demonstration

### Interactive dashboard

Launch the local demonstration from the repository root (PHP 8.2+ and Bash):

```bash
php -S 127.0.0.1:8000 -t examples/dashboard examples/dashboard/index.php
```

Open `http://127.0.0.1:8000`. Select a scenario step to inspect actual PHP CLI results. Each request replays a checked-in demonstration in disposable state; the dashboard does not perform live network requests, send alerts, or monitor employer infrastructure.

- **Uptime monitor:** healthy → HTTP failure → unchanged failure → six-hour reminder → TLS failure → unverified redirect → verification-gap alert → verified recovery.
- **Plugin integrity:** matching fingerprints → synthetic Pro plugin divergence → restored fingerprints. Inspect configured approved Core and Pro fingerprints beside observed values, with expandable complete hashes and plugin-specific findings.
- **Inspection:** per-site observation history, readable diagnostic labels, incident episode spans, first detection and latest transition, emitted events, monitoring gaps and expandable raw engine JSON. The incident span is elapsed simulated time, not measured downtime; unknown observations do not imply recovery.

### WordPress integrity diagnostics

![Plugin integrity dashboard showing synthetic SHA-256 fingerprint divergence](docs/screenshots/dashboard-integrity.png)

Both screenshots are real Chromium captures of the locally rendered application using output from the PHP engine. Counts represent two synthetic targets, not live operational telemetry.

## Core functionality

| Component | Implementation |
| --- | --- |
| Website classification | [Transport, TLS, HTTP, redirects and application errors](src/Monitoring/Classifier.php) |
| Content verification | [Structural fault detection](src/Monitoring/HtmlFaultDetector.php), [conservative visibility checks](src/Monitoring/InlineVisibility.php) |
| Incident lifecycle | [New, changed, reminder, recovery, retirement and verification gaps](src/IncidentState/StateEngine.php) |
| Reliable reporting | [Persistent event outbox, bounded batches, replay and acknowledgment](src/IncidentState/EventOutbox.php) |
| State persistence | [File locking, atomic JSON replacement and durability controls](src/IncidentState/StateStore.php) |
| Plugin diagnostics | [Metadata, update locks, approved fingerprints and cross-site comparisons](src/Integrity/IntegrityScanner.php) |
| Offline application | [PHP CLI](bin/monitor.php), [browser dashboard](examples/dashboard/index.php) and [automated validation](tests/run.php) |

## Technology stack

| Layer | Technologies |
| --- | --- |
| Backend | PHP 8.2+, standard-library CLI, PHP development server |
| Frontend | Server-rendered HTML, responsive CSS |
| Data and persistence | JSON, file locking, atomic replacement |
| Reliability and integrity | Stateful incident engine, durable outbox, SHA-256 |
| Validation | PHPStan, Composer, Xdebug, PHP regression suite, pinned PyYAML scanner |
| CI | GitHub Actions, PHP 8.2 / 8.3 / 8.4 |

## System architecture

![Monitoring architecture](diagrams/architecture.svg)

Synthetic HTTP observations and fixture directories enter separate classification and integrity paths. Both feed a shared incident transition engine, which atomically persists state and pending events. The CLI leases and emits bounded event batches, acknowledges successful stdout handoffs, and retains failed handoffs for replay. The dashboard renders the CLI's actual JSON output.

![Incident lifecycle](diagrams/incident-lifecycle.svg)

See [architecture and data flow](docs/architecture.md) for component boundaries and [incident lifecycle](docs/incident-lifecycle.md) for event semantics.

## Quick start

**Requirements:** PHP 8.2+ and Bash. The dashboard and core CLI need no Composer installation, database, WordPress installation, credentials or external requests.

```bash
# View the two deterministic offline demonstrations
bash examples/run-lifecycle.sh
bash examples/run-integrity-demo.sh
```

Preview the [incident lifecycle output](examples/sample-output/incident-lifecycle.txt) or [integrity lifecycle output](examples/sample-output/integrity-lifecycle.txt) without installing anything. Browse all [sample output](examples/sample-output/).

Run an individual synthetic HTTP failure or integrity scan:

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

To replay pending output: `php bin/monitor.php flush --mode uptime --state var/demo-uptime-state.json`. Event IDs are stable across replays but are randomly generated in independent runs. Exit codes: `0` completed, `1` input/runtime/output failure, `2` backlog drained with new monitoring deferred; rerun after backpressure.

<details>
<summary>Legacy state migration</summary>

To migrate a synthetic copy of pre-outbox state, acknowledge that historical undelivered events cannot be reconstructed and keep the automatic backup:

```bash
php tools/migrate_legacy_state.php --state /path/to/synthetic-legacy-copy.json --acknowledge-unrecoverable-historical-alerts
```

Never apply this tool to employer infrastructure without separate authorization and a recovery plan.
</details>

## Engineering design

### Website health and incident state

- Classifies transport errors, TLS, timeouts, HTTP statuses, redirect behavior and structural application failure messages using bounded inputs.
- Requires positive, interpretable evidence for recovery; ambiguous HTML, unsupported rendering rules and same-host redirects remain unverified. Machine-readable JSON health assertions offer stronger evidence.
- Differentiates new, unchanged, changed, reminded, recovered and retired conditions. Unknown observations suspend prior confirmed issues rather than inventing recoveries; prolonged uncertainty and missed expected runs are tracked separately.
- Commits incident history and pending events under an exclusive lock. Bounded delivery batches use stable IDs; failed stdout handoffs are replayed, and downstream consumers must deduplicate at-least-once output.

### WordPress integrity

- Evaluates synthetic Core/Pro plugin metadata, update locks and required approved SHA-256 directory fingerprints.
- Detects cross-site divergence without attributing problems to sites matching the approved baseline.
- Rejects unsafe filesystem entries and confines fixture inspection to local paths. One invalid site does not block sibling checks.

See [HTTPS failure classification](docs/https-diagnostics.md), [WordPress integrity and hashing](docs/wordpress-integrity.md), and [operational deployment considerations](docs/deployment-and-operations.md).

## Testing and engineering quality

The original CMM-CI-02 certification recorded **334 passing tests** per PHP version (8.2, 8.3 and 8.4) and **89.4–89.6% in-process source line coverage**, excluding CLI subprocesses. The dashboard revision adds twelve regression tests; **346 passed locally on PHP 8.4.24**. See [validation evidence](docs/validation.md) and the repository's [CI results](https://github.com/ryanrowe2/multi-site-reliability-monitoring/actions) for current matrix verification.

The regression suite covers classification, state transitions, unknown observations, outbox replay, locking, filesystem integrity, adversarial publication inputs, dashboard scenario validation, observation history, episode timing, independent fingerprint comparisons and exact reviewed screenshot checks.

Run the complete local checks:

```bash
python3 -m pip install -r requirements-security.txt
php tests/run.php
php tools/lint.php
php tools/validate_svg.php
php tools/publication_scan.php --release .
php tools/verify_manifest.php .
sha256sum -c MANIFEST.sha256
```

Composer and PHPStan are optional development dependencies for the core demo, but required by hosted CI:

```bash
composer validate --strict
composer install
composer analyse
```

The strict release scanner verifies the complete publication payload, including the two exact SHA-256-pinned, metadata-free screenshots. All other raster files remain prohibited. The release manifest includes every tracked payload file except itself. Run strict release checks against a clean extraction before adding generated dependencies or state.

## Project background and attribution

While supporting California Machinery Movers, I investigated WordPress failures, addressed Elementor compatibility issues across **31 installations**, and developed a PHP CLI monitor for a **128-domain inventory**. The historical monitoring approach compares current failures against persisted state to identify actionable changes rather than repeatedly reporting the same outage.

This independently written reference demonstrates those engineering concepts using fictional data. It excludes original employer source, domain inventories, credentials, logs, proprietary plugin packages and private operational records. It is not a production network monitor and makes no claim of measured uptime improvement, delivered email counts or live transport certification.

See [technical case study](docs/technical-case-study.md), [provenance and limitations](docs/provenance-and-limitations.md), [release safeguards](docs/security-and-release.md), [attribution](ATTRIBUTION.md), and [MIT license](LICENSE). MIT applies only to newly authored public material; it does not grant rights to employer or third-party materials.

<details>
<summary>Historical engineering and remediation records</summary>

- [Engineering audit and remediations](docs/audit-and-remediation.md)
- [Consolidated remediation history](docs/remediation-history.md)
- [Version 15 comprehensive audit remediation (Version 16)](docs/v15-comprehensive-remediation.md)
- [Version 14 independent audit remediation (Version 15)](docs/v14-independent-audit-remediation.md)
- [CMM-17 architectural remediation and re-audit](docs/cmm17-architectural-remediation.md)
- [Validation and reproducibility](docs/validation.md)
- [Recruiter evaluation](docs/recruiter-evaluation.md)

</details>
