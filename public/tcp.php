<?php
require __DIR__ . '/../src/web.php';
initWebPage(['/tcp.php']);
$objects = require __DIR__ . '/../src/tcp-objects.php';
$readings = [];
$error = null;
$config = null;
$started = microtime(true);
try {
    $config = loadSnmpConfig();
    $readings = readSnmpObjects($config, $objects);
} catch (RuntimeException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    $error = 'Unable to read TCP statistics. Check the local connection settings and try again.';
}
$success = count(array_filter($readings, fn($reading) => $reading['error'] === null));
$elapsed = (int) round((microtime(true) - $started) * 1000);
$checkedAt = gmdate('Y-m-d\TH:i:s\Z');
$values = [];
foreach ($objects as $id => $object) $values[$id] = numericSnmpValue($readings[$id]['value'] ?? null);
function counterValue(?int $value): string { return $value === null ? '—' : number_format($value); }
$snapshot = ['time' => $checkedAt, 'established' => $values[9], 'target' => substr(hash('sha256', $config['host'] ?? 'unconfigured'), 0, 16)];
pageStart('tcp', $success, 14, $elapsed, $checkedAt);
?>
<section class="metrics-grid" aria-label="TCP snapshot">
<?php renderMetric('Established connections', counterValue($values[9]), 'Current ESTABLISHED + CLOSE-WAIT', 'cable'); ?>
<?php renderMetric('Segments received', counterValue($values[10]), 'Cumulative input counter', 'arrow-down-left', 'cyan'); ?>
<?php renderMetric('Segments sent', counterValue($values[11]), 'Cumulative output counter', 'arrow-up-right', 'violet'); ?>
<?php renderMetric('Retransmitted segments', counterValue($values[12]), 'Cumulative retransmission counter', 'repeat-2', 'amber'); ?>
</section>
<?php renderError($error); ?>
<div class="telemetry-grid">
    <section class="panel trend-panel" data-tcp-snapshot="<?= e(json_encode($snapshot, JSON_THROW_ON_ERROR)) ?>"><div class="panel-title"><div><?php icon('chart-no-axes-combined'); ?><h2>Connection activity</h2></div><span class="small-tag">OBSERVED SAMPLES</span></div><div class="chart-stats"><strong><?= counterValue($values[9]) ?></strong><span>established now</span><span class="sample-count">Collecting observations</span></div><div class="chart-container"><canvas id="connection-chart" role="img" aria-label="Established connections observed during this browser session"></canvas><p class="chart-empty">Refresh to build a session history from actual readings.</p></div><div class="chart-footer"><span>Current browser session only</span><span>Up to 30 observed samples</span></div><p class="sr-only" id="chart-description"></p></section>
    <section class="panel traffic-panel"><div class="panel-title"><div><?php icon('arrow-left-right'); ?><h2>Segment counters</h2></div><span class="small-tag">CUMULATIVE</span></div><p class="panel-description">Received, sent, and retransmitted segments.<br>Counts reported by the agent, not rates.</p><div class="counter-bars"><?php foreach ([10 => ['Received', 'cyan'], 11 => ['Sent', 'emerald'], 12 => ['Retransmitted', 'amber']] as $id => [$label, $tone]): ?><div class="counter-bar" data-count="<?= $values[$id] === null ? '' : $values[$id] ?>"><div><span><i class="legend-dot <?= e($tone) ?>"></i><?= e($label) ?></span><strong><?= counterValue($values[$id]) ?></strong></div><div class="bar-track"><div class="bar-fill <?= e($tone) ?>"></div></div></div><?php endforeach; ?></div><div class="counter-note"><?php icon('info'); ?>Bars scale to the largest counter in this snapshot.</div></section>
</div>
<section class="panel tcp-table-panel" aria-labelledby="tcp-table-title">
    <div class="panel-title"><div><?php icon('list-tree'); ?><h2 id="tcp-table-title">TCP object explorer</h2><span class="table-count">14</span></div><span class="read-status <?= $success === 14 ? 'healthy' : 'partial' ?>"><span class="status-dot"></span><?= $success ?> / 14 objects read</span></div>
    <div class="table-toolbar"><label class="search-field"><?php icon('search'); ?><input id="object-search" type="search" placeholder="Search objects, OIDs, or descriptions…" aria-label="Search TCP objects"><kbd>/</kbd></label><div class="table-filters" role="group" aria-label="Filter TCP object category"><button type="button" class="filter-chip active" data-filter="all" aria-pressed="true">All objects</button><button type="button" class="filter-chip" data-filter="traffic" aria-pressed="false">Traffic</button><button type="button" class="filter-chip" data-filter="connections" aria-pressed="false">Connections</button><button type="button" class="filter-chip" data-filter="configuration" aria-pressed="false">Configuration</button></div></div>
    <div class="table-scroll"><table class="tcp-table"><caption class="sr-only">MIB-II TCP scalar statistics, excluding connection table 13</caption><thead><tr><th scope="col">ID</th><th scope="col">Object / OID</th><th scope="col">Description</th><th scope="col">Type</th><th scope="col" class="number-cell">Value</th><th scope="col">Status</th></tr></thead><tbody>
    <?php foreach ($objects as $id => $object):
        $reading = $readings[$id] ?? ['value' => null, 'error' => 'Unavailable'];
        $raw = $reading['value'];
        $type = $raw !== null && preg_match('/^([A-Za-z0-9]+):/', $raw, $matches) ? $matches[1] : '—';
        $shown = $values[$id] === null ? ($raw === null ? 'Unavailable' : displaySnmpValue($raw)) : number_format($values[$id]);
        if ($id === 4 && $values[$id] === -1) $shown = '-1 (dynamic)';
        if ($id === 1 && $values[$id] !== null) $shown .= ' · ' . ([1 => 'other', 2 => 'constant', 3 => 'rsre', 4 => 'vanj'][(int) $values[$id]] ?? 'unknown');
        ?>
        <tr data-group="<?= e($object['group']) ?>" class="tcp-row"><td class="row-id"><?= str_pad((string) $id, 2, '0', STR_PAD_LEFT) ?></td><td><strong class="table-object-name"><?= e($object['name']) ?></strong><code class="table-oid"><?= e($object['oid']) ?></code></td><td class="description-cell"><?= e($object['help']) ?></td><td><span class="type-tag"><?= e($type) ?></span></td><td class="number-cell"><span id="tcp-value-<?= $id ?>"><?= e($shown) ?></span><button class="icon-button row-copy" data-copy="tcp-value-<?= $id ?>" type="button" aria-label="Copy <?= e($object['name']) ?> value"><?php icon('copy'); ?></button><span class="sr-only">Raw: <?= e($raw ?? $reading['error']) ?></span></td><td><span class="row-status <?= $reading['error'] === null ? 'healthy' : 'offline' ?>"><span class="status-dot"></span><?= $reading['error'] === null ? 'Received' : 'No response' ?></span></td></tr>
    <?php endforeach; ?>
    </tbody></table></div><div class="table-empty" hidden><?php icon('search-x'); ?><strong>No matching objects</strong><p>Try a different name, OID, or category.</p></div><div class="table-footer"><span id="visible-count" role="status">Showing 14 of 14 objects</span><span><?php icon('lock-keyhole'); ?>Read-only telemetry</span></div>
</section>
<p class="scope-note"><?php icon('info'); ?>TCP connection table (object 13) is intentionally excluded. Counter resets and wraps may occur on the agent.</p>
<?php pageEnd(); ?>
