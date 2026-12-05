# WordPress and Elementor integrity

Run the integrity example:

```bash
bash examples/run-integrity-demo.sh
```

The script copies the example plugin directories, changes a file in one site, then restores it.

## Checks per site

| Check | Expected result |
| --- | --- |
| Core plugin | `wp-content/plugins/elementor/elementor.php`, configured header version and `core_baseline_sha256` |
| Pro plugin | Exactly one canonical `elementor-pro` directory, matching header version and `baseline_sha256` |
| Update lock | A nonempty must-use plugin file matching `update_lock_sha256` |

The scanner hashes sorted relative directory names, filenames and file contents with SHA-256. It compares each site against its configured fingerprints and compares Pro fingerprints across sites. A site with a baseline mismatch generates an incident even if other sites contain the same changed files.

## Metadata

Plugin headers must appear in a leading PHP block comment. The Pro version must appear in one top-level literal `define('ELEMENTOR_PRO_VERSION', '...')` declaration. Conditional definitions, functions and other executable fixture code are rejected.

The reference versions and hashes are in [config/demo.json](../config/demo.json). The scanner reads files directly rather than loading WordPress. See [project scope](provenance-and-limitations.md#repository-scope) for the sample files.

## Scan errors

Symlinks and unsafe paths are rejected. Unreadable files and missing plugin directories produce findings for the affected site while the other sites continue. An invalid root or configuration stops the run.

Error codes include `scan_error_unsafe_path`, `scan_error_hash`, `scan_error_unreadable` and `scan_error_invalid_fixture`. Diagnostic output uses these categories in place of raw exceptions and private absolute paths.
