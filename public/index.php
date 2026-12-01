<?php
require __DIR__ . '/../src/web.php';
require __DIR__ . '/../src/system-editor.php';
initWebPage(['/', '/index.php'], ['GET', 'POST']);
$objects = require __DIR__ . '/../src/system-objects.php';
session_start(['use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];
$feedback = $_SESSION['feedback'] ?? null;
unset($_SESSION['feedback']);
$started = microtime(true);
$readings = [];
$error = null;
try {
    $config = loadSnmpConfig();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $_SESSION['feedback'] = updateSystemField($objects, $config, $_POST, $csrf);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        session_write_close();
        header('Location: /', true, 303);
        exit;
    }
    session_write_close();
    $readings = readSnmpObjects($config, $objects);
} catch (RuntimeException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    $error = 'Unable to read the agent. Check the local connection settings and try again.';
}
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
$success = count(array_filter($readings, fn($reading) => $reading['error'] === null));
$elapsed = (int) round((microtime(true) - $started) * 1000);
$checkedAt = gmdate('Y-m-d\TH:i:s\Z');
$deviceName = displaySnmpValue($readings['sysName']['value'] ?? null);
$uptime = $readings['sysUpTime']['value'] ?? null;
$uptimeDisplay = $uptime === null ? 'Unavailable' : preg_replace('/^Timeticks:\s*\(\d+\)\s*/i', '', $uptime);
$uptimeCompact = $uptimeDisplay;
if ($uptime !== null && preg_match('/\((\d+)\)/', $uptime, $ticks)) {
    $seconds = intdiv((int) $ticks[1], 100);
    $uptimeCompact = intdiv($seconds, 86400) . 'd ' . intdiv($seconds % 86400, 3600) . 'h ' . intdiv($seconds % 3600, 60) . 'm';
}
pageStart('system', $success, 6, $elapsed, $checkedAt);
?>
<section class="metrics-grid" aria-label="System snapshot">
    <?php renderMetric('Objects responding', $success . ' / 6', $success === 6 ? 'All System objects available' : 'Check per-object status below', 'radio'); ?>
    <?php renderMetric('Editable fields', '03', 'Contact, name & location', 'sliders-horizontal', 'cyan'); ?>
    <?php renderMetric('Management uptime', $uptimeCompact, 'Since management subsystem initialization', 'clock-3', 'violet'); ?>
    <?php renderMetric('Read duration', $elapsed . ' ms', 'Six sequential SNMP GET requests', 'zap', 'amber'); ?>
</section>
<?php renderError($error); ?>
<?php if ($feedback !== null): ?>
    <div class="notice <?= e($feedback['type']) ?>" role="status"><?php icon($feedback['type'] === 'success' ? 'circle-check' : 'circle-alert'); ?><div><strong><?= $feedback['type'] === 'success' ? 'Update verified' : 'Update needs attention' ?></strong><p><?= e($feedback['message']) ?></p></div></div>
<?php endif; ?>
<section class="device-hero panel" aria-labelledby="device-title">
    <div class="device-info"><div class="section-kicker">MANAGED ENDPOINT</div><div class="device-title-row"><span class="device-symbol"><?php icon('monitor'); ?></span><div><h2 id="device-title"><?= e($deviceName) ?></h2><span class="subtle">System identity <span class="inline-dot">·</span> sysName.0</span></div></div><div class="device-tags"><span><?php icon('network'); ?>SNMP v2c</span><span><?php icon('database'); ?>MIB-II System</span><span class="<?= $success === 6 ? 'tag-healthy' : '' ?>"><?php icon($success === 6 ? 'circle-check' : 'circle-alert'); ?><?= $success === 6 ? 'All reads successful' : $success . ' of 6 available' ?></span></div><p class="hero-caption">Direct visibility into your managed endpoint.<br>Every value below is read from the agent.</p></div>
    <div class="device-console"><div class="console-heading"><span class="console-lights" aria-hidden="true"><i></i><i></i><i></i></span><span>SYSTEM DESCRIPTION</span><button class="icon-button" type="button" data-copy="description-value" aria-label="Copy device description"><?php icon('copy'); ?></button></div><div class="console-command"><span>$</span> snmp.get <span class="console-oid">1.3.6.1.2.1.1.1.0</span></div><pre id="description-value"><?= e($readings['sysDescr']['value'] ?? 'No response received. Check agent access and refresh.') ?></pre><div class="console-footer"><span class="status-dot"></span><?= isset($readings['sysDescr']) && $readings['sysDescr']['error'] === null ? 'Response received' : 'Response unavailable' ?><span>sysDescr.0</span></div></div>
</section>
<div class="section-heading"><div><span class="section-kicker">SYSTEM INVENTORY</span><h2>Identity & management</h2></div><span class="section-note">6 objects <span>·</span> OID 1.3.6.1.2.1.1</span></div>
<section class="inventory-grid" aria-label="System objects">
<?php foreach ($objects as $name => $object): ?>
    <?php if ($name === 'sysDescr') continue;
    $reading = $readings[$name] ?? ['value' => null, 'error' => 'This object is unavailable.', 'duration' => 0];
    $editable = $object['editable'] ?? false;
    $value = $name === 'sysUpTime' ? $uptimeDisplay : displaySnmpValue($reading['value']);
    $fieldIcons = ['sysObjectID' => 'fingerprint', 'sysUpTime' => 'clock-3', 'sysContact' => 'user-round', 'sysName' => 'monitor', 'sysLocation' => 'map-pin']; ?>
    <article class="inventory-card panel <?= $name === 'sysObjectID' ? 'object-wide' : '' ?>" aria-labelledby="<?= e($name) ?>-title">
        <div class="object-card-top"><span class="object-icon"><?php icon($fieldIcons[$name]); ?></span><span class="access-badge <?= $editable ? 'writable' : '' ?>"><?= $editable ? 'READ / WRITE' : 'READ ONLY' ?></span></div>
        <div class="object-label"><h3 id="<?= e($name) ?>-title"><?= e($object['label']) ?></h3><code><?= e($name) ?>.0</code></div>
        <div class="object-value <?= $value === 'Not configured' ? 'empty-value' : '' ?>" id="value-<?= e($name) ?>"><?= e($value) ?></div>
        <p class="object-help"><?= e($object['help']) ?></p>
        <div class="object-bottom"><code><?= e($object['oid']) ?></code><button class="icon-button" type="button" data-copy="value-<?= e($name) ?>" aria-label="Copy <?= e(strtolower($object['label'])) ?>"><?php icon('copy'); ?></button></div>
        <?php if ($reading['error'] !== null): ?><p class="inline-error" role="alert"><?php icon('circle-alert'); ?><?= e($reading['error']) ?></p><?php endif; ?>
        <?php if ($editable): ?>
            <details class="editor" <?= ($feedback['field'] ?? null) === $name && $feedback['type'] !== 'success' ? 'open' : '' ?>>
                <summary><?php icon('square-pen'); ?><span>Edit value</span><?php icon('chevron-down', 'editor-chevron'); ?></summary>
                <form method="post" action="/" class="edit-form">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="field" value="<?= e($name) ?>">
                    <label for="<?= e($name) ?>-value">New <?= e(strtolower($object['label'])) ?></label>
                    <input id="<?= e($name) ?>-value" name="value" type="text" maxlength="255" value="<?= e(($feedback['field'] ?? null) === $name ? $feedback['draft'] : '') ?>" placeholder="Enter a new value" autocomplete="off" spellcheck="false" aria-describedby="<?= e($name) ?>-hint">
                    <p id="<?= e($name) ?>-hint" class="edit-hint">0–255 printable ASCII characters. Empty text clears the field.</p>
                    <button class="button primary" type="submit"><?php icon('check'); ?><span data-button-label>Save & verify</span></button><p class="edit-status" role="status" aria-live="polite"></p>
                </form>
            </details>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
</section>
<section class="request-panel panel"><div class="panel-title"><div><?php icon('workflow'); ?><h2>A verified connection</h2></div><span class="small-tag">REQUEST PATH</span></div><div class="request-flow"><div><span class="flow-icon"><?php icon('app-window'); ?></span><strong>Browser</strong><small>HTTP request</small></div><span class="flow-line"></span><div><span class="flow-icon"><?php icon('braces'); ?></span><strong>PHP manager</strong><small>GET / validated SET</small></div><span class="flow-line"></span><div><span class="flow-icon"><?php icon('server'); ?></span><strong>SNMP agent</strong><small>Live MIB-II values</small></div><div class="flow-note"><?php icon('shield-check'); ?><p>Every saved change is<br><strong>read back and verified.</strong></p></div></div></section>
<details class="diagnostics panel"><summary><?php icon('terminal'); ?><span>Request diagnostics</span><span class="subtle"><?= $success ?> / 6 objects read</span><?php icon('chevron-down'); ?></summary><div class="table-scroll"><table><caption class="sr-only">Raw System object responses</caption><thead><tr><th>Object</th><th>OID</th><th>Raw response</th><th>Read time</th></tr></thead><tbody><?php foreach ($objects as $name => $object): $reading = $readings[$name] ?? ['value' => null, 'error' => 'Unavailable', 'duration' => 0]; ?><tr><td><code><?= e($name) ?></code></td><td><code><?= e($object['oid']) ?></code></td><td><?= e($reading['value'] ?? $reading['error']) ?></td><td><?= $reading['duration'] ?> ms</td></tr><?php endforeach; ?></tbody></table></div></details>
<p class="scope-note"><?php icon('info'); ?>System Services is excluded as required. Only contact, name, and location accept writes.</p>
<?php pageEnd(); ?>
