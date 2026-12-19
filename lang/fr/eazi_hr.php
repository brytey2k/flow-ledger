<?php

declare(strict_types=1);

return [
    'managed_notice' => 'Géré dans Eazi HR. Le nom, les coordonnées, le département et le poste se modifient là-bas.',
    'managed_badge' => 'Eazi HR',
    'statuses' => [
        'active' => 'Actif',
        'suspended' => 'Suspendu',
        'terminated' => 'Sorti',
    ],
    'settings' => [
        'card' => 'Eazi HR',
        'staff_sync' => 'Recevoir le personnel depuis Eazi HR',
        'staff_sync_hint' => 'Eazi HR gère alors votre personnel : il l\'ajoute ici, rapproche le personnel existant par e-mail, et le nom, les coordonnées, le département, le poste et le statut ne se modifient que dans Eazi HR. Le personnel suspendu ou sorti ne peut pas faire de demande de paiement. Les agences et les comptes de connexion restent les vôtres.',
        'linked_staff' => ':count membre(s) du personnel lié(s) à Eazi HR.',
        'not_configured' => 'Eazi HR n\'est pas encore configuré sur ce serveur : aucun dossier ne peut arriver.',
    ],
    'errors' => [
        'department_required' => 'Un nouveau membre du personnel doit avoir un département.',
        'position_required' => 'Un nouveau membre du personnel doit avoir un poste.',
        'cannot_delete_managed_staff' => 'Ce membre du personnel est géré dans Eazi HR. Mettez fin à son emploi là-bas.',
    ],
];
