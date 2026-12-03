<?php

if (PHP_VERSION_ID < 80000 || !function_exists('snmp2_get') || !function_exists('snmp2_set')) {
    fwrite(STDERR, "PHP 8+ with the SNMP extension is required. Check the loaded php.ini.\n");
    exit(1);
}
echo 'PHP ', PHP_VERSION, ': SNMP GET/SET available.', PHP_EOL;
