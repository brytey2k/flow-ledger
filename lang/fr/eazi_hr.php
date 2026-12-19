<?php

declare(strict_types=1);

return [
    'managed_notice' => 'Géré dans Eazi HR. Le nom, les coordonnées, le département et le poste se modifient là-bas.',
    'managed_badge' => 'Eazi HR',
    'hire_in_eazi_hr_notice' => 'Votre organisation recrute dans Eazi HR : le nouveau personnel arrive de là-bas et ne s\'ajoute ni ne s\'importe ici.',
    'statuses' => [
        'active' => 'Actif',
        'suspended' => 'Suspendu',
        'terminated' => 'Sorti',
    ],
    'states' => [
        'off' => [
            'label' => 'Non connecté',
            'hint' => 'Votre personnel est géré ici. Eazi HR se connecte lorsque son administrateur le configure.',
        ],
        'adopting' => [
            'label' => 'Import dans Eazi HR',
            'hint' => 'Eazi HR reprend votre personnel existant. Le personnel déjà lié est en lecture seule ici ; vous pouvez encore en ajouter jusqu\'à la fin.',
        ],
        'syncing' => [
            'label' => 'Géré dans Eazi HR',
            'hint' => 'Eazi HR gère votre personnel : recrutez-le et modifiez-le là-bas. Les agences et les comptes de connexion restent les vôtres.',
        ],
    ],
    'settings' => [
        'card' => 'Eazi HR',
        'staff_sync' => 'Recevoir le personnel depuis Eazi HR',
        'staff_sync_hint' => 'Permet à Eazi HR de reprendre votre personnel existant puis de le gérer : le nom, les coordonnées, le département, le poste et le statut ne se modifient alors que dans Eazi HR, et le personnel suspendu ou sorti ne peut pas faire de demande de paiement. Les agences et les comptes de connexion restent les vôtres. Désactiver l\'option vous rend la gestion de votre personnel.',
        'state_label' => 'Connexion',
        'linked_staff' => ':count membre(s) du personnel lié(s) à Eazi HR.',
        'unlinked_staff' => ':count membre(s) du personnel pas encore dans Eazi HR.',
        'not_configured' => 'Eazi HR n\'est pas encore configuré sur ce serveur : aucun dossier ne peut arriver.',
    ],
    'errors' => [
        'department_required' => 'Un nouveau membre du personnel doit avoir un département.',
        'position_required' => 'Un nouveau membre du personnel doit avoir un poste.',
        'cannot_delete_managed_staff' => 'Ce membre du personnel est géré dans Eazi HR. Mettez fin à son emploi là-bas.',
        'hire_in_eazi_hr' => 'Votre organisation recrute dans Eazi HR. Ajoutez le nouveau personnel là-bas ; il arrive ici automatiquement.',
    ],
];
