<?php

declare(strict_types=1);

return [
    'settings' => [
        'title' => 'eazi-hr Integration',
        'subtitle' => 'Keep your staff list in step with eazi-hr, and recover unretired advances through payroll.',
        'connection_card' => 'Connection',
        'enabled' => 'Let eazi-hr manage staff records',
        'enabled_hint' => 'When on, eazi-hr adds and updates staff members here, and their details become read-only in flow-ledger. Advances can also be sent to eazi-hr to be recovered through payroll.',
        'client_id' => 'eazi-hr client ID',
        'client_id_hint' => 'The IAM client ID eazi-hr signs in with. Ask your eazi-hr administrator for it; only that client may write to your staff list.',
        'base_url' => 'eazi-hr address',
        'base_url_hint' => 'The web address you sign in to eazi-hr at, for example https://acme.eazi-hr.example.com. Needed to recover advances through payroll.',
        'base_url_not_allowed' => 'This eazi-hr address is not one flow-ledger may send to. Ask your platform administrator to allow it.',
        'resource' => 'eazi-hr organisation',
        'resource_hint' => 'Set from your sign-in organisation. eazi-hr uses it to know which organisation a deduction request belongs to.',
        'resource_missing' => 'Not linked yet. Your organisation must sign in through single sign-on before it can send requests to eazi-hr.',
        'employees_endpoint' => 'Address eazi-hr sends staff to',
        'employees_endpoint_hint' => 'Give this to your eazi-hr administrator.',
        'linked_staff' => '{0} No staff members are linked to eazi-hr yet.|{1} One staff member is linked to eazi-hr.|[2,*] :count staff members are linked to eazi-hr.',
        'saved' => 'eazi-hr integration settings saved.',
    ],
];
