<?php

declare(strict_types=1);

return [
    'managed_notice' => 'Managed in Eazi HR. Name, contact details, department and position are changed there.',
    'managed_badge' => 'Eazi HR',
    'statuses' => [
        'active' => 'Active',
        'suspended' => 'Suspended',
        'terminated' => 'Terminated',
    ],
    'settings' => [
        'card' => 'Eazi HR',
        'staff_sync' => 'Take staff records from Eazi HR',
        'staff_sync_hint' => 'Eazi HR then keeps your staff: it adds them here, matches existing staff by email, and their name, contact details, department, position and employment status can only be changed in Eazi HR. Suspended and terminated staff cannot raise payment requests. Branches and logins stay yours.',
        'linked_staff' => ':count staff member(s) linked to Eazi HR.',
        'not_configured' => 'Eazi HR is not set up on this server yet, so no staff records can arrive.',
    ],
    'errors' => [
        'department_required' => 'A new staff member needs a department.',
        'position_required' => 'A new staff member needs a position.',
        'cannot_delete_managed_staff' => 'This staff member is managed in Eazi HR. End their employment there instead.',
    ],
];
