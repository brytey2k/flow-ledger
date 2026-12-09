<?php

declare(strict_types=1);

return [
    'title' => 'Gestion des departements',
    'subtitle' => 'Gerer les departements organisationnels',
    'add_new' => 'Ajouter un departement',
    'all' => 'Tous les departements',
    'create_title' => 'Creer un departement',
    'create_subtitle' => 'Ajouter un departement a votre organisation',
    'edit_title' => 'Modifier le departement',
    'edit_subtitle' => 'Mettre a jour les details du departement',
    'back' => 'Retour aux departements',
    'details_card' => 'Details du departement',
    'fields' => [
        'name' => 'Nom du departement',
        'name_hint' => 'Saisissez un nom descriptif pour ce departement.',
        'file' => 'Fichier CSV',
        'file_hint' => 'Televersez un CSV avec une seule colonne name.',
    ],
    'buttons' => [
        'create' => 'Creer le departement',
        'update' => 'Mettre a jour le departement',
        'add' => 'Ajouter un departement',
        'delete' => 'Supprimer le departement',
        'import' => 'Importer des departements',
        'download_sample' => 'Telecharger le CSV exemple',
    ],
    'empty' => [
        'heading' => 'Aucun departement trouve',
        'subtext' => 'Commencez par creer votre premier departement',
    ],
    'confirm_delete' => 'Supprimer ce departement ? Cette action est irreversible.',

    'import' => 'Importer des departements',
    'import_title' => 'Importer des departements',
    'import_subtitle' => 'Televersez un fichier CSV ou telechargez le modele pour creer des departements en masse.',
    'import_card' => 'Fichier a importer',
    'sample_card' => 'Modele CSV',
    'import_notes' => 'Le CSV doit contenir un seul en-tete nomme name. Le fichier exemple contient des lignes d\'exemple.',
    'import_errors' => [
        'unreadable' => 'Le CSV televerse n\'a pas pu etre lu.',
        'empty' => 'Le fichier CSV est vide.',
        'no_rows' => 'Le CSV doit contenir au moins une ligne de departement.',
        'invalid_headers' => 'Le CSV doit contenir un seul en-tete nomme name.',
        'name_required' => 'Ligne :row : le nom du departement est obligatoire.',
        'name_too_long' => 'Ligne :row : « :name » depasse la limite de 100 caracteres.',
        'duplicate_in_file' => 'Ligne :row : « :name » apparait plusieurs fois dans le CSV.',
        'duplicate_existing' => 'Ligne :row : « :name » existe deja.',
    ],
    'placeholders' => [
        'name' => 'ex. Finances',
    ],
    'search_placeholder' => 'Rechercher des departements…',
    'count' => '{1} :count departement|[0,*] :count departements',
];
