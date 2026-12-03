<?php

function loadSnmpConfig(): array
{
    if (!function_exists('snmp2_get')) {
        throw new RuntimeException('SNMP is unavailable. Start the application with the configured PHP interpreter.');
    }
    $path = __DIR__ . '/../config/local.php';
    if (!is_file($path)) {
        throw new RuntimeException('Local connection settings are missing. Run scripts/configure-snmp.ps1 first.');
    }
    $config = require $path;
    if (!is_array($config) || !isset($config['host'], $config['community'], $config['timeout'], $config['retries'])
        || !is_string($config['host']) || $config['host'] === ''
        || !is_string($config['community']) || $config['community'] === ''
        || !is_int($config['timeout']) || $config['timeout'] <= 0
        || !is_int($config['retries']) || $config['retries'] < 0) {
        throw new RuntimeException('Local connection settings are incomplete or invalid.');
    }
    return $config;
}

function readSnmpObjects(array $config, array $objects): array
{
    $readings = [];
    foreach ($objects as $key => $object) {
        $start = microtime(true);
        try {
            $value = @snmp2_get($config['host'], $config['community'], $object['oid'], $config['timeout'], $config['retries']);
            if ($value === false || preg_match('/^(No Such (Object|Instance)|End of MIB)/i', $value)) {
                throw new RuntimeException('No value returned. Check agent access and object support.');
            }
            $readings[$key] = ['value' => $value, 'error' => null];
        } catch (Throwable $exception) {
            $readings[$key] = ['value' => null, 'error' => 'No response for this object. Check agent access and support.'];
        }
        $readings[$key]['duration'] = (int) round((microtime(true) - $start) * 1000);
    }
    return $readings;
}

function displaySnmpValue(?string $raw): string
{
    if ($raw === null) return 'Unavailable';
    $value = preg_replace('/^(STRING|OID|INTEGER|Counter32|Gauge32|Counter|Gauge):\s*/i', '', $raw);
    if (strlen($value) >= 2 && $value[0] === '"' && str_ends_with($value, '"')) {
        $value = substr($value, 1, -1);
    }
    return $value === '' ? 'Not configured' : $value;
}

function numericSnmpValue(?string $raw): ?int
{
    if ($raw === null) return null;
    $text = preg_replace('/^[A-Za-z0-9]+:\s*/', '', $raw);
    return preg_match('/^-?\d+$/', $text) ? (int) $text : null;
}
