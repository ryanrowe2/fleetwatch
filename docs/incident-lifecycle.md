# Incident lifecycle

The incident engine compares each check with the previous state and reports changes.

```mermaid
stateDiagram-v2
    [*] --> Healthy
    Healthy --> Open: New failure
    Open --> Open: Changed failure or reminder
    Open --> Unknown: Unverified response
    Unknown --> Open: Confirmed failure
    Unknown --> Healthy: Recovery
    Open --> Healthy: Recovery
    Open --> Retired: Site removed
    Unknown --> Retired: Site removed
```

| Time UTC | Example check | Event |
| --- | --- | --- |
| 00:00 | HTTP 200 | — |
| 00:30 | HTTP 500 | `new` |
| 01:00 | HTTP 500 | — |
| 06:30 | HTTP 500 | `reminder` |
| 07:00 | TLS failure | `changed` |
| 07:30 | Same-host redirect; health unknown | — |
| 08:30 | One hour without verified health | `verification_gap` |
| 09:00 | HTTP 200 with healthy content | `recovered`, `verification_restored` |

The table follows `bash examples/run-dashboard-lifecycle.sh`, the eight-check sequence used by the dashboard. The shorter `run-lifecycle.sh` skips uncertainty and recovers at 07:30. The 8h 30m dashboard span is measured from first detection to the confirming recovery check. At 06:30 the interval between checks exceeds the configured 30-minute cadence, and the output flags that gap independently of the incident reminder.

## Incident state

A new failure opens an incident. A changed diagnostic code or detail updates it. An unchanged failure produces a reminder when its interval expires. The examples use six hours for uptime and one day for integrity. Each target has its own clock. Removing a target retires its incident.

An unverified response moves the target to `unknown_history`, retaining its last confirmed fault. The target remains unresolved until another check confirms its condition. An unverified period reaching the configured threshold (one hour by default) produces `verification_gap`, followed by `verification_gap_reminder` when its reminder interval expires (six hours by default). A confirmed observation closes an escalated gap with `verification_restored`. Removing the target produces `verification_retired`. Short gaps close silently.

The state maps `issues` and `unknown_history` are mutually exclusive. A fault following an unknown period resumes or changes the last confirmed incident. A healthy observation closes it. The `last_seen` field tracks confirmed observations, and `last_notified` records the last queued event. A missing configured observation is an input error.

## Event queue

1. Lock the state file and save incident changes with their pending events.
2. Claim up to 128 events for 120 seconds.
3. Write the batch to stdout.
4. Acknowledge the claimed IDs after a successful write and flush. Release a failed batch for retry.

Concurrent runs may queue new events while a batch is claimed. A crashed process leaves a claim that expires, so later runs can retry. A crash after output can produce duplicate events. Consumers should deduplicate by the stable 32-character event IDs. An empty result may mean a stable period or an outstanding claim.

## State and backlog

The writer validates state before atomic replacement, using a file lock and file/directory sync where supported. Invalid JSON, malformed state, missing observations or clock rollback stop the check.

The queue has a 3 MB serialized-state admission budget and a 10,000-event limit. The state file itself has a 5 MB limit. When an incoming check would exceed queue capacity, the CLI drains an existing batch and returns exit code 2 with `monitoring_deferred: true`. Retry that observation.

Drain pending batches independently:

```bash
php bin/monitor.php flush --mode uptime --state var/demo-uptime-state.json
```

A concurrent claim may require a retry after its lease expires. See [deployment and operations](deployment-and-operations.md) for scheduling and external event processing.


## Persisted history invariants (Version 8 demonstration package)

A current-format snapshot must contain a complete `inventory`, `unknown` list, `unknown_history` map and `last_run`. Every recorded incident or unknown-history target belongs to the previous inventory. The keys of `unknown_history` must equal the previous unknown list, preserving verification-gap continuity. `issues` and `unknown_history` must have disjoint target keys. An unverified target can carry `last_confirmed_issue` inside `unknown_history` so its most recent confirmed fault is retained without asserting an active failure at the current observation. State snapshots from the older, pre-verification format remain accepted only when **none** of those new fields is present. Partial current-format snapshots fail closed and require explicit review/migration; there is no silent reconstruction of missing gap history.

The persistence reader checks raw JSON array-versus-object identity before associative decoding. `modes`, `outbox`, `issues` and `unknown_history` are JSON objects (including when empty); `inventory`, `unknown` and `pending` are JSON arrays. Invalid envelopes do not overwrite the original file on failure.

**Explicit migration boundary:** Earlier Version 7 state files may have represented a recently failed target in both `issues` and `unknown_history`. Such contradictory snapshots are rejected unchanged by Version 8. This offline demonstration offers no automatic migration; a private state operator must reconcile those records under a documented plan, never delete queued alerts to force a successful read.

## Version 9 lease-skew and history validation

A bounded five-minute tolerance prevents minor backward wall-clock adjustments from invalidating an otherwise active 120-second outbox claim. Leases with impossible far-future expiry values can still be reclaimed. This protects ordinary local clock changes only; it does not create monotonic distributed leases. Historical incident code, detail, and target lengths now conform to the event-outbox schema at load time, preventing an accepted old incident from later blocking recovery events. Invalid state requires explicit repair rather than silent reset.
