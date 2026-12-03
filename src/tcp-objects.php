<?php

// MIB-II TCP scalars. Object 13 is a connection table, not a scalar.
// Keep construction variables local so require cannot overwrite caller state.
return (static function (): array {
    $names = [
        1 => ['tcpRtoAlgorithm', 'Retransmission algorithm', 'Algorithm used to determine the retransmission timeout.', 'configuration'],
        2 => ['tcpRtoMin', 'Minimum timeout', 'Minimum permitted retransmission timeout in milliseconds.', 'configuration'],
        3 => ['tcpRtoMax', 'Maximum timeout', 'Maximum permitted retransmission timeout in milliseconds.', 'configuration'],
        4 => ['tcpMaxConn', 'Maximum connections', 'Connection limit; -1 means the limit is dynamic.', 'configuration'],
        5 => ['tcpActiveOpens', 'Active opens', 'Transitions from CLOSED to SYN-SENT.', 'connections'],
        6 => ['tcpPassiveOpens', 'Passive opens', 'Transitions from LISTEN to SYN-RCVD.', 'connections'],
        7 => ['tcpAttemptFails', 'Failed attempts', 'Failed attempts to establish a connection.', 'connections'],
        8 => ['tcpEstabResets', 'Established resets', 'Resets of established or close-wait connections.', 'connections'],
        9 => ['tcpCurrEstab', 'Established now', 'Connections currently in ESTABLISHED or CLOSE-WAIT.', 'connections'],
        10 => ['tcpInSegs', 'Segments received', 'Total received TCP segments, including those received in error.', 'traffic'],
        11 => ['tcpOutSegs', 'Segments sent', 'Total sent TCP segments, excluding segments containing only retransmitted octets.', 'traffic'],
        12 => ['tcpRetransSegs', 'Segments retransmitted', 'Segments sent containing previously transmitted octets.', 'traffic'],
        14 => ['tcpInErrs', 'Receive errors', 'Segments received in error, including checksum errors.', 'traffic'],
        15 => ['tcpOutRsts', 'Resets sent', 'TCP segments sent containing the RST flag.', 'traffic'],
    ];
    $objects = [];
    foreach ($names as $id => [$name, $label, $help, $group]) {
        $objects[$id] = compact('name', 'label', 'help', 'group') + ['oid' => '1.3.6.1.2.1.6.' . $id . '.0'];
    }
    return $objects;
})();
