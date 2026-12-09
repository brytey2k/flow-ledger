<?php

declare(strict_types=1);

return [
    'title' => 'Gestion des niveaux',
    'subtitle' => 'Gerer les niveaux et la hierarchie',
    'add_new' => 'Ajouter un niveau',
    'all' => 'Tous les niveaux',
    'create_title' => 'Creer un niveau',
    'create_subtitle' => 'Ajouter un niveau a votre hierarchie',
    'edit_title' => 'Modifier le niveau',
    'edit_subtitle' => 'Mettre a jour les details et la position',
    'back' => 'Retour aux niveaux',
    'details_card' => 'Details du niveau',
    'fields' => [
        'name' => 'Nom du niveau',
        'name_hint' => 'Saisissez un nom descriptif pour ce niveau.',
        'position' => 'Position',
        'position_hint' => 'Position dans la hierarchie (plus petit = plus haut).',
    ],
    'buttons' => [
        'create' => 'Creer le niveau',
        'update' => 'Mettre a jour le niveau',
        'add' => 'Ajouter un niveau',
        'delete' => 'Supprimer le niveau',
    ],
    'columns' => [
        'branches' => 'Succursales',
    ],
    'empty' => [
        'heading' => 'Aucun niveau trouve',
        'subtext' => 'Commencez par creer votre premier niveau',
    ],
    'confirm_delete' => 'Supprimer ce niveau ? Cette action est irreversible.',
    'confirm_delete_short' => 'Supprimer ce niveau ?',

    'placeholders' => [
        'name' => 'ex. Bureau régional',
        'position' => 'ex. 1',
    ],
    'search_placeholder' => 'Rechercher des niveaux…',
    'count' => '{1} :count niveau|[0,*] :count niveaux',
];
