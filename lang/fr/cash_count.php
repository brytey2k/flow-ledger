<?php

declare(strict_types=1);

return [
    'title' => 'Comptage de Caisse',
    'history_title' => 'Historique des Comptages',
    'create_title' => 'Nouveau Comptage',
    'show_title' => 'Résultat du Comptage',

    'labels' => [
        'counted_at' => 'Compté le',
        'counted_by' => 'Compté par',
        'counted_total' => 'Total Compté',
        'balance_at_count' => 'Solde au Comptage',
        'difference' => 'Différence',
        'notes' => 'Notes',
        'denomination' => 'Dénomination',
        'quantity' => 'Quantité',
        'subtotal' => 'Sous-total',
    ],

    'status' => [
        'equal' => 'Équilibré',
        'surplus' => 'Excédent',
        'deficit' => 'Déficit',
    ],

    'empty' => [
        'title' => 'Aucun comptage de caisse',
        'description' => 'Effectuez un comptage pour vérifier la caisse physique par rapport au solde du livre.',
    ],

    'validation' => [
        'at_least_one_quantity' => 'Au moins une dénomination doit avoir une quantité supérieure à zéro.',
    ],

    'buttons' => [
        'count_cash' => 'Compter la Caisse',
        'view_history' => 'Historique',
        'new_count' => 'Nouveau Comptage',
        'back_to_history' => 'Retour à l\'historique',
        'submit' => 'Enregistrer le Comptage',
    ],

    'confirm_delete' => 'Voulez-vous vraiment supprimer ce comptage de caisse ? Cette action est irréversible.',

    'count' => '{1} :count comptage|[0,*] :count comptages',
    'search_placeholder' => 'Rechercher par compteur…',

    'filters' => [
        'date_from' => 'Du',
        'date_to' => 'Au',
    ],

    'type_headings' => [
        'note' => 'Billets',
        'coin' => 'Pièces',
    ],

    'denominations' => [
        'title' => 'Dénominations',
        'confirm_delete' => 'Voulez-vous vraiment supprimer cette dénomination ?',
        'add' => 'Ajouter une Dénomination',
        'empty_title' => 'Aucune dénomination',
        'empty_description' => 'Ajoutez des dénominations pour cette devise pour activer le comptage de caisse.',
        'count' => '{1} :count dénomination|[0,*] :count dénominations',
        'search_placeholder' => 'Rechercher par libellé de dénomination…',
        'placeholders' => [
            'label' => 'ex. GHS 50, pièce de 1p',
            'value' => 'ex. 50.0000',
        ],
        'labels' => [
            'value' => 'Valeur',
            'label' => 'Libellé',
            'type' => 'Type',
            'sort_order' => 'Ordre',
        ],
        'types' => [
            'note' => 'Billet',
            'coin' => 'Pièce',
        ],
    ],
];
