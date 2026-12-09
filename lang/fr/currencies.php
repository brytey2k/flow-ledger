<?php

declare(strict_types=1);

return [
    'title' => 'Gestion des devises',
    'subtitle' => 'Gerer les devises utilisees dans le systeme',
    'add_new' => 'Ajouter une devise',
    'all' => 'Toutes les devises',
    'count' => '{1} :count devise|[0,*] :count devises',
    'search_placeholder' => 'Rechercher par nom, code ou symbole de devise…',
    'create_title' => 'Creer une devise',
    'create_subtitle' => 'Ajouter une nouvelle devise au systeme',
    'edit_title' => 'Modifier la devise',
    'edit_subtitle' => 'Mettre a jour les informations de la devise',
    'back' => 'Retour aux devises',
    'details_card' => 'Details de la devise',
    'fields' => [
        'name' => 'Nom de la devise',
        'name_hint' => 'Saisissez le nom complet de la devise.',
        'name_placeholder' => 'ex. Cedi ghanéen, Dollar americain',
        'code' => 'Code de devise',
        'code_hint' => 'Saisissez le code ISO 4217 (max 10 caracteres).',
        'code_placeholder' => 'ex. GHS, USD',
        'symbol' => 'Symbole de la devise',
        'symbol_hint' => 'Saisissez le symbole (max 10 caracteres).',
        'symbol_placeholder' => 'ex. ₵, $',
    ],
    'buttons' => [
        'create' => 'Creer la devise',
        'update' => 'Mettre a jour la devise',
        'add' => 'Ajouter une devise',
        'delete' => 'Supprimer la devise',
    ],
    'empty' => [
        'heading' => 'Aucune devise trouvee',
        'subtext' => 'Commencez par creer votre premiere devise',
    ],
    'danger_zone' => 'Zone dangereuse',
    'delete_warning' => 'Supprimer definitivement cette devise. Cette action est irreversible.',
    'confirm_delete' => 'Supprimer cette devise ? Cette action est irreversible.',
    'confirm_delete_short' => 'Supprimer cette devise ?',
];
