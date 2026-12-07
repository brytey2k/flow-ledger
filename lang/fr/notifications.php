<?php

declare(strict_types=1);

return [
    'greeting' => 'Bonjour :name,',

    'welcome' => [
        'subject' => 'Bienvenue sur :app_name',
        'line_1' => 'Un compte a été créé pour vous. Cliquez sur le bouton ci-dessous pour définir votre mot de passe et commencer.',
        'line_2' => "Si vous ne vous attendiez pas à cette invitation, aucune action supplémentaire n'est requise.",
        'action' => 'Définir votre mot de passe',
    ],

    'ledger_reconciliation' => [
        'subject' => '{1} Un écart entre flow-ledger et Business pour :month|[2,*] :count écarts entre flow-ledger et Business pour :month',
        'found' => '{1} Le rapprochement de la nuit a trouvé un écart entre flow-ledger et Business pour :month.|[2,*] Le rapprochement de la nuit a trouvé :count écarts entre flow-ledger et Business pour :month.',
        'next' => 'Ouvrez le rapprochement pour voir chaque écart et qui doit agir.',
        'action' => 'Ouvrir le rapprochement',
    ],

    'low_cash_balance' => [
        'subject' => '⚠️ Alerte solde de caisse faible : :branch',
        'greeting' => 'Bonjour,',
        'balance_fallen' => 'Le solde de caisse de **:branch** est tombé en dessous du seuil configuré.',
        'current_balance' => '**Solde actuel :** :amount',
        'threshold' => '**Seuil :** :amount',
        'take_action' => 'Veuillez prendre les mesures nécessaires pour renflouer le solde de caisse.',
        'automated' => 'Ceci est une alerte automatique. Veuillez ne pas répondre à cet e-mail.',
    ],

    'request_approved' => [
        'subject' => 'Demande #:id entièrement approuvée',
        'approved' => 'Votre demande a été **entièrement approuvée** et est en attente de décaissement.',
        'amount' => '**Montant :** :amount',
        'finance' => 'Les finances traiteront le décaissement sous peu.',
        'action' => 'Voir la demande',
    ],

    'request_disbursed' => [
        'subject' => 'La demande #:id a été décaissée',
        'disbursed' => 'Votre demande approuvée a été **décaissée**.',
        'amount' => '**Montant :** :amount',
        'method' => '**Méthode :** :method',
        'reference' => '**Référence :** :reference',
        'action' => 'Voir la demande',
    ],

    'request_rejected' => [
        'subject' => 'Demande #:id rejetée',
        'rejected' => 'Malheureusement, votre demande a été **rejetée**.',
        'reason' => '**Motif :** :reason',
        'amount' => '**Montant :** :amount',
        'contact' => 'Veuillez contacter votre approbateur si vous avez des questions.',
        'action' => 'Voir la demande',
    ],

    'request_sent_back' => [
        'subject' => 'Demande #:id renvoyée pour révision',
        'sent_back' => 'Votre demande a été **renvoyée** pour révision.',
        'feedback' => '**Commentaire :** :feedback',
        'resubmit' => 'Veuillez apporter les modifications demandées et resoumettre votre demande.',
        'action' => 'Voir et resoumettre',
    ],

    'retirement_approved' => [
        'subject' => 'Retraite #:retirement_id approuvée',
        'approved' => 'Votre retraite pour l\'avance #:pr_id a été **entièrement approuvée**.',
        'expended' => '**Montant dépensé :** :amount',
        'settlement' => '**Règlement :** :type — :amount',
        'action' => 'Voir la retraite',
    ],

    'retirement_overdue' => [
        'submitter' => [
            'subject' => 'Action requise : l\'avance #:id est en retard de retraite',
            'line1' => 'Votre avance **#:id** est en retard. Vous devez soumettre une retraite (note de frais) pour justifier les fonds.',
            'amount' => '**Montant de l\'avance :** :amount',
            'reminder' => 'Veuillez soumettre votre retraite avec les reçus et les codes de coût dès que possible.',
            'action' => 'Soumettre la retraite',
        ],
        'approver' => [
            'subject' => 'Retraite en retard : l\'avance #:id que vous avez approuvée n\'a pas été retirée',
            'line1' => 'L\'avance **#:id** que vous avez approuvée est en retard de retraite. Le membre du personnel n\'a pas encore soumis de note de frais.',
            'amount' => '**Montant de l\'avance :** :amount',
            'reminder' => 'Ceci est un rappel automatique.',
            'action' => 'Voir l\'avance',
        ],
        'default' => [
            'subject' => 'Alerte retraite en retard : l\'avance #:id n\'a pas été retirée',
            'line1' => 'L\'avance **#:id** est en retard de retraite. Aucune note de frais n\'a été soumise pour ce décaissement.',
            'amount' => '**Montant de l\'avance :** :amount',
            'reminder' => 'Ceci est un rappel automatique.',
            'action' => 'Voir l\'avance',
        ],
    ],

    'retirement_required' => [
        'subject' => 'Action requise : retirer l\'avance #:id',
        'line1' => 'Vous avez reçu un décaissement d\'avance. Veuillez soumettre votre **retraite (note de frais)** pour justifier les fonds dépensés.',
        'amount' => '**Montant de l\'avance :** :amount',
        'reminder' => 'Veuillez soumettre votre retraite dès que possible avec les reçus et les codes de compte pour toutes les dépenses.',
        'action' => 'Soumettre la retraite',
    ],

    'stage_ready' => [
        'subject' => 'Action requise : :stage — Demande #:id',
        'waiting' => 'Une demande attend votre approbation à l\'étape **:stage**.',
        'request' => '**Demande :** #:id — :type',
        'amount' => '**Montant :** :amount',
        'login' => 'Veuillez vous connecter pour approuver, renvoyer ou rejeter cette demande.',
        'action' => 'Examiner la demande',
    ],

    'account_locked' => [
        'subject' => 'Votre compte :app_name a ete temporairement verrouille',
        'line_1' => 'Trop de tentatives de connexion echouees ont ete detectees sur votre compte, il est donc verrouille pendant :minutes minutes.',
        'line_2' => "Si c'etait vous, patientez puis reessayez. Sinon, reinitialisez votre mot de passe et prevenez votre administrateur.",
    ],

    'two_step_reset' => [
        'subject' => 'Votre vérification en deux étapes a été réinitialisée',
        'reset_by_admin' => ':name, administrateur de :workspace, a réinitialisé la vérification en deux étapes de votre compte le :when.',
        'reset_by_support' => 'Le support de :app a réinitialisé la vérification en deux étapes de votre compte :workspace le :when.',
        'reset_sys_admin' => 'La vérification en deux étapes de votre compte administrateur système :app a été réinitialisée depuis le serveur le :when.',
        'next_sign_in' => 'Tant que vous ne l\'aurez pas réactivée, seul votre mot de passe protège votre compte. Vous pourrez la réactiver depuis le menu de votre compte lors de votre prochaine connexion.',
        'not_you' => 'Si vous n\'avez rien demandé, prévenez immédiatement l\'administrateur de votre organisation et changez votre mot de passe.',
        'not_you_sys_admin' => 'Si vous n\'avez rien demandé, prévenez immédiatement les autres administrateurs système et changez votre mot de passe.',
    ],
];
