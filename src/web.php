<?php

require_once __DIR__ . '/snmp-client.php';

function e(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name, string $class = ''): void
{
    echo '<i data-lucide="' . e($name) . '" class="' . e($class) . '" aria-hidden="true"></i>';
}

function initWebPage(array $paths, array $methods = ['GET']): void
{
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    if (!in_array(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), $paths, true)) {
        http_response_code(404);
        exit('Page not found.');
    }
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', $methods, true)) {
        http_response_code(405);
        header('Allow: ' . implode(', ', $methods));
        exit('Method not allowed.');
    }
}

function pageStart(string $page, int $success, int $total, int $elapsed, string $checkedAt): void
{
    $isSystem = $page === 'system';
    $title = $isSystem ? 'System overview' : 'TCP telemetry';
    $state = $success === $total ? 'healthy' : ($success > 0 ? 'partial' : 'offline');
    $stateLabel = $success === $total ? 'Agent responding' : ($success > 0 ? 'Partial response' : 'Agent unavailable');
    ?>
    <!doctype html>
    <html lang="en" dir="ltr" data-page="<?= e($page) ?>">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="dark light">
        <title><?= e($title) ?> · NetScope</title>
        <link rel="stylesheet" href="/assets/style.css">
        <script src="/assets/vendor/lucide.min.js" defer></script>
        <script src="/assets/app.js" defer></script>
    </head>
    <body>
    <a href="#main" class="skip-link">Skip to content</a>
    <aside class="sidebar" aria-label="Primary navigation">
        <a href="/" class="brand"><span class="brand-mark"><?php icon('network'); ?></span><span>NetScope<span class="brand-sub">NETWORK OPERATIONS</span></span><span class="version">01</span></a>
        <div class="sidebar-section">WORKSPACE</div>
        <nav class="nav-links">
            <a href="/" class="nav-link <?= $isSystem ? 'active' : '' ?>" <?= $isSystem ? 'aria-current="page"' : '' ?>><?php icon('layout-dashboard'); ?><span>System overview</span><span class="nav-count">06</span></a>
            <a href="/tcp.php" class="nav-link <?= !$isSystem ? 'active' : '' ?>" <?= !$isSystem ? 'aria-current="page"' : '' ?>><?php icon('activity'); ?><span>TCP telemetry</span><span class="nav-count">14</span></a>
            <a href="/security.php" class="nav-link" data-full-navigation><?php icon('shield'); ?><span>Security</span></a>
        </nav>
        <div class="sidebar-section">CONNECTION</div>
        <div class="agent-label"><span class="agent-icon"><?php icon('server'); ?></span><div><strong>Lab agent</strong><small>Configured local target</small></div></div>
        <div class="sidebar-protocol"><span>Protocol</span><code>SNMP v2c</code><span>Namespace</span><code>MIB-II</code></div>
        <div class="sidebar-bottom"><div class="lab-badge"><?php icon('flask-conical'); ?><span>NETWORKS 2 LAB</span></div><p>Visibility. Control. Insight.</p><span>SNMP Management Console</span></div>
    </aside>
    <div class="workspace" id="workspace" data-page="<?= e($page) ?>" data-success="<?= $success ?>" data-total="<?= $total ?>">
        <header class="topbar"><div class="breadcrumb">Workspace <?php icon('chevron-right'); ?><span><?= e($title) ?></span></div><div class="topbar-tools"><span class="connection-pill <?= e($state) ?>"><span class="status-dot"></span><?= e($stateLabel) ?></span><button class="icon-button theme-toggle" type="button" aria-label="Toggle light or dark theme" title="Toggle theme"><?php icon('sun-moon'); ?></button><span class="avatar" title="Local lab workspace">NL</span></div></header>
        <main id="main" tabindex="-1">
            <div class="page-heading"><div><div class="eyebrow"><span class="tiny-square"></span> <?= $isSystem ? 'DEVICE MANAGEMENT' : 'TRANSPORT LAYER INTELLIGENCE' ?></div><h1><?= e($title) ?><span class="heading-dot">.</span></h1><p><?= $isSystem ? 'Your managed device, in a single clear view.' : 'A closer look at the connections behind your network.' ?></p></div><div class="page-actions"><label class="auto-refresh"><?php icon('timer'); ?><span class="sr-only">Automatic refresh interval</span><select id="refresh-interval" aria-label="Automatic refresh interval"><option value="0">Auto-refresh off</option><option value="10">Every 10 seconds</option><option value="30">Every 30 seconds</option><option value="60">Every 60 seconds</option></select></label><form method="get" class="refresh-form"><button class="button primary" type="submit"><?php icon('refresh-cw', 'refresh-icon'); ?><span data-button-label>Refresh data</span></button></form></div></div>
            <div class="snapshot-line"><span class="live-tag"><span class="status-dot"></span>LIVE SNAPSHOT</span><span>Updated <time data-local-time datetime="<?= e($checkedAt) ?>"><?= e($checkedAt) ?></time></span><span class="snapshot-duration"><?= $elapsed ?> ms total read</span><span class="snapshot-status" role="status" aria-live="polite"></span></div>
    <?php
}

function pageEnd(): void
{
    ?>
        </main>
        <footer class="site-footer"><span><span class="status-dot"></span> Powered by real SNMP responses</span><span>NETSCOPE <b>/</b> COMPUTER NETWORKS 2</span></footer>
    </div>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <div class="page-progress" aria-hidden="true"></div>
    </body></html>
    <?php
}

function renderError(?string $error): void
{
    if ($error === null) return;
    ?><div class="notice failure" role="alert"><?php icon('circle-alert'); ?><div><strong>We could not reach the agent</strong><p><?= e($error) ?></p></div></div><?php
}

function renderMetric(string $label, string $value, string $detail, string $iconName, string $tone = 'emerald'): void
{
    ?><article class="metric-card"><div class="metric-top"><span><?= e($label) ?></span><span class="metric-icon <?= e($tone) ?>"><?php icon($iconName); ?></span></div><div class="metric-value"><?= e($value) ?></div><div class="metric-detail"><?= e($detail) ?></div></article><?php
}
