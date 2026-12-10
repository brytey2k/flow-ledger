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

    'deductions' => [
        'card' => 'Recovery through payroll',
        'recover' => 'Recover through payroll',
        'recover_hint' => 'This advance was due to be retired by :date. Ask eazi-hr to deduct it from the staff member\'s pay.',
        'amount' => 'Amount to recover',
        'installments' => 'Number of pay periods',
        'reason' => 'Reason',
        'default_reason' => 'Unretired advance',
        'confirm' => 'Send this advance to eazi-hr to be recovered through payroll? Only one request can be open for an advance.',
        'requested' => 'The advance has been sent to eazi-hr to be recovered through payroll.',
        'amount_too_large' => 'The amount to recover cannot be more than the advance.',
        'not_in_cashbook' => 'Money recovered through payroll is not recorded in the cashbook.',
        'reference' => 'Reference',
        'recovered' => 'Recovered',
        'rejection_reason' => 'Reason rejected',
        'last_error' => 'Last problem',
        'requested_by' => 'Requested by',
        'sent_at' => 'Sent to eazi-hr',
        'refusals' => [
            'integration_off' => 'The eazi-hr integration is not switched on.',
            'not_overdue' => 'Only an advance still unretired after its retirement due date can be recovered through payroll.',
            'not_linked' => 'The staff member is not linked to eazi-hr.',
            'already_open' => 'This advance already has an open payroll recovery request.',
        ],
        'statuses' => [
            'queued' => 'Waiting to send',
            'pending' => 'Pending in eazi-hr',
            'accepted' => 'Accepted',
            'recovering' => 'Recovering',
            'recovered' => 'Recovered',
            'rejected' => 'Rejected',
            'failed' => 'Not accepted by eazi-hr',
        ],
        'timeline' => [
            'requested' => 'Recovery through payroll requested',
            'status_changed' => 'Payroll recovery status changed',
        ],
    ],
];
