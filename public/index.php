<?php
// PHP runs on the server before the HTML below reaches the browser.
header('Cache-Control: no-store');
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!in_array($requestPath, ['/', '/index.php'], true)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Page not found.';
    exit;
}
$objects = require dirname(__DIR__) . '/src/system-objects.php';
require dirname(__DIR__) . '/src/system-editor.php';
session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];
$feedback = $_SESSION['feedback'] ?? null;
unset($_SESSION['feedback']);
$readings = [];
$successfulReads = 0;
$error = null;
$started = microtime(true);

try {
    if (!function_exists('snmp2_get')) {
        throw new RuntimeException('SNMP extension is unavailable. Start the server using scripts/php.bat.');
    }
    $configPath = dirname(__DIR__) . '/config/local.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Local connection settings are missing. Run scripts/configure-snmp.ps1 first.');
    }
    $config = require $configPath;
    if (!is_array($config)
        || !isset($config['host'], $config['community'], $config['timeout'], $config['retries'])
        || !is_string($config['host']) || !is_string($config['community'])
        || $config['host'] === '' || $config['community'] === ''
        || !is_int($config['timeout']) || $config['timeout'] <= 0
        || !is_int($config['retries']) || $config['retries'] < 0) {
        throw new RuntimeException('Local connection settings are incomplete or invalid.');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $_SESSION['feedback'] = updateSystemField($objects, $config, $_POST, $csrf);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        // POST -> redirect -> GET: refreshing the result does not repeat SET.
        session_write_close();
        header('Location: /', true, 303);
        exit;
    }
    session_write_close();
    // Each iteration performs one GET and stores an independent result.
    foreach ($objects as $name => $object) {
        try {
            $response = @snmp2_get($config['host'], $config['community'], $object['oid'], $config['timeout'], $config['retries']);
            if ($response === false || preg_match('/^(No Such (Object|Instance)|End of MIB)/i', $response)) {
                $readings[$name] = ['value' => null, 'error' => 'No value returned. Check the agent, community, and object support.'];
                continue;
            }
            $readings[$name] = ['value' => $response, 'error' => null];
            $successfulReads++;
        } catch (Throwable $exception) {
            $readings[$name] = ['value' => null, 'error' => 'This object could not be read. Refresh to try again.'];
        }
    }
} catch (RuntimeException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    // Do not expose configuration, credentials, or internal exception details.
    $error = 'Unable to read system information. Check the local connection settings and try again.';
}

$statusClass = $successfulReads === count($objects) ? 'success' : ($successfulReads > 0 ? 'partial' : 'failure');
$statusText = $successfulReads === count($objects) ? 'All reads successful' : ($successfulReads > 0 ? 'Partial response' : 'Read failed');
$elapsed = (int) round((microtime(true) - $started) * 1000);
$checkedAt = gmdate('Y-m-d\TH:i:s\Z');
// Treat text received from the agent as data, never as HTML.
function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Device Overview | SNMP Lab</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/app.js" defer></script>
</head>
<body>
<div class="shell">
    <header class="topbar">
        <a class="brand" href="./"><span class="brand-icon" aria-hidden="true">N</span><span dir="ltr">NETWORK LAB<span class="brand-sub">SNMP MANAGEMENT</span></span></a>
        <span class="course">Computer Networks 2 <span class="divider">/</span> Management Lab</span>
    </header>
    <main>
        <div class="eyebrow"><span class="small-line"></span> SYSTEM GROUP <span>/ 01</span></div>
        <section class="intro" aria-labelledby="page-title">
            <div><h1 id="page-title">Know your device.<br><span>Straight from the network.</span></h1><p>Inspect six System group objects, read directly from your SNMP agent.</p></div>
            <div class="protocol"><span>CONNECTION PROTOCOL</span><strong dir="ltr">SNMP <small>v2c</small></strong><span>Read operation · GET</span></div>
        </section>
        <section class="device-panel" aria-labelledby="result-title">
            <div class="panel-heading">
                <div><span class="label">SYSTEM INFORMATION</span><h2 id="result-title">System overview <span><?= $successfulReads ?> / <?= count($objects) ?> objects read</span></h2></div>
                <span class="status <?= escape($statusClass) ?>"><i aria-hidden="true"></i><?= escape($statusText) ?></span>
            </div>
            <?php if ($feedback !== null): ?>
                <div class="write-feedback <?= escape($feedback['type']) ?>" role="status">
                    <?= escape($feedback['message']) ?>
                </div>
            <?php endif; ?>
            <?php if ($error !== null): ?>
                <div class="error-box" role="alert"><strong>Could not retrieve system information</strong><p><?= escape($error) ?></p><span>Check the connection, then refresh to try again.</span></div>
            <?php else: ?>
                <div class="system-grid">
                    <?php foreach ($objects as $name => $object): ?>
                        <?php $reading = $readings[$name]; ?>
                        <article class="system-object <?= $name === 'sysDescr' ? 'wide' : '' ?>" aria-labelledby="<?= escape($name) ?>-title">
                            <div class="object-heading">
                                <h3 id="<?= escape($name) ?>-title"><?= escape($object['label']) ?></h3>
                                <span class="object-name"><?= escape($name) ?>.0</span>
                            </div>
                            <p class="object-help"><?= escape($object['help']) ?></p>
                            <code class="object-oid"><?= escape($object['oid']) ?></code>
                            <?php if ($reading['error'] !== null): ?>
                                <p class="object-error" role="alert"><?= escape($reading['error']) ?></p>
                            <?php else: ?>
                                <pre class="response object-response" dir="ltr"><?= escape($reading['value']) ?></pre>
                            <?php endif; ?>
                            <?php if ($object['editable'] ?? false): ?>
                                <form method="post" action="/" class="edit-form">
                                    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                                    <input type="hidden" name="field" value="<?= escape($name) ?>">
                                    <label for="<?= escape($name) ?>-value">New <?= escape(strtolower($object['label'])) ?></label>
                                    <input id="<?= escape($name) ?>-value" name="value" type="text" maxlength="255"
                                           value="<?= escape(($feedback['field'] ?? null) === $name ? $feedback['draft'] : '') ?>"
                                           autocomplete="off" spellcheck="false" aria-describedby="<?= escape($name) ?>-hint">
                                    <p id="<?= escape($name) ?>-hint" class="edit-hint">Up to 255 printable ASCII characters. An empty value clears this field.</p>
                                    <button type="submit"><span data-button-label>Save <?= escape(strtolower($object['label'])) ?></span></button>
                                    <p class="edit-status" role="status" aria-live="polite"></p>
                                </form>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <dl class="metadata"><div><dt>System group · OID</dt><dd dir="ltr">1.3.6.1.2.1.1</dd></div><div><dt>Last checked</dt><dd><time datetime="<?= escape($checkedAt) ?>" data-local-time><?= escape($checkedAt) ?></time></dd></div><div><dt>Total attempt duration</dt><dd><?= $elapsed ?> <span>ms</span></dd></div></dl>
            <div class="panel-footer"><p id="read-hint">Each refresh reads all six objects again.</p><form method="get" id="refresh-form"><button type="submit" aria-describedby="read-hint"><span class="refresh-icon" aria-hidden="true">↻</span><span data-button-label>Refresh system</span></button></form></div>
            <p class="loading-text" id="loading-status" role="status" aria-live="polite"></p>
        </section>
        <section class="flow" aria-label="Request flow"><div><span>01</span><strong>Browser</strong><small>Request the page</small></div><b aria-hidden="true">→</b><div><span>02</span><strong>PHP Manager</strong><small>Send six SNMP GETs</small></div><b aria-hidden="true">→</b><div><span>03</span><strong>SNMP Agent</strong><small>Return system values</small></div></section>
        <p class="scope-note">Contact, name, and location support verified updates. Other objects are read-only. System Services is excluded.</p>
    </main>
    <footer class="site-footer"><span dir="ltr">NETWORKS 2 / SNMP & SECURITY</span><span>LIVE DATA · NO SAMPLE VALUES</span></footer>
</div>
</body>
</html>
