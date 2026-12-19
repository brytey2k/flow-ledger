<?php

declare(strict_types=1);

return [
    'managed_notice' => 'Managed in Eazi HR. Name, contact details, department and position are changed there.',
    'managed_badge' => 'Eazi HR',
    'hire_in_eazi_hr_notice' => 'Your organisation hires in Eazi HR: new staff arrive from there, so they are not added or imported here.',
    'statuses' => [
        'active' => 'Active',
        'suspended' => 'Suspended',
        'terminated' => 'Terminated',
    ],
    'states' => [
        'off' => [
            'label' => 'Not connected',
            'hint' => 'Your staff are kept here. Eazi HR connects when its administrator sets it up there.',
        ],
        'adopting' => [
            'label' => 'Importing into Eazi HR',
            'hint' => 'Eazi HR is bringing in your existing staff. Staff it has linked are read-only here; you can still add staff until it finishes.',
        ],
        'syncing' => [
            'label' => 'Kept in Eazi HR',
            'hint' => 'Eazi HR keeps your staff: hire and change them there. Branches and logins stay yours.',
        ],
    ],
    'settings' => [
        'card' => 'Eazi HR',
        'staff_sync' => 'Take staff records from Eazi HR',
        'staff_sync_hint' => 'Allows Eazi HR to bring in your existing staff and then keep them: name, contact details, department, position and employment status are then changed only in Eazi HR, and suspended or terminated staff cannot raise payment requests. Branches and logins stay yours. Switching it off hands your staff back to you.',
        'state_label' => 'Connection',
        'linked_staff' => ':count staff member(s) linked to Eazi HR.',
        'unlinked_staff' => ':count staff member(s) are not in Eazi HR yet.',
        'not_configured' => 'Eazi HR is not set up on this server yet, so no staff records can arrive.',
    ],
    'errors' => [
        'department_required' => 'A new staff member needs a department.',
        'position_required' => 'A new staff member needs a position.',
        'cannot_delete_managed_staff' => 'This staff member is managed in Eazi HR. End their employment there instead.',
        'hire_in_eazi_hr' => 'Your organisation hires in Eazi HR. Add new staff there; they arrive here by themselves.',
    ],
];
