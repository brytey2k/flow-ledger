<?php

declare(strict_types=1);

return [
    'errors' => [
        'missing_parameters' => 'L\'authentification unique n\'a pas abouti. Veuillez réessayer.',
        'invalid_state' => 'Votre connexion a pris trop de temps ou a déjà été utilisée. Veuillez réessayer.',
        'unverified_attempt' => 'Cette tentative de connexion n\'a pas pu être vérifiée. Veuillez réessayer.',
        'missing_verifier' => 'Votre connexion a pris trop de temps. Veuillez réessayer.',
        'token_exchange_failed' => 'Impossible de terminer la connexion. Veuillez réessayer.',
        'identity_validation_failed' => 'Votre connexion n\'a pas pu être vérifiée. Veuillez réessayer.',
        'userinfo_failed' => 'Impossible de récupérer les informations de votre compte auprès de votre fournisseur d\'authentification unique.',
        'not_authorised' => 'Ce compte n\'est pas autorisé à administrer la plateforme.',
        'email_unverified' => 'Votre adresse email n\'a pas été vérifiée auprès de votre fournisseur d\'authentification unique.',
        'no_product_access' => 'Votre compte n\'a pas accès à Flow Ledger.',
        'unknown_organization' => 'Votre organisation n\'est pas enregistrée dans Flow Ledger.',
        'no_domain' => 'Votre organisation n\'a pas d\'adresse configurée dans Flow Ledger.',
        'second_step_not_completed' => 'La vérification en deux étapes est obligatoire et le code n\'a pas été saisi. Reconnectez-vous et saisissez votre code lorsqu\'il vous est demandé.',
    ],

    'sign_out_everywhere' => 'Se déconnecter de toutes les applications',
    'still_signed_in' => 'Vous êtes déconnecté de Flow Ledger, mais toujours connecté à votre compte d\'authentification unique : une nouvelle connexion ne vous demandera pas votre mot de passe.',
    'sign_out_there_too' => 'Se déconnecter aussi de ce compte',
];
