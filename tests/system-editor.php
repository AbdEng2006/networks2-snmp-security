<?php

// Run with PHP -n. These fake SNMP functions never contact a real agent.
if (extension_loaded('snmp')) {
    fwrite(STDERR, "Run this isolated check with PHP -n (without extensions).\n");
    exit(1);
}
define('SNMP_VALUE_PLAIN', 1);
$mode = 0;
$writes = 0;
$stored = '';
$scenario = 'success';
if (!extension_loaded('snmp')) {
function snmp_get_valueretrieval() { return $GLOBALS['mode']; }
function snmp_set_valueretrieval($value) { $GLOBALS['mode'] = $value; }
function snmp2_set($host, $community, $oid, $type, $value, $timeout, $retries)
{
    $GLOBALS['writes']++;
    if ($oid !== '1.3.6.1.2.1.1.5.0' || $type !== 's') throw new RuntimeException('Wrong SET target/type.');
    $GLOBALS['stored'] = $value;
    return $GLOBALS['scenario'] !== 'denied';
}
function snmp2_get(...$args)
{
    if ($GLOBALS['scenario'] === 'read-throws') throw new RuntimeException('Simulated read failure.');
    return $GLOBALS['scenario'] === 'mismatch' ? 'different' : $GLOBALS['stored'];
}
}
function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
require dirname(__DIR__) . '/src/system-editor.php';
$objects = require dirname(__DIR__) . '/src/system-objects.php';
$config = ['host' => 'fixture', 'community' => 'fixture', 'timeout' => 1, 'retries' => 0];
$post = ['csrf' => 'token', 'field' => 'sysName', 'value' => 'Test "Name" & Lab'];

foreach ([
    ['csrf' => 'wrong'],
    ['csrf' => ['token']],
    ['field' => 'sysDescr'],
    ['field' => 'unknown'],
    ['field' => ['sysName']],
    ['value' => ['text']],
    ['value' => str_repeat('a', 256)],
    ['value' => "bad\nvalue"],
    ['value' => "\xC3\xA9"],
] as $invalid) {
    $before = $writes;
    $result = updateSystemField($objects, $config, array_replace($post, $invalid), 'token');
    check($result['type'] === 'failure' && $writes === $before, 'Invalid request reached SET.');
}
echo "PASS: invalid tokens, targets, types, lengths, and characters never reach SET.\n";

foreach (['', str_repeat('a', 255), 'Test "Name" & Lab'] as $value) {
    $result = updateSystemField($objects, $config, array_replace($post, ['value' => $value]), 'token');
    check($result['type'] === 'success' && $stored === $value && $mode === 0, 'Valid update/readback failed.');
}
echo "PASS: empty, maximum-length, and quoted values verify successfully.\n";

foreach (['denied' => 'failure', 'mismatch' => 'partial', 'read-throws' => 'partial'] as $scenario => $expected) {
    $result = updateSystemField($objects, $config, $post, 'token');
    check($result['type'] === $expected && $mode === 0, 'Failure state or retrieval-mode restoration is wrong.');
}
echo "PASS: denied SET, mismatched readback, and read exceptions are handled.\n";
