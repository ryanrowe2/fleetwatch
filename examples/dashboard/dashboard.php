<?php

declare(strict_types=1);

namespace Portfolio\Dashboard;

use RuntimeException;

/** Only checked-in demo scenarios can be selected. */
function scenarios(): array
{
    return [
        'uptime' => ['Healthy', 'New failure', 'Unchanged failure', 'Six-hour reminder', 'Changed failure', 'Unverified redirect', 'Verification gap', 'Recovered'],
        'integrity' => ['Consistent fleet', 'Fingerprint divergence', 'Restored matching fingerprints'],
    ];
}

/** Display copy is separate from the exact CLI headings validated by replay(). */
function displayScenarios(string $mode): array
{
    return $mode === 'integrity'
        ? ['Matching files', 'Changed plugin files', 'Files restored']
        : scenarios()[$mode];
}

/** Context for each fixed replay step; engine output supplies all displayed status and events. */
function scenarioContext(string $mode, int $step): array
{
    return [
        'uptime' => [
            ['Both sites are healthy', 'Both sites return HTTP 200 and satisfy the page health checks. There are no open incidents.'],
            ['An incident opens', 'Site A returns HTTP 500. Fleetwatch records the new failure and opens an incident.'],
            ['The error persists', 'Site A still returns HTTP 500. The incident stays open; a repeat event is unnecessary.'],
            ['A reminder is due', 'The HTTP error persists six hours after detection. A reminder is recorded. The long interval between checks is flagged separately.'],
            ['The failure changes', 'Site A previously returned HTTP 500. The latest check cannot establish a secure connection. Fleetwatch updates the existing incident.'],
            ['Health is uncertain', 'Site A returns a redirect. The destination has not been checked, so the last confirmed failure stays unresolved.'],
            ['Verification gap', 'Site A has remained unverified for an hour. Fleetwatch reports the gap and retains the unresolved incident history.'],
            ['Recovery confirmed', 'Both sites pass the health checks. Fleetwatch closes the incident and records that verification has been restored.'],
        ],
        'integrity' => [
            ['Both sites match', 'Elementor Core and Pro fingerprints match the configured references on both sites.'],
            ['One plugin has changed', 'Site A\'s Elementor Pro files differ from the reference and Site B. Core still matches on both sites.'],
            ['Original files restored', 'Site A\'s Pro fingerprint matches the reference again. Fleetwatch records recovery.'],
        ],
    ][$mode][$step];
}

function eventLabel(string $type): string
{
    return match ($type) {
        'new' => 'Incident opened', 'changed' => 'Failure changed', 'recovered' => 'Incident recovered',
        'verification_gap' => 'Verification gap', 'verification_restored' => 'Verification restored',
        default => human($type),
    };
}

/** @return array{0:string,1:int} */
function selection(string $query): array
{
    if ($query === '') {
        return ['uptime', 4];
    }
    if (!preg_match('/\Ascenario=(uptime|integrity)-([0-7])\z/D', $query, $m)) {
        throw new RuntimeException('Unknown demonstration scenario.');
    }
    $step = (int) $m[2];
    if (!isset(scenarios()[$m[1]][$step])) {
        throw new RuntimeException('Unknown demonstration step.');
    }
    return [$m[1], $step];
}

/** Replay the existing CLI demonstrations, never a command or path supplied by a request. */
function replay(string $mode): array
{
    $labels = scenarios();
    if (!isset($labels[$mode])) {
        throw new RuntimeException('Unknown demonstration mode.');
    }
    $root = dirname(__DIR__, 2);
    $script = $root . '/examples/' . ($mode === 'uptime' ? 'run-dashboard-lifecycle.sh' : 'run-integrity-demo.sh');
    $out = tmpfile();
    $err = tmpfile();
    if ($out === false || $err === false) {
        if (is_resource($out)) fclose($out);
        if (is_resource($err)) fclose($err);
        throw new RuntimeException('Temporary output unavailable.');
    }
    try {
        $proc = proc_open(['bash', $script], [0 => ['pipe', 'r'], 1 => $out, 2 => $err], $pipes, $root);
        if (!is_resource($proc)) {
            throw new RuntimeException('Demonstration could not start.');
        }
        fclose($pipes[0]);
        $deadline = microtime(true) + 15;
        $timedOut = false;
        do {
            $status = proc_get_status($proc);
            if (!$status['running']) break;
            if (microtime(true) > $deadline) {
                $timedOut = true;
                proc_terminate($proc, 9);
                break;
            }
            usleep(10000);
        } while (true);
        $closed = proc_close($proc);
        // PHP 8.2 can return -1 from proc_close after proc_get_status reaps a child.
        $exit = $status['exitcode'] >= 0 ? $status['exitcode'] : $closed;
        if ($timedOut || $exit !== 0) throw new RuntimeException('Demonstration failed.');
        rewind($out);
        $raw = stream_get_contents($out, 65537);
        if ($raw === false || strlen($raw) > 65536) throw new RuntimeException('Invalid demonstration output.');
    } finally {
        fclose($out);
        fclose($err);
    }
    $chunks = preg_split('/^### /m', trim($raw));
    if ($chunks === false || trim((string) array_shift($chunks)) !== '' || count($chunks) !== count($labels[$mode])) {
        throw new RuntimeException('Unexpected demonstration sequence.');
    }
    $runs = [];
    foreach ($chunks as $i => $chunk) {
        $parts = explode("\n", $chunk, 2);
        if (count($parts) !== 2 || !str_starts_with($parts[0], $labels[$mode][$i])) {
            throw new RuntimeException('Unexpected demonstration step.');
        }
        $run = json_decode(trim($parts[1]), true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($run) || ($run['mode'] ?? null) !== $mode || ($run['source'] ?? null) !== 'synthetic_offline_demo' ||
            !is_string($run['timestamp_utc'] ?? null) || !is_array($run['events'] ?? null) ||
            !is_array($run['active_issues'] ?? null) || !is_array($run['unverified_targets'] ?? null) ||
            !is_array($run['observations'] ?? null) || !is_array($run['fingerprints'] ?? null) ||
            !is_array($run['core_fingerprints'] ?? null) || !is_bool($run['monitoring_gap_exceeded'] ?? null) ||
            ($run['monitoring_deferred'] ?? false)) {
            throw new RuntimeException('Invalid demonstration result.');
        }
        $runs[] = $run;
    }
    return $runs;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function human(string $code): string
{
    return preg_replace_callback('/\b(?:tls|http|https|sha|json)\b/i', static fn(array $m): string => strtoupper($m[0]), ucfirst(str_replace('_', ' ', $code))) ?? $code;
}

function timeLabel(string $stamp): string
{
    return substr($stamp, 11, 5) . ' UTC';
}

/** Derive displayed status from the selected engine result, not from scenario labels. */
function fleet(array $run, array $hosts): array
{
    $rows = [];
    foreach ($hosts as $host) {
        $issue = $run['active_issues'][$host] ?? null;
        $unverified = in_array($host, $run['unverified_targets'], true);
        $obs = $run['observations'][$host] ?? [];
        $verified = $run['mode'] === 'uptime' ? (($obs['healthy'] ?? null) === true) :
            isset($run['fingerprints'][$host], $run['core_fingerprints'][$host]);
        $state = $issue !== null ? 'incident' : ($unverified || !$verified ? 'unverified' : 'healthy');
        $rows[$host] = ['state' => $state, 'detail' => $issue['detail'] ?? $obs['detail'] ??
            ($state === 'healthy' ? 'Core and Pro fingerprints verified' : 'Verification unavailable'),
            'code' => $issue['code'] ?? $obs['code'] ?? $state, 'http' => $obs['status_code'] ?? null,
            'pro' => $run['fingerprints'][$host] ?? null, 'core' => $run['core_fingerprints'][$host] ?? null];
    }
    return $rows;
}

function history(array $runs, int $step): array
{
    $events = [];
    foreach (array_slice($runs, 0, $step + 1) as $run) {
        foreach ($run['events'] as $event) {
            $events[] = $event;
        }
    }
    return array_reverse($events);
}

/** Readable labels for the fixed replay's engine codes; raw codes remain inspectable. */
function diagnostic(string $code): string
{
    return match ($code) {
        'transport_tls' => 'TLS connection failure',
        'http_error' => 'HTTP response error',
        'healthy' => 'Verified healthy',
        'unverified_redirect' => 'Unverified redirect',
        'integrity_problem' => 'Plugin integrity failure',
        'fleet_pro_fingerprint_divergence' => 'Elementor Pro differs across sites',
        'pro_baseline_fingerprint_mismatch' => 'Elementor Pro differs from approved baseline',
        'core_baseline_fingerprint_mismatch' => 'Elementor Core differs from approved baseline',
        'update_lock_fingerprint_mismatch' => 'Update lock differs from approved baseline',
        default => human($code),
    };
}

function readableDetail(string $code, string $detail): string
{
    if ($code === 'integrity_problem') {
        return implode(' · ', array_map(static fn(string $part): string => diagnostic(trim($part)), explode(',', $detail)));
    }
    return $code === 'transport_tls' ? 'Secure connection could not be established' : $detail;
}

/** Only observations actually reached in the replay are displayed as history. */
function observationHistory(array $runs, int $step, array $hosts): array
{
    $result = [];
    foreach (array_slice($runs, 0, $step + 1) as $run) {
        $result[] = ['timestamp' => $run['timestamp_utc'], 'fleet' => fleet($run, $hosts)];
    }
    return $result;
}

/** Track the latest incident episode from emitted events, not a guessed outage start.
 * The observation span includes unverified intervals and is not measured downtime.
 */
function incidentSummaries(array $runs, int $step, array $hosts): array
{
    $episodes = [];
    $last = [];
    foreach (array_slice($runs, 0, $step + 1) as $run) {
        $at = strtotime($run['timestamp_utc']);
        $rows = fleet($run, $hosts);
        foreach ($run['events'] as $event) {
            $host = $event['target'];
            if (!isset($rows[$host])) continue;
            if ($event['type'] === 'new' || ($event['type'] === 'changed' && !isset($episodes[$host]))) {
                $episodes[$host] = ['first' => $event['at'], 'end' => null, 'last_event' => $event['type'], 'event_at' => $event['at']];
            }
            if (isset($episodes[$host])) {
                if ($event['type'] === 'recovered' || $event['type'] === 'retired') $episodes[$host]['end'] = $event['at'];
                // Verification events are reported separately from incident events.
                if (in_array($event['type'], ['new','changed','reminder','recovered','retired'], true)) {
                    $episodes[$host]['last_event'] = $event['type'];
                    $episodes[$host]['event_at'] = $event['at'];
                }
            }
        }
        foreach ($rows as $host => $row) {
            $signature = $row['state'] . ':' . $row['code'];
            if (($last[$host]['signature'] ?? null) !== $signature) {
                $last[$host] = ['signature' => $signature, 'at' => $at, 'label' => $row['state'] === 'healthy' ? ($run['mode'] === 'uptime' ? 'Website healthy' : 'Plugin files match') : diagnostic($row['code'])];
            }
            if (isset($episodes[$host])) {
                $episodes[$host]['state'] = $row['state'];
                $episodes[$host]['transition_at'] = $last[$host]['at'];
                $episodes[$host]['transition'] = $last[$host]['label'];
                $episodes[$host]['span'] = ($episodes[$host]['end'] ?? $at) - $episodes[$host]['first'];
            }
        }
    }
    return $episodes;
}

function durationLabel(int $seconds): string
{
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    return $hours > 0 ? $hours . 'h' . ($minutes > 0 ? ' ' . $minutes . 'm' : '') : $minutes . 'm';
}

/** Match each observed plugin independently against the configured approved hash. */
function fingerprintStatus(?string $observed, string $approved): string
{
    if ($observed === null) return 'unverified';
    return hash_equals($approved, $observed) ? 'healthy' : 'incident';
}
