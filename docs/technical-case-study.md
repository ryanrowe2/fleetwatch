# From recurring WordPress failures to stateful monitoring

## The problem

During IT support work at California Machinery Movers, I investigated recurring PHP, WordPress and Elementor failures. I addressed Elementor compatibility issues across 31 installations and developed a PHP CLI monitor for a 128-domain inventory. Manually opening every website was not a practical way to detect recurring failures.

## Detecting failures

The original PHP utility used cURL with timeouts and TLS verification. It checked HTTP statuses, redirect destinations and response bodies for known application errors. A website can return HTTP 200 while displaying a critical WordPress error, so the status alone was not enough.

The public classifier reproduces those decisions with local response examples. It keeps ambiguous results unverified rather than assuming the site is healthy.

## Reporting changes

Reporting the same failure on every scheduled run creates noise. I used a JSON incident map to compare each check with the preceding result. A new failure should produce a report, a changed failure should produce another, and an unchanged error should remain quiet until a reminder is due.

The original uptime design used a six-hour reminder window. The integrity mode supplied a one-day interval, although the original reminder predicate excluded integrity. Fleetwatch implements separate clocks for each mode and target, plus recovery and retirement events. Its event outbox saves reports with the incident state before writing JSON.

## Checking plugin files

The original integrity mode inspected Elementor Core and Pro metadata, a must-use update lock and recursive directory hashes. Matching SHA-256 directory fingerprints provide a way to check whether sites expected to contain the same files have diverged.

Fleetwatch compares the files with an approved example baseline as well as each other. That detects changes even when all sites have been altered in the same way. The demonstration uses nonfunctional plugin fixtures, never genuine Elementor packages. Run `bash examples/run-integrity-demo.sh` to see a copied directory change and return to its original state. A matching hash establishes consistency with the configured baseline, not vendor authenticity.

## Reliability decisions

The original utility used local JSON state and stdout. Supporting context describes a cPanel uptime schedule at minutes 0 and 30, but the source does not establish execution history or integrity scheduling. Review found risks around direct state writes, concurrent runs, malformed state resets, redirects and symlink-sensitive hashing.

The independent implementation addresses those issues with locking, atomic writes, validated inputs, refusal of unsafe paths and a persistent outbox. Local storage keeps the application easy to run. Distributed monitoring would need shared transactional storage, authorized transport and an independent scheduler check.

## Verification

The public application is offline and testable without employer infrastructure. Run `php tests/run.php` and see the [validation records](validation.md). The source demonstrates implemented behavior, not measured uptime gains, historical alert delivery or a count of completed production remediations. The [provenance record](provenance-and-limitations.md) documents the supporting evidence.
