<?php
declare(strict_types=1);

$host = '127.0.0.1:' . ($_SERVER['SERVER_PORT'] ?? '');
if (($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1' || ($_SERVER['HTTP_HOST'] ?? '') !== $host) {
    http_response_code(403);
    exit('Open Security through the local IPv4 address.');
}
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
?>
<!doctype html>
<html lang="en" data-page="security">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <title>Security · NetScope</title>
    <link rel="stylesheet" href="/assets/style.css">
    <link rel="stylesheet" href="/assets/security.css">
    <script src="/assets/vendor/lucide.min.js" defer></script>
    <script src="/assets/security.js" defer></script>
</head>
<body>
<a href="#main" class="skip-link">Skip to content</a>
<aside class="sidebar" aria-label="Primary navigation">
    <a href="/" class="brand"><span class="brand-mark"><i data-lucide="network" aria-hidden="true"></i></span><span>NetScope<span class="brand-sub">NETWORK OPERATIONS</span></span></a>
    <div class="sidebar-section">WORKSPACE</div>
    <nav class="nav-links">
        <a href="/" class="nav-link"><i data-lucide="layout-dashboard" aria-hidden="true"></i><span>System overview</span></a>
        <a href="/tcp.php" class="nav-link"><i data-lucide="activity" aria-hidden="true"></i><span>TCP telemetry</span></a>
        <a href="/security.php" class="nav-link active" aria-current="page"><i data-lucide="shield" aria-hidden="true"></i><span>Security</span></a>
    </nav>
</aside>
<div class="workspace">
    <header class="topbar">
        <div class="breadcrumb">Workspace <i data-lucide="chevron-right" aria-hidden="true"></i><span>Security</span></div>
        <div class="topbar-tools"><span class="connection-pill"><i data-lucide="monitor" aria-hidden="true"></i> Local workspace</span><button class="icon-button theme-toggle" type="button" aria-label="Toggle light or dark theme"><i data-lucide="sun-moon" aria-hidden="true"></i></button></div>
    </header>
    <main id="main" tabindex="-1">
        <div class="page-heading"><div><h1>Network Security<span class="heading-dot">.</span></h1><p>Generate certificates and verify a file encryption round trip with the assignment tools.</p></div></div>
        <p id="security-server" role="status" hidden></p>
        <div class="security-grid">
            <section class="panel security-card" aria-labelledby="cert-title">
                <div class="security-title"><span class="metric-icon emerald"><i data-lucide="badge-check" aria-hidden="true"></i></span><div><h2 id="cert-title">Certificates</h2><p>Create a self-signed certificate and its key pair.</p></div></div>
                <form id="certificate-form" class="security-form">
                    <label for="certificate-name">Student name</label>
                    <input id="certificate-name" name="student" required maxlength="120" autocomplete="off" placeholder="Enter your actual name">
                    <details class="security-instructions">
                        <summary>Certificate prompts</summary>
                        <dl>
                            <dt>PEM pass phrase</dt><dd>Choose a passphrase and enter it again to confirm.</dd>
                            <dt>Country Name</dt><dd>Your two-letter country code.</dd>
                            <dt>State or Province / Locality</dt><dd>Your actual state or province and city.</dd>
                            <dt>Organization Name</dt><dd>Your university registration number and father’s name, together.</dd>
                            <dt>Organizational Unit</dt><dd>Your surname.</dd>
                            <dt>Common Name</dt><dd>Your actual student name, matching the name above.</dd>
                            <dt>Email Address</dt><dd>Optional. Press Enter to leave it blank.</dd>
                        </dl>
                        <p>Replace sample defaults with your own details. For an optional field, enter a dot to clear a default, or press Enter if there is none.</p>
                    </details>
                    <p>Enter the subject details and passphrase directly in CMD. On success, the original script opens all three PEM files in Notepad.</p>
                    <div class="security-actions"><button class="button primary" type="submit" disabled><i data-lucide="terminal" aria-hidden="true"></i> Open certificate console</button><button class="button" id="certificate-check" type="button" hidden>Check result</button></div>
                </form>
                <div id="certificate-fallback" class="security-fallback" hidden>
                    <strong>Manual CMD fallback</strong>
                    <p>If a console did not open, paste this command into Windows CMD. Use one console per job.</p>
                    <code id="certificate-command"></code>
                </div>
                <p id="certificate-status" class="security-status" role="status"></p>
                <div id="certificate-results"></div>
            </section>
            <section class="panel security-card" aria-labelledby="encryption-title">
                <div class="security-title"><span class="metric-icon cyan"><i data-lucide="lock-keyhole" aria-hidden="true"></i></span><div><h2 id="encryption-title">Encryption &amp; Hashing</h2><p>Encrypt a file, decrypt it, and compare bytes and SHA-256 hashes.</p></div></div>
                <form id="encryption-form" class="security-form">
                    <label for="encryption-name">Student name</label>
                    <input id="encryption-name" name="student" required maxlength="120" autocomplete="off" placeholder="Enter your actual name">
                    <label for="encryption-file">File to verify</label>
                    <input id="encryption-file" name="file" type="file" required aria-describedby="security-limit security-name-policy">
                    <p id="security-limit">Checking the local upload limit…</p>
                    <details id="security-name-policy" class="security-instructions">
                        <summary>Supported names</summary>
                        <p>Use 1–120 ASCII characters, starting with a letter or digit. Internal spaces, dots, underscores, apostrophes, parentheses, and hyphens are allowed. Paths, shell characters, reserved Windows names, and trailing spaces or dots are rejected. Accepted names are kept exactly as entered.</p>
                    </details>
                    <div class="security-actions"><button class="button primary" type="submit" disabled><i data-lucide="file-check" aria-hidden="true"></i> Run encryption and verify</button></div>
                </form>
                <p id="encryption-status" class="security-status" role="status"></p>
                <div id="encryption-results"></div>
            </section>
        </div>
    </main>
</div>
</body>
</html>
