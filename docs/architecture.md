# Architecture

The CLI has two modes: website monitoring and plugin integrity. Each feeds the incident engine. For example, at 00:30 Site A returns HTTP 500. The classifier turns that observation into a finding, the engine opens an incident, and the state store persists the incident together with its event. The next identical response leaves the incident open without producing a duplicate event. The dashboard runs these same CLI checks against the included examples.

```mermaid
flowchart TD
  A[Website responses] --> C[Classify website status]
  B[WordPress files] --> D[Compare plugin fingerprints]
  C --> E[Current findings]
  D --> E
  E --> F[Compare with previous check]
  F --> G[Save incident state and pending events]
  G --> H[Claim event batch]
  H --> I[Write JSON to stdout]
  I -->|Write and flush succeed| J[Acknowledge claimed events]
  I -->|Output fails| K[Release claim for retry]
  K --> G
```

| Component | Responsibility |
| --- | --- |
| [Configuration](../src/Support/Config.php) | Validate the selected mode, reserved hostnames and local paths. |
| [Classifier](../src/Monitoring/Classifier.php) | Evaluate transport, HTTP, redirects and page content. |
| [Incident engine](../src/IncidentState/StateEngine.php) | Compare findings with prior state and track incidents, unknown results and reminders. |
| [Event outbox](../src/IncidentState/EventOutbox.php) | Store pending events, claim a batch and acknowledge only claimed IDs. |
| [State store](../src/IncidentState/StateStore.php) | Lock, validate, sync and atomically replace the JSON state file. |
| [Directory hashing](../src/Integrity/DirectoryFingerprint.php) | Hash ordered file and directory entries with SHA-256. Reject symlinks. |
| [Integrity scanner](../src/Integrity/IntegrityScanner.php) | Inspect plugin metadata, update locks and approved Core and Pro fingerprints. |
| [CLI](../bin/monitor.php) | Run checks, emit JSON and acknowledge output. |

## Incident state

Schema version 2 stores separate `modes` and `outbox` maps. Each mode records its checked inventory, confirmed issues, unknown targets, last run and unknown history. A target cannot appear in both the confirmed-issue and unknown-history maps.

Incidents record `first_seen`, `last_seen` and `last_notified`. `last_notified` records when the event entered the queue. Removing a website generates a retirement event. Recovery requires verified health. Unverified redirects and partial responses suspend the last confirmed issue without closing it. Prolonged uncertainty has its own verification-gap timer.

## Event reporting

Each event has a stable random ID. A run claims a batch for 120 seconds. Other runs can queue events but cannot acknowledge that batch. The CLI acknowledges only the claimed IDs after a successful stdout write and flush.

Failed writes release the batch for retry. After a crash, another run can reclaim it when the lease expires. Output is at least once: consumers should deduplicate repeated JSON events by ID.

## Persistence and capacity

Participating processes must share a trusted local filesystem. Transactions use `flock`, a temporary file, synchronization and atomic rename. POSIX directory sync is used where supported. 

The outbox accepts up to 10,000 pending events within a 3 MB serialized-state budget. The writer rejects state above its 5 MB readable limit. If a check would exceed capacity, the CLI drains an existing batch and returns exit code 2 without recording the incoming transitions. Retry the check. The separate `flush` mode drains pending events without evaluating new inputs.

## Monitoring gaps

Every configured target requires a complete observation. The output fields `unverified_targets` and `monitoring_gap_exceeded` report uncertainty and missed intervals when the CLI runs. A separate scheduler health check is needed to detect a job that never starts.

See [deployment and operations](deployment-and-operations.md) for scheduling, retry and production integration.
