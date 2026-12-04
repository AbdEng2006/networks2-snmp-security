<?php
declare(strict_types=1);

require_once __DIR__ . '/Task2.php';

if (PHP_SAPI !== 'cli' || !in_array($argv[1] ?? '', ['begin', 'finish'], true)) {
    exit(2);
}
$job = getcwd();
$workspace = new SecurityTask2();
try {
    $lease = $workspace->lease($job);
    try {
        $active = $job . '/.certificate-active';
        $status = $job . '/certificate-status.json';
        if ($argv[1] === 'begin') {
            if ($argc !== 2 || is_file($status) || !($marker = @fopen($active, 'x'))) {
                throw new RuntimeException('The certificate job cannot start.');
            }
            fclose($marker);
        } else {
            $code = $argv[2] ?? '';
            if ($argc !== 3 || !preg_match('/\A-?\d{1,10}\z/', $code) || !is_file($active) || is_file($status)
                || file_put_contents($status, json_encode(['exitCode' => (int) $code], JSON_THROW_ON_ERROR), LOCK_EX) === false
                || !unlink($active)) {
                throw new RuntimeException('Could not record the certificate result.');
            }
        }
    } finally {
        fclose($lease);
    }
} catch (RuntimeException) {
    fwrite(STDERR, "Could not update the certificate job status. Check whether the job is already active or finished.\n");
    exit(1);
}
