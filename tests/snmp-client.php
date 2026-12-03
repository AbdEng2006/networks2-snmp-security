<?php

// Isolated tests: PHP -n prevents loading the real SNMP extension.
if (extension_loaded('snmp')) {
    fwrite(STDERR, "Run with PHP -n.\n");
    exit(1);
}
$calls = [];
if (!extension_loaded('snmp')) {
function snmp2_get($host, $community, $oid, $timeout, $retries)
{
    $GLOBALS['calls'][] = $oid;
    if ($oid === 'false') return false;
    if ($oid === 'exception') throw new RuntimeException('Private exception details');
    if ($oid === 'missing') return 'No Such Instance currently exists at this OID';
    if ($oid === 'zero') return 'Counter32: 0';
    return 'STRING: "<script>external</script>"';
}
}
function verify(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
require __DIR__ . '/../src/snmp-client.php';
$config = ['host' => 'fixture', 'community' => 'fixture', 'timeout' => 1, 'retries' => 0];
$objects = array_map(fn($oid) => ['oid' => $oid], ['valid', 'false', 'exception', 'missing', 'zero']);
$results = readSnmpObjects($config, $objects);
verify(count($calls) === 5, 'The loop stopped after a failed read.');
verify($results[0]['value'] === 'STRING: "<script>external</script>"', 'Raw responses were modified.');
verify($results[4]['value'] === 'Counter32: 0' && $results[4]['error'] === null, 'Zero was treated as failure.');
foreach ([1, 2, 3] as $index) verify($results[$index]['error'] !== null && $results[$index]['value'] === null, 'Failed object was accepted.');
verify(!str_contains(json_encode($results), 'Private exception details'), 'Internal exception leaked.');
verify(numericSnmpValue('INTEGER: -1') === -1, 'Dynamic maximum was lost.');
verify(numericSnmpValue('Counter32: 4294967295') === 4294967295, 'Counter32 maximum was lost.');
verify(numericSnmpValue('Gauge32: 0') === 0 && numericSnmpValue(null) === null, 'Zero/unavailable were conflated.');
verify(numericSnmpValue('No Such Instance') === null, 'Invalid text was accepted as numeric.');
verify(displaySnmpValue('STRING: ""') === 'Not configured', 'Empty string display failed.');
$tcp = require __DIR__ . '/../src/tcp-objects.php';
verify(count($tcp) === 14 && !isset($tcp[13]), 'TCP table 13 must be excluded.');
foreach ($tcp as $id => $object) verify($object['oid'] === '1.3.6.1.2.1.6.' . $id . '.0', 'Invalid scalar OID.');
$system = require __DIR__ . '/../src/system-objects.php';
verify(count($system) === 6 && !isset($system['sysServices']), 'Wrong System scope.');
verify(count(array_filter($system, fn($object) => $object['editable'] ?? false)) === 3, 'Wrong editable field count.');
echo "PASS: read-loop failures, zero values, safe errors, numeric parsing, and exact object scope.\n";
