<?php

declare(strict_types=1);

return [
    'title' => 'Disbursements',
    'subtitle' => 'Approved requests awaiting payment disbursement',

    'pending_card' => 'Pending Disbursement',

    'empty' => [
        'heading' => 'All caught up',
        'subtext' => 'No approved requests are awaiting disbursement.',
    ],

    'columns' => [
        'approved' => 'Approved',
    ],

    'buttons' => [
        'disburse' => 'Disburse',
    ],

    'count' => '{1} :count Request|[0,*] :count Requests',
    'search_placeholder' => 'Search request ID or staff…',

    'cash_position' => [
        'unknown_branch' => 'Unknown Branch',
        'available' => 'Cash available for release',
        'balance' => 'Cashbook balance',
        'commitments' => 'Approved commitments',
    ],
];
