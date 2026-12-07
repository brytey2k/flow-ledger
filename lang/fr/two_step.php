<?php

declare(strict_types=1);

return [
    'title' => 'Vérification en deux étapes',
    'subtitle' => 'Protégez votre compte avec un code de votre téléphone en plus de votre mot de passe',
    'menu' => 'Vérification en deux étapes',

    // The code page of a password sign-in
    'challenge_intro' => 'Saisissez le code à 6 chiffres de votre application d\'authentification.',
    'challenge_intro_recovery' => 'Saisissez l\'un des codes de récupération enregistrés lors de la configuration de la vérification en deux étapes.',
    'code_label' => 'Code d\'authentification',
    'recovery_code_label' => 'Code de récupération',
    'recovery_code_once' => 'Chaque code de récupération ne fonctionne qu\'une fois.',
    'verify' => 'Vérifier',
    'use_recovery_code' => 'Utiliser plutôt un code de récupération',
    'use_app_code' => 'Utiliser plutôt le code de l\'application',
    'lost_everything' => 'Vous avez perdu votre téléphone et vos codes de récupération ? Demandez à l\'administrateur de votre organisation de réinitialiser votre vérification en deux étapes.',
    'lost_everything_sys_admin' => 'Vous avez perdu votre téléphone et vos codes de récupération ? Demandez à une personne ayant accès au serveur de réinitialiser votre vérification en deux étapes.',
    'cancel' => 'Annuler',
    'sign_in_expired' => 'Votre connexion a expiré. Veuillez vous reconnecter.',
    'too_many_attempts' => 'Trop de codes incorrects. Veuillez vous reconnecter.',
    'wrong_code' => 'Ce code est incorrect ou a déjà été utilisé. Essayez le code actuel de votre application.',
    'wrong_recovery_code' => 'Ce code de récupération est incorrect ou a déjà été utilisé. Chaque code ne fonctionne qu\'une fois.',

    // Setting it up
    'setup_title' => 'Configurer la vérification en deux étapes',
    'setup_intro' => 'Après votre mot de passe, vous saisirez aussi un code d\'une application d\'authentification sur votre téléphone, comme Google Authenticator, Microsoft Authenticator ou 1Password. Quelqu\'un qui connaît votre mot de passe ne pourra toujours pas se connecter.',
    'setup_scan' => 'Scannez ce code avec votre application d\'authentification.',
    'setup_cant_scan' => 'Impossible de le scanner ? Saisissez plutôt cette clé dans l\'application :',
    'setup_enter_code' => 'Saisissez le code à 6 chiffres affiché par l\'application.',
    'turn_on' => 'Activer',
    'wrong_setup_code' => 'Ce code est incorrect. Saisissez le code à 6 chiffres que votre application affiche maintenant.',

    // Recovery codes
    'save_codes_title' => 'Enregistrez vos codes de récupération',
    'save_codes_body' => 'Si vous perdez votre téléphone, chacun de ces codes vous connecte une fois à la place d\'un code de l\'application. Conservez-les en lieu sûr, par exemple dans un gestionnaire de mots de passe. Ils ne sont affichés qu\'une seule fois, et les anciens codes ne fonctionnent plus.',
    'codes_saved' => 'Je les ai enregistrés',

    // Managing it
    'on_title' => 'La vérification en deux étapes est activée',
    'on_body' => '{1} Vous saisissez un code de votre application d\'authentification à chaque connexion avec votre mot de passe. Il vous reste :count code de récupération inutilisé, pour quand votre téléphone n\'est pas à portée de main.|[0,*] Vous saisissez un code de votre application d\'authentification à chaque connexion avec votre mot de passe. Il vous reste :count codes de récupération inutilisés, pour quand votre téléphone n\'est pas à portée de main.',
    'current_code_label' => 'Code de votre application, ou code de récupération',
    'new_codes' => 'Créer de nouveaux codes de récupération',
    'new_codes_hint' => 'Les nouveaux codes remplacent les anciens, qui ne fonctionnent plus.',
    'turn_off' => 'Désactiver',
    'turned_off' => 'La vérification en deux étapes est désactivée.',
    'wrong_code_short' => 'Ce code est incorrect ou a déjà été utilisé.',
    'required_cannot_disable' => 'La vérification en deux étapes est obligatoire pour ce compte : elle ne peut pas être désactivée.',
    'not_while_impersonating' => "La vérification en deux étapes ne peut pas être modifiée pendant une usurpation d'identité.",
    'managed_externally_title' => 'Gérée par votre compte d\'authentification unique',
    'go_to_sso_account' => 'Accéder à votre compte d\'authentification unique',
    'managed_externally' => 'Vous vous êtes connecté par authentification unique : votre vérification en deux étapes est configurée et utilisée là-bas. Flow Ledger ne vous demande jamais de second code.',

    // Required
    'required_setup_workspace' => 'Votre organisation exige la vérification en deux étapes. Configurez-la pour continuer.',
    'required_setup_landlord' => 'Configurez la vérification en deux étapes pour utiliser la console d\'administration. Elle est obligatoire pour chaque administrateur système.',

    // The users page
    'users' => [
        'card_title' => 'Exiger la vérification en deux étapes',
        'required' => 'Obligatoire',
        'card_body_password' => 'Chacun doit utiliser un code de son téléphone en plus de son mot de passe. Les personnes qui se connectent avec un mot de passe la configurent dans Flow Ledger à la prochaine page ouverte. Celles qui utilisent l\'authentification unique utilisent la vérification en deux étapes de ce compte, et sont invitées à la configurer là-bas si ce n\'est pas fait.',
        'card_body_sso' => 'Chacun doit utiliser un code de son téléphone en plus de son mot de passe. Comme tout le monde ici se connecte par authentification unique, chacun utilise la vérification en deux étapes de ce compte, et est invité à la configurer là-bas si ce n\'est pas fait.',
        'require' => 'L\'exiger',
        'stop_requiring' => 'Ne plus l\'exiger',
        'now_required' => 'La vérification en deux étapes est désormais obligatoire. Toute personne qui ne l\'a pas utilisée pour se connecter devra saisir un code, ou la configurer, avant de continuer.',
        'no_longer_required' => 'La vérification en deux étapes n\'est plus obligatoire. Les personnes qui l\'ont configurée la conservent.',
        'badge' => 'Deux étapes activées',
        'badge_hint' => 'Se connecte avec un mot de passe et un code de son téléphone',
        'reset' => 'Réinitialiser la vérification en deux étapes',
        'confirm_reset' => 'Réinitialiser la vérification en deux étapes de cette personne ? Ne le faites qu\'après avoir confirmé qu\'elle a perdu son téléphone et ses codes de récupération. Elle la configurera de nouveau à sa prochaine connexion.',
        'reset_done' => 'La vérification en deux étapes de :name a été réinitialisée. Cette personne pourra la configurer de nouveau à sa prochaine connexion.',
        'not_on' => ':name n\'a pas activé la vérification en deux étapes.',
        'no_reset_own' => 'Désactivez votre propre vérification en deux étapes depuis la page de votre compte.',
        'no_reset_while_impersonating' => 'La vérification en deux étapes ne peut pas être réinitialisée pendant une usurpation d\'identité.',
    ],
];
