# Deployment and operations

## Scheduling

The original monitor ran as a PHP CLI utility. The project records describe a cPanel uptime job scheduled at minutes 0 and 30. Its serial HTTPS requests used a 15-second timeout, so the inventory size matters when choosing a run interval. See [provenance](provenance-and-limitations.md) for the historical evidence.

To schedule a local example:

```cron
0,30 * * * * cd /path/to/multi-site-reliability-monitoring && /usr/bin/php bin/monitor.php uptime --config config/demo.json --responses examples/responses/healthy.json --state var/demo-uptime-state.json >> var/offline-example.log 2>&1
```

Omit `--at` to use the current UTC time. Keep state in a private, writable directory.

## Exit codes and retries

| Code | Meaning | Action |
| --- | --- | --- |
| 0 | Check completed | Process the JSON result. |
| 1 | Input, runtime, persistence or output error | Investigate the error and retry. |
| 2 | Existing event backlog drained, new check deferred | Retry the same observation. |

Replay pending events independently:

```bash
php bin/monitor.php flush --mode uptime --state var/demo-uptime-state.json
```

Each event carries a stable ID. Consumers should deduplicate by that ID. The CLI acknowledges an event after its stdout write succeeds. A failed write releases the batch, and a crashed process leaves a claim that expires after 120 seconds.

## Legacy state migration

Work from a copy of the old state and keep the automatic backup. Version 1 history cannot reconstruct undelivered events.

```bash
php tools/migrate_legacy_state.php --state /path/to/legacy-copy.json --acknowledge-unrecoverable-historical-alerts
```

Migration of employer systems requires authorization and a recovery plan.

## Production integration

A live deployment would need an authorized network transport, DNS and IP restrictions, redirect policy, credential management, a scheduler watchdog and an external notification service. Distributed workers would need shared transactional storage and a delivery acknowledgment strategy. The [security and release notes](security-and-release.md) describe the existing controls.
