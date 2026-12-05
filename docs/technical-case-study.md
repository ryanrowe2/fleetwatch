# From recurring WordPress failures to stateful monitoring

## The problem

During IT support work at California Machinery Movers, I investigated recurring PHP, WordPress and Elementor failures. I addressed Elementor compatibility issues across 31 installations and developed a PHP CLI monitor for a 128-domain inventory. Manually opening every website was not a practical way to detect recurring failures.

## Detecting failures

The original PHP utility used cURL with timeouts and TLS verification. It checked HTTP statuses, redirect destinations and response bodies for known application errors. A website can return HTTP 200 while displaying a critical WordPress error, so the status alone was not enough.

Fleetwatch models those checks using saved responses. Uncertain results have their own incident state.

## Reporting changes

Reporting the same failure on every scheduled run creates noise. I used a JSON incident map to compare each check with the preceding result. A new failure should produce a report, a changed failure should produce another, and an unchanged error should remain quiet until a reminder is due.

The original uptime design used a six-hour reminder window. The integrity mode supplied a one-day interval, although the original reminder predicate excluded integrity. Fleetwatch implements separate clocks for each mode and target, plus recovery and retirement events. Its event outbox saves reports with the incident state before writing JSON.

## Checking plugin files

The original integrity mode inspected Elementor Core and Pro metadata, a must-use update lock and recursive directory hashes. Matching SHA-256 directory fingerprints provide a way to check whether sites expected to contain the same files have diverged.

Fleetwatch compares the files with an approved example baseline as well as each other. That detects changes even when all sites have been altered in the same way. Run `bash examples/run-integrity-demo.sh` to change a copied plugin directory and restore its original contents.

## Reliability decisions

The original utility used local JSON state and stdout. The uptime schedule described in the project records was a cPanel job at minutes 0 and 30. A review highlighted risks around direct state writes, concurrent runs, malformed state resets, redirects and symlinks.

The independent implementation addresses those issues with locking, atomic writes, validated inputs, refusal of unsafe paths and a persistent outbox. Local storage keeps the application easy to run. Distributed monitoring would need shared transactional storage, authorized transport and an independent scheduler check.

## Further reading

[Architecture](architecture.md) · [Validation records](validation.md) · [Project provenance](provenance-and-limitations.md)
