# Exploring the project

## Run the examples

Start with `bash examples/run-lifecycle.sh` or the [local dashboard](../README.md#interactive-dashboard). Follow an HTTP failure through changes and recovery, then inspect a WordPress plugin fingerprint mismatch and restoration.

## Read the implementation

| Area | Source |
| --- | --- |
| Response classification | [Classifier](../src/Monitoring/Classifier.php) |
| Incident transitions and reminders | [State engine](../src/IncidentState/StateEngine.php) |
| Pending events and retry | [Event outbox](../src/IncidentState/EventOutbox.php) |
| Atomic state updates | [State store](../src/IncidentState/StateStore.php) |
| Directory hashing | [Fingerprint implementation](../src/Integrity/DirectoryFingerprint.php) |
| WordPress checks | [Integrity scanner](../src/Integrity/IntegrityScanner.php) |

The [technical case study](technical-case-study.md) describes the original infrastructure problem. [Validation records](validation.md) document the engineering checks. [Provenance and limitations](provenance-and-limitations.md) explains the evidence and scope of the independently written demo.

The public examples use fictional input, not production data. The approved example fingerprints establish consistency with local files, not vendor authenticity. The event outbox retries JSON output rather than sending email. No SLA, labor savings or measured uptime improvement is claimed.
