<?php

declare(strict_types=1);

namespace App;

/**
 * Dictionnaire de traduction de l'interface — ZONE PERSONNALISABLE.
 *
 * Ce fichier est le SEUL endroit où l'on déclare les traductions affichées
 * dans les vues via laLang() (App\Perso\Language se contente de les lire).
 *
 * Format : 'cle_en_minuscules' => [0 => français, 1 => anglais, 2 => 3e langue].
 * L'indice 0 sert de langue par défaut ; un indice absent retombe sur la
 * langue par défaut (voir App\Perso\Language::laLang()).
 *
 * Ajouter une traduction : une ligne ici suffit, aucun code du CORE à toucher.
 * Exemple : 'panier' => ['Panier', 'Cart', 'Cesta'],
 */
final class AppLanguage
{
    /** Langues acceptées par l'application (alignées sur le dictionnaire). */
    public const LANGUES = ['fr', 'en', 'us', 'es', 'de', 'it', 'pt'];

    /**
     * Traductions de l'interface.
     *
     * @var array<string, list<string>>
     */
    public const TRADUCTIONS = [
        // Interface générale
        'accueil' => ['Accueil', 'Home'],
        'tableau_de_bord' => ['Tableau de bord', 'Dashboard'],
        'connexion' => ['Connexion', 'Sign in'],
        'deconnexion' => ['Déconnexion', 'Sign out'],
        'connecter' => ['Se connecter', 'Sign in'],
        'inscription' => ['Inscription', 'Sign up'],
        'mot_de_passe' => ['Mot de passe', 'Password'],
        'mot_de_passe_oublie' => ['Mot de passe oublié', 'Forgot password'],
        'email' => ['Adresse e-mail', 'Email address'],
        'identifiant' => ['Identifiant', 'Username'],

        // Navigation et actions
        'utilisateur' => ['Utilisateur', 'User'],
        'utilisateurs' => ['Utilisateurs', 'Users'],
        'profil' => ['Profil', 'Profile'],
        'compte' => ['Compte', 'Account'],
        'parametres' => ['Paramètres', 'Settings'],
        'administration' => ['Administration', 'Administration'],
        'ajouter' => ['Ajouter', 'Add'],
        'modifier' => ['Modifier', 'Edit'],
        'supprimer' => ['Supprimer', 'Delete'],
        'enregistrer' => ['Enregistrer', 'Save'],
        'annuler' => ['Annuler', 'Cancel'],
        'valider' => ['Valider', 'OK'],
        'soumettre' => ['Soumettre', 'Submit'],
        'envoyer' => ['Envoyer', 'Send'],
        'fermer' => ['Fermer', 'Close'],
        'retour' => ['Retour', 'Back'],
        'rechercher' => ['Rechercher', 'Search'],
        'filtrer' => ['Filtrer', 'Filter'],
        'exporter' => ['Exporter', 'Export'],
        'imprimer' => ['Imprimer', 'Print'],

        // Champs et listes
        'nom' => ['Nom', 'Name'],
        'prenom' => ['Prénom', 'First name'],
        'titre' => ['Titre', 'Title'],
        'description' => ['Description', 'Description'],
        'date' => ['Date', 'Date'],
        'statut' => ['Statut', 'Status'],
        'actions' => ['Actions', 'Actions'],
        'page' => ['Page', 'Page'],
        'suivant' => ['Suivant', 'Next'],
        'precedent' => ['Précédent', 'Previous'],
        'aucun_resultat' => ['Aucun résultat', 'No result'],
        'chargement' => ['Chargement…', 'Loading…'],

        // Messages
        'oui' => ['Oui', 'Yes'],
        'non' => ['Non', 'No'],
        'erreur' => ['Erreur', 'Error'],
        'succes' => ['Succès', 'Success'],
        'information' => ['Information', 'Information'],
        'attention' => ['Attention', 'Warning'],
        'bienvenue' => ['Bienvenue', 'Welcome'],
        'acces_refuse' => ['Accès refusé', 'Access denied'],
        'page_introuvable' => ['Page introuvable', 'Page not found'],
        'erreur_404' => ['ERREUR 404 | Page non trouvée !', 'ERROR 404 | Page not found!'],

        // Divers
        'aide' => ['Aide', 'Help'],
        'documentation' => ['Documentation', 'Documentation'],
        'langue' => ['Langue', 'Language'],
        'francais' => ['Français', 'French'],
        'anglais' => ['Anglais', 'English'],
        'francais_court' => ['Fr', 'Fr'],
        'anglais_court' => ['An', 'En'],

        // Validation des formulaires (FormValidationPerso)
        'validation_numerique' => ['Veuillez renseigner une valeur numérique pour ce champ!', 'Please enter a numeric value for this field!'],
        'validation_email_invalide' => ['Veuillez renseigner une adresse email valide pour ce champ!', 'Please enter a valid email address for this field!'],
        'validation_telephone_invalide' => ['Veuillez renseigner un bon numéro de téléphone pour ce champ!', 'Please enter a valid phone number for this field!'],
        'validation_caracteres_imprimables' => ['Veuillez renseigner des caractères imprimables pour ce champ!', 'Please enter printable characters for this field!'],
        'validation_alpha' => ['Veuillez renseigner des caractères alphabétiques pour ce champ!', 'Please enter alphabetic characters for this field!'],
        'validation_alphanum' => ['Veuillez renseigner des caractères alphanumériques pour ce champ!', 'Please enter alphanumeric characters for this field!'],
        'validation_decimal' => ['Veuillez renseigner un nombre décimal pour ce champ!', 'Please enter a decimal number for this field!'],
        'validation_requis' => ['Veuillez renseigner obligatoirement ce champ!', 'This field is required!'],
        'validation_min_caracteres' => ['Veuillez renseigner un minimum de %s caractères!', 'Please enter a minimum of %s characters!'],
        'validation_max_caracteres' => ['Veuillez renseigner un maximum de %s caractères!', 'Please enter a maximum of %s characters!'],
        'validation_min_valeur' => ['Veuillez renseigner un nombre/montant supérieur ou égale à %s!', 'Please enter a number/amount greater than or equal to %s!'],
        'validation_max_valeur' => ['Veuillez renseigner un nombre/montant inférieur ou égale à %s!', 'Please enter a number/amount less than or equal to %s!'],
        'validation_date_vide' => ['Champ date invalide car vide!', 'Empty date field!'],
        'validation_date_invalide' => ['Champ date invalide!', 'Invalid date field!'],
        'validation_date_inconnue' => ['Champ date invalide! Date "%s" inconnue!', 'Invalid date field! Unknown date "%s"!'],
        'validation_date_non_numerique' => ['Champ date invalide! Date "%s" non numérique!', 'Invalid date field! Not numeric date "%s"!'],
        'validation_mois_inconnu' => ['Champ date invalide! Mois "%s" inconnu!', 'Invalid date field! Unknown month "%s"!'],
        'validation_telephone_format' => ['Champ phone avec erreur: Veuillez espacer le numéro avec des points "[011|062|065|066|074|077].xx.xx.xx"!', 'Phone field incorrectly informed! Example: 077.65.43.21'],
        'validation_telephone_9chiffres' => ['Champ phone avec erreur: 9 chiffres pour la numérotation, espacés en groupe de deux par un point (Exemple: 077.65.43.21)!', 'Phone field incorrectly informed! Example: 077.65.43.21'],
        'validation_telephone_prefixes' => ['Champ phone avec erreur: Numérotation acceptée: "[011|062|065|066|074|077].xx.xx.xx"!', 'Phone field incorrectly informed! Example: 077.65.43.21'],
        'validation_telephone_numerique' => ['Champ phone avec erreur: Veuillez renseigner des caractères numériques pour les numéros de portable!', 'Phone field incorrectly informed! Example: 077.65.43.21'],
        'validation_tableau_min' => ['Veuillez rentrer comme données un tableau non indexé d\'au moins 2 éléments! (is_egalite(array($donnee1, $donnee2)) )', 'Please, put a array with at least 2 args! (is_egalite(array($donnee1, $donnee2)) )'],
                'validation_supprimer_message' => ['Supprimer ce message', 'Delete this message'],
        'validation_photo_pas_image' => ['Votre fichier n\'est pas une image.', 'Your file is not an image.'],
        'validation_photo_format' => ['Votre image est d\'un format non supporté.', 'Your image is in an unsupported format.'],
        'validation_photo_enregistrement' => ['Impossible d\'enregistrer l\'image.', 'Unable to save the image.'],
        'connexion_trop_de_tentatives' => ['Trop de tentatives échouées. Réessayez dans %s minutes.', 'Too many failed attempts. Try again in %s minutes.'],
        'connexion_resaisir' => ['Veuillez saisir à nouveau vos données de connexion, svp!', 'Please enter your login details again, please!'],
        'connexion_echecs_avant_blocage' => ['%s échecs consécutifs. Il reste %s tentative(s) avant blocage temporaire.', '%s consecutive failures. %s attempt(s) remain before temporary lockout.'],
        'connexion_email_exemple' => ['votre@email.ga', 'your@email.com'],
        'connexion_mauvais_identifiants' => ['MAUVAIS IDENTIFIANTS', 'BAD CREDENTIALS'],
        'connexion_mauvais_mot_de_passe' => ['MAUVAIS MOT DE PASSE', 'WRONG PASSWORD'],
        'connexion_mauvais_identifiant_email' => ['MAUVAIS IDENTIFIANT (email)', 'WRONG LOGIN (email)'],
        'connexion_mot_de_passe_exemple' => ['Votre mot de passe', 'Your password'],

        // Vues livrées (accueil, connexion, menu)
        'accueil_application_prete' => ['Votre application est prête. Ce tableau de bord est un point de départ : ajoutez vos contrôleurs, vos modèles et vos vues.', 'Your application is ready. This dashboard is a starting point: add your controllers, models and views.'],
        'accueil_controleurs' => ['Contrôleurs', 'Controllers'],
        'accueil_controleurs_texte' => ['Chaque URL appelle la méthode publique correspondante. Les fichiers sont dans app/Controllers.', 'Each URL calls the matching public method. Files are in app/Controllers.'],
        'accueil_vues' => ['Vues', 'Views'],
        'accueil_vues_texte' => ['Les gabarits sont dans app/Views. Le menu, l\'en-tête et le pied de page se personnalisent dans app/Views/includes.', 'Templates are in app/Views. Menu, header and footer are customized in app/Views/includes.'],
        'accueil_modeles' => ['Modèles', 'Models'],
        'accueil_modeles_texte' => ['Ils lisent et écrivent les données. Les fichiers sont dans app/Models.', 'They read and write data. Files are in app/Models.'],
        'accueil_base_de_donnees' => ['Base de données', 'Database'],
        'accueil_base_texte' => ['Les migrations du framework sont dans app/Perso/Database ; celles de votre application dans app/Database/Migrations.', 'Framework migrations are in app/Perso/Database; your application migrations are in app/Database/Migrations.'],
        'accueil_demarrer' => ['Démarrage rapide', 'Quick start'],
        'accueil_creer_tout' => ['Créer les trois fichiers de départ (contrôleur, modèle, vue) : ', 'Create the three starter files (controller, model, view): '],
        'accueil_creer_migration' => ['Créer une migration : ', 'Create a migration: '],
        'accueil_appliquer_migrations' => ['Appliquer les migrations : ', 'Run migrations: '],
        'accueil_configurer_url' => ['Configurer les URL : ', 'Configure URLs: '],
        'connexion_titre_court' => ['Framework PHP — développement rapide', 'PHP framework — rapid development'],
        'connexion_adresse_email' => ['Adresse email', 'Email address'],
        'menu_afficher' => ['Afficher le menu', 'Show menu'],
        'menu_invite' => ['Invité', 'Guest'],

        // Erreurs et notifications (ErreursPerso)
        'erreur_duplicate' => ['Impossible de dupliquer une écriture déjà enregistrée!', 'Duplicate data already in database!'],
        'erreur_champ_null' => ['Veuillez renseigner correctement les champs du formulaire svp!', 'Field incorrectly informed!'],
        'erreur_supprimer_message' => ['Supprimer ce message', 'Delete this message'],
        'erreur_inconnue' => ['Erreur inconnue ou vide!', 'Unknown or empty error!'],
        'erreur_titre' => ['Erreur:', 'Error:'],
        'succes_operation' => ['Opération effectuée parfaitement!', 'Operation completed successfully!'],
        'notification_titre' => ['Notifications!', 'Notifications!'],
        'alerte_fermer' => ['Fermer', 'Close'],
        'flash_succes_enregistrement' => ['Opération parfaitement enregistrée!', 'Operation successfully saved!'],
        'flash_erreur_survenue' => ['Une erreur est survenue!', 'An error occurred!'],
        'flash_tableaux_modifies' => ['Affichage des tableaux modifié.', 'Table display changed.'],
        'flash_couleur_modifiee' => ['Couleur modifiée.', 'Color changed.'],
        'flash_police_modifiee' => ['Police et taille modifiées.', 'Font and size changed.'],

        // Refus d'accès (RolesPerso, BaseControllers)
        'refus_admin_seuls' => ['Accès refusé : seuls les administrateurs peuvent modifier ces données.', 'Access denied: only administrators can change this data.'],
        'refus_droits_insuffisants' => ['Accès refusé : droits insuffisants.', 'Access denied: insufficient rights.'],
        'refus_role_insuffisant' => ['Accès refusé : rôle insuffisant pour cette action.', 'Access denied: insufficient role for this action.'],
        'refus_permission_requise' => ['Accès refusé : permission « %s » requise.', 'Access denied: permission “%s” required.'],
        'refus_connexion_requise' => ['Veuillez vous connecter pour accéder à cette page.', 'Please sign in to access this page.'],

        // Pages d'erreur HTTP (ErreurPage)
        'erreur_page_titre_404' => ['Page introuvable', 'Page not found'],
        'erreur_page_message_404' => ["La page demandée n'existe pas.", 'The requested page does not exist.'],
        'erreur_page_titre_500' => ['Erreur interne', 'Internal error'],
        'erreur_page_message_500' => ['Une erreur interne est survenue.', 'An internal error occurred.'],
        'erreur_page_titre_405' => ['Méthode non autorisée', 'Method not allowed'],
        'erreur_page_message_405' => ['La méthode demandée n’est pas autorisée pour cette action.', 'The requested method is not allowed for this action.'],
        'erreur_page_titre_415' => ['Format non pris en charge', 'Unsupported format'],
        'erreur_page_message_415' => ["Le format demandé n'est pas pris en charge.", 'The requested format is not supported.'],
        'erreur_page_titre_403' => ['Accès refusé', 'Access denied'],
        'erreur_page_message_403' => ["Vous n'avez pas l'autorisation d'accéder à cette page.", 'You are not allowed to access this page.'],
        'erreur_page_message_defaut' => ['Une erreur est survenue.', 'An error occurred.'],
        'erreur_page_details_developpement' => ['Détails (développement)', 'Details (development)'],
        'erreur_page_retour_accueil' => ['Retour à l’accueil', 'Back to home'],

        // Divers
        'routeur_erreur_inconnue' => ['Erreur inconnue !', 'Unknown error!'],
        'db_connexion_impossible' => ['Connexion à la base de données impossible.', 'Database connection failed.'],

        // Middlewares HTTP
        'erreur_csrf_419_titre' => ['Page expirée', 'Page expired'],
        'erreur_csrf_419_message' => ['Le jeton de sécurité est absent ou invalide. Rechargez la page puis réessayez.', 'The security token is missing or invalid. Reload the page and try again.'],
        'erreur_throttle_429' => ['Trop de requêtes. Réessayez dans quelques instants.', 'Too many requests. Please try again in a moment.'],

        // Pagination
        'pagination_precedent' => ['Précédent', 'Previous'],
        'pagination_suivant' => ['Suivant', 'Next'],
        'pagination_page' => ['Page %s', 'Page %s'],

        // Export PDF
        'pdf_imprimer' => ['Imprimer / Exporter PDF', 'Print / Export PDF'],
        'pdf_aide_impression' => ['Utilisez « Enregistrer en PDF » dans la boîte de dialogue d’impression', 'Use “Save as PDF” in the print dialog'],
        'pdf_devise' => ['Devise', 'Currency'],
        'pdf_designation' => ['Désignation', 'Description'],
        'pdf_montant' => ['Montant', 'Amount'],

        // Formulaires
        'form_champ_manquant' => ['Un champ manquant : veuillez renseigner le nom du champ « %s »', 'Missing field: please provide the field name “%s”'],
        'form_type_bouton_invalide' => ['Le type de bouton semble incorrect.', 'The button type seems invalid.'],
    ];
}
