<?php

// The six MIB-II System scalars requested by the assignment. No sysServices.
return [
    'sysDescr' => [
        'label' => 'Device description',
        'oid' => '1.3.6.1.2.1.1.1.0',
        'help' => 'Hardware and software description reported by the agent.',
    ],
    'sysObjectID' => [
        'label' => 'System object ID',
        'oid' => '1.3.6.1.2.1.1.2.0',
        'help' => 'Vendor identification of the network management subsystem.',
    ],
    'sysUpTime' => [
        'label' => 'Management uptime',
        'oid' => '1.3.6.1.2.1.1.3.0',
        'help' => 'Time since the network management subsystem was last initialized; not necessarily OS uptime.',
    ],
    'sysContact' => [
        'editable' => true,
        'label' => 'System contact',
        'oid' => '1.3.6.1.2.1.1.4.0',
        'help' => 'Contact information for the person responsible for this system.',
    ],
    'sysName' => [
        'editable' => true,
        'label' => 'System name',
        'oid' => '1.3.6.1.2.1.1.5.0',
        'help' => 'The administratively assigned name of the system.',
    ],
    'sysLocation' => [
        'editable' => true,
        'label' => 'System location',
        'oid' => '1.3.6.1.2.1.1.6.0',
        'help' => 'The configured physical location of the system.',
    ],
];
