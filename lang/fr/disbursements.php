<?php

declare(strict_types=1);

return [
    'title' => 'Decaissements',
    'subtitle' => 'Demandes approuvees en attente de decaissement',

    'pending_card' => 'Decaissement en attente',

    'empty' => [
        'heading' => 'Tout est a jour',
        'subtext' => 'Aucune demande approuvee en attente de decaissement.',
    ],

    'columns' => [
        'approved' => 'Approuve',
    ],

    'buttons' => [
        'disburse' => 'Decaisser',
    ],

    'count' => '{1} :count demande|[0,*] :count demandes',
    'search_placeholder' => 'Rechercher par numéro de demande ou employé…',

    'cash_position' => [
        'unknown_branch' => 'Succursale inconnue',
        'available' => 'Fonds disponibles pour décaissement',
        'balance' => 'Solde de caisse',
        'commitments' => 'Engagements approuvés',
    ],
];
