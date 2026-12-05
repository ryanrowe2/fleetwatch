# Security and release checks

## Release validation

Run the following on a clean extraction of the tracked files:

```bash
python3 -m pip install -r requirements-security.txt
php tools/publication_scan.php --release .
php tools/verify_manifest.php .
sha256sum -c MANIFEST.sha256
```

The release scanner checks for symlinks, generated directories, unexpected file types, invalid text, credential patterns, unsafe filenames and non-example email addresses. Its YAML and SVG validators cover configuration, workflows and diagrams. Use the working-tree scan (`php tools/publication_scan.php`) during development.

The two reviewed dashboard PNGs are permitted at their exact paths and SHA-256 hashes. Tests reject modified, renamed, substituted and symlinked screenshots. All other raster media are rejected. The [browser review and screenshot record](validation.md#dashboard-browser-review--december-5-2026-utc) documents the reviewed captures and their exact digests.

CI scans a clean `git archive HEAD` extraction and checks every manifest entry, including unlisted files. GitHub Actions dependencies are pinned by commit. Review archive contents and ownership before publishing. The scanner is heuristic and complements that review.

## Runtime safeguards

- Reserved example hostnames and confined local fixture paths.
- Redirect classification without following destinations.
- Symlink rejection during directory hashing, state writes and lock acquisition.
- File locking, atomic JSON replacement and supported file/directory synchronization.
- Persistent event queue with bounded batch leases and replay.
- Size limits of 1 MB for configuration and 5 MB for response and state files.
- Validated configuration and state schemas, including required outbox fields.

The CLI stops on malformed state rather than resetting incident history. Oversized inputs fail as controlled errors. Production integration and scope are documented in [deployment](deployment-and-operations.md) and [provenance](provenance-and-limitations.md).


## Version 6 audit: PHP-embedded secret patterns

Strict scanning now rejects representative credential-looking assignments embedded in PHP `putenv` strings and `const` declarations, in addition to existing WordPress constants, private-key markers, environment assignments and common token forms. Tests use entirely invented values. The scanner is intentionally a **heuristic warning gate**, not a comprehensive secret detector; review each new source file, fixture, documentation file, CI workflow, and license/ownership claim before any publication.

## Version 8 release gates

The strict publication scanner additionally recognizes ordinary PHP secret-bearing assignments such as a literal value assigned to a variable ending in `password`, `token`, `secret`, or `api_key`. Tests construct synthetic values at runtime so secret-shaped dummy assignments are not inadvertently included in the release. This heuristic is supplemental; human review and independent secret detection remain essential. The PHP syntax gate now scans all packaged PHP fixtures as well as application source, tests and tools.

## Version 9 PHP assignment scanning

The strict scanner adds PHP token inspection of literal credentials assigned through associative arrays, indexed variables and object properties, including short password literals. Comments and plain explanatory source strings are excluded from this syntactic check. Existing regex checks continue to cover other publication files and representative secret formats. These are heuristics and must **not** replace a separate full-source, ownership and confidentiality review.

## Version 10 publication safeguards

Strict scanning now inspects nested/minified JSON credential keys structurally rather than relying on line starts. It rejects static-SVG diagrams containing scripted elements, `on*` event attributes, executable or external `href` resources, entity declarations, and embedded active content. Both are conservative gates intended to produce reviewable failures; neither is a proof of complete information security. The automated tests construct synthetic strings at runtime to avoid packaging realistic credentials.

The JSON state reader rejects duplicate object members before associative decoding, including escaped spellings that resolve to the same key. Configuration loading uses the same safeguard. An incomplete persisted history does not silently become an empty incident history.

## Version 11 release-safety additions

The strict scanner normalizes camelCase and acronym/snake-case/dashed credential field names in JSON (including `dbPassword`, `accessToken`, `refreshToken`, and `jwtSecret` forms), rejects nonempty sensitive numeric/compound values, and rejects duplicate JSON object names before parsing. Synthetic regression values are built at test execution time. The SVG release policy is deliberately static-only: `<style>` and `<link>` nodes, CSS imports, external URL references, and executable content fail the scan. The CI workflow explicitly uses read-only repository token permissions.

**The scanner is still heuristic.** Use an independently maintained secret scanner and perform a human copyright/confidentiality review before any actual public GitHub publication.


## Version 12 release scanner controls

The release scan rejects nested YAML credential keys including `accessToken`, short passwords, database connection URLs containing userinfo, and representative flow-style YAML mappings. It also tokenizes PHP to inspect literal `define('APP_PASSWORD', '...')`-style constants beyond the fixed WordPress names. SVG inspection is **fail-closed and narrowly scoped** to the two static diagrams in this package: any entity reference, hyperlink attribute, active element, remote resource or scripting mechanism is rejected. The repository's own static `marker-end="url(#id)"` arrows remain permissible.

The YAML rules are intentionally conservative key/value checks, not a complete YAML parser; the SVG policy is a restrictive static-content filter, not a complete XML/SVG validator. Regex and token checks cannot prove all secrets are absent. A human rights/confidentiality review, independent secret scanner where available, and a clean archive review remain required before public release.


## Version 13 credential-bearing authorization and URLs

The strict scan now treats nonempty structured `authorization` fields in JSON/YAML as possible credentials and checks JSON scalar strings/YAML lines for scheme-prefixed connection URLs containing username/password userinfo. This closes the specific Version 12 independent-audit bypasses. Plain public example URLs remain accepted. The scanner is still deliberately heuristic; an independently maintained scanner, manual review, and employer work-product permission are required for publication.

## Version 14 release validation

The publication scan now identifies synthetic credentials in YAML `env` `name/value` sequences, Docker Compose-style `KEY=value` lists, and inline flow mappings, as well as JSON `credential(s)` container fields. The scanner also rejects malformed static-SVG XML structure. `php tools/validate_svg.php` is a separate CI step that verifies the two diagrams against the restricted, dependency-free static-XML grammar. This is not a comprehensive YAML or XML parser; an independent secret detector and human source/rights review remain essential.

## Version 15 publication controls

The structured-key policy now includes common `pass`/`pwd` abbreviations (including camelCase, underscores, environment lists, PHP literal variables, and structured JSON/YAML), with synthetic negative tests. Static SVG diagrams intentionally disallow **all inline `style` attributes**. That small allowlist eliminates CSS escape interpretation, including obfuscated external references, rather than depending on pattern recognition of every CSS URL syntax. Two packaged diagrams require no inline styles. The validator and strict publication scan both enforce the rule.

The scanner is a defense-in-depth gate, not proof that a package contains no credentials or protected company material. Manual review, a verified tracked-file manifest, and intellectual-property authorization remain separate release requirements.

## Version 16 release controls

The independent comprehensive audit discovered alias-normalization gaps (`DBPASS`, `PGPASSWORD`, `SERVICE_AUTH`, `db_uri`), PHP database connection-string literals (including adjacent concatenated tokens), YAML environment forms, and CSS-obfuscated SVG paint references. The scanner now checks these with broader structured-key aliases, executable PHP-token string inspection, the existing YAML policy, and a fail-closed static-SVG rule that rejects backslash escapes entirely. The SVG structure gate also requires the expected SVG namespace and rejects undeclared prefixes.

These controls were evaluated against the original 54-case synthetic scanner matrix and 77 new randomized/alias controls. **No content scanner can guarantee it finds every secret or prove intellectual-property rights.** The code remains a synthetic educational package; publish only after separate authorization and an independent human confidentiality review.

State persistence now applies **one identical validation contract to read and proposed write values** before atomic replacement. Directory `fsync` occurs after rename; if it fails, the state file is already committed, so the API reports a durability warning instead of falsely claiming the transaction was uncommitted. This does not guarantee preservation under unexpected power loss.

## CMM-17 structured release gate

Strict YAML/NEON scanning now uses a pinned Python 3 / PyYAML safe loader (`tools/scan_yaml.py` and `requirements-security.txt`). It decodes escaped keys, evaluates sequence mappings without assuming order, checks nested mappings and environment arrays, and rejects duplicate/unsupported mapping keys. Missing parser tooling fails the scan closed. CI installs the dependency in a dedicated virtual environment. PHP token screening covers concatenated string assignments under array and object properties; shell and text password checks no longer require long values. The scanner is still defense-in-depth and publication requires separate manual and legal review.
