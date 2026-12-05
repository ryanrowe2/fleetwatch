# Provenance and limitations

## Historical source evidence

Four user-supplied private PHP snapshots were inspected: `_cmm_monitor.php`, `_cmm_monitor(1).php`, `_cmm_monitor(2).php`, and `_cmm_monitor(3).php`. All were **1,016 lines** and byte-identical. These are four copies of the same snapshot. No snapshot alone authenticates the exact deployed date or production version.

The private source exhibits `probe_domain`, `emit_changes`, `run_uptime`, `run_integrity`, `directory_hash`, and JSON state operations, with literal 128-domain and 31-site inventories. The prior publication blueprint and LinkedIn exhibits supplied background and are not published here.

## Evidence classification

| Claim | Evidence level |
| --- | --- |
| PHP CLI code probes HTTPS and classifies several application-failure signatures | Present in historical source |
| Source has a six-hour uptime reminder setting | Present in historical source |
| Integrity mode passes a one-day reminder interval | Present in source, **but the historical reminder predicate excludes integrity** |
| Historical code includes 128 domains and 31 Elementor sites | Present in source inventories |
| A cPanel uptime schedule at minutes 0 and 30 was configured | Previously supplied supporting context, not independently established by the PHP source |
| Site remediation was performed across 31 installations | User-provided historical work context; not proven solely by this script |
| Public application tests pass | Independently executed tests on the new public implementation only |
| Employer-owned source can be published | Not established. Not published. |

## Repository scope

Fleetwatch is an independently written, offline reconstruction of the monitoring concepts. It uses reserved example domains, saved HTTP responses and nonfunctional plugin fixtures. The original source, private inventories, environment-specific versions, recipient addresses, credentials and production state remain private.

The original source was never imported. Its engineering issues are recorded in [audit and remediation](audit-and-remediation.md). Changes in Fleetwatch do not establish fixes to the historical deployment.

## Operational limits

The CLI reads local examples and writes JSON to stdout. It has no live network transport or external alert delivery. The dashboard replays those examples, and elapsed incident time measures the replay timeline rather than actual downtime. Plugin fingerprints compare local files with configured example hashes, not official vendor signatures. The update-lock file is a placeholder.

The public implementation is not deployed to employer infrastructure. Historical uptime gains, incident and email counts, recovery times, labor savings, SLAs and continuous operation were not independently measured. See [attribution](../ATTRIBUTION.md) for ownership and [license](../LICENSE) for the public material.
