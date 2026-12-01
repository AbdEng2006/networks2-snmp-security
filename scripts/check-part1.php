<?php

require __DIR__ . '/../src/snmp-client.php';
try {
    $config = loadSnmpConfig();
    $passed = true;
    foreach (['System' => 'system-objects.php', 'TCP' => 'tcp-objects.php'] as $group => $file) {
        $objects = require __DIR__ . '/../src/' . $file;
        $readings = readSnmpObjects($config, $objects);
        $count = count(array_filter($readings, fn($reading) => $reading['error'] === null));
        echo $group, ': ', $count, '/', count($objects), ' objects received', PHP_EOL;
        $passed = $passed && $count === count($objects);
    }
    echo 'Read-only check; no settings were changed.', PHP_EOL;
    exit($passed ? 0 : 1);
} catch (Throwable $exception) {
    fwrite(STDERR, "Part 1 check failed. Verify PHP SNMP support, local configuration, and agent access.\n");
    exit(1);
}
