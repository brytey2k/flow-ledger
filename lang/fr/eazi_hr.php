<?php

declare(strict_types=1);

return [
    'settings' => [
        'title' => 'Intégration eazi-hr',
        'subtitle' => 'Synchronisez votre liste du personnel avec eazi-hr et récupérez les avances non justifiées par la paie.',
        'connection_card' => 'Connexion',
        'enabled' => 'Laisser eazi-hr gérer les fiches du personnel',
        'enabled_hint' => 'Une fois activée, eazi-hr ajoute et met à jour les membres du personnel ici, et leurs informations deviennent non modifiables dans flow-ledger. Les avances peuvent aussi être envoyées à eazi-hr pour être récupérées par la paie.',
        'client_id' => 'Identifiant client eazi-hr',
        'client_id_hint' => 'L’identifiant client IAM avec lequel eazi-hr se connecte. Demandez-le à votre administrateur eazi-hr ; seul ce client peut modifier votre liste du personnel.',
        'base_url' => 'Adresse eazi-hr',
        'base_url_hint' => 'L’adresse web où vous vous connectez à eazi-hr, par exemple https://acme.eazi-hr.example.com. Nécessaire pour récupérer les avances par la paie.',
        'base_url_not_allowed' => 'flow-ledger n’est pas autorisé à envoyer des données à cette adresse eazi-hr. Demandez à votre administrateur de plateforme de l’autoriser.',
        'resource' => 'Organisation eazi-hr',
        'resource_hint' => 'Définie à partir de votre organisation de connexion. eazi-hr l’utilise pour savoir à quelle organisation appartient une demande de retenue.',
        'resource_missing' => 'Pas encore liée. Votre organisation doit se connecter par authentification unique avant de pouvoir envoyer des demandes à eazi-hr.',
        'employees_endpoint' => 'Adresse à laquelle eazi-hr envoie le personnel',
        'employees_endpoint_hint' => 'Communiquez-la à votre administrateur eazi-hr.',
        'linked_staff' => '{0} Aucun membre du personnel n’est encore lié à eazi-hr.|{1} Un membre du personnel est lié à eazi-hr.|[2,*] :count membres du personnel sont liés à eazi-hr.',
        'saved' => 'Paramètres de l’intégration eazi-hr enregistrés.',
    ],
];
