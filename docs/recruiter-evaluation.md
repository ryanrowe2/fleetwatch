# Exploring the project

## Run the examples

Start with `bash examples/run-dashboard-lifecycle.sh` or the [local dashboard](../README.md#interactive-dashboard). Start at 00:00 and follow Site A through HTTP 500, an unchanged check, a reminder, a TLS failure, an unverified redirect and recovery. In the integrity view, compare the approved Pro fingerprint with Site A at 00:30 and then at 01:00. Expand the full hash and JSON result to connect the interface with the CLI.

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

